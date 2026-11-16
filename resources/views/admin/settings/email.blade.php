@extends('admin.layout')

@section('title', 'SMTP Email Settings')
@section('page_title', 'Domain SMTP Mail Server Settings')

@section('content')
<div class="space-y-8 max-w-4xl">
    <!-- Live SMTP Server Status Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div>
                <h3 class="text-base font-bold text-white">Domain SMTP Mail Server Configuration</h3>
                <p class="text-xs text-slate-400 mt-0.5">Hostinger Email infrastructure using domain mailbox on barakwebsoft.com</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                Connected &bull; {{ strtoupper($smtpConfig['mailer']) }}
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
                <span class="text-slate-400 block font-medium">Authentication Username</span>
                <span class="text-white font-mono mt-1 block">{{ $smtpConfig['username'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Sender Address ("From")</span>
                <span class="text-emerald-400 font-mono mt-1 block">{{ $smtpConfig['from_address'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Sender Display Name</span>
                <span class="text-white mt-1 block">{{ $smtpConfig['from_name'] }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Credentials Protection</span>
                <span class="text-slate-400 font-mono mt-1 block">
                    {{ $smtpConfig['password_configured'] ? '•••••••••••• (Encrypted in .env)' : 'Not set in .env' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Edit Sender Identity Form -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="pb-4 border-b border-slate-800">
            <h3 class="text-base font-bold text-white">Outgoing Email Sender Identity</h3>
            <p class="text-xs text-slate-400 mt-0.5">Customize the display name and email address appearing on OTP and statement dispatches</p>
        </div>

        <form action="{{ route('admin.email-settings.update') }}" method="POST" class="pt-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="from_name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Sender Display Name</label>
                    <input type="text" id="from_name" name="from_name"
                           value="{{ old('from_name', $smtpConfig['from_name']) }}"
                           class="w-full bg-slate-900 border border-slate-750 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500 font-medium"
                           required>
                    @error('from_name')
                    <p class="text-red-400 text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="from_address" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Sender Email Address</label>
                    <input type="email" id="from_address" name="from_address"
                           value="{{ old('from_address', $smtpConfig['from_address']) }}"
                           class="w-full bg-slate-900 border border-slate-750 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500 font-mono"
                           required>
                    @error('from_address')
                    <p class="text-red-400 text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-between pt-4 border-t border-slate-800">
                <a href="{{ route('admin.emails.index') }}" class="text-xs text-slate-400 hover:text-white transition">
                    &larr; View Live Email Logs &amp; Send Test Email
                </a>
                <button type="submit"
                        class="bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-xs px-5 py-2.5 rounded-lg transition shadow-lg shadow-emerald-900/30">
                    Save Email Settings
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
