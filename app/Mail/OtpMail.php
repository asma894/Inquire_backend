<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $otp,
        public readonly string $type, // 'email_verification' | 'password_reset' | 'two_factor'
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->type) {
            'email_verification' => 'Verify your AdminView account',
            'password_reset' => 'AdminView password reset code',
            'two_factor' => 'AdminView login code',
            default => 'Your AdminView code',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
