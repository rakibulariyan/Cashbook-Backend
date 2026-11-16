<?php

namespace Tests\Feature;

use App\Mail\AdminOtpMailable;
use App\Models\AdminUser;
use App\Models\OtpChallenge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_profile(): void
    {
        $response = $this->get('/admin/profile');
        $response->assertRedirect('/admin/login');
    }

    public function test_profile_page_displays_current_admin_info(): void
    {
        $admin = AdminUser::create([
            'name' => 'Ariyan Admin',
            'display_name' => 'Ariyan',
            'email' => 'ariyan@barakwebsoft.com',
            'phone' => '+91 99999 88888',
            'job_title' => 'Chief Technology Officer',
            'department' => 'Engineering',
            'bio' => 'Lead developer and systems administrator.',
            'password' => Hash::make('Secret123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->get('/admin/profile');
        $response->assertStatus(200);
        $response->assertSee('Ariyan');
        $response->assertSee('Chief Technology Officer');
        $response->assertSee('+91 99999 88888');
    }

    public function test_admin_can_update_permitted_profile_info(): void
    {
        $admin = AdminUser::create([
            'name' => 'Old Name',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post('/admin/profile', [
            'name' => 'New Full Name',
            'display_name' => 'New Nickname',
            'phone' => '+91 12345 67890',
            'job_title' => 'Security Architect',
            'department' => 'SecOps',
            'bio' => 'Managing security infrastructure.',
        ]);

        $response->assertRedirect('/admin/profile');
        $admin->refresh();

        $this->assertEquals('New Full Name', $admin->name);
        $this->assertEquals('New Nickname', $admin->display_name);
        $this->assertEquals('+91 12345 67890', $admin->phone);
        $this->assertEquals('Security Architect', $admin->job_title);
        $this->assertEquals('SecOps', $admin->department);
    }

    public function test_admin_cannot_alter_their_own_role(): void
    {
        $admin = AdminUser::create([
            'name' => 'Support Staff Member',
            'email' => 'support@barakwebsoft.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'support_staff',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post('/admin/profile', [
            'name' => 'Support Staff Member',
            'role' => 'super_admin', // Malicious attempt to elevate privileges
        ]);

        $response->assertRedirect('/admin/profile');
        $this->assertEquals('support_staff', $admin->fresh()->role);
    }

    public function test_admin_can_upload_valid_avatar_photo(): void
    {
        Storage::fake('public');

        $admin = AdminUser::create([
            'name' => 'Photo Admin',
            'email' => 'photo@barakwebsoft.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        $response = $this->actingAs($admin, 'admin')->post('/admin/profile/avatar', [
            'avatar' => $file,
        ]);

        $response->assertRedirect('/admin/profile');
        $admin->refresh();

        $this->assertNotNull($admin->avatar_path);
        Storage::disk('public')->assertExists($admin->avatar_path);
    }

    public function test_admin_can_remove_avatar_photo(): void
    {
        Storage::fake('public');

        $admin = AdminUser::create([
            'name' => 'Photo Admin',
            'email' => 'photo@barakwebsoft.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'admin',
            'is_active' => true,
            'avatar_path' => 'admin_avatars/test.jpg',
        ]);

        Storage::disk('public')->put('admin_avatars/test.jpg', 'fake image content');

        $response = $this->actingAs($admin, 'admin')->delete('/admin/profile/avatar');
        $response->assertRedirect('/admin/profile');

        $this->assertNull($admin->fresh()->avatar_path);
        Storage::disk('public')->assertMissing('admin_avatars/test.jpg');
    }

    public function test_email_change_requests_otp_after_verifying_current_password(): void
    {
        Mail::fake();

        $admin = AdminUser::create([
            'name' => 'Email Admin',
            'email' => 'current@barakwebsoft.com',
            'password' => Hash::make('CorrectPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Wrong password fails
        $badResponse = $this->actingAs($admin, 'admin')->post('/admin/profile/email/request-otp', [
            'new_email' => 'newaddress@barakwebsoft.com',
            'password' => 'WrongPassword!',
        ]);
        $badResponse->assertSessionHasErrors('password');

        // Correct password succeeds
        $goodResponse = $this->actingAs($admin, 'admin')->post('/admin/profile/email/request-otp', [
            'new_email' => 'newaddress@barakwebsoft.com',
            'password' => 'CorrectPassword123!',
        ]);

        $goodResponse->assertRedirect('/admin/profile');

        Mail::assertSent(AdminOtpMailable::class, function ($mail) {
            return $mail->hasTo('newaddress@barakwebsoft.com') && $mail->purpose === 'admin_email_change';
        });

        $this->assertEquals('newaddress@barakwebsoft.com', session('admin_email_change_new_email'));
    }

    public function test_email_change_verifies_otp_and_updates_email(): void
    {
        $admin = AdminUser::create([
            'name' => 'Email Admin',
            'email' => 'oldemail@barakwebsoft.com',
            'password' => Hash::make('CorrectPassword123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $challenge = OtpChallenge::create([
            'destination' => 'newemail@barakwebsoft.com',
            'channel' => 'email',
            'purpose' => 'admin_email_change',
            'hashed_otp' => Hash::make('123789'),
            'attempts' => 0,
            'max_attempts' => 5,
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->withSession([
                'admin_email_change_challenge_id' => $challenge->id,
                'admin_email_change_new_email' => 'newemail@barakwebsoft.com',
            ])
            ->post('/admin/profile/email/verify-otp', [
                'otp' => '123789',
            ]);

        $response->assertRedirect('/admin/profile');
        $this->assertEquals('newemail@barakwebsoft.com', $admin->fresh()->email);
    }
}
