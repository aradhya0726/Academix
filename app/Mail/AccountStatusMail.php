<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $status
    ) {
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->status) {
            'graduated' => 'Congratulations on Your Graduation - LTU Academics',
            'inactive' => 'Your LTU Academics Account Has Been Deactivated',
            'active' => 'Your LTU Academics Account Has Been Reactivated',
            default => 'Your LTU Academics Account Status',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-status',
            with: [
                'user' => $this->user,
                'status' => $this->status,
                'loginUrl' => route('login'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
