<?php

namespace App\Services;

use App\Mail\FaceEnrollmentResetMail;
use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AccountNotificationService
{
    public function sendFaceEnrollmentReset(User $user, string $profileUrl): bool
    {
        return $this->send(
            $user,
            new FaceEnrollmentResetMail($user->name, $profileUrl),
            'face enrollment reset'
        );
    }

    public function sendPasswordResetCode(User $user, string $code, string $resetUrl): bool
    {
        return $this->send(
            $user,
            new PasswordResetCodeMail($user->name, $code, $resetUrl),
            'password reset'
        );
    }

    private function send(User $user, Mailable $mail, string $purpose): bool
    {
        if (in_array(config('mail.default'), ['log', 'array', 'failover'], true)) {
            return false;
        }

        try {
            Mail::to($user->email)->send($mail);
        } catch (Throwable $error) {
            Log::error('TERVIQ account notification could not be delivered.', [
                'purpose' => $purpose,
                'exception' => $error::class,
            ]);

            return false;
        }

        return true;
    }
}
