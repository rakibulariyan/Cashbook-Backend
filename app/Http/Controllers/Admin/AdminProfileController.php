<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Services\AdminProfileService;
use App\Services\MailService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminProfileController extends Controller
{
    public function __construct(
        protected AdminProfileService $profileService,
        protected OtpService $otpService,
        protected MailService $mailService
    ) {
    }

    /**
     * Display the Administrator Profile Management screen.
     */
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        $recentEvents = $this->profileService->getRecentSecurityEvents($admin, 5);

        return view('admin.profile.index', [
            'admin' => $admin,
            'recentEvents' => $recentEvents,
            'pendingNewEmail' => session('admin_email_change_new_email'),
            'emailChallengeId' => session('admin_email_change_challenge_id'),
        ]);
    }

    /**
     * Update permitted personal information.
     * Administrators cannot modify their own role or permissions.
     */
    public function update(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'display_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'job_title' => ['nullable', 'string', 'max:128'],
            'department' => ['nullable', 'string', 'max:128'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        // Explicitly guard against tampering with role or is_active
        unset($validated['role'], $validated['is_active'], $validated['email'], $validated['password']);

        $admin->update($validated);

        AuditLog::record('admin.profile_updated', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id, [
            'name' => $admin->name,
            'display_name' => $admin->display_name,
        ]);

        return redirect()->route('admin.profile.index')->with('status', 'Your profile information has been successfully updated.');
    }

    /**
     * Upload and crop/save profile avatar photo.
     */
    public function uploadAvatar(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $admin = Auth::guard('admin')->user();

        try {
            $avatarUrl = $this->profileService->updateAvatar($admin, $request->file('avatar'));

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Profile photo updated successfully.',
                    'avatar_url' => $avatarUrl,
                ]);
            }

            return redirect()->route('admin.profile.index')->with('status', 'Profile photo uploaded successfully.');
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Remove the administrator's profile photo.
     */
    public function removeAvatar(Request $request): JsonResponse|RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        $this->profileService->deleteAvatar($admin);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profile photo removed. Fallback initials avatar will be used.',
                'initials' => $admin->initials,
            ]);
        }

        return redirect()->route('admin.profile.index')->with('status', 'Profile photo removed successfully.');
    }

    /**
     * Step 1 of Email Change: Request verification code to new email.
     */
    public function requestEmailChangeOtp(Request $request): JsonResponse|RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        $request->validate([
            'new_email' => [
                'required',
                'email',
                'different:email',
                Rule::unique('admin_users', 'email')->ignore($admin->id),
            ],
            'password' => ['required', 'string'],
        ], [
            'new_email.different' => 'The new email must be different from your current email address.',
            'new_email.unique' => 'This email address is already in use by another administrator account.',
        ]);

        // Security requirement: confirm current password before initiating email change
        if (!\Illuminate\Support\Facades\Hash::check($request->input('password'), $admin->password)) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Incorrect password.'], 422);
            }
            return back()->withErrors(['password' => 'Incorrect password confirmation.'])->withInput();
        }

        $newEmail = strtolower(trim($request->input('new_email')));

        try {
            $challenge = $this->otpService->requestAdminOtp(
                destination: $newEmail,
                purpose: 'admin_email_change',
                adminId: $admin->id,
                adminName: $admin->effective_name,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
                extraMetadata: ['new_email' => $newEmail]
            );

            session([
                'admin_email_change_challenge_id' => $challenge->id,
                'admin_email_change_new_email' => $newEmail,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Verification code sent to {$newEmail}. Please enter the 6-digit code to complete email change.",
                    'challenge_id' => $challenge->id,
                ]);
            }

            return redirect()->route('admin.profile.index')
                ->with('status', "Verification code sent to {$newEmail}. Please enter the 6-digit code below to confirm.");
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'errors' => $e->errors()], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
    }

    /**
     * Step 2 of Email Change: Verify OTP sent to new email and update email.
     */
    public function verifyEmailChangeOtp(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        $challengeId = session('admin_email_change_challenge_id') ?: $request->input('challenge_id');
        $newEmail = session('admin_email_change_new_email') ?: $request->input('new_email');

        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        if (!$challengeId || !$newEmail) {
            return back()->withErrors(['otp' => 'Email verification session expired. Please request a new code.']);
        }

        try {
            $result = $this->otpService->verifyAdminOtp(
                challengeId: $challengeId,
                otp: $request->input('otp'),
                destination: $newEmail,
                expectedPurpose: 'admin_email_change',
                ipAddress: $request->ip(),
                userAgent: $request->userAgent()
            );

            // Consume challenge
            $this->otpService->consumeAdminChallenge(
                challengeId: $result['challenge']->id,
                resetToken: $result['reset_token'],
                expectedPurpose: 'admin_email_change'
            );

            $oldEmail = $admin->email;
            $admin->update([
                'email' => $newEmail,
                'pending_email' => null,
            ]);

            session()->forget([
                'admin_email_change_challenge_id',
                'admin_email_change_new_email',
            ]);

            AuditLog::record('admin.email_changed', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id, [
                'old_email' => $oldEmail,
                'new_email' => $newEmail,
            ]);

            return redirect()->route('admin.profile.index')->with('status', "Your administrator email address has been updated to {$newEmail}.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }
}
