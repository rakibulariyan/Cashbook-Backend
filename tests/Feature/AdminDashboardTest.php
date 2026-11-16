<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\EmailLog;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\AdminDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $admin;
    protected AdminDashboardService $dashboardService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::create([
            'name' => 'Test Super Admin',
            'email' => 'admin@barakwebsoft.com',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->dashboardService = app(AdminDashboardService::class);
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_can_view_dashboard(): void
    {
        $response = $this->actingAs($this->admin, 'admin')->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Registered Merchants');
        $response->assertSee('Active Khatas / Businesses');
        $response->assertSee('Production Delivery Rate');
        $response->assertSee('Test Super Admin');
    }

    public function test_dashboard_service_computes_real_user_and_business_metrics(): void
    {
        $u1 = User::create(['email' => 'u1@test.com', 'status' => 'active']);
        User::create(['email' => 'u2@test.com', 'status' => 'suspended']);

        Business::create(['name' => 'Acme Kirana Store', 'created_by' => $u1->id]);

        $metrics = $this->dashboardService->getMetrics();

        $this->assertEquals(2, $metrics['totalUsers']);
        $this->assertEquals(1, $metrics['activeUsers']);
        $this->assertEquals(1, $metrics['suspendedUsers']);
        $this->assertEquals(1, $metrics['totalBusinesses']);
        $this->assertEquals(1, $metrics['activeBusinesses']);
    }

    public function test_dashboard_service_excludes_test_emails_from_production_delivery_rate(): void
    {
        // 2 Production emails (1 sent, 1 failed) -> 50% delivery rate
        EmailLog::create([
            'recipient' => 'client1@test.com',
            'subject' => 'Your OTP',
            'status' => 'sent',
            'metadata' => ['type' => 'otp'],
        ]);

        EmailLog::create([
            'recipient' => 'client2@test.com',
            'subject' => 'Your OTP',
            'status' => 'failed',
            'metadata' => ['type' => 'otp'],
        ]);

        // 3 Configuration Test emails (all failed) -> should NOT drag down production rate
        for ($i = 0; $i < 3; $i++) {
            EmailLog::create([
                'recipient' => 'test@barakwebsoft.com',
                'subject' => 'SMTP Test',
                'status' => 'failed',
                'metadata' => ['type' => 'test'],
            ]);
        }

        $metrics = $this->dashboardService->getMetrics();

        // Production sent = 1, failed = 1 -> 50.0%
        $this->assertEquals(1, $metrics['prodSentToday']);
        $this->assertEquals(1, $metrics['prodFailedToday']);
        $this->assertEquals(50.0, $metrics['prodDeliveryRate']);

        // Failed test count = 3
        $this->assertEquals(3, $metrics['failedTestsCount']);
    }

    public function test_dashboard_service_tracks_otp_verification_rate(): void
    {
        // 2 OTPs requested, 1 verified
        OtpChallenge::create([
            'destination' => 'user@test.com',
            'channel' => 'email',
            'hashed_otp' => Hash::make('123456'),
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
        ]);

        OtpChallenge::create([
            'destination' => 'user2@test.com',
            'channel' => 'email',
            'hashed_otp' => Hash::make('654321'),
            'resend_after' => now()->addSeconds(60),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => null,
        ]);

        $metrics = $this->dashboardService->getMetrics();

        $this->assertEquals(2, $metrics['otpsToday']);
        $this->assertEquals(1, $metrics['otpsVerifiedToday']);
        $this->assertEquals(50.0, $metrics['otpVerificationRate']);
    }

    public function test_audit_log_masks_ip_address_for_privacy(): void
    {
        $auditIpv4 = AuditLog::create([
            'action' => 'admin_login',
            'actor_type' => 'admin',
            'actor_id' => '1',
            'ip_address' => '192.168.1.100',
            'created_at' => now(),
        ]);

        $auditIpv6 = AuditLog::create([
            'action' => 'otp_requested',
            'actor_type' => 'user',
            'ip_address' => '2001:0db8:85a3:0000:0000:8a2e:0370:7334',
            'created_at' => now(),
        ]);

        $this->assertEquals('192.168.***.***', $auditIpv4->masked_ip);
        $this->assertEquals('2001:0db8:****:****', $auditIpv6->masked_ip);
        $this->assertEquals('success', $auditIpv4->severity);
    }

    public function test_dynamic_health_check_reports_operational(): void
    {
        $health = $this->dashboardService->checkApiHealth();

        $this->assertTrue($health['healthy']);
        $this->assertEquals('Operational', $health['status']);
        $this->assertEquals('Connected', $health['database']);
        $this->assertEquals('Writable', $health['storage']);
    }
}
