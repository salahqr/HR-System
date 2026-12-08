<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FaceEnrollmentResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $employeeName,
        public string $profileUrl,
    ) {
    }

    public function build(): static
    {
        return $this
            ->subject('Your TERVIQ face attendance needs setup')
            ->view('emails.face-enrollment-reset');
    }
}
