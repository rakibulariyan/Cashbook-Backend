@extends('admin.layout')

@section('title', 'Dashboard')
@section('page_title', 'Overview & System Health')

@section('content')
<div class="space-y-8">
    <!-- Stat Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
        <!-- Total Users Card -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Registered Users</span>
                <span class="p-2 bg-emerald-500/10 text-emerald-400 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-bold text-white">{{ number_format($totalUsers) }}</span>
                <span class="ml-2 text-xs font-medium text-emerald-400">+{{ $newUsersToday }} today</span>
            </div>
        </div>

        <!-- Total Businesses Card -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Businesses (Khatas)</span>
                <span class="p-2 bg-blue-500/10 text-blue-400 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-bold text-white">{{ number_format($totalBusinesses) }}</span>
                <span class="ml-2 text-xs text-slate-400">Active Khatas</span>
            </div>
        </div>

        <!-- Today OTPs Card -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Today OTP Requests</span>
                <span class="p-2 bg-amber-500/10 text-amber-400 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-bold text-white">{{ number_format($otpsToday) }}</span>
                <span class="ml-2 text-xs text-emerald-400">{{ $otpsVerifiedToday }} verified</span>
            </div>
        </div>

        <!-- Email Delivery Health Card -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">SMTP Delivery Rate</span>
                <span class="p-2 bg-purple-500/10 text-purple-400 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline">
                <span class="text-3xl font-bold {{ $deliveryRate >= 95 ? 'text-emerald-400' : 'text-amber-400' }}">
                    {{ $deliveryRate }}%
                </span>
                <span class="ml-2 text-xs text-slate-400">{{ $emailsSentToday }} sent / {{ $emailsFailedToday }} failed</span>
            </div>
        </div>
    </div>

    <!-- Quick Navigation & Live SMTP Test -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-semibold text-white">Own Domain SMTP Infrastructure</h3>
            <p class="text-xs text-slate-400 mt-1">
                Delivering directly from <code class="text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded">noreply@barakwebsoft.com</code> via hostinger SMTP.
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.emails.index') }}"
               class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium rounded-lg transition">
                View Email Delivery Logs
            </a>
            <a href="{{ route('admin.settings.index') }}"
               class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-medium rounded-lg transition">
                Configure Security Policies
            </a>
        </div>
    </div>

    <!-- Two Column Grid: Recent Users & Recent Audits -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Users Table -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-white">Recent User Registrations</h3>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-medium text-emerald-400 hover:underline">
                    View all &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase border-b border-slate-800">
                        <tr>
                            <th class="pb-3 font-semibold">User</th>
                            <th class="pb-3 font-semibold">Status</th>
                            <th class="pb-3 font-semibold">Registered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        @forelse($recentUsers as $user)
                        <tr class="hover:bg-slate-900/50">
                            <td class="py-3">
                                <a href="{{ route('admin.users.show', $user->id) }}" class="font-medium text-white hover:text-emerald-400">
                                    {{ $user->email ?: $user->phone ?: 'No Identifier' }}
                                </a>
                                @if($user->name)
                                <p class="text-[11px] text-slate-400">{{ $user->name }}</p>
                                @endif
                            </td>
                            <td class="py-3">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $user->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                                    {{ ucfirst($user->status) }}
                                </span>
                            </td>
                            <td class="py-3 text-slate-400">
                                {{ $user->created_at->diffForHumans() }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-slate-500">No users registered yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Audit Trail Feed -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-white">Security &amp; Auth Audit Feed</h3>
                <a href="{{ route('admin.audit.index') }}" class="text-xs font-medium text-emerald-400 hover:underline">
                    View all &rarr;
                </a>
            </div>

            <div class="space-y-3">
                @forelse($recentAudits as $audit)
                <div class="p-3 rounded-lg bg-slate-900/70 border border-slate-800/80 flex items-start justify-between text-xs">
                    <div>
                        <div class="flex items-center space-x-2">
                            <span class="font-mono text-[11px] text-emerald-400 font-semibold">{{ $audit->action }}</span>
                            <span class="text-slate-500">&bull;</span>
                            <span class="text-slate-400 uppercase text-[10px]">{{ $audit->actor_type }}</span>
                        </div>
                        @if($audit->ip_address)
                        <p class="text-[11px] text-slate-500 mt-1">IP: {{ $audit->ip_address }}</p>
                        @endif
                    </div>
                    <span class="text-slate-500 text-[11px] shrink-0">
                        {{ $audit->created_at->diffForHumans() }}
                    </span>
                </div>
                @empty
                <p class="text-center text-slate-500 py-6 text-xs">No audit events recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
