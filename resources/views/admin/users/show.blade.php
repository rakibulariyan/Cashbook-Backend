@extends('admin.layout')

@section('title', 'User: ' . ($user->email ?: $user->name ?: $user->id))
@section('page_title', 'User Profile & Audit')

@section('content')
<div class="space-y-8 max-w-6xl">
    <!-- Top Action Header -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.users.index') }}" class="text-xs text-slate-400 hover:text-white flex items-center">
            &larr; Back to Users
        </a>

        <form action="{{ route('admin.users.toggle-status', $user->id) }}" method="POST"
              onsubmit="return confirm('Confirm account status change?');">
            @csrf
            <button type="submit"
                    class="px-4 py-2 rounded-lg text-xs font-semibold transition {{ $user->status === 'active' ? 'bg-red-600 hover:bg-red-500 text-white' : 'bg-emerald-600 hover:bg-emerald-500 text-white' }}">
                {{ $user->status === 'active' ? 'Suspend User Account' : 'Activate User Account' }}
            </button>
        </form>
    </div>

    <!-- User Profile Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b border-slate-800">
            <div>
                <h3 class="text-xl font-bold text-white">{{ $user->name ?: 'Unnamed Merchant' }}</h3>
                <p class="text-sm text-emerald-400 font-mono mt-0.5">{{ $user->email ?: $user->phone }}</p>
                <p class="text-xs text-slate-500 font-mono mt-1">UUID: {{ $user->id }}</p>
            </div>
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $user->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                    {{ $user->status }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 pt-6 text-xs">
            <div>
                <span class="text-slate-400 block font-medium">Email Verified</span>
                <span class="text-white mt-1 block">
                    {{ $user->email_verified_at ? $user->email_verified_at->format('M d, Y H:i') : 'Unverified' }}
                </span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Last Login</span>
                <span class="text-white mt-1 block">
                    {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Never' }}
                </span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Last Login IP</span>
                <span class="text-white mt-1 font-mono block">{{ $user->last_login_ip ?: 'N/A' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Registered Date</span>
                <span class="text-white mt-1 block">{{ $user->created_at->format('M d, Y H:i') }}</span>
            </div>
        </div>
    </div>

    <!-- Identities & Businesses Two Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Linked Auth Identities -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <h4 class="text-sm font-semibold text-white mb-4">Authentication Identities</h4>
            <div class="space-y-3">
                @forelse($user->identities as $identity)
                <div class="p-3 bg-slate-900 rounded-lg border border-slate-800 flex items-center justify-between text-xs">
                    <div>
                        <span class="font-bold uppercase text-emerald-400">{{ $identity->provider }}</span>
                        <p class="text-slate-300 font-mono text-[11px] mt-0.5">{{ $identity->provider_id }}</p>
                    </div>
                    <span class="text-slate-500 text-[11px]">
                        Last used: {{ $identity->last_used_at ? $identity->last_used_at->diffForHumans() : 'Never' }}
                    </span>
                </div>
                @empty
                <p class="text-xs text-slate-500">No identities attached.</p>
                @endforelse
            </div>
        </div>

        <!-- Businesses / Khatas -->
        <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
            <h4 class="text-sm font-semibold text-white mb-4">Businesses &amp; Khatas ({{ $user->businesses->count() }})</h4>
            <div class="space-y-3">
                @forelse($user->businesses as $business)
                <div class="p-3 bg-slate-900 rounded-lg border border-slate-800 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-white">{{ $business->name }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] bg-slate-800 text-slate-300 capitalize">
                            {{ $business->pivot->role }}
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">
                        Category: {{ $business->category ?: 'General' }} &bull; GSTIN: {{ $business->gstin ?: 'None' }}
                    </div>
                </div>
                @empty
                <p class="text-xs text-slate-500">No businesses created yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- User Audit Logs -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <h4 class="text-sm font-semibold text-white mb-4">Activity &amp; Security Events</h4>
        <div class="space-y-2">
            @forelse($auditLogs as $log)
            <div class="p-3 bg-slate-900 rounded-lg border border-slate-800/80 flex items-center justify-between text-xs">
                <div>
                    <span class="font-mono text-emerald-400 font-semibold text-[11px]">{{ $log->action }}</span>
                    @if($log->ip_address)
                    <span class="text-slate-500 ml-2 text-[11px]">IP: {{ $log->ip_address }}</span>
                    @endif
                </div>
                <span class="text-slate-500 text-[11px]">{{ $log->created_at->format('M d, Y H:i:s') }}</span>
            </div>
            @empty
            <p class="text-xs text-slate-500">No activity recorded for this user.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
