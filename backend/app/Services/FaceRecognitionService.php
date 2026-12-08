<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FaceRecognitionService
{
    public function deleteEnrollment(string $userId): bool
    {
        $url = config('services.face.url');
        $token = config('services.face.token');

        if (!$url || !$token) {
            return false;
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders(['X-Face-Secret' => $token])
                ->delete(rtrim($url, '/') . '/enroll/' . rawurlencode($userId));
        } catch (ConnectionException) {
            return false;
        }

        return $response->successful();
    }

    public function process(array $payload): array
    {
        $data = Validator::make($payload, [
            'status' => [
                'required',
                'string',
                'in:enrolled,failed,recognition.enrolled,recognition.failed'
            ],
            'user_id' => ['required', 'uuid', 'exists:users,id'],
        ])->validate();

        $user = User::findOrFail($data['user_id']);

        return match ($data['status']) {
            'enrolled', 'recognition.enrolled' => $this->handleSuccess($user),
            'failed', 'recognition.failed' => $this->handleFailed(),
        };
    }

    private function handleSuccess(User $user): array
    {
        $user->update([
            'face_enrolled_at' => now(),
        ]);

        return [
            'message' => 'Face enrolled successfully',
            'status' => 200,
        ];
    }

    private function handleFailed(): array
    {
        return [
            'message' => 'Please adjust your face position inside the oval to get better results next time.',
            'status' => 200,
        ];
    }
}
