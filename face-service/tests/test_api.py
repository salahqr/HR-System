import json
import os
import unittest
from unittest.mock import patch

from fastapi.testclient import TestClient

import index


TOKEN = "service-test-token"
USER_ID = "20000000-0000-0000-0000-000000000001"
FRAMES = ["data:image/jpeg;base64,ZmFrZS1mcmFtZQ=="] * 5


class FakeCursor:
    def __init__(self):
        self.statements = []
        self.params = []
        self.rowcount = 1

    def execute(self, statement, params=None):
        self.statements.append(statement)
        self.params.append(params)

    def close(self):
        pass


class FakeConnection:
    def __init__(self):
        self.fake_cursor = FakeCursor()
        self.committed = False
        self.closed = False

    def cursor(self):
        return self.fake_cursor

    def commit(self):
        self.committed = True

    def close(self):
        self.closed = True


class FaceServiceApiTests(unittest.TestCase):
    def setUp(self):
        self.environment = patch.dict(
            os.environ,
            {
                "FACE_SERVICE_TOKEN": TOKEN,
            },
        )
        self.environment.start()
        self.client = TestClient(index.app)

    def tearDown(self):
        self.client.close()
        self.environment.stop()

    def test_health_does_not_require_database_or_model_files(self):
        response = self.client.get("/health")
        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json(), {"status": "ok"})

    def test_face_routes_reject_missing_service_credentials(self):
        response = self.client.post("/recognize", json={"frames": FRAMES})
        self.assertEqual(response.status_code, 403)
        reset_response = self.client.delete(f"/enroll/{USER_ID}")
        self.assertEqual(reset_response.status_code, 403)

    def test_recognition_checks_expected_user_before_recording_attendance(self):
        with (
            patch.object(index, "embedding_for_frames", return_value=[0.1] * 128),
            patch.object(index, "find_user", return_value=(USER_ID, 0.98)),
        ):
            response = self.client.post(
                "/recognize",
                headers={"X-Face-Secret": TOKEN},
                json={"frames": FRAMES, "expected_user_id": "20000000-0000-0000-0000-000000000002"},
            )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()["status"], "wrong_user")

    def test_matching_scan_returns_the_recognized_user(self):
        with (
            patch.object(index, "embedding_for_frames", return_value=[0.1] * 128),
            patch.object(index, "find_user", return_value=(USER_ID, 0.98)),
        ):
            response = self.client.post(
                "/recognize",
                headers={"X-Face-Secret": TOKEN},
                json={"frames": FRAMES},
            )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()["status"], "recognized")
        self.assertEqual(response.json()["user_id"], USER_ID)
        self.assertEqual(response.json()["confidence"], 0.98)

    def test_enrollment_stores_uuid_embedding_and_returns_success_synchronously(self):
        connection = FakeConnection()
        with (
            patch.object(index, "embedding_for_frames", return_value=[0.2] * 128),
            patch.object(index, "get_database", return_value=connection),
        ):
            response = self.client.post(
                "/enroll",
                headers={"X-Face-Secret": TOKEN},
                json={"user_id": USER_ID, "frames": FRAMES},
            )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()["status"], "enrolled")
        self.assertTrue(connection.committed)
        self.assertTrue(connection.closed)
        self.assertEqual(connection.fake_cursor.params[-1][0], USER_ID)
        self.assertEqual(len(json.loads(connection.fake_cursor.params[-1][1])), 128)
        self.assertEqual(response.json()["message"], "Face enrollment completed.")

    def test_delete_enrollment_removes_the_matching_user_embedding(self):
        connection = FakeConnection()
        with patch.object(index, "get_database", return_value=connection):
            response = self.client.delete(
                f"/enroll/{USER_ID}",
                headers={"X-Face-Secret": TOKEN},
            )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json(), {"status": "removed", "user_id": USER_ID})
        self.assertIn("DELETE FROM face_embeddings", connection.fake_cursor.statements[-1])
        self.assertEqual(connection.fake_cursor.params[-1], (USER_ID,))
        self.assertTrue(connection.committed)
        self.assertTrue(connection.closed)

if __name__ == "__main__":
    unittest.main()
