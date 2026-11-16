<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code — CashBook One Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-mono-otp { font-family: 'JetBrains Mono', monospace; }
    </style>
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
                Email Verification &bull; Step 2 of 3
            </p>
        </div>

        <!-- Verify OTP Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-7 sm:p-8 shadow-2xl relative overflow-hidden">
            <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#013161] via-[#1688D4] to-emerald-500"></div>

            <div class="mb-6">
                <h2 class="text-xl font-bold text-white tracking-tight">Enter verification code</h2>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                    A 6-digit verification code has been dispatched to:
                </p>
                <p class="text-xs font-semibold text-emerald-400 mt-0.5 truncate">
                    {{ $email }}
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

            <form action="{{ route('admin.password.verify.submit') }}" method="POST" id="verifyOtpForm" class="space-y-5">
                @csrf

                <!-- OTP Input (Centralized 6-digit entry) -->
                <div>
                    <label for="otp" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 text-center">
                        6-Digit Security Code
                    </label>
                    <input type="text" id="otp" name="otp" required autofocus maxlength="6" pattern="[0-9]{6}" inputmode="numeric"
                           placeholder="••••••" autocomplete="one-time-code"
                           class="w-full text-center py-3.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-2xl font-bold tracking-[0.5em] font-mono-otp focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <!-- Timer & Expiry Indicators -->
                <div class="flex items-center justify-between text-xs text-slate-400 px-1">
                    <div class="flex items-center space-x-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Code expires in: <strong id="expiryCountdown" class="text-white font-mono">05:00</strong></span>
                    </div>
                </div>

                <button type="submit" id="submitBtn"
                        class="w-full py-3.5 px-4 bg-gradient-to-r from-[#013161] via-[#044A85] to-emerald-600 hover:from-[#022249] hover:to-emerald-500 text-white font-semibold text-sm rounded-xl transition shadow-lg shadow-emerald-950/50 flex items-center justify-center space-x-2">
                    <span id="btnText">Verify &amp; Continue</span>
                    <svg id="btnSpinner" class="w-4 h-4 animate-spin hidden text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </button>
            </form>

            <!-- Resend Section -->
            <div class="mt-6 pt-5 border-t border-slate-800 flex items-center justify-between text-xs">
                <form action="{{ route('admin.password.resend') }}" method="POST" id="resendForm">
                    @csrf
                    <button type="submit" id="resendBtn" disabled
                            class="text-slate-500 font-medium transition cursor-not-allowed">
                        Resend Code in (<span id="resendCooldown">60</span>s)
                    </button>
                </form>

                <a href="{{ route('admin.password.request') }}" class="text-slate-400 hover:text-white transition">
                    Change Email
                </a>
            </div>
        </div>

        <div class="text-center mt-6 text-xs text-slate-500">
            Attempts remaining are strictly rate-limited &bull; Valid for 5 minutes
        </div>
    </div>

    <script>
        // 5-minute expiry countdown
        const expiresAt = new Date("{{ $expiresAt ?? now()->addMinutes(5)->toIso8601String() }}").getTime();
        const resendAfter = new Date("{{ $resendAfter ?? now()->addSeconds(60)->toIso8601String() }}").getTime();

        const timerInterval = setInterval(function() {
            const now = new Date().getTime();

            // Expiry timer
            const diffExpiry = expiresAt - now;
            if (diffExpiry <= 0) {
                document.getElementById('expiryCountdown').innerText = 'EXPIRED';
                document.getElementById('expiryCountdown').classList.add('text-red-400');
            } else {
                const mins = Math.floor(diffExpiry / (1000 * 60));
                const secs = Math.floor((diffExpiry % (1000 * 60)) / 1000);
                document.getElementById('expiryCountdown').innerText =
                    String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
            }

            // Resend Cooldown
            const diffResend = Math.ceil((resendAfter - now) / 1000);
            const resendBtn = document.getElementById('resendBtn');
            const resendCooldown = document.getElementById('resendCooldown');

            if (diffResend <= 0) {
                resendBtn.disabled = false;
                resendBtn.className = 'text-emerald-400 hover:text-emerald-300 font-medium transition cursor-pointer';
                resendBtn.innerText = 'Resend Verification Code';
            } else {
                if (resendCooldown) {
                    resendCooldown.innerText = diffResend;
                }
            }
        }, 1000);

        document.getElementById('verifyOtpForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnSpinner = document.getElementById('btnSpinner');

            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed');
            btnText.innerText = 'Verifying...';
            btnSpinner.classList.remove('hidden');
        });
    </script>
</body>
</html>
