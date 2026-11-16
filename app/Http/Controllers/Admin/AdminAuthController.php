<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Services\MailService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected MailService $mailService
    ) {
    }

    /**
     * Show admin login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    /**
     * Authenticate admin user.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'admin-login:' . strtolower(trim($request->input('email'))) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::guard('admin')->attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);

            $admin = Auth::guard('admin')->user();
            if (!$admin->is_active) {
                Auth::guard('admin')->logout();
                return back()->withErrors([
                    'email' => 'Your administrator account has been deactivated. Please contact the Super Administrator.',
                ])->onlyInput('email');
            }

            $admin->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $request->session()->regenerate();

            AuditLog::record('admin.login', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id, [
                'email' => $admin->email,
                'role' => $admin->role,
                'remember' => $remember,
            ]);

            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        AuditLog::record('admin.login_failed', 'system', null, 'admin_user', null, [
            'attempted_email' => $request->input('email'),
        ]);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our administrator records.',
        ])->onlyInput('email');
    }

    /**
     * Logout admin user.
     */
    public function logout(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if ($admin) {
            AuditLog::record('admin.logout', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out of the admin console.');
    }

    /*
    |--------------------------------------------------------------------------
    | Forgot Password Flow (Email OTP)
    |--------------------------------------------------------------------------
    */

    /**
     * Step 1: Show Forgot Password — Request OTP form.
     */
    public function showForgotPasswordEmailForm(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.forgot-password.email');
    }

    /**
     * Step 1 Submit: Validate email and request OTP.
     * Always shows a privacy-safe generic response to prevent account enumeration.
     */
    public function sendResetOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($request->input('email')));
        $throttleKey = 'admin-forgot-password:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Too many password reset requests. Please wait {$seconds} seconds.",
            ])->onlyInput('email');
        }

        RateLimiter::hit($throttleKey, 60);

        // Find administrator account
        $admin = AdminUser::where('email', $email)->where('is_active', true)->first();

        if ($admin) {
            try {
                $challenge = $this->otpService->requestAdminOtp(
                    destination: $admin->email,
                    purpose: 'admin_password_reset',
                    adminId: $admin->id,
                    adminName: $admin->effective_name,
                    ipAddress: $request->ip(),
                    userAgent: $request->userAgent()
                );

                // Store challenge reference in session
                session([
                    'admin_reset_challenge_id' => $challenge->id,
                    'admin_reset_email' => $admin->email,
                    'admin_reset_expires_at' => $challenge->expires_at->toIso8601String(),
                    'admin_reset_resend_after' => $challenge->resend_after->toIso8601String(),
                ]);

                AuditLog::record('admin.password_reset_requested', 'system', null, 'admin_user', (string) $admin->id, [
                    'email' => $admin->email,
                ]);
            } catch (ValidationException $e) {
                return back()->withErrors($e->errors())->onlyInput('email');
            }
        } else {
            // Emulate session storage for non-existent admin to prevent timing/flow side-channels
            session([
                'admin_reset_challenge_id' => 'dummy',
                'admin_reset_email' => $email,
                'admin_reset_expires_at' => now()->addMinutes(5)->toIso8601String(),
                'admin_reset_resend_after' => now()->addSeconds(60)->toIso8601String(),
            ]);
        }

        return redirect()->route('admin.password.verify')->with('status', 'If that email address matches an active administrator account, a 6-digit verification code has been sent.');
    }

    /**
     * Step 2: Show OTP Verification form.
     */
    public function showVerifyResetOtpForm(): View|RedirectResponse
    {
        $challengeId = session('admin_reset_challenge_id');
        $email = session('admin_reset_email');

        if (!$challengeId || !$email) {
            return redirect()->route('admin.password.request');
        }

        return view('admin.forgot-password.verify', [
            'email' => $email,
            'challengeId' => $challengeId,
            'expiresAt' => session('admin_reset_expires_at'),
            'resendAfter' => session('admin_reset_resend_after'),
        ]);
    }

    /**
     * Step 2 Submit: Verify 6-digit OTP and generate single-use reset authorization token.
     */
    public function verifyResetOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $challengeId = session('admin_reset_challenge_id');
        $email = session('admin_reset_email');

        if (!$challengeId || !$email || $challengeId === 'dummy') {
            return back()->withErrors(['otp' => 'The verification session is invalid or has expired. Please restart.']);
        }

        try {
            $result = $this->otpService->verifyAdminOtp(
                challengeId: $challengeId,
                otp: $request->input('otp'),
                destination: $email,
                expectedPurpose: 'admin_password_reset',
                ipAddress: $request->ip(),
                userAgent: $request->userAgent()
            );

            // Store single-use authorization token in session
            session([
                'admin_reset_token' => $result['reset_token'],
                'admin_reset_verified_challenge_id' => $result['challenge']->id,
            ]);

            return redirect()->route('admin.password.reset')->with('status', 'Verification successful. You may now set a new password.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Resend Reset OTP.
     */
    public function resendResetOtp(Request $request): RedirectResponse
    {
        $challengeId = session('admin_reset_challenge_id');
        $email = session('admin_reset_email');

        if (!$challengeId || !$email || $challengeId === 'dummy') {
            return redirect()->route('admin.password.request');
        }

        $admin = AdminUser::where('email', $email)->where('is_active', true)->first();
        if (!$admin) {
            return redirect()->route('admin.password.request');
        }

        try {
            $newChallenge = $this->otpService->resendOtp(
                challengeId: $challengeId,
                destination: $email,
                ipAddress: $request->ip()
            );

            session([
                'admin_reset_challenge_id' => $newChallenge->id,
                'admin_reset_expires_at' => $newChallenge->expires_at->toIso8601String(),
                'admin_reset_resend_after' => $newChallenge->resend_after->toIso8601String(),
            ]);

            return back()->with('status', 'A new 6-digit verification code has been sent to your email.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Step 3: Show Set New Password Form.
     */
    public function showResetPasswordForm(): View|RedirectResponse
    {
        $resetToken = session('admin_reset_token');
        $challengeId = session('admin_reset_verified_challenge_id');
        $email = session('admin_reset_email');

        if (!$resetToken || !$challengeId || !$email) {
            return redirect()->route('admin.password.request')->withErrors([
                'email' => 'Please verify your identity using the email verification code first.',
            ]);
        }

        return view('admin.forgot-password.reset', [
            'email' => $email,
        ]);
    }

    /**
     * Step 3 Submit: Update password securely with verified authorization.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $resetToken = session('admin_reset_token');
        $challengeId = session('admin_reset_verified_challenge_id');
        $email = session('admin_reset_email');

        if (!$resetToken || !$challengeId || !$email) {
            return redirect()->route('admin.password.request')->withErrors([
                'email' => 'Session expired. Please request a new verification code.',
            ]);
        }

        $admin = AdminUser::where('email', $email)->where('is_active', true)->first();
        if (!$admin) {
            return redirect()->route('admin.password.request');
        }

        // Prevent reusing the same password
        if (Hash::check($request->input('password'), $admin->password)) {
            return back()->withErrors([
                'password' => 'New password cannot be identical to your current password. Please choose a different password.',
            ]);
        }

        try {
            // Strictly consume the authorization token
            $this->otpService->consumeAdminChallenge(
                challengeId: $challengeId,
                resetToken: $resetToken,
                expectedPurpose: 'admin_password_reset'
            );

            // Update password
            $admin->update([
                'password' => Hash::make($request->input('password')),
                'remember_token' => Str::random(60),
            ]);

            // Clear reset session variables
            session()->forget([
                'admin_reset_challenge_id',
                'admin_reset_email',
                'admin_reset_expires_at',
                'admin_reset_resend_after',
                'admin_reset_token',
                'admin_reset_verified_challenge_id',
            ]);

            // Send security notification email
            $this->mailService->sendPasswordChangedNotification(
                recipient: $admin->email,
                adminName: $admin->effective_name,
                ipAddress: $request->ip() ?? 'Unknown IP',
                userAgent: $request->userAgent() ?? 'Unknown Device'
            );

            AuditLog::record('admin.password_reset', 'system', null, 'admin_user', (string) $admin->id, [
                'email' => $admin->email,
            ]);

            return redirect()->route('admin.login')->with('status', 'Your administrator password has been reset successfully. Please sign in with your new credentials.');
        } catch (ValidationException $e) {
            return redirect()->route('admin.password.request')->withErrors($e->errors());
        }
    }
}
