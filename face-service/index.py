import base64
import hmac
import json
import os
import time
from datetime import datetime, timezone
from functools import lru_cache
from pathlib import Path
from typing import Annotated
from uuid import UUID

import cv2
import httpx
import mysql.connector
import numpy as np
from dotenv import load_dotenv
from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

load_dotenv(Path(__file__).with_name(".env"))

from liveness import check_liveness


ROOT = Path(__file__).resolve().parent
MODEL_DIR = Path(os.getenv("FACE_MODEL_DIR", str(ROOT / "models")))
YUNET_PATH = MODEL_DIR / "face_detection_yunet_2023mar.onnx"
SFACE_PATH = MODEL_DIR / "face_recognition_sface_2021dec.onnx"
MIN_FACE_WIDTH = int(os.getenv("MIN_FACE_WIDTH", "80"))
COSINE_THRESHOLD = float(os.getenv("COSINE_THRESHOLD", "0.363"))
LARAVEL_API_URL = os.getenv("LARAVEL_API_URL", "http://127.0.0.1:8000/api").rstrip("/")

app = FastAPI(title="TERVIQ Face Service", version="1.0.0")


class EnrollRequest(BaseModel):
    user_id: UUID
    frames: list[str] = Field(min_length=5, max_length=5)


class RecognizeRequest(BaseModel):
    frames: list[str] = Field(min_length=5, max_length=5)
    expected_user_id: UUID | None = None


def require_laravel(request_secret: Annotated[str | None, Header(alias="X-Face-Secret")] = None) -> None:
    expected = os.getenv("FACE_SERVICE_TOKEN")
    if not expected:
        raise HTTPException(status_code=503, detail="Face service authentication is not configured")
    if not request_secret or not hmac.compare_digest(expected, request_secret):
        raise HTTPException(status_code=403, detail="Invalid face service credentials")


@lru_cache(maxsize=1)
def load_face_models():
    missing = [str(path) for path in (YUNET_PATH, SFACE_PATH) if not path.is_file()]
    if missing:
        raise HTTPException(
            status_code=503,
            detail="Face model files are missing. Place the supplied YuNet and SFace ONNX models in face-service/models.",
        )
    try:
        detector = cv2.FaceDetectorYN.create(
            str(YUNET_PATH), "", (320, 320), score_threshold=0.8
        )
        recognizer = cv2.FaceRecognizerSF.create(str(SFACE_PATH), "")
    except cv2.error as error:
        raise HTTPException(status_code=503, detail="The face models could not be loaded") from error
    return detector, recognizer


def get_database():
    required = ("DB_HOST", "DB_USER", "DB_NAME")
    missing = [name for name in required if not os.getenv(name)]
    if missing:
        raise HTTPException(
            status_code=503,
            detail="Face database settings are incomplete: " + ", ".join(missing),
        )
    try:
        return mysql.connector.connect(
            host=os.environ["DB_HOST"],
            port=int(os.getenv("DB_PORT", "3306")),
            user=os.environ["DB_USER"],
            password=os.getenv("DB_PASSWORD", ""),
            database=os.environ["DB_NAME"],
            connection_timeout=8,
        )
    except mysql.connector.Error as error:
        raise HTTPException(status_code=503, detail="The face database is unavailable") from error


def ensure_embeddings_table(connection):
    cursor = connection.cursor()
    cursor.execute(
        """
        CREATE TABLE IF NOT EXISTS face_embeddings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id CHAR(36) NOT NULL UNIQUE,
            embedding JSON NOT NULL
        )
        """
    )
    connection.commit()
    return cursor


def decode_frame(image_data: str) -> np.ndarray:
    prefix = "data:image/jpeg;base64,"
    if not image_data.startswith(prefix):
        raise HTTPException(status_code=422, detail="Frames must be JPEG data URLs")
    try:
        image_bytes = base64.b64decode(image_data[len(prefix):], validate=True)
    except (ValueError, base64.binascii.Error) as error:
        raise HTTPException(status_code=422, detail="A captured frame is not valid base64") from error
    if not image_bytes or len(image_bytes) > 1_000_000:
        raise HTTPException(status_code=413, detail="A captured frame is empty or too large")
    image = cv2.imdecode(np.frombuffer(image_bytes, dtype=np.uint8), cv2.IMREAD_COLOR)
    if image is None:
        raise HTTPException(status_code=422, detail="A captured frame is not a readable image")
    return image


def embedding_for_frames(frames: list[str]) -> list[float]:
    detector, recognizer = load_face_models()
    embeddings = []
    for image_data in frames:
        frame = decode_frame(image_data)
        height, width = frame.shape[:2]
        detector.setInputSize((width, height))
        _, faces = detector.detect(frame)
        if faces is None or len(faces) != 1:
            raise HTTPException(
                status_code=422,
                detail="Each captured frame must contain exactly one visible face",
            )
        face = faces[0]
        if face[2] < MIN_FACE_WIDTH:
            raise HTTPException(status_code=422, detail="Move closer to the camera and try again")
        try:
            live, _ = check_liveness(frame, face[:4])
        except (cv2.error, FileNotFoundError) as error:
            raise HTTPException(status_code=503, detail="Face liveness models are unavailable") from error
        if not live:
            raise HTTPException(status_code=422, detail="The live-face check did not pass")
        aligned = recognizer.alignCrop(frame, face)
        embeddings.append(recognizer.feature(aligned).flatten())

    average = np.mean(embeddings, axis=0).astype(np.float32)
    return average.tolist()


def find_user(user_embedding: list[float]) -> tuple[str | None, float]:
    _, recognizer = load_face_models()
    query = np.asarray(user_embedding, dtype=np.float32).reshape(1, -1)
    connection = get_database()
    try:
        cursor = ensure_embeddings_table(connection)
        cursor.execute("SELECT user_id, embedding FROM face_embeddings")
        rows = cursor.fetchall()
        cursor.close()
    except mysql.connector.Error as error:
        raise HTTPException(status_code=503, detail="Could not read enrolled face records") from error
    finally:
        connection.close()

    best_user, best_score = None, -1.0
    for user_id, raw_embedding in rows:
        try:
            saved_values = json.loads(raw_embedding) if isinstance(raw_embedding, str) else raw_embedding
            saved = np.asarray(saved_values, dtype=np.float32).reshape(1, -1)
            score = float(recognizer.match(saved, query, cv2.FaceRecognizerSF_FR_COSINE))
        except (ValueError, TypeError, cv2.error):
            continue
        if score > best_score:
            best_user, best_score = str(user_id), score

    if best_user is None or best_score < COSINE_THRESHOLD:
        return None, best_score
    return best_user, best_score



async def call_laravel(endpoint: str, payload: dict) -> dict:
    secret = os.getenv("FACERECOGNITION_WEBHOOK_SECRET")

    if not secret:
        raise HTTPException(
            status_code=503,
            detail="Laravel webhook signing is not configured"
        )

    body = json.dumps(
        payload,
        separators=(",", ":"),
        ensure_ascii=False
    ).encode("utf-8")

    signature = hmac.new(
        secret.encode("utf-8"),
        body,
        "sha256"
    ).hexdigest()

    url = f"{LARAVEL_API_URL}/{endpoint.lstrip('/')}"

    print("Sending callback to:", url)

    try:
        async with httpx.AsyncClient(timeout=60.0) as client:
            response = await client.post(
                url,
                content=body,
                headers={
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-Signature": signature,
                },
            )

            print("Laravel status:", response.status_code)
            print("Laravel response:", response.text)

            response.raise_for_status()

            result = response.json()

            if not isinstance(result, dict):
                raise HTTPException(
                    status_code=502,
                    detail="Laravel returned an invalid callback response"
                )

            return result

    except httpx.HTTPStatusError as error:
        print("Laravel HTTP error:", error.response.status_code)
        print("Laravel error response:", error.response.text)

        raise HTTPException(
            status_code=502,
            detail=f"Laravel rejected the callback ({error.response.status_code})"
        ) from error

    except httpx.RequestError as error:
        print("Laravel connection error:", repr(error))

        raise HTTPException(
            status_code=502,
            detail="Could not connect to Laravel"
        ) from error


    


@app.get("/health")
async def health():
    return {"status": "ok"}


@app.post("/enroll")
async def enroll(
    body: EnrollRequest,
    _authorized: None = Depends(require_laravel),
):
    embedding = embedding_for_frames(body.frames)
    connection = get_database()
    try:
        cursor = ensure_embeddings_table(connection)
        cursor.execute(
            """
            INSERT INTO face_embeddings (user_id, embedding)
            VALUES (%s, %s)
            ON DUPLICATE KEY UPDATE embedding = VALUES(embedding)
            """,
            (str(body.user_id), json.dumps(embedding)),
        )
        connection.commit()
        cursor.close()
    except mysql.connector.Error as error:
        raise HTTPException(status_code=503, detail="Could not save the face enrollment") from error
    finally:
        connection.close()

    return {
        "status": "enrolled",
        "user_id": str(body.user_id),
        "message": callback.get("message", "Face enrollment completed."),
    }


@app.delete("/enroll/{user_id}")
async def delete_enrollment(
    user_id: UUID,
    _authorized: None = Depends(require_laravel),
):
    connection = get_database()
    try:
        cursor = ensure_embeddings_table(connection)
        cursor.execute(
            "DELETE FROM face_embeddings WHERE user_id = %s",
            (str(user_id),),
        )
        deleted = cursor.rowcount > 0
        connection.commit()
        cursor.close()
    except mysql.connector.Error as error:
        raise HTTPException(status_code=503, detail="Could not remove the face enrollment") from error
    finally:
        connection.close()

    return {
        "status": "removed" if deleted else "not_enrolled",
        "user_id": str(user_id),
    }


@app.post("/recognize")
async def recognize(
    body: RecognizeRequest,
    _authorized: None = Depends(require_laravel),
):
    embedding = embedding_for_frames(body.frames)
    user_id, confidence = find_user(embedding)
    if user_id is None:
        return {"status": "not_recognized", "user_id": None}

    if body.expected_user_id and user_id != str(body.expected_user_id):
        return {"status": "wrong_user", "user_id": None}

    return {
        "status": "recognized",
        "user_id": user_id,
        "confidence": confidence,
        "recognized_at": datetime.now(timezone.utc).isoformat(),
    }
