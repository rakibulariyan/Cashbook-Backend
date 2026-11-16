@extends('admin.layout')

@section('title', 'Security & System Settings')
@section('page_title', 'Security & Infrastructure Settings')

@section('content')
<div class="space-y-8 max-w-5xl">
    <!-- Masked SMTP Infrastructure Status Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h3 class="text-base font-bold text-white">Domain SMTP Mail Server Configuration</h3>
                <p class="text-xs text-slate-400 mt-0.5">Proprietary email infrastructure using domain mail on barakwebsoft.com</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                Active &bull; {{ strtoupper($smtpConfig['mailer']) }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 pt-6 text-xs">
            <div>
                <span class="text-slate-400 block font-medium">SMTP Server Host</span>
                <span class="text-white font-mono mt-1 block">{{ $smtpConfig['host'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">SMTP Port / Encryption</span>
                <span class="text-white font-mono mt-1 block">{{ $smtpConfig['port'] }} / {{ strtoupper($smtpConfig['encryption']) }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Sender Address ("From")</span>
                <span class="text-emerald-400 font-mono mt-1 block">{{ $smtpConfig['from_address'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Sender Name</span>
                <span class="text-white mt-1 block">{{ $smtpConfig['from_name'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Username</span>
                <span class="text-white font-mono mt-1 block">{{ $smtpConfig['username'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Password Security</span>
                <span class="text-slate-400 font-mono mt-1 block">
                    {{ $smtpConfig['password_configured'] ? '•••••••••••• (Configured in .env)' : 'Not set in .env' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Google OAuth Status -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h3 class="text-base font-bold text-white">Google Sign-In / OAuth Verification</h3>
                <p class="text-xs text-slate-400 mt-0.5">Native Android Google Credential Manager token verification</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $googleConfig['client_id_configured'] ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20' }}">
                {{ $googleConfig['client_id_configured'] ? 'Configured' : 'Missing Client ID' }}
            </span>
        </div>

        <div class="pt-4 text-xs">
            <span class="text-slate-400 block font-medium">Web / Server OAuth Client ID</span>
            <span class="text-white font-mono mt-1 block">{{ $googleConfig['client_id_preview'] }}</span>
        </div>
    </div>

    <!-- OTP & Abuse Control Policies -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="pb-4 border-b border-slate-800">
            <h3 class="text-base font-bold text-white">OTP Verification &amp; Abuse Prevention Policies</h3>
            <p class="text-xs text-slate-400 mt-0.5">System-wide parameters for one-time code generation and brute force resistance.</p>
        </div>

        @if(auth('admin')->user()->isSuperAdmin())
        <form action="{{ route('admin.settings.update') }}" method="POST" class="pt-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        OTP Validity Duration (seconds)
                    </label>
                    <input type="number" name="expiration_seconds" min="60" max="1800"
                           value="{{ old('expiration_seconds', $otpPolicies['expiration_seconds']) }}" required
                           class="w-full px-4 py-2.5 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <p class="text-[11px] text-slate-500 mt-1">Default: 300 seconds (5 minutes).</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Resend Cooldown (seconds)
                    </label>
                    <input type="number" name="cooldown_seconds" min="15" max="300"
                           value="{{ old('cooldown_seconds', $otpPolicies['cooldown_seconds']) }}" required
                           class="w-full px-4 py-2.5 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <p class="text-[11px] text-slate-500 mt-1">Default: 60 seconds.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Maximum Failed Attempts
                    </label>
                    <input type="number" name="max_attempts" min="1" max="10"
                           value="{{ old('max_attempts', $otpPolicies['max_attempts']) }}" required
                           class="w-full px-4 py-2.5 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <p class="text-[11px] text-slate-500 mt-1">Default: 5 attempts before locking code.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">
                        Hourly Rate Limit (per destination)
                    </label>
                    <input type="number" name="rate_limit_per_hour" min="1" max="30"
                           value="{{ old('rate_limit_per_hour', $otpPolicies['rate_limit_per_hour']) }}" required
                           class="w-full px-4 py-2.5 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <p class="text-[11px] text-slate-500 mt-1">Default: 5 requests per hour.</p>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-800 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs rounded-lg transition shadow-lg shadow-emerald-950">
                    Save Policy Changes
                </button>
            </div>
        </form>
        @else
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 pt-6 text-xs">
            <div>
                <span class="text-slate-400 block font-medium">Expiration</span>
                <span class="text-white mt-1 block">{{ $otpPolicies['expiration_seconds'] }}s ({{ round($otpPolicies['expiration_seconds']/60) }}m)</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Cooldown</span>
                <span class="text-white mt-1 block">{{ $otpPolicies['cooldown_seconds'] }}s</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Max Attempts</span>
                <span class="text-white mt-1 block">{{ $otpPolicies['max_attempts'] }} attempts</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Rate Limit</span>
                <span class="text-white mt-1 block">{{ $otpPolicies['rate_limit_per_hour'] }} / hour</span>
            </div>
        </div>
        <p class="text-[11px] text-slate-500 mt-6">Only Super Admins can modify these policies.</p>
        @endif
    </div>
</div>
@endsection
