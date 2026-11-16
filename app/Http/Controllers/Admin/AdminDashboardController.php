<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        protected AdminDashboardService $dashboardService
    ) {
    }

    /**
     * Display the main administrator dashboard with live metrics and health status.
     */
    public function index(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics();
        $recentUsers = $this->dashboardService->getRecentUsers(5);
        $recentAudits = $this->dashboardService->getRecentAudits(10);

        if ($request->has('refresh')) {
            session()->flash('status', 'Dashboard statistics and system health indicators refreshed successfully.');
        }

        return view('admin.dashboard', compact(
            'metrics',
            'recentUsers',
            'recentAudits'
        ));
    }
}
