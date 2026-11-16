<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\EmailLog;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminDashboardService
{
    /**
     * Get aggregate metrics for the dashboard with zero N+1 queries.
     */
    public function getMetrics(): array
    {
        $todayStart = now()->startOfDay();

        // 1. User metrics
        $totalUsers = User::count();
        $activeUsers = User::where('status', 'active')->count();
        $suspendedUsers = User::where('status', 'suspended')->count();
        $newUsersToday = User::where('created_at', '>=', $todayStart)->count();
        $newUsersThisWeek = User::where('created_at', '>=', now()->subDays(7))->count();

        // 2. Business metrics
        $totalBusinesses = Business::count();
        $activeBusinesses = $totalBusinesses;
        $newBusinessesToday = Business::where('created_at', '>=', $todayStart)->count();

        // 3. OTP metrics
        $otpsToday = OtpChallenge::where('created_at', '>=', $todayStart)->count();
        $otpsVerifiedToday = OtpChallenge::where('verified_at', '>=', $todayStart)->count();
        $otpVerificationRate = $otpsToday > 0 ? round(($otpsVerifiedToday / $otpsToday) * 100, 1) : 0.0;

        // 4. Production Email Metrics (Strictly EXCLUDING configuration test emails)
        $prodEmailQuery = EmailLog::where(function ($query) {
            $query->whereNull('metadata->type')
                  ->orWhere('metadata->type', '!=', 'test');
        });

        $prodSentToday = (clone $prodEmailQuery)
            ->where('created_at', '>=', $todayStart)
            ->where('status', 'sent')
            ->count();

        $prodFailedToday = (clone $prodEmailQuery)
            ->where('created_at', '>=', $todayStart)
            ->where('status', 'failed')
            ->count();

        $totalProdToday = $prodSentToday + $prodFailedToday;
        $prodDeliveryRate = $totalProdToday > 0 ? round(($prodSentToday / $totalProdToday) * 100, 1) : 100.0;

        $totalProdSent = (clone $prodEmailQuery)->where('status', 'sent')->count();
        $totalProdFailed = (clone $prodEmailQuery)->where('status', 'failed')->count();
        $totalProdAllTime = $totalProdSent + $totalProdFailed;
        $allTimeProdRate = $totalProdAllTime > 0 ? round(($totalProdSent / $totalProdAllTime) * 100, 1) : 100.0;

        // 5. SMTP Test Metrics & History
        $lastSuccessfulTest = EmailLog::where('metadata->type', 'test')
            ->where('status', 'sent')
            ->latest()
            ->first();

        $lastFailedTest = EmailLog::where('metadata->type', 'test')
            ->where('status', 'failed')
            ->latest()
            ->first();

        $failedTestsCount = EmailLog::where('metadata->type', 'test')
            ->where('status', 'failed')
            ->count();

        $totalTestsCount = EmailLog::where('metadata->type', 'test')->count();

        // 6. Dynamic System & SMTP Health Checks
        $apiHealth = $this->checkApiHealth();
        $smtpHealth = $this->checkSmtpHealth($prodFailedToday, $lastFailedTest, $lastSuccessfulTest);

        return [
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'suspendedUsers' => $suspendedUsers,
            'newUsersToday' => $newUsersToday,
            'newUsersThisWeek' => $newUsersThisWeek,

            'totalBusinesses' => $totalBusinesses,
            'activeBusinesses' => $activeBusinesses,
            'newBusinessesToday' => $newBusinessesToday,

            'otpsToday' => $otpsToday,
            'otpsVerifiedToday' => $otpsVerifiedToday,
            'otpVerificationRate' => $otpVerificationRate,

            'prodSentToday' => $prodSentToday,
            'prodFailedToday' => $prodFailedToday,
            'prodDeliveryRate' => $prodDeliveryRate,
            'totalProdSent' => $totalProdSent,
            'totalProdFailed' => $totalProdFailed,
            'allTimeProdRate' => $allTimeProdRate,

            'lastSuccessfulTest' => $lastSuccessfulTest,
            'lastFailedTest' => $lastFailedTest,
            'failedTestsCount' => $failedTestsCount,
            'totalTestsCount' => $totalTestsCount,

            'apiHealth' => $apiHealth,
            'smtpHealth' => $smtpHealth,
            'timezone' => config('app.timezone', 'Asia/Kolkata'),
            'refreshedAt' => now(),
        ];
    }

    /**
     * Get recent registered users with eager loaded businesses to avoid N+1 queries.
     */
    public function getRecentUsers(int $limit = 5): Collection
    {
        return User::with(['businesses' => function ($query) {
                $query->select('businesses.id', 'businesses.name', 'businesses.category');
            }])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get recent security audit logs.
     */
    public function getRecentAudits(int $limit = 10): Collection
    {
        return AuditLog::orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Dynamic API & Database health verification.
     */
    public function checkApiHealth(): array
    {
        $dbConnected = false;
        $storageWritable = false;
        $error = null;

        try {
            DB::connection()->getPdo();
            $dbConnected = true;
        } catch (Throwable $e) {
            $error = 'Database connection error: ' . $e->getMessage();
        }

        try {
            $viewDir = storage_path('framework/views');
            $logsDir = storage_path('logs');
            $storageWritable = is_writable(is_dir($viewDir) ? $viewDir : storage_path()) &&
                               is_writable(is_dir($logsDir) ? $logsDir : storage_path());
        } catch (Throwable $e) {
            $storageWritable = false;
        }

        $isHealthy = $dbConnected && $storageWritable;

        return [
            'healthy' => $isHealthy,
            'status' => $isHealthy ? 'Operational' : 'Degraded',
            'database' => $dbConnected ? 'Connected' : 'Disconnected',
            'storage' => $storageWritable ? 'Writable' : 'Read-only',
            'error' => $error,
        ];
    }

    /**
     * Dynamic SMTP health evaluation.
     */
    public function checkSmtpHealth(int $prodFailedToday, ?EmailLog $lastFailedTest, ?EmailLog $lastSuccessfulTest): array
    {
        $host = config('mail.mailers.smtp.host');
        $username = config('mail.mailers.smtp.username');
        $configured = !empty($host) && !empty($username);

        $isDegraded = false;
        $reason = 'Operational';

        if (!$configured) {
            $isDegraded = true;
            $reason = 'Configuration Incomplete';
        } elseif ($prodFailedToday > 0 && $prodFailedToday >= 5) {
            $isDegraded = true;
            $reason = 'High Failure Rate';
        } elseif ($lastFailedTest && (!$lastSuccessfulTest || $lastFailedTest->created_at > $lastSuccessfulTest->created_at)) {
            $isDegraded = true;
            $reason = 'Last Test Failed';
        }

        return [
            'healthy' => !$isDegraded && $configured,
            'status' => (!$isDegraded && $configured) ? 'Ready' : 'Attention',
            'reason' => $reason,
            'host' => $host ?? 'smtp.hostinger.com',
            'port' => config('mail.mailers.smtp.port', 465),
            'sender' => config('mail.from.address', 'noreply@barakwebsoft.com'),
        ];
    }
}
