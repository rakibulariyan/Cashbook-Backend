<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\GoogleAuthService;
use App\Services\OtpService;
use App\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthApiController extends BaseApiController
{
    public function __construct(
        protected OtpService $otpService,
        protected GoogleAuthService $googleAuthService,
        protected TokenService $tokenService
    ) {
    }

    /**
     * Request an OTP code sent via domain email.
     * POST /api/v1/auth/email/request-otp
     * POST /api/v1/auth/otp/send (backward-compatible alias)
     */
    public function requestOtp(Request $request): JsonResponse
    {
        // Support destination, email, or mobile fields
        $destination = $request->input('destination') ?? $request->input('email') ?? $request->input('mobile');
        $channel = $request->input('channel', 'email');
        $purpose = $request->input('purpose', 'auth');

        if (!$destination) {
            return $this->respondError(
                'Please provide an email address.',
                'VALIDATION_ERROR',
                ['destination' => ['The destination email field is required.']],
                422
            );
        }

        try {
            $challenge = $this->otpService->requestOtp(
                $destination,
                $channel,
                $purpose,
                $request->ip(),
                $request->userAgent()
            );

            return $this->respondSuccess([
                'challenge_id' => $challenge->id,
                'destination' => $challenge->destination,
                'channel' => $challenge->channel,
                'resend_cooldown_seconds' => (int) config('auth.otp_cooldown_seconds', 60),
                'expires_in_seconds' => (int) config('auth.otp_expiration_seconds', 300),
                'message' => 'Verification code sent successfully to your email.',
            ], 'Verification code sent to your email.');
        } catch (ValidationException $e) {
            return $this->respondError(
                $e->getMessage(),
                'VALIDATION_ERROR',
                $e->errors(),
                422
            );
        } catch (Throwable $e) {
            return $this->respondError(
                'Unable to send verification code. Please try again shortly.',
                'SERVER_ERROR',
                null,
                500
            );
        }
    }

    /**
     * Verify an OTP challenge.
     * POST /api/v1/auth/email/verify-otp
     * POST /api/v1/auth/otp/verify (backward-compatible alias)
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $challengeId = $request->input('challenge_id');
        $otp = $request->input('otp');
        $destination = $request->input('destination') ?? $request->input('email') ?? $request->input('mobile');

        if (!$challengeId || !$otp || !$destination) {
            return $this->respondError(
                'Missing verification parameters.',
                'VALIDATION_ERROR',
                [
                    'challenge_id' => $challengeId ? [] : ['Challenge ID is required.'],
                    'otp' => $otp ? [] : ['Verification code is required.'],
                    'destination' => $destination ? [] : ['Email destination is required.'],
                ],
                422
            );
        }

        try {
            $authData = $this->otpService->verifyOtp(
                $challengeId,
                $otp,
                $destination,
                $request->ip(),
                $request->userAgent()
            );

            return $this->respondSuccess($authData, 'Verification successful.');
        } catch (ValidationException $e) {
            return $this->respondError(
                $e->getMessage(),
                'AUTH_FAILED',
                $e->errors(),
                422
            );
        } catch (Throwable $e) {
            return $this->respondError(
                'Verification failed due to a server error. Please try again.',
                'SERVER_ERROR',
                null,
                500
            );
        }
    }

    /**
     * Resend an OTP.
     * POST /api/v1/auth/email/resend-otp
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $challengeId = $request->input('challenge_id');
        $destination = $request->input('destination') ?? $request->input('email');

        if (!$challengeId || !$destination) {
            return $this->respondError(
                'Challenge ID and destination are required.',
                'VALIDATION_ERROR',
                null,
                422
            );
        }

        try {
            $challenge = $this->otpService->resendOtp(
                $challengeId,
                $destination,
                $request->ip()
            );

            return $this->respondSuccess([
                'challenge_id' => $challenge->id,
                'destination' => $challenge->destination,
                'channel' => $challenge->channel,
                'resend_cooldown_seconds' => (int) config('auth.otp_cooldown_seconds', 60),
                'expires_in_seconds' => (int) config('auth.otp_expiration_seconds', 300),
                'message' => 'New verification code sent.',
            ], 'New verification code sent.');
        } catch (ValidationException $e) {
            return $this->respondError(
                $e->getMessage(),
                'RATE_LIMITED',
                $e->errors(),
                429
            );
        }
    }

    /**
     * Google Sign-In verification.
     * POST /api/v1/auth/google
     */
    public function google(Request $request): JsonResponse
    {
        $idToken = $request->input('id_token');

        if (!$idToken) {
            return $this->respondError(
                'Google ID token is required.',
                'VALIDATION_ERROR',
                ['id_token' => ['The id_token field is required.']],
                422
            );
        }

        try {
            $authData = $this->googleAuthService->authenticateGoogle(
                $idToken,
                $request->ip(),
                $request->userAgent()
            );

            return $this->respondSuccess($authData, 'Google authentication successful.');
        } catch (ValidationException $e) {
            return $this->respondError(
                $e->getMessage(),
                'GOOGLE_AUTH_FAILED',
                $e->errors(),
                422
            );
        } catch (Throwable $e) {
            return $this->respondError(
                'Google authentication failed: ' . $e->getMessage(),
                'SERVER_ERROR',
                null,
                500
            );
        }
    }

    /**
     * Refresh access token using rotating refresh token.
     * POST /api/v1/auth/refresh
     */
    public function refresh(Request $request): JsonResponse
    {
        $refreshToken = $request->input('refresh_token');

        if (!$refreshToken) {
            return $this->respondError(
                'Refresh token is required.',
                'VALIDATION_ERROR',
                ['refresh_token' => ['The refresh_token field is required.']],
                422
            );
        }

        try {
            $tokenData = $this->tokenService->refreshToken(
                $refreshToken,
                $request->ip(),
                $request->userAgent()
            );

            return $this->respondSuccess($tokenData, 'Token refreshed successfully.');
        } catch (ValidationException $e) {
            return $this->respondError(
                $e->getMessage(),
                'INVALID_TOKEN',
                $e->errors(),
                401
            );
        }
    }

    /**
     * Logout and invalidate user tokens.
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $this->tokenService->revokeUserTokens($user);
        }

        return $this->respondSuccess(null, 'Logged out successfully.');
    }
}
