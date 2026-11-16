@extends('admin.layout')

@section('title', 'Security Audit Trail')
@section('page_title', 'Security & Authentication Audit Trail')

@section('content')
<div class="space-y-6">
    <!-- Filters -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
        <form method="GET" action="{{ route('admin.audit.index') }}" class="flex flex-col md:flex-row gap-4 items-center justify-between">
            <div class="flex-1 flex gap-3 w-full">
                <input type="text" name="action" value="{{ $action }}"
                       placeholder="Filter by action (e.g., auth.otp, login)..."
                       class="flex-1 px-4 py-2 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">

                <select name="actor_type"
                        class="px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <option value="">All Actor Types</option>
                    <option value="user" {{ $actorType === 'user' ? 'selected' : '' }}>User</option>
                    <option value="admin" {{ $actorType === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="system" {{ $actorType === 'system' ? 'selected' : '' }}>System</option>
                </select>

                <button type="submit"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs rounded-lg transition">
                    Filter
                </button>
            </div>

            @if($action || $actorType)
            <a href="{{ route('admin.audit.index') }}" class="text-xs text-slate-400 hover:text-white underline">
                Clear filters
            </a>
            @endif
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl overflow-hidden shadow-xl">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-900/80 text-slate-400 uppercase font-semibold border-b border-slate-800">
                <tr>
                    <th class="px-6 py-4">Action</th>
                    <th class="px-6 py-4">Actor</th>
                    <th class="px-6 py-4">Target</th>
                    <th class="px-6 py-4">IP Address</th>
                    <th class="px-6 py-4">Metadata</th>
                    <th class="px-6 py-4">Timestamp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse($auditLogs as $log)
                <tr class="hover:bg-slate-900/40 transition">
                    <td class="px-6 py-4">
                        <span class="font-mono text-emerald-400 font-semibold text-[11px] bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/20">
                            {{ $log->action }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="font-semibold text-white uppercase text-[10px]">{{ $log->actor_type }}</span>
                        @if($log->actor_id)
                        <div class="text-[10px] font-mono text-slate-500">{{ substr($log->actor_id, 0, 10) }}...</div>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-slate-300">
                        @if($log->target_type)
                        <span class="text-slate-400 text-[11px]">{{ $log->target_type }}:</span>
                        <span class="font-mono text-[10px] text-slate-300">{{ substr((string) $log->target_id, 0, 12) }}</span>
                        @else
                        <span class="text-slate-600">—</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 font-mono text-slate-400">
                        {{ $log->ip_address ?: 'Internal' }}
                    </td>
                    <td class="px-6 py-4 max-w-xs truncate">
                        @if($log->details)
                        <code class="text-[10px] text-slate-400 font-mono bg-slate-900 px-1 py-0.5 rounded">
                            {{ json_encode($log->details) }}
                        </code>
                        @else
                        <span class="text-slate-600">—</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-slate-400">
                        {{ $log->created_at->format('M d, Y H:i:s') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                        No audit events match current criteria.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($auditLogs->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $auditLogs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
