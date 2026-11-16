<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(
        protected TokenService $tokenService
    ) {
    }

    /**
     * Display a paginated list of registered users.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = User::withCount('businesses')->with('identities');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($status) && in_array($status, ['active', 'suspended'], true)) {
            $query->where('status', $status);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'status'));
    }

    /**
     * Show detailed user profile and security state.
     */
    public function show(string $id): View
    {
        $user = User::with(['identities', 'businesses', 'refreshTokens' => function ($q) {
            $q->orderBy('created_at', 'desc')->limit(10);
        }])->findOrFail($id);

        $auditLogs = AuditLog::where('actor_id', $user->id)
            ->orWhere(function ($q) use ($user) {
                $q->where('target_type', 'user')->where('target_id', $user->id);
            })
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('admin.users.show', compact('user', 'auditLogs'));
    }

    /**
     * Toggle user active/suspended state.
     */
    public function toggleStatus(Request $request, string $id): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        $user = User::findOrFail($id);

        $newStatus = $user->status === 'active' ? 'suspended' : 'active';
        $user->update(['status' => $newStatus]);

        if ($newStatus === 'suspended') {
            // Revoke active sessions immediately
            $this->tokenService->revokeUserTokens($user);
        }

        AuditLog::record(
            $newStatus === 'suspended' ? 'admin.user.suspended' : 'admin.user.activated',
            'admin',
            (string) $admin->id,
            'user',
            $user->id,
            ['target_email' => $user->email, 'new_status' => $newStatus]
        );

        return back()->with('status', "User account for {$user->email} has been {$newStatus}.");
    }
}
