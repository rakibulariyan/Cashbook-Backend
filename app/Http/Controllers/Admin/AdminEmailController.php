<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Services\MailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminEmailController extends Controller
{
    public function __construct(
        protected MailService $mailService
    ) {
    }

    /**
     * Display email delivery logs.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = EmailLog::query();

        if (!empty($search)) {
            $query->where('recipient', 'like', "%{$search}%");
        }

        if (!empty($status) && in_array($status, ['sent', 'failed', 'queued'], true)) {
            $query->where('status', $status);
        }

        $emailLogs = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        $stats = [
            'total' => EmailLog::count(),
            'sent' => EmailLog::where('status', 'sent')->count(),
            'failed' => EmailLog::where('status', 'failed')->count(),
        ];

        return view('admin.emails.index', compact('emailLogs', 'stats', 'search', 'status'));
    }

    /**
     * Trigger a live SMTP test email.
     */
    public function sendTest(Request $request): RedirectResponse
    {
        $request->validate([
            'recipient' => ['required', 'email'],
        ]);

        $recipient = $request->input('recipient');
        $result = $this->mailService->sendTestEmail($recipient);

        if ($result['success']) {
            return back()->with('status', $result['message']);
        }

        return back()->withErrors(['email' => $result['message']]);
    }
}
