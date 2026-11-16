<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default Super Administrator
        AdminUser::firstOrCreate(
            ['email' => 'admin@barakwebsoft.com'],
            [
                'name' => 'Barak Websoft Super Admin',
                'password' => Hash::make(env('INITIAL_ADMIN_PASSWORD', 'Admin@CashBookOne2026!')),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        // System Settings Defaults
        SystemSetting::set('otp_expiration_seconds', 300, 'integer', 'OTP code validity duration in seconds');
        SystemSetting::set('otp_cooldown_seconds', 60, 'integer', 'Cooldown before allowing resend in seconds');
        SystemSetting::set('otp_max_attempts', 5, 'integer', 'Maximum failed attempts before challenge lock');
        SystemSetting::set('otp_rate_limit_per_hour', 5, 'integer', 'Max challenges per hour per destination');
    }
}
