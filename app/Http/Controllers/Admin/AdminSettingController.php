<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    /**
     * Display current authentication, OTP, and security settings.
     */
    public function index(): View
    {
        $smtpConfig = $this->getSmtpConfig();

        $otpPolicies = [
            'expiration_seconds' => SystemSetting::get('otp_expiration_seconds', config('auth.otp_expiration_seconds', 300)),
            'cooldown_seconds' => SystemSetting::get('otp_cooldown_seconds', config('auth.otp_cooldown_seconds', 60)),
            'max_attempts' => SystemSetting::get('otp_max_attempts', config('auth.otp_max_attempts', 5)),
            'rate_limit_per_hour' => SystemSetting::get('otp_rate_limit_per_hour', config('auth.otp_rate_limit_per_hour', 5)),
        ];

        $googleConfig = [
            'client_id_configured' => !empty(config('services.google.client_id')),
            'client_id_preview' => config('services.google.client_id')
                ? substr(config('services.google.client_id'), 0, 16) . '...'
                : 'Not configured',
        ];

        return view('admin.settings.index', compact('smtpConfig', 'otpPolicies', 'googleConfig'));
    }

    /**
     * Display dedicated SMTP email settings view.
     */
    public function emailSettings(): View
    {
        $smtpConfig = $this->getSmtpConfig();

        return view('admin.settings.email', compact('smtpConfig'));
    }

    /**
     * Update OTP and security policy settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin->isSuperAdmin()) {
            abort(403, 'Only Super Admins can alter authentication policies.');
        }

        $validated = $request->validate([
            'expiration_seconds' => ['required', 'integer', 'min:60', 'max:1800'],
            'cooldown_seconds' => ['required', 'integer', 'min:15', 'max:300'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'rate_limit_per_hour' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        SystemSetting::set('otp_expiration_seconds', $validated['expiration_seconds'], 'integer', 'OTP code validity duration in seconds');
        SystemSetting::set('otp_cooldown_seconds', $validated['cooldown_seconds'], 'integer', 'Cooldown before allowing resend');
        SystemSetting::set('otp_max_attempts', $validated['max_attempts'], 'integer', 'Maximum failed attempts before challenge lock');
        SystemSetting::set('otp_rate_limit_per_hour', $validated['rate_limit_per_hour'], 'integer', 'Max challenges per hour per destination');

        AuditLog::record('admin.settings.updated', 'admin', (string) $admin->id, 'system_setting', null, $validated);

        return back()->with('status', 'Authentication and OTP policies updated successfully.');
    }

    /**
     * Update SMTP configuration settings.
     */
    public function updateEmailSettings(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin->isSuperAdmin()) {
            abort(403, 'Only Super Admins can alter email server settings.');
        }

        $validated = $request->validate([
            'from_name' => ['required', 'string', 'max:100'],
            'from_address' => ['required', 'email', 'max:100'],
        ]);

        SystemSetting::set('mail_from_name', $validated['from_name'], 'string', 'Outgoing sender display name');
        SystemSetting::set('mail_from_address', $validated['from_address'], 'string', 'Outgoing sender email address');

        AuditLog::record('admin.email_settings.updated', 'admin', (string) $admin->id, 'system_setting', null, $validated);

        return back()->with('status', 'Email sender identity updated successfully.');
    }

    /**
     * Helper to read current SMTP configuration.
     */
    protected function getSmtpConfig(): array
    {
        return [
            'mailer' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host') ?: 'smtp.hostinger.com',
            'port' => config('mail.mailers.smtp.port') ?: 465,
            'encryption' => config('mail.mailers.smtp.encryption') ?: 'ssl',
            'username' => config('mail.mailers.smtp.username') ?: 'noreply@barakwebsoft.com',
            'from_address' => SystemSetting::get('mail_from_address', config('mail.from.address') ?: 'noreply@barakwebsoft.com'),
            'from_name' => SystemSetting::get('mail_from_name', config('mail.from.name') ?: 'CashBook One'),
            'password_configured' => !empty(config('mail.mailers.smtp.password')),
        ];
    }
}
