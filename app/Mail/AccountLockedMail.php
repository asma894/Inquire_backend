<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class AccountLockedMail extends Mailable
{
    use Queueable, SerializesModels;

    public readonly string $unlockUrl;

    public readonly string $appName;

    public function __construct(
        public readonly User $lockedUser,
        public readonly string $ip,
    ) {
        $this->appName = config('app.name');
        $this->unlockUrl = URL::temporarySignedRoute(
            'auth.unlock',
            now()->addHours(24),
            ['user' => $lockedUser->id],
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Security Alert: Your account has been locked');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.account-locked');
    }
}
