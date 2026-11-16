<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AdminProfileService;
use App\Services\MailService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPasswordController extends Controller
{
    public function __construct(
        protected OtpService $otpService,
        protected MailService $mailService,
        protected AdminProfileService $profileService
    ) {
    }

    /**
     * Show Change Password form for authenticated administrator.
     */
    public function showChangePasswordForm(): View
    {
        $admin = Auth::guard('admin')->user();
        $challengeId = session('admin_change_pw_challenge_id');

        return view('admin.profile.change-password', [
            'admin' => $admin,
            'challengeId' => $challengeId,
            'resendAfter' => session('admin_change_pw_resend_after'),
        ]);
    }

    /**
     * Send OTP for authenticated password change after verifying current password.
     */
    public function requestChangePasswordOtp(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $admin = Auth::guard('admin')->user();

        // 1. Verify current password before sending verification code
        if (!Hash::check($request->input('current_password'), $admin->password)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'The provided current password is incorrect.',
                ], 422);
            }
            return back()->withErrors(['current_password' => 'The provided current password is incorrect.'])->withInput();
        }

        try {
            $challenge = $this->otpService->requestAdminOtp(
                destination: $admin->email,
                purpose: 'admin_password_change',
                adminId: $admin->id,
                adminName: $admin->effective_name,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent()
            );

            session([
                'admin_change_pw_challenge_id' => $challenge->id,
                'admin_change_pw_resend_after' => $challenge->resend_after->toIso8601String(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'A 6-digit verification code has been dispatched to ' . $admin->email . '.',
                    'challenge_id' => $challenge->id,
                    'resend_after_seconds' => 60,
                ]);
            }

            return back()->with('status', 'A 6-digit verification code has been dispatched to ' . $admin->email . '.');
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Submit password change with current password, verified OTP, and new password.
     */
    public function changePassword(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ]);

        // 1. Verify current password
        if (!Hash::check($request->input('current_password'), $admin->password)) {
            return back()->withErrors([
                'current_password' => 'The provided current password is incorrect.',
            ])->withInput();
        }

        // 2. Prevent reuse of current password
        if (Hash::check($request->input('password'), $admin->password)) {
            return back()->withErrors([
                'password' => 'Your new password cannot be the same as your current password.',
            ])->withInput();
        }

        // 3. Verify OTP challenge
        $challengeId = session('admin_change_pw_challenge_id') ?: $request->input('challenge_id');

        if (!$challengeId) {
            return back()->withErrors([
                'otp' => 'Please request an email verification code first.',
            ])->withInput();
        }

        try {
            $result = $this->otpService->verifyAdminOtp(
                challengeId: $challengeId,
                otp: $request->input('otp'),
                destination: $admin->email,
                expectedPurpose: 'admin_password_change',
                ipAddress: $request->ip(),
                userAgent: $request->userAgent()
            );

            // Consume challenge immediately
            $this->otpService->consumeAdminChallenge(
                challengeId: $result['challenge']->id,
                resetToken: $result['reset_token'],
                expectedPurpose: 'admin_password_change'
            );

            // Update password
            $admin->update([
                'password' => Hash::make($request->input('password')),
                'remember_token' => Str::random(60),
            ]);

            // Clear change password session
            session()->forget([
                'admin_change_pw_challenge_id',
                'admin_change_pw_resend_after',
            ]);

            // Invalidate other active sessions while preserving current session
            $this->profileService->revokeOtherSessions($admin, session()->getId());

            // Send security notification email
            $this->mailService->sendPasswordChangedNotification(
                recipient: $admin->email,
                adminName: $admin->effective_name,
                ipAddress: $request->ip() ?? 'Unknown IP',
                userAgent: $request->userAgent() ?? 'Unknown Device'
            );

            AuditLog::record('admin.password_change', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id, [
                'email' => $admin->email,
            ]);

            return redirect()->route('admin.profile.change-password')->with('status', 'Your password has been updated successfully. All other active sessions have been invalidated.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }
}
