<?php

namespace Tests\Feature;

use App\Mail\EmailOtpMailable;
use App\Models\OtpChallenge;
use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailAuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_request_otp_via_email(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/email/request-otp', [
            'destination' => 'merchant@example.com',
            'channel' => 'email',
            'purpose' => 'auth',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'destination' => 'merchant@example.com',
                    'channel' => 'email',
                    'resend_cooldown_seconds' => 60,
                    'expires_in_seconds' => 300,
                ],
            ]);

        $this->assertDatabaseHas('otp_challenges', [
            'destination' => 'merchant@example.com',
            'channel' => 'email',
        ]);

        Mail::assertSent(EmailOtpMailable::class, function ($mail) {
            return $mail->hasTo('merchant@example.com');
        });
    }

    public function test_cannot_request_otp_with_invalid_email(): void
    {
        $response = $this->postJson('/api/v1/auth/email/request-otp', [
            'destination' => 'not-an-email',
            'channel' => 'email',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                ],
            ]);
    }

    public function test_otp_cooldown_is_enforced(): void
    {
        Mail::fake();

        // First request
        $this->postJson('/api/v1/auth/email/request-otp', [
            'destination' => 'cooldown@example.com',
        ])->assertStatus(200);

        // Immediate second request within 60s cooldown
        $secondResponse = $this->postJson('/api/v1/auth/email/request-otp', [
            'destination' => 'cooldown@example.com',
        ]);

        $secondResponse->assertStatus(422);
    }

    public function test_can_verify_valid_otp_and_receive_tokens(): void
    {
        $challenge = OtpChallenge::create([
            'destination' => 'valid@example.com',
            'channel' => 'email',
            'purpose' => 'auth',
            'hashed_otp' => Hash::make('123456'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/v1/auth/email/verify-otp', [
            'challenge_id' => $challenge->id,
            'otp' => '123456',
            'destination' => 'valid@example.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'Bearer',
                    'user' => [
                        'email' => 'valid@example.com',
                    ],
                    'is_new_user' => true,
                ],
            ]);

        $this->assertNotNull($response->json('data.access_token'));
        $this->assertNotNull($response->json('data.refresh_token'));

        $this->assertDatabaseHas('users', [
            'email' => 'valid@example.com',
        ]);

        $this->assertDatabaseHas('user_identities', [
            'provider' => 'email',
            'provider_id' => 'valid@example.com',
        ]);

        $this->assertTrue($challenge->fresh()->isVerified());
    }

    public function test_wrong_otp_decrements_attempts(): void
    {
        $challenge = OtpChallenge::create([
            'destination' => 'wrong@example.com',
            'channel' => 'email',
            'purpose' => 'auth',
            'hashed_otp' => Hash::make('999999'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/v1/auth/email/verify-otp', [
            'challenge_id' => $challenge->id,
            'otp' => '111111',
            'destination' => 'wrong@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'AUTH_FAILED',
                ],
            ]);

        $this->assertEquals(1, $challenge->fresh()->attempts);
    }

    public function test_otp_locks_after_max_attempts(): void
    {
        $challenge = OtpChallenge::create([
            'destination' => 'lock@example.com',
            'channel' => 'email',
            'purpose' => 'auth',
            'hashed_otp' => Hash::make('999999'),
            'attempts' => 5,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/v1/auth/email/verify-otp', [
            'challenge_id' => $challenge->id,
            'otp' => '999999',
            'destination' => 'lock@example.com',
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_reuse_verified_otp(): void
    {
        $challenge = OtpChallenge::create([
            'destination' => 'reused@example.com',
            'channel' => 'email',
            'purpose' => 'auth',
            'hashed_otp' => Hash::make('654321'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now()->subMinute(),
        ]);

        $response = $this->postJson('/api/v1/auth/email/verify-otp', [
            'challenge_id' => $challenge->id,
            'otp' => '654321',
            'destination' => 'reused@example.com',
        ]);

        $response->assertStatus(422);
    }

    public function test_can_refresh_token_with_rotation(): void
    {
        $user = User::create([
            'email' => 'refresh@example.com',
            'status' => 'active',
        ]);

        $plainRefreshToken = 'sample_refresh_token_string_for_testing_purposes_only_64_chars_min';
        $tokenHash = hash('sha256', $plainRefreshToken);

        $record = RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addDays(30),
            'revoked' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $plainRefreshToken,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'Bearer',
                ],
            ]);

        $this->assertNotNull($response->json('data.access_token'));
        $this->assertNotNull($response->json('data.refresh_token'));

        // Verify old token was revoked
        $this->assertTrue($record->fresh()->revoked);
    }

    public function test_can_logout_and_revoke_tokens(): void
    {
        $user = User::create([
            'email' => 'logout@example.com',
            'status' => 'active',
        ]);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logged out successfully.',
            ]);

        $this->assertDatabaseEmpty('personal_access_tokens');
    }
}
