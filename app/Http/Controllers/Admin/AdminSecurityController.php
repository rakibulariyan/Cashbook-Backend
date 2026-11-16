<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AdminProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSecurityController extends Controller
{
    public function __construct(
        protected AdminProfileService $profileService
    ) {
    }

    /**
     * Display Security Settings, active device sessions, and audit trail.
     */
    public function index(): View
    {
        $admin = Auth::guard('admin')->user();
        $currentSessionId = session()->getId();

        $sessions = $this->profileService->getActiveSessions($admin, $currentSessionId);
        $recentEvents = $this->profileService->getRecentSecurityEvents($admin, 20);

        // Calculate login counts
        $successfulLogins = AuditLog::where('actor_type', 'admin')
            ->where('actor_id', (string) $admin->id)
            ->where('action', 'admin.login')
            ->count();

        return view('admin.profile.security', [
            'admin' => $admin,
            'sessions' => $sessions,
            'recentEvents' => $recentEvents,
            'successfulLogins' => $successfulLogins,
        ]);
    }

    /**
     * Revoke a specific device session by obfuscated session hash.
     */
    public function revokeSession(Request $request): RedirectResponse
    {
        $request->validate([
            'session_hash' => ['required', 'string', 'size:64'],
        ]);

        $admin = Auth::guard('admin')->user();

        try {
            $this->profileService->revokeSession($admin, $request->input('session_hash'), session()->getId());
            return redirect()->route('admin.profile.security')->with('status', 'Device session revoked successfully.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    /**
     * Revoke all other device sessions for the administrator.
     */
    public function revokeOtherSessions(): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        $revokedCount = $this->profileService->revokeOtherSessions($admin, session()->getId());

        return redirect()->route('admin.profile.security')
            ->with('status', "All other active device sessions ({$revokedCount}) have been terminated.");
    }
}
