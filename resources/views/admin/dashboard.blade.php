@extends('admin.layout')

@section('title', 'Dashboard')
@section('page_title', 'System Overview & Financial Operations')

@section('content')
<div class="space-y-8">
    <!-- Stat Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <!-- Total Users Card -->
        <a href="{{ route('admin.users.index') }}"
           class="bg-slate-950 border border-slate-800 hover:border-emerald-500/40 hover:bg-slate-900/60 transition-all duration-200 rounded-xl p-5 shadow-lg group flex flex-col justify-between min-h-[140px]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-emerald-400 transition-colors">Registered Merchants</span>
                <span class="p-2 bg-emerald-500/10 text-emerald-400 rounded-lg group-hover:bg-emerald-500/20 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline">
                    <span class="text-3xl font-extrabold text-white tracking-tight">{{ number_format($metrics['totalUsers']) }}</span>
                    <span class="ml-2 text-xs font-semibold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        +{{ $metrics['newUsersToday'] }} today
                    </span>
                </div>
                <div class="mt-2 flex items-center text-xs text-slate-400">
                    <span>{{ $metrics['activeUsers'] }} Active</span>
                    @if($metrics['suspendedUsers'] > 0)
                    <span class="text-slate-600 mx-1.5">&bull;</span>
                    <span class="text-red-400">{{ $metrics['suspendedUsers'] }} Suspended</span>
                    @endif
                    <span class="text-slate-600 mx-1.5">&bull;</span>
                    <span class="text-slate-500">{{ $metrics['newUsersThisWeek'] }} this week</span>
                </div>
            </div>
        </a>

        <!-- Total Businesses Card -->
        <a href="{{ route('admin.businesses.index') }}"
           class="bg-slate-950 border border-slate-800 hover:border-blue-500/40 hover:bg-slate-900/60 transition-all duration-200 rounded-xl p-5 shadow-lg group flex flex-col justify-between min-h-[140px]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-blue-400 transition-colors">Active Khatas / Businesses</span>
                <span class="p-2 bg-blue-500/10 text-blue-400 rounded-lg group-hover:bg-blue-500/20 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline">
                    <span class="text-3xl font-extrabold text-white tracking-tight">{{ number_format($metrics['totalBusinesses']) }}</span>
                    <span class="ml-2 text-xs font-semibold px-2 py-0.5 rounded bg-blue-500/10 text-blue-400 border border-blue-500/20">
                        {{ $metrics['activeBusinesses'] }} operational
                    </span>
                </div>
                <div class="mt-2 flex items-center text-xs text-slate-400">
                    <span>+{{ $metrics['newBusinessesToday'] }} created today</span>
                    <span class="text-slate-600 mx-1.5">&bull;</span>
                    <span class="text-slate-500">Multi-ledger enabled</span>
                </div>
            </div>
        </a>

        <!-- Today OTPs Card -->
        <a href="{{ route('admin.audit.index') }}"
           class="bg-slate-950 border border-slate-800 hover:border-amber-500/40 hover:bg-slate-900/60 transition-all duration-200 rounded-xl p-5 shadow-lg group flex flex-col justify-between min-h-[140px]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-amber-400 transition-colors">Today's OTP Volume</span>
                <span class="p-2 bg-amber-500/10 text-amber-400 rounded-lg group-hover:bg-amber-500/20 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline">
                    <span class="text-3xl font-extrabold text-white tracking-tight">{{ number_format($metrics['otpsToday']) }}</span>
                    <span class="ml-2 text-xs font-semibold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                        {{ $metrics['otpsVerifiedToday'] }} verified
                    </span>
                </div>
                <div class="mt-2 flex items-center text-xs text-slate-400">
                    <span>Conversion: <strong class="text-emerald-400">{{ $metrics['otpVerificationRate'] }}%</strong></span>
                    <span class="text-slate-600 mx-1.5">&bull;</span>
                    <span class="text-slate-500">5-min validity</span>
                </div>
            </div>
        </a>

        <!-- Production Email Delivery Health Card -->
        <a href="{{ route('admin.emails.index') }}"
           class="bg-slate-950 border border-slate-800 hover:border-purple-500/40 hover:bg-slate-900/60 transition-all duration-200 rounded-xl p-5 shadow-lg group flex flex-col justify-between min-h-[140px]">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400 group-hover:text-purple-400 transition-colors">Production Delivery Rate</span>
                <span class="p-2 bg-purple-500/10 text-purple-400 rounded-lg group-hover:bg-purple-500/20 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex items-baseline">
                    <span class="text-3xl font-extrabold tracking-tight {{ $metrics['prodDeliveryRate'] >= 95 ? 'text-emerald-400' : ($metrics['prodDeliveryRate'] >= 85 ? 'text-amber-400' : 'text-red-400') }}">
                        {{ $metrics['prodDeliveryRate'] }}%
                    </span>
                    <span class="ml-2 text-[11px] font-mono text-slate-500 uppercase">
                        (Excl. Tests)
                    </span>
                </div>
                <div class="mt-2 flex items-center text-xs text-slate-400">
                    <span class="text-emerald-400">{{ $metrics['prodSentToday'] }} sent</span>
                    <span class="text-slate-600 mx-1">&bull;</span>
                    <span class="{{ $metrics['prodFailedToday'] > 0 ? 'text-red-400' : 'text-slate-500' }}">{{ $metrics['prodFailedToday'] }} failed today</span>
                </div>
            </div>
        </a>
    </div>

    <!-- SMTP Infrastructure & Monitoring Section -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6 shadow-xl">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-slate-800/80">
            <div>
                <div class="flex items-center space-x-3">
                    <h3 class="text-base font-bold text-white">Own Domain SMTP Infrastructure</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $metrics['smtpHealth']['healthy'] ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                        {{ $metrics['smtpHealth']['status'] }} &bull; {{ $metrics['smtpHealth']['reason'] }}
                    </span>
                </div>
                <p class="text-xs text-slate-400 mt-1.5 flex flex-wrap items-center gap-2">
                    <span>Delivering securely from</span>
                    <code class="text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded font-mono">{{ $metrics['smtpHealth']['sender'] }}</code>
                    <span>via Hostinger SMTP</span>
                    <code class="text-slate-300 bg-slate-900 px-1.5 py-0.5 rounded font-mono">{{ $metrics['smtpHealth']['host'] }}:{{ $metrics['smtpHealth']['port'] }}</code>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('admin.emails.index') }}"
                   class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold rounded-lg transition border border-slate-700/60 shadow-sm">
                    View Delivery Logs
                </a>
                <a href="{{ route('admin.email-settings.index') }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    Test &amp; Configure SMTP
                </a>
            </div>
        </div>

        <!-- SMTP Real-time Telemetry Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6 pt-1 text-xs">
            <div class="bg-slate-900/60 border border-slate-800/80 rounded-lg p-3.5">
                <p class="text-slate-400 text-[11px] uppercase font-semibold">Total Production Delivered</p>
                <p class="text-lg font-bold text-white mt-1">{{ number_format($metrics['totalProdSent']) }} emails</p>
                <p class="text-[11px] text-slate-500 mt-0.5">Lifetime verified deliveries</p>
            </div>

            <div class="bg-slate-900/60 border border-slate-800/80 rounded-lg p-3.5">
                <p class="text-slate-400 text-[11px] uppercase font-semibold">Total Production Failures</p>
                <p class="text-lg font-bold {{ $metrics['totalProdFailed'] > 0 ? 'text-red-400' : 'text-slate-400' }} mt-1">
                    {{ number_format($metrics['totalProdFailed']) }} emails
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">Historical production errors</p>
            </div>

            <div class="bg-slate-900/60 border border-slate-800/80 rounded-lg p-3.5">
                <p class="text-slate-400 text-[11px] uppercase font-semibold">Last Successful SMTP Test</p>
                <p class="text-base font-semibold text-emerald-400 mt-1 truncate">
                    {{ $metrics['lastSuccessfulTest'] ? $metrics['lastSuccessfulTest']->created_at->diffForHumans() : 'No tests recorded yet' }}
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    {{ $metrics['lastSuccessfulTest'] ? $metrics['lastSuccessfulTest']->recipient : 'Run test in SMTP Settings' }}
                </p>
            </div>

            <div class="bg-slate-900/60 border border-slate-800/80 rounded-lg p-3.5">
                <p class="text-slate-400 text-[11px] uppercase font-semibold">Failed Configuration Tests</p>
                <p class="text-lg font-bold {{ $metrics['failedTestsCount'] > 0 ? 'text-amber-400' : 'text-slate-400' }} mt-1">
                    {{ $metrics['failedTestsCount'] }} recorded
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">Isolated from prod metrics</p>
            </div>
        </div>

        <!-- Privacy & Security Guarantee Banner -->
        <div class="mt-5 p-3 rounded-lg bg-slate-900/40 border border-slate-800/60 flex items-center justify-between text-xs text-slate-400">
            <div class="flex items-center space-x-2">
                <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <span>Zero third-party vendor dependency &bull; All OTP codes hashed with bcrypt &bull; Cleartext credentials never logged</span>
            </div>
            <span class="text-[11px] font-mono text-slate-500 hidden sm:inline">RFC 5321 Compliant</span>
        </div>
    </div>

    <!-- Two Column Grid: Recent Users & Recent Audits -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Users Table -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6 shadow-xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-white">Recent Merchant Registrations</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Latest user accounts created across web and native app</p>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300 transition flex items-center">
                        View all <span class="ml-1">&rarr;</span>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 uppercase text-[11px] border-b border-slate-800">
                            <tr>
                                <th class="pb-3 font-semibold">Merchant / Identifier</th>
                                <th class="pb-3 font-semibold">Khata / Business</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Registered</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse($recentUsers as $user)
                            <tr class="hover:bg-slate-900/50 transition-colors">
                                <td class="py-3.5 pr-2">
                                    <a href="{{ route('admin.users.show', $user->id) }}" class="font-semibold text-white hover:text-emerald-400 transition-colors block truncate max-w-[180px]">
                                        {{ $user->email ?: $user->phone ?: 'No Identifier' }}
                                    </a>
                                    @if($user->name)
                                    <p class="text-[11px] text-slate-400 truncate max-w-[180px]">{{ $user->name }}</p>
                                    @endif
                                </td>
                                <td class="py-3.5 pr-2">
                                    @if($user->businesses->isNotEmpty())
                                    <span class="text-slate-300 font-medium truncate block max-w-[140px]" title="{{ $user->businesses->first()->name }}">
                                        {{ $user->businesses->first()->name }}
                                    </span>
                                    @if($user->businesses->count() > 1)
                                    <span class="text-[10px] text-slate-500">+{{ $user->businesses->count() - 1 }} more</span>
                                    @endif
                                    @else
                                    <span class="text-slate-500 italic text-[11px]">No business profile</span>
                                    @endif
                                </td>
                                <td class="py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $user->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                                        {{ $user->status }}
                                    </span>
                                </td>
                                <td class="py-3.5 text-slate-400 text-right whitespace-nowrap">
                                    {{ $user->created_at->diffForHumans() }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center">
                                    <div class="flex flex-col items-center justify-center text-slate-500">
                                        <svg class="w-8 h-8 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                        </svg>
                                        <p class="font-medium text-xs">No registered merchants found</p>
                                        <p class="text-[11px] text-slate-600 mt-0.5">New signups will automatically appear here</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800/80 mt-2 flex justify-between items-center text-[11px] text-slate-500">
                <span>Showing latest {{ $recentUsers->count() }} accounts</span>
                <a href="{{ route('admin.users.index') }}" class="text-emerald-400 hover:underline">Manage all merchants &rarr;</a>
            </div>
        </div>

        <!-- Recent Audit Trail Feed -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6 shadow-xl flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-white">Security &amp; Auth Audit Feed</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Real-time immutable security event log</p>
                    </div>
                    <a href="{{ route('admin.audit.index') }}" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300 transition flex items-center">
                        View all <span class="ml-1">&rarr;</span>
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse($recentAudits as $audit)
                    <div class="p-3.5 rounded-xl bg-slate-900/60 border border-slate-800/80 hover:border-slate-700/80 transition-colors flex items-start justify-between text-xs gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center space-x-2">
                                <span class="font-mono text-[11px] font-bold text-white truncate">{{ $audit->action }}</span>
                                <span class="text-slate-600">&bull;</span>
                                <span class="text-[10px] uppercase font-bold px-1.5 py-0.2 rounded
                                    {{ $audit->severity === 'danger' ? 'bg-red-500/10 text-red-400 border border-red-500/20' :
                                       ($audit->severity === 'warning' ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' :
                                       ($audit->severity === 'success' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' :
                                       'bg-slate-800 text-slate-300 border border-slate-700')) }}">
                                    {{ $audit->severity }}
                                </span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-400">
                                <span>Actor: <strong class="text-slate-300 font-medium capitalize">{{ $audit->actor_type }}</strong></span>
                                <span>&bull;</span>
                                <span class="font-mono text-slate-500">IP: {{ $audit->masked_ip }}</span>
                            </div>
                        </div>
                        <span class="text-slate-500 text-[11px] shrink-0 whitespace-nowrap">
                            {{ $audit->created_at->diffForHumans() }}
                        </span>
                    </div>
                    @empty
                    <div class="py-10 text-center">
                        <div class="flex flex-col items-center justify-center text-slate-500">
                            <svg class="w-8 h-8 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <p class="font-medium text-xs">No audit events recorded yet</p>
                            <p class="text-[11px] text-slate-600 mt-0.5">Authentication and admin actions will be logged here</p>
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800/80 mt-2 flex justify-between items-center text-[11px] text-slate-500">
                <span>IP addresses masked by default for privacy compliance</span>
                <a href="{{ route('admin.audit.index') }}" class="text-emerald-400 hover:underline">Full Audit Log &rarr;</a>
            </div>
        </div>
    </div>
</div>
@endsection
