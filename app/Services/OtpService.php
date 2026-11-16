<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(
        protected MailService $mailService,
        protected TokenService $tokenService
    ) {
    }

    /**
     * Request an OTP to be sent via email.
     *
     * @throws ValidationException
     */
    public function requestOtp(
        string $destination,
        string $channel = 'email',
        string $purpose = 'auth',
        ?string $ipAddress = null,
        ?string $userAgent = null,
        array $metadata = []
    ): OtpChallenge {
        $destination = strtolower(trim($destination));

        if ($channel !== 'email') {
            throw ValidationException::withMessages([
                'channel' => ['Only email verification is currently supported on this domain.'],
            ]);
        }

        if (!filter_var($destination, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'destination' => ['Please provide a valid email address.'],
            ]);
        }

        // Rate limiting check: Max 5 requests per destination per hour
        $hourlyCount = OtpChallenge::where('destination', $destination)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        $maxPerHour = (int) config('auth.otp_rate_limit_per_hour', 5);
        if ($hourlyCount >= $maxPerHour) {
            AuditLog::record('auth.otp.rate_limited', 'system', null, 'otp_challenge', $destination, [
                'destination' => $destination,
                'hourly_count' => $hourlyCount,
            ]);

            throw ValidationException::withMessages([
                'destination' => ['Too many verification requests. Please wait an hour before trying again.'],
            ]);
        }

        // Cooldown check: Check if a challenge was requested within cooldown period for this destination & purpose
        $activeCooldown = OtpChallenge::where('destination', $destination)
            ->where('purpose', $purpose)
            ->where('resend_after', '>', now())
            ->whereNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($activeCooldown) {
            $secondsRemaining = now()->diffInSeconds($activeCooldown->resend_after, false);
            throw ValidationException::withMessages([
                'destination' => ["Please wait {$secondsRemaining} seconds before requesting another code."],
            ]);
        }

        // Generate cryptographically secure 6-digit numeric OTP
        $otp = (string) random_int(100000, 999999);
        $cooldownSeconds = (int) config('auth.otp_cooldown_seconds', 60);
        $expirationSeconds = (int) config('auth.otp_expiration_seconds', 300);

        $challenge = OtpChallenge::create([
            'destination' => $destination,
            'channel' => 'email',
            'purpose' => $purpose,
            'hashed_otp' => Hash::make($otp),
            'attempts' => 0,
            'max_attempts' => (int) config('auth.otp_max_attempts', 5),
            'resend_after' => now()->addSeconds($cooldownSeconds),
            'expires_at' => now()->addSeconds($expirationSeconds),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'metadata' => !empty($metadata) ? $metadata : null,
        ]);

        // Send email via domain SMTP
        if (str_starts_with($purpose, 'admin_')) {
            $adminName = $metadata['admin_name'] ?? 'Administrator';
            $this->mailService->sendAdminOtpEmail($destination, $otp, (int) round($expirationSeconds / 60), $purpose, $adminName);
        } else {
            $this->mailService->sendOtpEmail($destination, $otp, (int) round($expirationSeconds / 60), $purpose);
        }

        AuditLog::record('auth.otp.requested', 'user', null, 'otp_challenge', $challenge->id, [
            'destination' => $destination,
            'channel' => 'email',
            'purpose' => $purpose,
        ]);

        return $challenge;
    }

    /**
     * Request an OTP specifically for Administrator workflows (password reset, password change, email change).
     *
     * @throws ValidationException
     */
    public function requestAdminOtp(
        string $destination,
        string $purpose,
        ?int $adminId = null,
        string $adminName = 'Administrator',
        ?string $ipAddress = null,
        ?string $userAgent = null,
        array $extraMetadata = []
    ): OtpChallenge {
        $allowedPurposes = ['admin_password_reset', 'admin_password_change', 'admin_email_change'];
        if (!in_array($purpose, $allowedPurposes, true)) {
            throw ValidationException::withMessages([
                'purpose' => ['Invalid administrator verification purpose.'],
            ]);
        }

        $metadata = array_merge([
            'admin_id' => $adminId,
            'admin_name' => $adminName,
        ], $extraMetadata);

        return $this->requestOtp(
            destination: $destination,
            channel: 'email',
            purpose: $purpose,
            ipAddress: $ipAddress,
            userAgent: $userAgent,
            metadata: $metadata
        );
    }

    /**
     * Resend an OTP for an existing challenge.
     *
     * @throws ValidationException
     */
    public function resendOtp(
        string $challengeId,
        string $destination,
        ?string $ipAddress = null
    ): OtpChallenge {
        $destination = strtolower(trim($destination));

        $existingChallenge = OtpChallenge::where('id', $challengeId)
            ->where('destination', $destination)
            ->first();

        if (!$existingChallenge) {
            throw ValidationException::withMessages([
                'challenge_id' => ['Invalid challenge reference. Please request a new verification code.'],
            ]);
        }

        if ($existingChallenge->resend_after->isFuture()) {
            $secondsRemaining = now()->diffInSeconds($existingChallenge->resend_after);
            throw ValidationException::withMessages([
                'destination' => ["Please wait {$secondsRemaining} seconds before resending."],
            ]);
        }

        return $this->requestOtp(
            destination: $destination,
            channel: 'email',
            purpose: $existingChallenge->purpose,
            ipAddress: $ipAddress,
            metadata: $existingChallenge->metadata ?? []
        );
    }

    /**
     * Verify an administrator OTP with strict purpose isolation and single-use reset authorization token generation.
     *
     * @return array{challenge: OtpChallenge, reset_token: string}
     * @throws ValidationException
     */
    public function verifyAdminOtp(
        string $challengeId,
        string $otp,
        string $destination,
        string $expectedPurpose,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $destination = strtolower(trim($destination));

        $challenge = OtpChallenge::where('id', $challengeId)
            ->where('destination', $destination)
            ->first();

        if (!$challenge) {
            throw ValidationException::withMessages([
                'challenge_id' => ['Verification challenge not found or invalid.'],
            ]);
        }

        // Strict purpose isolation
        if ($challenge->purpose !== $expectedPurpose) {
            AuditLog::record('admin.otp.wrong_purpose', 'system', null, 'otp_challenge', $challenge->id, [
                'expected' => $expectedPurpose,
                'actual' => $challenge->purpose,
            ]);

            throw ValidationException::withMessages([
                'otp' => ['This verification code cannot be used for this action.'],
            ]);
        }

        if ($challenge->isConsumed()) {
            throw ValidationException::withMessages([
                'otp' => ['This verification challenge has already been completed.'],
            ]);
        }

        if ($challenge->isVerified()) {
            throw ValidationException::withMessages([
                'otp' => ['This verification code has already been verified.'],
            ]);
        }

        if ($challenge->isExpired()) {
            throw ValidationException::withMessages([
                'otp' => ['This verification code has expired. Please request a new one.'],
            ]);
        }

        if ($challenge->isLocked()) {
            AuditLog::record('admin.otp.locked', 'system', null, 'otp_challenge', $challenge->id, [
                'destination' => $destination,
                'purpose' => $expectedPurpose,
                'attempts' => $challenge->attempts,
            ]);

            throw ValidationException::withMessages([
                'otp' => ['Too many failed attempts. This code is locked. Please request a new one.'],
            ]);
        }

        // Timing-attack resistant hash verification
        if (!Hash::check($otp, $challenge->hashed_otp)) {
            $challenge->increment('attempts');
            $remaining = $challenge->max_attempts - $challenge->attempts;

            AuditLog::record('admin.otp.failed_attempt', 'system', null, 'otp_challenge', $challenge->id, [
                'destination' => $destination,
                'purpose' => $expectedPurpose,
                'remaining' => max(0, $remaining),
            ]);

            if ($remaining <= 0) {
                throw ValidationException::withMessages([
                    'otp' => ['Too many failed attempts. This code is locked. Please request a new one.'],
                ]);
            }

            throw ValidationException::withMessages([
                'otp' => ["Invalid verification code. {$remaining} " . ($remaining === 1 ? 'attempt' : 'attempts') . " remaining."],
            ]);
        }

        // Generate cryptographically secure single-use reset authorization token
        $resetToken = Str::random(64);
        $metadata = $challenge->metadata ?? [];
        $metadata['reset_token_hash'] = hash('sha256', $resetToken);
        $metadata['reset_token_expires_at'] = now()->addMinutes(15)->toIso8601String();

        $challenge->update([
            'verified_at' => now(),
            'metadata' => $metadata,
        ]);

        AuditLog::record('admin.otp.verified', 'system', null, 'otp_challenge', $challenge->id, [
            'destination' => $destination,
            'purpose' => $expectedPurpose,
        ]);

        return [
            'challenge' => $challenge,
            'reset_token' => $resetToken,
        ];
    }

    /**
     * Consume an authorized admin challenge with the single-use token.
     *
     * @throws ValidationException
     */
    public function consumeAdminChallenge(
        string $challengeId,
        string $resetToken,
        string $expectedPurpose
    ): OtpChallenge {
        $challenge = OtpChallenge::where('id', $challengeId)->first();

        if (!$challenge) {
            throw ValidationException::withMessages([
                'challenge' => ['The authorization challenge could not be found.'],
            ]);
        }

        if ($challenge->purpose !== $expectedPurpose) {
            throw ValidationException::withMessages([
                'challenge' => ['Authorization purpose mismatch.'],
            ]);
        }

        if ($challenge->isConsumed()) {
            throw ValidationException::withMessages([
                'challenge' => ['This authorization has already been consumed.'],
            ]);
        }

        if (!$challenge->isVerified()) {
            throw ValidationException::withMessages([
                'challenge' => ['Verification challenge was not verified.'],
            ]);
        }

        $metadata = $challenge->metadata ?? [];
        $expectedHash = $metadata['reset_token_hash'] ?? null;
        $expiresAt = isset($metadata['reset_token_expires_at']) ? \Carbon\Carbon::parse($metadata['reset_token_expires_at']) : null;

        if (!$expectedHash || !hash_equals($expectedHash, hash('sha256', $resetToken))) {
            throw ValidationException::withMessages([
                'challenge' => ['Invalid or tampered authorization token.'],
            ]);
        }

        if ($expiresAt && $expiresAt->isPast()) {
            throw ValidationException::withMessages([
                'challenge' => ['The authorization window has expired. Please verify again.'],
            ]);
        }

        $challenge->markAsConsumed();

        AuditLog::record('admin.otp.consumed', 'system', null, 'otp_challenge', $challenge->id, [
            'purpose' => $expectedPurpose,
            'destination' => $challenge->destination,
        ]);

        return $challenge;
    }

    /**
     * Verify an OTP challenge and return authenticated user session.
     *
     * @throws ValidationException
     */
    public function verifyOtp(
        string $challengeId,
        string $otp,
        string $destination,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $destination = strtolower(trim($destination));

        $challenge = OtpChallenge::where('id', $challengeId)
            ->where('destination', $destination)
            ->first();

        if (!$challenge) {
            throw ValidationException::withMessages([
                'challenge_id' => ['Verification challenge not found or invalid.'],
            ]);
        }

        if ($challenge->isVerified()) {
            throw ValidationException::withMessages([
                'otp' => ['This verification code has already been used. Please request a new one.'],
            ]);
        }

        if ($challenge->isExpired()) {
            throw ValidationException::withMessages([
                'otp' => ['This verification code has expired. Please request a new one.'],
            ]);
        }

        if ($challenge->isLocked()) {
            AuditLog::record('auth.otp.locked', 'user', null, 'otp_challenge', $challenge->id, [
                'destination' => $destination,
                'attempts' => $challenge->attempts,
            ]);

            throw ValidationException::withMessages([
                'otp' => ['Too many failed attempts. This code is locked. Please request a new one.'],
            ]);
        }

        // Timing-attack resistant hash verification
        if (!Hash::check($otp, $challenge->hashed_otp)) {
            $challenge->increment('attempts');
            $remaining = $challenge->max_attempts - $challenge->attempts;

            AuditLog::record('auth.otp.failed_attempt', 'user', null, 'otp_challenge', $challenge->id, [
                'destination' => $destination,
                'remaining' => max(0, $remaining),
            ]);

            if ($remaining <= 0) {
                throw ValidationException::withMessages([
                    'otp' => ['Too many failed attempts. This code is locked. Please request a new one.'],
                ]);
            }

            throw ValidationException::withMessages([
                'otp' => ["Invalid verification code. {$remaining} " . ($remaining === 1 ? 'attempt' : 'attempts') . " remaining."],
            ]);
        }

        // Mark challenge as successfully verified (single-use)
        $challenge->update(['verified_at' => now()]);

        // Find or create user
        $isNewUser = false;
        $user = User::where('email', $destination)->first();

        if (!$user) {
            $user = User::create([
                'email' => $destination,
                'name' => null,
                'status' => 'active',
                'email_verified_at' => now(),
                'last_login_at' => now(),
                'last_login_ip' => $ipAddress,
            ]);
            $isNewUser = true;
        } else {
            $user->update([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'last_login_at' => now(),
                'last_login_ip' => $ipAddress,
            ]);
        }

        // Update or create email identity
        UserIdentity::updateOrCreate(
            [
                'provider' => 'email',
                'provider_id' => $destination,
            ],
            [
                'user_id' => $user->id,
                'email' => $destination,
                'last_used_at' => now(),
            ]
        );

        // Issue token pair
        $tokenData = $this->tokenService->createTokenPair($user, $ipAddress, $userAgent);

        AuditLog::record('auth.otp.verified', 'user', $user->id, 'user', $user->id, [
            'destination' => $destination,
            'is_new_user' => $isNewUser,
        ]);

        $activeBusiness = $user->activeBusiness();

        return [
            'access_token' => $tokenData['access_token'],
            'refresh_token' => $tokenData['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => $tokenData['expires_in'],
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'mobile' => $user->phone,
                'phone' => $user->phone,
                'name' => $user->name,
                'email_verified' => !empty($user->email_verified_at),
                'phone_verified' => !empty($user->phone_verified_at),
            ],
            'active_business' => $activeBusiness ? [
                'id' => $activeBusiness->id,
                'name' => $activeBusiness->name,
                'category' => $activeBusiness->category,
                'gstin' => $activeBusiness->gstin,
                'address' => $activeBusiness->address,
                'city' => $activeBusiness->city,
                'state' => $activeBusiness->state,
                'pincode' => $activeBusiness->pincode,
            ] : null,
            'is_new_user' => $isNewUser,
        ];
    }
}
