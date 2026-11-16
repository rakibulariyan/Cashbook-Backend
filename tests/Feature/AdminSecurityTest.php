<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Services\AdminProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_security_settings(): void
    {
        $response = $this->get('/admin/profile/security');
        $response->assertRedirect('/admin/login');
    }

    public function test_security_settings_page_loads_with_session_and_audit_info(): void
    {
        $admin = AdminUser::create([
            'name' => 'Security Admin',
            'email' => 'secadmin@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        AuditLog::record('admin.login', 'admin', (string) $admin->id, 'admin_user', (string) $admin->id);

        $response = $this->actingAs($admin, 'admin')->get('/admin/profile/security');
        $response->assertStatus(200);
        $response->assertSee('Active Device Sessions');
        $response->assertSee('Recent Security Events');
        $response->assertSee('Current Session');
    }

    public function test_admin_cannot_revoke_their_current_session_via_service(): void
    {
        $admin = AdminUser::create([
            'name' => 'Security Admin',
            'email' => 'secadmin@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $service = app(AdminProfileService::class);
        $activeSessionId = 'active_session_abc_123';

        $this->expectException(ValidationException::class);
        $service->revokeSession($admin, hash('sha256', $activeSessionId), $activeSessionId);
    }

    public function test_admin_can_revoke_other_sessions(): void
    {
        $admin = AdminUser::create([
            'name' => 'Security Admin',
            'email' => 'secadmin@barakwebsoft.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => 'other_session_123',
                'user_id' => (string) $admin->id,
                'ip_address' => '103.21.244.2',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0)',
                'payload' => base64_encode(serialize(['dummy' => 'payload'])),
                'last_activity' => time(),
            ]);
        }

        $response = $this->actingAs($admin, 'admin')
            ->post('/admin/profile/security/revoke-other-sessions');

        $response->assertRedirect('/admin/profile/security');
        $response->assertSessionHas('status');

        if (Schema::hasTable('sessions')) {
            $this->assertDatabaseMissing('sessions', ['id' => 'other_session_123']);
        }
    }
}
