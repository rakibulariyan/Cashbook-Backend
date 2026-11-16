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

class AdminChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_admin_cannot_access_change_password(): void
    {
        $response = $this->get('/admin/profile/change-password');
        $response->assertRedirect('/admin/login');
    }

    public function test_change_password_page_loads_for_authenticated_admin(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin Ariyan',
            'email' => 'ariyan@barakwebsoft.com',
            'password' => Hash::make('CurrentPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->get('/admin/profile/change-password');
        $response->assertStatus(200);
        $response->assertSee('Two-Factor Protected Password Change');
        $response->assertSee($admin->email);
    }

    public function test_request_otp_fails_with_invalid_current_password(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin Ariyan',
            'email' => 'ariyan@barakwebsoft.com',
            'password' => Hash::make('CurrentPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post('/admin/profile/change-password/send-otp', [
                'current_password' => 'WrongCurrentPassword!',
            ]);

        $response->assertSessionHasErrors('current_password');
    }

    public function test_request_otp_succeeds_with_valid_current_password_and_dispatches_mail(): void
    {
        Mail::fake();

        $admin = AdminUser::create([
            'name' => 'Admin Ariyan',
            'email' => 'ariyan@barakwebsoft.com',
            'password' => Hash::make('CurrentPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post('/admin/profile/change-password/send-otp', [
                'current_password' => 'CurrentPass123!',
            ]);

        $response->assertSessionHas('status');

        Mail::assertSent(AdminOtpMailable::class, function ($mail) use ($admin) {
            return $mail->hasTo($admin->email) && $mail->purpose === 'admin_password_change';
        });

        $this->assertDatabaseHas('otp_challenges', [
            'destination' => 'ariyan@barakwebsoft.com',
            'purpose' => 'admin_password_change',
        ]);
    }

    public function test_change_password_fails_if_new_password_is_same_as_current(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin Ariyan',
            'email' => 'ariyan@barakwebsoft.com',
            'password' => Hash::make('CurrentPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->post('/admin/profile/change-password', [
                'current_password' => 'CurrentPass123!',
                'otp' => '123456',
                'password' => 'CurrentPass123!',
                'password_confirmation' => 'CurrentPass123!',
            ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_change_password_succeeds_with_valid_otp_and_strong_password(): void
    {
        Mail::fake();

        $admin = AdminUser::create([
            'name' => 'Admin Ariyan',
            'email' => 'ariyan@barakwebsoft.com',
            'password' => Hash::make('CurrentPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $challenge = OtpChallenge::create([
            'destination' => $admin->email,
            'channel' => 'email',
            'purpose' => 'admin_password_change',
            'hashed_otp' => Hash::make('456789'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->withSession(['admin_change_pw_challenge_id' => $challenge->id])
            ->post('/admin/profile/change-password', [
                'current_password' => 'CurrentPass123!',
                'otp' => '456789',
                'password' => 'BrandNewStrongPass999#@',
                'password_confirmation' => 'BrandNewStrongPass999#@',
            ]);

        $response->assertRedirect('/admin/profile/change-password');
        $response->assertSessionHas('status');

        // Verify password updated
        $this->assertTrue(Hash::check('BrandNewStrongPass999#@', $admin->fresh()->password));

        // Verify challenge consumed
        $this->assertNotNull($challenge->fresh()->consumed_at);

        // Verify security alert email sent
        Mail::assertSent(AdminPasswordChangedMailable::class, function ($mail) use ($admin) {
            return $mail->hasTo($admin->email);
        });
    }
}
