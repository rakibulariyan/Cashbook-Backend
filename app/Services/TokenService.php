<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TokenService
{
    /**
     * Create an access token and rotating refresh token pair for a user.
     */
    public function createTokenPair(User $user, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $accessTokenExpiresMinutes = (int) config('auth.access_token_expires_minutes', 60);
        $refreshTokenExpiresDays = (int) config('auth.refresh_token_expires_days', 30);

        // Sanctum personal access token
        $token = $user->createToken('android-app', ['*'], now()->addMinutes($accessTokenExpiresMinutes));
        $accessToken = $token->plainTextToken;

        // Rotating cryptographically secure refresh token
        $plainRefreshToken = Str::random(64);
        $tokenHash = hash('sha256', $plainRefreshToken);

        RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addDays($refreshTokenExpiresDays),
            'revoked' => false,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $plainRefreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $accessTokenExpiresMinutes * 60,
        ];
    }

    /**
     * Exchange a refresh token for a brand new token pair (rotation).
     *
     * @throws ValidationException
     */
    public function refreshToken(string $plainRefreshToken, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $tokenHash = hash('sha256', trim($plainRefreshToken));

        $refreshTokenRecord = RefreshToken::where('token_hash', $tokenHash)
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->first();

        if (!$refreshTokenRecord) {
            AuditLog::record('auth.token.refresh_failed', 'system', null, 'refresh_token', null, [
                'reason' => 'invalid_or_expired',
            ]);

            throw ValidationException::withMessages([
                'refresh_token' => ['The provided refresh token is invalid or has expired.'],
            ]);
        }

        // Revoke the old refresh token (Strict Token Rotation)
        $refreshTokenRecord->update([
            'revoked' => true,
            'revoked_at' => now(),
        ]);

        $user = $refreshTokenRecord->user;
        if (!$user || !$user->isActive()) {
            throw ValidationException::withMessages([
                'user' => ['The user account is inactive or suspended.'],
            ]);
        }

        // Generate new token pair
        $newPair = $this->createTokenPair($user, $ipAddress, $userAgent);

        AuditLog::record('auth.token.refreshed', 'user', $user->id, 'refresh_token', $refreshTokenRecord->id);

        return $newPair;
    }

    /**
     * Revoke all tokens for the user upon explicit logout.
     */
    public function revokeUserTokens(User $user): void
    {
        // Revoke Sanctum access tokens
        $user->tokens()->delete();

        // Revoke all refresh tokens
        $user->refreshTokens()->where('revoked', false)->update([
            'revoked' => true,
            'revoked_at' => now(),
        ]);

        AuditLog::record('auth.logout', 'user', $user->id, 'user', $user->id);
    }
}
