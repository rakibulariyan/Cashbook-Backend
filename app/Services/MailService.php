<?php

namespace App\Services;

use App\Mail\AdminOtpMailable;
use App\Mail\AdminPasswordChangedMailable;
use App\Mail\EmailOtpMailable;
use App\Models\EmailLog;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailService
{
    /**
     * Send an OTP email to the specified recipient and log the transaction.
     */
    public function sendOtpEmail(string $recipient, string $otp, int $expiresInMinutes = 5, string $purpose = 'Sign in to CashBook One'): bool
    {
        $mailable = new EmailOtpMailable($otp, $expiresInMinutes, $purpose);
        $subject = "{$otp} is your CashBook One verification code";

        return $this->sendAndLog($recipient, $subject, $mailable, [
            'purpose' => $purpose,
            'type' => 'otp',
        ]);
    }

    /**
     * Send an administrator-specific OTP verification email.
     */
    public function sendAdminOtpEmail(
        string $recipient,
        string $otp,
        int $expiresInMinutes = 5,
        string $purpose = 'admin_password_reset',
        string $adminName = 'Administrator'
    ): bool {
        $mailable = new AdminOtpMailable($otp, $expiresInMinutes, $purpose, $adminName);
        $subject = match ($purpose) {
            'admin_password_reset' => "[CashBook One] {$otp} — Admin Password Reset Code",
            'admin_password_change' => "[CashBook One] {$otp} — Admin Password Change Code",
            'admin_email_change' => "[CashBook One] {$otp} — Verify New Admin Email",
            default => "[CashBook One] {$otp} — CashBook One Admin Verification Code",
        };

        return $this->sendAndLog($recipient, $subject, $mailable, [
            'purpose' => $purpose,
            'type' => 'admin_otp',
            'admin_name' => $adminName,
        ]);
    }

    /**
     * Send notification when an administrator password is changed or reset.
     */
    public function sendPasswordChangedNotification(
        string $recipient,
        string $adminName = 'Administrator',
        string $ipAddress = 'Unknown IP',
        string $userAgent = 'Unknown Device'
    ): bool {
        $mailable = new AdminPasswordChangedMailable($adminName, $ipAddress, $userAgent);
        $subject = '[CashBook One Security] Your Administrator Password Was Changed';

        return $this->sendAndLog($recipient, $subject, $mailable, [
            'type' => 'security_alert',
            'action' => 'password_changed',
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Send a test email from the Admin Panel to verify SMTP configuration.
     */
    public function sendTestEmail(string $recipient): array
    {
        $startTime = microtime(true);
        $subject = "CashBook One — SMTP Configuration Test";

        try {
            Mail::raw("This is a test message from CashBook One Admin Panel to verify that SMTP email delivery on barakwebsoft.com is operating correctly.\n\nTimestamp: " . now()->toIso8601String(), function ($message) use ($recipient, $subject) {
                $message->to($recipient)->subject($subject);
            });

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            EmailLog::create([
                'recipient' => $recipient,
                'subject' => $subject,
                'status' => 'sent',
                'ip_address' => request()?->ip(),
                'metadata' => [
                    'duration_ms' => $durationMs,
                    'type' => 'test',
                ],
            ]);

            return [
                'success' => true,
                'message' => "Test email successfully sent to {$recipient} in {$durationMs}ms.",
            ];
        } catch (Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            EmailLog::create([
                'recipient' => $recipient,
                'subject' => $subject,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'ip_address' => request()?->ip(),
                'metadata' => [
                    'duration_ms' => $durationMs,
                    'type' => 'test',
                ],
            ]);

            Log::error("SMTP Test Failed to {$recipient}: " . $e->getMessage());

            return [
                'success' => false,
                'message' => "SMTP Delivery Error: " . $e->getMessage(),
            ];
        }
    }

    /**
     * Helper to send and log any Mailable.
     */
    protected function sendAndLog(string $recipient, string $subject, Mailable $mailable, array $metadata = []): bool
    {
        try {
            Mail::to($recipient)->send($mailable);

            EmailLog::create([
                'recipient' => $recipient,
                'subject' => $subject,
                'status' => 'sent',
                'ip_address' => request()?->ip(),
                'metadata' => $metadata,
            ]);

            return true;
        } catch (Throwable $e) {
            EmailLog::create([
                'recipient' => $recipient,
                'subject' => $subject,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'ip_address' => request()?->ip(),
                'metadata' => $metadata,
            ]);

            Log::error("Email delivery failed to {$recipient}: " . $e->getMessage());
            throw $e;
        }
    }
}
