<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password — CashBook One Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full">
        <!-- Logo & Branding -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-[#013161] to-[#044A85] border border-[#1688D4]/40 shadow-xl shadow-blue-950/50 mb-3">
                <span class="text-2xl font-black text-white tracking-tighter">C<span class="text-emerald-400">1</span></span>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-white">
                CashBook <span class="text-emerald-500">One</span>
            </h1>
            <p class="text-xs font-medium text-slate-400 mt-1 uppercase tracking-wider">
                New Credentials &bull; Step 3 of 3
            </p>
        </div>

        <!-- Set Password Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-7 sm:p-8 shadow-2xl relative overflow-hidden">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#013161] via-[#1688D4] to-emerald-500"></div>

            <div class="mb-6">
                <h2 class="text-xl font-bold text-white tracking-tight">Set new administrator password</h2>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                    Identity verified for <strong class="text-white">{{ $email }}</strong>. Enforce a strong password to protect your admin access.
                </p>
            </div>

            @if(session('status'))
            <div class="mb-5 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs flex items-center shadow-sm">
                <svg class="w-4 h-4 mr-2 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
            @endif

            @if($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-300 text-xs space-y-1 shadow-sm">
                @foreach($errors->all() as $error)
                <div class="flex items-start">
                    <svg class="w-4 h-4 mr-2 shrink-0 text-red-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>{{ $error }}</span>
                </div>
                @endforeach
            </div>
            @endif

            <form action="{{ route('admin.password.update') }}" method="POST" id="setNewPasswordForm" class="space-y-4">
                @csrf

                <!-- New Password Field -->
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        New Password
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required autofocus
                               placeholder="••••••••••••"
                               oninput="checkPasswordStrength(this.value)"
                               class="w-full pl-4 pr-11 py-3 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                        <button type="button" onclick="togglePasswordVisibility('password', 'pwToggleIcon1')"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition">
                            <svg id="pwToggleIcon1" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Password Strength Meter -->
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

                <!-- Confirm Password Field -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Confirm New Password
                    </label>
                    <div class="relative">
                        <input type="password" id="password_confirmation" name="password_confirmation" required
                               placeholder="••••••••••••"
                               class="w-full pl-4 pr-11 py-3 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                        <button type="button" onclick="togglePasswordVisibility('password_confirmation', 'pwToggleIcon2')"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-white transition">
                            <svg id="pwToggleIcon2" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Password Requirements Checklist -->
                <div class="bg-slate-950/70 border border-slate-800 rounded-xl p-3 text-[11px] text-slate-400 space-y-1">
                    <p class="font-semibold text-slate-300 mb-1">Security Policy Requirements:</p>
                    <div id="rule-len" class="flex items-center space-x-1.5"><span>&bull;</span><span>At least 8 characters</span></div>
                    <div id="rule-case" class="flex items-center space-x-1.5"><span>&bull;</span><span>Uppercase &amp; lowercase letters</span></div>
                    <div id="rule-num" class="flex items-center space-x-1.5"><span>&bull;</span><span>At least one number</span></div>
                    <div id="rule-sym" class="flex items-center space-x-1.5"><span>&bull;</span><span>At least one special symbol (!@#$%^&amp;*)</span></div>
                </div>

                <button type="submit" id="submitBtn"
                        class="w-full py-3.5 px-4 bg-gradient-to-r from-[#013161] via-[#044A85] to-emerald-600 hover:from-[#022249] hover:to-emerald-500 text-white font-semibold text-sm rounded-xl transition shadow-lg shadow-emerald-950/50 flex items-center justify-center space-x-2 mt-2">
                    <span id="btnText">Save New Password &amp; Sign In</span>
                    <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </button>
            </form>
        </div>

        <div class="text-center mt-6 text-xs text-slate-500">
            Updating your password will automatically invalidate all other active sessions.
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

        document.getElementById('setNewPasswordForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnSpinner = document.getElementById('btnSpinner');

            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');
            btnText.innerText = 'Updating Password...';
            btnSpinner.classList.remove('hidden');
        });
    </script>
</body>
</html>
