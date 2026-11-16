@extends('admin.layout')

@section('title', 'Email Delivery Logs')
@section('page_title', 'Email Delivery & SMTP Logs')

@section('content')
<div class="space-y-8">
    <!-- Live SMTP Test Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <h3 class="text-base font-semibold text-white">Live SMTP Health &amp; Dispatch Test</h3>
                <p class="text-xs text-slate-400 mt-1">
                    Send a test email using our self-hosted domain SMTP server (<code class="text-emerald-400 font-mono">{{ config('mail.from.address') }}</code>) to verify DNS, SPF, DKIM, and deliverability.
                </p>
            </div>

            <form action="{{ route('admin.emails.test') }}" method="POST" class="flex items-center gap-3 w-full lg:w-auto">
                @csrf
                <input type="email" name="recipient" required
                       placeholder="Enter test recipient email..."
                       class="px-4 py-2 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500 w-full lg:w-72">
                <button type="submit"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs rounded-lg transition whitespace-nowrap shadow-lg shadow-emerald-950">
                    Send Test Email
                </button>
            </form>
        </div>
    </div>

    <!-- Email Logs Table Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl overflow-hidden shadow-xl">
        <div class="p-4 border-b border-slate-800 flex flex-col md:flex-row items-center justify-between gap-4">
            <form method="GET" action="{{ route('admin.emails.index') }}" class="flex gap-3 w-full md:w-auto">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Search recipient..."
                       class="px-3 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">

                <select name="status"
                        class="px-3 py-1.5 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <option value="">All Statuses</option>
                    <option value="sent" {{ $status === 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>

                <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white text-xs rounded-lg">
                    Filter
                </button>
            </form>

            <div class="text-xs text-slate-400">
                Total: <span class="text-white font-semibold">{{ $stats['total'] }}</span> &bull;
                Delivered: <span class="text-emerald-400 font-semibold">{{ $stats['sent'] }}</span> &bull;
                Failed: <span class="text-red-400 font-semibold">{{ $stats['failed'] }}</span>
            </div>
        </div>

        <table class="w-full text-left text-xs">
            <thead class="bg-slate-900/80 text-slate-400 uppercase font-semibold border-b border-slate-800">
                <tr>
                    <th class="px-6 py-4">Recipient</th>
                    <th class="px-6 py-4">Subject</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">IP Address</th>
                    <th class="px-6 py-4">Timestamp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse($emailLogs as $log)
                <tr class="hover:bg-slate-900/40 transition">
                    <td class="px-6 py-4 font-mono font-medium text-white">
                        {{ $log->recipient }}
                    </td>
                    <td class="px-6 py-4 text-slate-300">
                        {{ $log->subject }}
                        @if($log->error_message)
                        <div class="text-[11px] text-red-400 font-mono mt-1 p-2 bg-red-950/40 rounded border border-red-900/50">
                            {{ $log->error_message }}
                        </div>
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ $log->status === 'sent' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                            {{ ucfirst($log->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 font-mono text-slate-400">
                        {{ $log->ip_address ?: 'Internal' }}
                    </td>
                    <td class="px-6 py-4 text-slate-400">
                        {{ $log->created_at->format('M d, Y H:i:s') }}
                        <div class="text-[11px] text-slate-500">{{ $log->created_at->diffForHumans() }}</div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                        No email delivery logs recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($emailLogs->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $emailLogs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
