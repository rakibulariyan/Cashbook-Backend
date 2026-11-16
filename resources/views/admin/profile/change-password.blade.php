@extends('admin.layout')

@section('title', 'Change Password')
@section('page_title', 'Update Administrator Password')

@section('content')
<div class="max-w-2xl space-y-6">
    <!-- Security Banner -->
    <div class="bg-gradient-to-r from-[#013161] to-[#044A85] border border-[#1688D4]/30 rounded-2xl p-6 text-white shadow-xl relative overflow-hidden">
        <div class="flex items-start space-x-4">
            <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold">Two-Factor Protected Password Change</h3>
                <p class="text-xs text-blue-100 mt-1 leading-relaxed">
                    To safeguard administrative access, password changes require verification of your current password along with a single-use 6-digit email verification code sent to <strong class="text-emerald-300 font-mono">{{ $admin->email }}</strong>.
                </p>
            </div>
        </div>
    </div>

    <!-- Main Change Password Card -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
        <form action="{{ route('admin.profile.change-password.update') }}" method="POST" id="changePasswordForm" class="space-y-6">
            @csrf

            <!-- 1. Current Password -->
            <div>
                <label for="current_password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                    Current Password <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="current_password" name="current_password" required
                           placeholder="••••••••••••"
                           class="w-full pl-4 pr-11 py-3 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                    <button type="button" onclick="togglePasswordVisibility('current_password', 'currentPwIcon')"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition">
                        <svg id="currentPwIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- 2. Email OTP Request & Input -->
            <div class="p-4 bg-slate-950/80 border border-slate-800 rounded-xl space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <label for="otp" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">
                            Email Verification Code <span class="text-red-400">*</span>
                        </label>
                        <p class="text-[11px] text-slate-400">Request code to your registered inbox: {{ $admin->email }}</p>
                    </div>

                    <button type="button" id="requestOtpBtn" onclick="requestChangeOtp()"
                            class="self-start sm:self-auto px-3.5 py-1.5 bg-[#044A85] hover:bg-[#1688D4] text-white text-xs font-semibold rounded-lg transition shadow flex items-center space-x-1.5">
                        <span id="otpBtnText">Send Verification Code</span>
                        <svg id="otpSpinner" class="w-3.5 h-3.5 animate-spin hidden text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </button>
                </div>

                <div class="relative">
                    <input type="text" id="otp" name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric"
                           placeholder="Enter 6-digit code"
                           class="w-full px-4 py-2.5 bg-slate-900 border border-slate-700/80 rounded-xl text-white font-mono text-base font-bold tracking-widest focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <div id="otpNotice" class="hidden text-[11px] text-emerald-400 flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span id="otpNoticeText">Verification code sent!</span>
                </div>
            </div>

            <!-- 3. New Password -->
            <div>
                <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                    New Password <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="password" name="password" required
                           placeholder="••••••••••••"
                           oninput="checkPasswordStrength(this.value)"
                           class="w-full pl-4 pr-11 py-3 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                    <button type="button" onclick="togglePasswordVisibility('password', 'newPwIcon')"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition">
                        <svg id="newPwIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>

                <!-- Strength Meter -->
                <div class="mt-2">
                    <div class="flex items-center justify-between text-[11px] mb-1">
                        <span class="text-slate-400">Password Strength:</span>
                        <span id="strengthLabel" class="font-semibold text-slate-400">Empty</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden flex">
                        <div id="strengthBar" class="h-full bg-slate-600 transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- 4. Confirm New Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                    Confirm New Password <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           placeholder="••••••••••••"
                           class="w-full pl-4 pr-11 py-3 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                    <button type="button" onclick="togglePasswordVisibility('password_confirmation', 'confirmPwIcon')"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition">
                        <svg id="confirmPwIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Security Rules Checklist -->
            <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-3.5 text-[11px] text-slate-400 space-y-1">
                <p class="font-semibold text-slate-300 mb-1">Strong Password Requirements:</p>
                <div id="rule-len" class="flex items-center space-x-1.5"><span>&bull;</span><span>At least 8 characters</span></div>
                <div id="rule-case" class="flex items-center space-x-1.5"><span>&bull;</span><span>Uppercase &amp; lowercase letters</span></div>
                <div id="rule-num" class="flex items-center space-x-1.5"><span>&bull;</span><span>At least one number</span></div>
                <div id="rule-sym" class="flex items-center space-x-1.5"><span>&bull;</span><span>At least one special symbol (!@#$%^&amp;*)</span></div>
            </div>

            <div class="p-3 bg-amber-500/10 border border-amber-500/20 rounded-xl text-xs text-amber-300 flex items-center space-x-2">
                <svg class="w-4 h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Notice: All other active browser sessions will be invalidated immediately for security.</span>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" id="submitBtn"
                        class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-xl transition shadow-lg shadow-emerald-950/40 flex items-center space-x-2">
                    <span id="btnText">Update Password</span>
                    <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function togglePasswordVisibility(fieldId, iconId) {
        const field = document.getElementById(fieldId);
        const icon = document.getElementById(iconId);
        if (field.type === 'password') {
            field.type = 'text';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>';
        } else {
            field.type = 'password';
            icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
        }
    }

    function checkPasswordStrength(val) {
        let score = 0;
        const bar = document.getElementById('strengthBar');
        const label = document.getElementById('strengthLabel');

        const hasLen = val.length >= 8;
        const hasCase = /[a-z]/.test(val) && /[A-Z]/.test(val);
        const hasNum = /[0-9]/.test(val);
        const hasSym = /[^a-zA-Z0-9]/.test(val);

        document.getElementById('rule-len').className = hasLen ? 'flex items-center space-x-1.5 text-emerald-400 font-medium' : 'flex items-center space-x-1.5 text-slate-400';
        document.getElementById('rule-case').className = hasCase ? 'flex items-center space-x-1.5 text-emerald-400 font-medium' : 'flex items-center space-x-1.5 text-slate-400';
        document.getElementById('rule-num').className = hasNum ? 'flex items-center space-x-1.5 text-emerald-400 font-medium' : 'flex items-center space-x-1.5 text-slate-400';
        document.getElementById('rule-sym').className = hasSym ? 'flex items-center space-x-1.5 text-emerald-400 font-medium' : 'flex items-center space-x-1.5 text-slate-400';

        if (hasLen) score += 25;
        if (hasCase) score += 25;
        if (hasNum) score += 25;
        if (hasSym) score += 25;

        bar.style.width = score + '%';
        if (score <= 25) {
            bar.className = 'h-full bg-red-500 transition-all duration-300';
            label.innerText = 'Weak';
            label.className = 'font-semibold text-red-400';
        } else if (score <= 50) {
            bar.className = 'h-full bg-amber-500 transition-all duration-300';
            label.innerText = 'Fair';
            label.className = 'font-semibold text-amber-400';
        } else if (score <= 75) {
            bar.className = 'h-full bg-blue-500 transition-all duration-300';
            label.innerText = 'Good';
            label.className = 'font-semibold text-blue-400';
        } else {
            bar.className = 'h-full bg-emerald-500 transition-all duration-300';
            label.innerText = 'Strong';
            label.className = 'font-semibold text-emerald-400';
        }
    }

    async function requestChangeOtp() {
        const currentPw = document.getElementById('current_password').value;
        if (!currentPw) {
            alert('Please enter your current password first.');
            document.getElementById('current_password').focus();
            return;
        }

        const btn = document.getElementById('requestOtpBtn');
        const btnText = document.getElementById('otpBtnText');
        const spinner = document.getElementById('otpSpinner');
        const notice = document.getElementById('otpNotice');
        const noticeText = document.getElementById('otpNoticeText');

        btn.disabled = true;
        btnText.innerText = 'Sending...';
        spinner.classList.remove('hidden');

        try {
            const response = await fetch("{{ route('admin.profile.change-password.send-otp') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                body: JSON.stringify({ current_password: currentPw })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                notice.classList.remove('hidden', 'text-red-400');
                notice.classList.add('text-emerald-400');
                noticeText.innerText = data.message;

                // Start cooldown
                let remaining = data.resend_after_seconds || 60;
                btnText.innerText = `Resend in (${remaining}s)`;

                const countdown = setInterval(() => {
                    remaining--;
                    if (remaining <= 0) {
                        clearInterval(countdown);
                        btn.disabled = false;
                        btnText.innerText = 'Resend Verification Code';
                    } else {
                        btnText.innerText = `Resend in (${remaining}s)`;
                    }
                }, 1000);
            } else {
                notice.classList.remove('hidden', 'text-emerald-400');
                notice.classList.add('text-red-400');
                noticeText.innerText = data.message || 'Failed to dispatch verification code.';
                btn.disabled = false;
                btnText.innerText = 'Send Verification Code';
            }
        } catch (e) {
            notice.classList.remove('hidden', 'text-emerald-400');
            notice.classList.add('text-red-400');
            noticeText.innerText = 'Network error requesting verification code.';
            btn.disabled = false;
            btnText.innerText = 'Send Verification Code';
        } finally {
            spinner.classList.add('hidden');
        }
    }

    document.getElementById('changePasswordForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnSpinner = document.getElementById('btnSpinner');

        btn.disabled = true;
        btn.classList.add('opacity-75', 'cursor-not-allowed');
        btnText.innerText = 'Updating Password...';
        btnSpinner.classList.remove('hidden');
    });
</script>
@endsection
