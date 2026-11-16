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
