<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_loads(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('Sign in to console');
        $response->assertSee('Forgot password?');
    }

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = AdminUser::create([
            'name' => 'Super Admin',
            'email' => 'super@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'super@barakwebsoft.com',
            'password' => 'AdminPass123!',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_admin_login_fails_with_invalid_password(): void
    {
        AdminUser::create([
            'name' => 'Super Admin',
            'email' => 'super@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'super@barakwebsoft.com',
            'password' => 'WrongPassword999!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_admin_login_fails_with_unknown_email(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'unknown@barakwebsoft.com',
            'password' => 'AdminPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_inactive_admin_cannot_login(): void
    {
        AdminUser::create([
            'name' => 'Deactivated Admin',
            'email' => 'inactive@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => false,
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'inactive@barakwebsoft.com',
            'password' => 'AdminPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_admin_login_rate_limiting(): void
    {
        AdminUser::create([
            'name' => 'Target Admin',
            'email' => 'target@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Fail 5 times
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'target@barakwebsoft.com',
                'password' => 'BadPassword!',
            ]);
        }

        // 6th attempt should be rate limited
        $response = $this->post('/admin/login', [
            'email' => 'target@barakwebsoft.com',
            'password' => 'BadPassword!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    public function test_normal_user_cannot_access_admin_routes(): void
    {
        $user = User::create([
            'email' => 'regular@example.com',
            'status' => 'active',
        ]);

        // Normal user authenticated on web guard
        $response = $this->actingAs($user, 'web')->get('/admin');
        $response->assertRedirect('/admin/login');
    }

    public function test_admin_logout_clears_session(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin, 'admin')->post('/admin/logout');
        $response->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    public function test_admin_can_view_users_and_toggle_suspension(): void
    {
        $admin = AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $user = User::create([
            'email' => 'customer@example.com',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')->get('/admin/users');
        $response->assertStatus(200);
        $response->assertSee('customer@example.com');

        // Toggle to suspend
        $toggleResponse = $this->actingAs($admin, 'admin')
            ->post("/admin/users/{$user->id}/toggle-status");

        $toggleResponse->assertRedirect();
        $this->assertEquals('suspended', $user->fresh()->status);
    }
}
