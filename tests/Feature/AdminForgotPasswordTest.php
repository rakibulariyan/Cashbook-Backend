<?php

namespace Tests\Feature;

use App\Mail\AdminOtpMailable;
use App\Mail\AdminPasswordChangedMailable;
use App\Models\AdminUser;
use App\Models\OtpChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_loads(): void
    {
        $response = $this->get('/admin/forgot-password');
        $response->assertStatus(200);
        $response->assertSee('Recover administrator access');
    }

    public function test_submitting_email_sends_otp_and_redirects_to_verify(): void
    {
        Mail::fake();

        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->post('/admin/forgot-password', [
            'email' => 'admin@barakwebsoft.com',
        ]);

        $response->assertRedirect('/admin/forgot-password/verify');
        $this->assertEquals('admin@barakwebsoft.com', session('admin_reset_email'));
        $this->assertNotNull(session('admin_reset_challenge_id'));

        Mail::assertSent(AdminOtpMailable::class, function ($mail) use ($admin) {
            return $mail->hasTo($admin->email) && $mail->purpose === 'admin_password_reset';
        });

        $this->assertDatabaseHas('otp_challenges', [
            'destination' => 'admin@barakwebsoft.com',
            'purpose' => 'admin_password_reset',
        ]);
    }

    public function test_unknown_email_returns_generic_response_without_revealing_account_status(): void
    {
        Mail::fake();

        $response = $this->post('/admin/forgot-password', [
            'email' => 'doesnotexist@barakwebsoft.com',
        ]);

        $response->assertRedirect('/admin/forgot-password/verify');
        $response->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_verify_otp_fails_with_wrong_code_and_decrements_attempts(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_password_reset',
            'hashed_otp' => Hash::make('123456'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession([
            'admin_reset_challenge_id' => $challenge->id,
            'admin_reset_email' => $admin->email,
        ])->post('/admin/forgot-password/verify', [
            'otp' => '999999',
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertEquals(1, $challenge->fresh()->attempts);
    }

    public function test_verify_otp_succeeds_with_correct_code_and_generates_reset_token(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_password_reset',
            'hashed_otp' => Hash::make('654321'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession([
            'admin_reset_challenge_id' => $challenge->id,
            'admin_reset_email' => $admin->email,
        ])->post('/admin/forgot-password/verify', [
            'otp' => '654321',
        ]);

        $response->assertRedirect('/admin/forgot-password/reset');
        $this->assertNotNull(session('admin_reset_token'));
        $this->assertNotNull($challenge->fresh()->verified_at);
    }

    public function test_expired_otp_cannot_be_verified(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_password_reset',
            'hashed_otp' => Hash::make('654321'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->subMinutes(10),
            'expires_at' => now()->subMinute(), // Expired
        ]);

        $response = $this->withSession([
            'admin_reset_challenge_id' => $challenge->id,
            'admin_reset_email' => $admin->email,
        ])->post('/admin/forgot-password/verify', [
            'otp' => '654321',
        ]);

        $response->assertSessionHasErrors('otp');
    }

    public function test_wrong_purpose_otp_is_rejected_enforcing_purpose_isolation(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Created with wrong purpose 'auth' or 'admin_email_change'
        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_email_change',
            'hashed_otp' => Hash::make('654321'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession([
            'admin_reset_challenge_id' => $challenge->id,
            'admin_reset_email' => $admin->email,
        ])->post('/admin/forgot-password/verify', [
            'otp' => '654321',
        ]);

        $response->assertSessionHasErrors('otp');
    }

    public function test_reset_password_rejects_reusing_old_password(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->withSession([
            'admin_reset_email' => $admin->email,
            'admin_reset_token' => 'dummy_token',
            'admin_reset_verified_challenge_id' => 'dummy_id',
        ])->post('/admin/forgot-password/reset', [
            'password' => 'OldPassword123!',
            'password_confirmation' => 'OldPassword123!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_reset_password_succeeds_end_to_end_and_consumes_challenge(): void
    {
        Mail::fake();

        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $resetToken = \Illuminate\Support\Str::random(64);

        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_password_reset',
            'hashed_otp' => Hash::make('654321'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
            'metadata' => [
                'reset_token_hash' => hash('sha256', $resetToken),
                'reset_token_expires_at' => now()->addMinutes(15)->toIso8601String(),
            ],
        ]);

        $response = $this->withSession([
            'admin_reset_email' => $admin->email,
            'admin_reset_token' => $resetToken,
            'admin_reset_verified_challenge_id' => $challenge->id,
        ])->post('/admin/forgot-password/reset', [
            'password' => 'NewStrongPassword123@#',
            'password_confirmation' => 'NewStrongPassword123@#',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHas('status');

        // Verify password was updated
        $this->assertTrue(Hash::check('NewStrongPassword123@#', $admin->fresh()->password));

        // Verify challenge was marked as consumed
        $this->assertNotNull($challenge->fresh()->consumed_at);

        // Verify alert email was dispatched
        Mail::assertSent(AdminPasswordChangedMailable::class, function ($mail) use ($admin) {
            return $mail->hasTo($admin->email);
        });
    }

    public function test_cannot_replay_consumed_reset_challenge(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin User',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $resetToken = \Illuminate\Support\Str::random(64);

        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_password_reset',
            'hashed_otp' => Hash::make('654321'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
            'consumed_at' => now(), // Already consumed
            'metadata' => [
                'reset_token_hash' => hash('sha256', $resetToken),
                'reset_token_expires_at' => now()->addMinutes(15)->toIso8601String(),
            ],
        ]);

        $response = $this->withSession([
            'admin_reset_email' => $admin->email,
            'admin_reset_token' => $resetToken,
            'admin_reset_verified_challenge_id' => $challenge->id,
        ])->post('/admin/forgot-password/reset', [
            'password' => 'AnotherPassword999!',
            'password_confirmation' => 'AnotherPassword999!',
        ]);

        $response->assertRedirect('/admin/forgot-password');
    }
}
