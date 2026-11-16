<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Models\UserIdentity;
use Illuminate\Support\Facades\Hash;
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
        ?string $userAgent = null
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

        // Cooldown check: Check if a challenge was requested within cooldown period
        $activeCooldown = OtpChallenge::where('destination', $destination)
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
        ]);

        // Send email via domain SMTP
        $this->mailService->sendOtpEmail($destination, $otp, (int) round($expirationSeconds / 60), $purpose);

        AuditLog::record('auth.otp.requested', 'user', null, 'otp_challenge', $challenge->id, [
            'destination' => $destination,
            'channel' => 'email',
            'purpose' => $purpose,
        ]);

        return $challenge;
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

        return $this->requestOtp($destination, 'email', $existingChallenge->purpose, $ipAddress);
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
                'name' => $user->name,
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
