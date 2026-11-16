@extends('admin.layout')

@section('title', 'Security Settings')
@section('page_title', 'Security Settings &amp; Sessions')

@section('content')
<div class="space-y-6 max-w-5xl">
    <!-- Security Status Overview -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- 2FA Readiness Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Multi-Factor Status</span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    Enforced
                </span>
            </div>
            <p class="text-xl font-bold text-white">Email OTP Active</p>
            <p class="text-xs text-slate-400 mt-1">All credential changes require 6-digit email challenge authorization.</p>
        </div>

        <!-- Last Login Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Last Authentication</span>
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-base font-bold text-white truncate">{{ $admin->last_login_at ? $admin->last_login_at->diffForHumans() : 'Active session' }}</p>
            <p class="text-xs text-slate-400 mt-1 font-mono">IP: {{ $admin->last_login_ip ? Str::mask($admin->last_login_ip, '*', -6) : 'Current IP' }}</p>
        </div>

        <!-- Total Sessions Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Active Devices</span>
                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
            <p class="text-2xl font-bold text-white">{{ count($sessions) }}</p>
            <p class="text-xs text-slate-400 mt-1">Concurrent browser sessions detected</p>
        </div>
    </div>

    <!-- Active Sessions Section -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-5 border-b border-slate-800 gap-3">
            <div>
                <h3 class="text-lg font-bold text-white">Active Device Sessions</h3>
                <p class="text-xs text-slate-400 mt-0.5">Manage devices currently logged into your administrator account.</p>
            </div>

            @if(count($sessions) > 1)
            <form action="{{ route('admin.profile.security.revoke-other-sessions') }}" method="POST" onsubmit="return confirm('Revoke all other active device sessions?');">
                @csrf
                <button type="submit"
                        class="px-3.5 py-2 bg-red-500/10 hover:bg-red-500/20 text-red-400 hover:text-red-300 border border-red-500/30 text-xs font-semibold rounded-xl transition flex items-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Revoke All Other Sessions</span>
                </button>
            </form>
            @endif
        </div>

        <div class="divide-y divide-slate-800 mt-2">
            @forelse($sessions as $session)
            <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center space-x-3.5">
                    <!-- Device Icon -->
                    <div class="w-10 h-10 rounded-xl {{ $session['is_current'] ? 'bg-emerald-500/10 text-emerald-400 ring-1 ring-emerald-500/30' : 'bg-slate-800 text-slate-400' }} flex items-center justify-center shrink-0">
                        @if($session['device_type'] === 'Mobile')
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="text-sm font-semibold text-white">{{ $session['browser'] }} on {{ $session['platform'] }}</span>
                            @if($session['is_current'])
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse mr-1"></span>
                                Current Session
                            </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5 flex items-center space-x-2 font-mono">
                            <span>IP: {{ $session['ip_address'] }}</span>
                            <span>&bull;</span>
                            <span>Active: {{ $session['last_activity'] }}</span>
                        </p>
                    </div>
                </div>

                @if(!$session['is_current'])
                <form action="{{ route('admin.profile.security.revoke-session') }}" method="POST" onsubmit="return confirm('Revoke this session?');">
                    @csrf
                    <input type="hidden" name="session_hash" value="{{ $session['session_hash'] }}">
                    <button type="submit"
                            class="px-3 py-1.5 bg-slate-800 hover:bg-red-500/20 text-slate-400 hover:text-red-300 border border-slate-700 hover:border-red-500/30 text-xs font-semibold rounded-lg transition">
                        Revoke
                    </button>
                </form>
                @endif
            </div>
            @empty
            <p class="text-xs text-slate-500 py-4">No active sessions found.</p>
            @endforelse
        </div>
    </div>

    <!-- Security Audit Trail -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="pb-4 border-b border-slate-800 mb-4">
            <h3 class="text-lg font-bold text-white">Recent Security Events</h3>
            <p class="text-xs text-slate-400 mt-0.5">Immutable audit trail of actions associated with your administrator account.</p>
        </div>

        <div class="divide-y divide-slate-800/80">
            @forelse($recentEvents as $event)
            <div class="py-3 flex items-center justify-between text-xs">
                <div class="flex items-center space-x-3">
                    <span class="w-2 h-2 rounded-full {{ $event['severity'] === 'danger' ? 'bg-red-400' : ($event['severity'] === 'warning' ? 'bg-amber-400' : 'bg-emerald-400') }}"></span>
                    <div>
                        <p class="font-semibold text-white">{{ $event['action'] }}</p>
                        <p class="text-[11px] text-slate-400 font-mono mt-0.5">IP: {{ $event['ip_address'] }} &bull; {{ $event['exact_time'] }}</p>
                    </div>
                </div>
                <span class="text-slate-500">{{ $event['time_ago'] }}</span>
            </div>
            @empty
            <p class="text-xs text-slate-500 py-4 text-center">No recent security events logged.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
