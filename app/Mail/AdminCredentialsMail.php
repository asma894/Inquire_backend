<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $plainPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Admin Account Credentials – '.config('app.name'),
        );
    }

    public function content(): Content
    {
        $with = [
            'userName' => $this->user->name,
            'userEmail' => $this->user->email,
            'userPassword' => $this->plainPassword,
            'userRole' => $this->user->role,
            'loginUrl' => route('login'),
            'appName' => config('app.name'),
        ];

        return new Content(
            view: 'emails.admin-credentials',
            text: 'emails.admin-credentials-text',
            with: $with,
        );
    }
}
