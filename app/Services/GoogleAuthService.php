<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserIdentity;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class GoogleAuthService
{
    public function __construct(
        protected TokenService $tokenService
    ) {
    }

    /**
     * Verify Google ID token and return authenticated user session.
     *
     * @throws ValidationException
     */
    public function authenticateGoogle(string $idToken, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $payload = $this->verifyToken($idToken);

        $googleId = $payload['sub'] ?? null;
        $email = isset($payload['email']) ? strtolower(trim($payload['email'])) : null;
        $name = $payload['name'] ?? null;
        $avatar = $payload['picture'] ?? null;

        if (!$googleId || !$email) {
            throw ValidationException::withMessages([
                'id_token' => ['Google identity is missing required subject or email claims.'],
            ]);
        }

        // Check if identity already exists
        $identity = UserIdentity::where('provider', 'google')
            ->where('provider_id', $googleId)
            ->first();

        $isNewUser = false;
        if ($identity) {
            $user = $identity->user;
            $identity->update([
                'email' => $email,
                'metadata' => array_merge($identity->metadata ?? [], ['avatar' => $avatar]),
                'last_used_at' => now(),
            ]);

            $user->update([
                'name' => $user->name ?: $name,
                'avatar_url' => $user->avatar_url ?: $avatar,
                'last_login_at' => now(),
                'last_login_ip' => $ipAddress,
            ]);
        } else {
            // Find existing user by email or create new
            $user = User::where('email', $email)->first();

            if (!$user) {
                $user = User::create([
                    'email' => $email,
                    'name' => $name,
                    'avatar_url' => $avatar,
                    'status' => 'active',
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                    'last_login_ip' => $ipAddress,
                ]);
                $isNewUser = true;
            } else {
                $user->update([
                    'name' => $user->name ?: $name,
                    'avatar_url' => $user->avatar_url ?: $avatar,
                    'email_verified_at' => $user->email_verified_at ?: now(),
                    'last_login_at' => now(),
                    'last_login_ip' => $ipAddress,
                ]);
            }

            UserIdentity::create([
                'user_id' => $user->id,
                'provider' => 'google',
                'provider_id' => $googleId,
                'email' => $email,
                'metadata' => ['avatar' => $avatar],
                'last_used_at' => now(),
            ]);
        }

        $tokenData = $this->tokenService->createTokenPair($user, $ipAddress, $userAgent);

        AuditLog::record('auth.google.login', 'user', $user->id, 'user', $user->id, [
            'email' => $email,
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

    /**
     * Validate Google ID Token via public JWKS or TokenInfo.
     */
    protected function verifyToken(string $idToken): array
    {
        // 1. Try local cryptographic verification via cached Google JWKS public keys
        try {
            $jwks = Cache::remember('google_oauth2_jwks', 86400, function () {
                $response = Http::get('https://www.googleapis.com/oauth2/v3/certs');
                if ($response->successful()) {
                    return $response->json();
                }
                return null;
            });

            if ($jwks && isset($jwks['keys'])) {
                $keys = JWK::parseKeySet($jwks);
                $decoded = JWT::decode($idToken, $keys);
                $payload = (array) $decoded;

                $this->validateClaims($payload);
                return $payload;
            }
        } catch (Throwable $e) {
            Log::info("JWKS verification note: " . $e->getMessage() . " - falling back to tokeninfo endpoint");
        }

        // 2. Direct verification via Google tokeninfo endpoint
        try {
            $response = Http::timeout(8)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

            if ($response->successful()) {
                $payload = $response->json();
                $this->validateClaims($payload);
                return $payload;
            }
        } catch (Throwable $e) {
            Log::error("Google tokeninfo error: " . $e->getMessage());
        }

        throw ValidationException::withMessages([
            'id_token' => ['Invalid Google ID token or verification failed.'],
        ]);
    }

    /**
     * Validate claims like audience, issuer, expiration.
     */
    protected function validateClaims(array $payload): void
    {
        $iss = $payload['iss'] ?? '';
        if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw ValidationException::withMessages([
                'id_token' => ['Invalid token issuer.'],
            ]);
        }

        $expectedClientId = config('services.google.client_id');
        if ($expectedClientId && isset($payload['aud']) && $payload['aud'] !== $expectedClientId) {
            throw ValidationException::withMessages([
                'id_token' => ['Token audience does not match configured Google Client ID.'],
            ]);
        }
    }
}
