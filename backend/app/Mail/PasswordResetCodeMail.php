<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $employeeName,
        public string $resetCode,
        public string $resetUrl,
    ) {
    }

    public function build(): static
    {
        return $this
            ->subject('Reset your TERVIQ password')
            ->view('emails.password-reset-code');
    }
}
