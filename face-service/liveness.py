from pathlib import Path
from functools import lru_cache
import os

import cv2
import numpy as np

MODEL_DIR = Path(os.getenv("FACE_MODEL_DIR", str(Path(__file__).resolve().parent / "models")))
V2_PATH = MODEL_DIR / "MiniFASNetV2.onnx"
V1SE_PATH = MODEL_DIR / "MiniFASNetV1SE.onnx"

INPUT_SIZE = 80
SCALE_V2 = 2.7
SCALE_V1SE = 4.0
LIVENESS_THRESHOLD = float(os.getenv("LIVENESS_THRESHOLD", "0.5"))


def _load_network(path: Path):
    if not path.is_file():
        raise FileNotFoundError(path)
    return cv2.dnn.readNetFromONNX(str(path))


@lru_cache(maxsize=2)
def _cached_network(path: str):
    return _load_network(Path(path))


def crop_face(frame, face_box, scale):
    img_h, img_w = frame.shape[:2]
    x, y, w, h = face_box
    if w <= 0 or h <= 0:
        raise ValueError("Invalid face bounds")
    scale = min((img_h - 1) / h, (img_w - 1) / w, scale)
    new_w, new_h = w * scale, h * scale
    center_x, center_y = x + w / 2, y + h / 2
    left = max(0, int(center_x - new_w / 2))
    top = max(0, int(center_y - new_h / 2))
    right = min(img_w - 1, int(center_x + new_w / 2))
    bottom = min(img_h - 1, int(center_y + new_h / 2))
    crop = frame[top:bottom + 1, left:right + 1]
    if crop.size == 0:
        raise ValueError("Face crop is empty")
    return cv2.resize(crop, (INPUT_SIZE, INPUT_SIZE))


def softmax(values):
    values = values - np.max(values)
    exp = np.exp(values)
    return exp / exp.sum()


def run_model(path, frame, face_box, scale):
    crop = crop_face(frame, face_box, scale)
    tensor = np.transpose(crop.astype(np.float32), (2, 0, 1))[np.newaxis, ...]
    net = _cached_network(str(path))
    net.setInput(tensor)
    return softmax(net.forward()[0])


def check_liveness(frame, face_box):
    """Require both bundled anti-spoofing models to classify the frame as live."""
    box = [int(value) for value in face_box]
    probs_v2 = run_model(V2_PATH, frame, box, SCALE_V2)
    probs_v1se = run_model(V1SE_PATH, frame, box, SCALE_V1SE)
    score_v2 = float(probs_v2[1])
    score_v1se = float(probs_v1se[1])
    accepted = (
        int(np.argmax(probs_v2)) == 1
        and int(np.argmax(probs_v1se)) == 1
        and score_v2 >= LIVENESS_THRESHOLD
        and score_v1se >= LIVENESS_THRESHOLD
    )
    return accepted, min(score_v2, score_v1se)
