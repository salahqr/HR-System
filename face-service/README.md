# TERVIQ face service

This FastAPI service connects to Laravel through the existing enrollment and
attendance API. It does not open the server's webcam: the signed-in page asks
the employee's browser for five JPEG frames and sends them through Laravel.
The frames are processed in memory and are not saved. Only the face embedding
and user UUID are written to the configured MySQL face database.

## Configuration

1. Install the packages from `requirements.txt`.
2. Put the four supplied ONNX models in `models/`:
   - `face_detection_yunet_2023mar.onnx`
   - `face_recognition_sface_2021dec.onnx`
   - `MiniFASNetV1SE.onnx`
   - `MiniFASNetV2.onnx`
3. Configure the service environment using `.env.example` as a key list. Do not
   copy the uploaded `.env` or commit secrets.
4. Set `FACE_SERVICE_URL` and `FACE_SERVICE_TOKEN` in Laravel's environment.
   The Python service's `FACE_SERVICE_TOKEN` must match Laravel's token.
5. Keep the same MySQL database used by existing face enrollments. The service
   creates the `face_embeddings` table on first use.
6. Start Laravel on port 8000, then run:

   ```sh
   cd face-service
   python -m uvicorn index:app --host 0.0.0.0 --port 8008
   ```

The browser camera requires a secure page (HTTPS) or localhost and employee
permission. A server-side camera is not used, so the employee's own camera
works even when the app is hosted remotely.

## API contract

- Laravel calls `POST /enroll` with `X-Face-Secret`, the employee's UUID, and
  five `data:image/jpeg;base64,...` frames. The service stores the vector and
  returns `{"status":"enrolled"}` synchronously.
- Laravel calls `POST /recognize` with `X-Face-Secret` and five frames. For an
  authenticated profile scan it also sends `expected_user_id`; a different
  recognized employee is rejected without recording attendance.
- Login-page scans have no expected user and can record attendance for the
  recognized employee; authenticated scans are restricted to the account.
- `/health` reports service liveness only. It does not expose credentials or
  employee data.

The ONNX model files are intentionally excluded from Git. For a published
service, provision them through durable application storage rather than
committing large model binaries.
