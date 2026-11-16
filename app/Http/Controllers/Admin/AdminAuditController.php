<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditController extends Controller
{
    /**
     * Display security and action audit trail.
     */
    public function index(Request $request): View
    {
        $action = $request->input('action');
        $actorType = $request->input('actor_type');

        $query = AuditLog::query();

        if (!empty($action)) {
            $query->where('action', 'like', "%{$action}%");
        }

        if (!empty($actorType) && in_array($actorType, ['user', 'admin', 'system'], true)) {
            $query->where('actor_type', $actorType);
        }

        $auditLogs = $query->orderBy('created_at', 'desc')->paginate(25)->withQueryString();

        return view('admin.audit.index', compact('auditLogs', 'action', 'actorType'));
    }
}
