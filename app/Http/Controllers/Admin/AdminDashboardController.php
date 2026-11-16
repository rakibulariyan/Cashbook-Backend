<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\EmailLog;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display the main administrator dashboard.
     */
    public function index(): View
    {
        $todayStart = now()->startOfDay();

        $totalUsers = User::count();
        $newUsersToday = User::where('created_at', '>=', $todayStart)->count();
        $totalBusinesses = Business::count();

        $otpsToday = OtpChallenge::where('created_at', '>=', $todayStart)->count();
        $otpsVerifiedToday = OtpChallenge::where('verified_at', '>=', $todayStart)->count();

        $emailsSentToday = EmailLog::where('created_at', '>=', $todayStart)->where('status', 'sent')->count();
        $emailsFailedToday = EmailLog::where('created_at', '>=', $todayStart)->where('status', 'failed')->count();
        $totalEmailsToday = $emailsSentToday + $emailsFailedToday;
        $deliveryRate = $totalEmailsToday > 0 ? round(($emailsSentToday / $totalEmailsToday) * 100, 1) : 100.0;

        $recentUsers = User::with('businesses')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentAudits = AuditLog::orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'newUsersToday',
            'totalBusinesses',
            'otpsToday',
            'otpsVerifiedToday',
            'emailsSentToday',
            'emailsFailedToday',
            'deliveryRate',
            'recentUsers',
            'recentAudits'
        ));
    }
}
