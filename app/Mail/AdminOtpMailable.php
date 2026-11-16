<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminOtpMailable extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public readonly string $otp,
        public readonly int $expiresInMinutes = 5,
        public readonly string $purpose = 'admin_password_reset',
        public readonly string $adminName = 'Administrator'
    ) {
    }

    /**
     * Get the human readable purpose title.
     */
    public function getPurposeTitle(): string
    {
        return match ($this->purpose) {
            'admin_password_reset' => 'Password Reset Verification',
            'admin_password_change' => 'Password Change Verification',
            'admin_email_change' => 'New Email Verification',
            default => 'Administrator Identity Verification',
        };
    }

    /**
     * Get the human readable purpose description.
     */
    public function getPurposeDescription(): string
    {
        return match ($this->purpose) {
            'admin_password_reset' => 'A password reset was requested for your CashBook One administrator account.',
            'admin_password_change' => 'A request to update your administrator password was initiated from your account.',
            'admin_email_change' => 'A request was received to update your administrator email address to this inbox.',
            default => 'A sensitive administrator action requires email verification.',
        };
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $prefix = match ($this->purpose) {
            'admin_password_reset' => "{$this->otp} — Admin Password Reset Code",
            'admin_password_change' => "{$this->otp} — Admin Password Change Code",
            'admin_email_change' => "{$this->otp} — Verify New Admin Email",
            default => "{$this->otp} — CashBook One Admin Verification Code",
        };

        return new Envelope(
            subject: "[CashBook One] {$prefix}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.admin_otp',
            text: 'emails.admin_otp_text',
            with: [
                'otp' => $this->otp,
                'expiresInMinutes' => $this->expiresInMinutes,
                'purposeTitle' => $this->getPurposeTitle(),
                'purposeDescription' => $this->getPurposeDescription(),
                'adminName' => $this->adminName,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
