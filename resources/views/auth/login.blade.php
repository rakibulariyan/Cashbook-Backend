<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In — CashBook One</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-full bg-slate-950 flex flex-col justify-center py-12 sm:px-6 lg:px-8 text-slate-100 selection:bg-sky-500 selection:text-white">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <a href="{{ route('home') }}" class="inline-flex items-center space-x-3 mb-6 group">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-700 flex items-center justify-center shadow-lg shadow-sky-500/20 group-hover:scale-105 transition">
                <span class="text-white font-black text-xl">C1</span>
            </div>
            <div class="flex flex-col text-left">
                <span class="text-2xl font-black text-white tracking-tight">CashBook <span class="text-sky-400">One</span></span>
                <span class="text-[10px] uppercase font-bold tracking-widest text-slate-400">Smart Digital Khata</span>
            </div>
        </a>
        <h2 class="text-xl font-bold text-white">Sign In to Your Khata</h2>
        <p class="mt-1 text-xs text-slate-400">Manage your business credit, customers, and cash flow</p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
        <div class="bg-slate-900 border border-slate-800 py-8 px-6 sm:px-10 rounded-2xl shadow-xl">
            @if(session('status'))
            <div class="mb-6 p-3 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-medium">
                {{ session('status') }}
            </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="w-full bg-slate-950 border border-slate-800 rounded-lg px-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                           placeholder="merchant@example.com" required autofocus>
                    @error('email')
                    <p class="text-red-400 text-xs mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center space-x-2 text-slate-400 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded bg-slate-950 border-slate-800 text-sky-600 focus:ring-0">
                        <span>Remember this device</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-400 hover:to-blue-500 text-white font-bold text-sm py-2.5 rounded-lg transition shadow-lg shadow-sky-500/25">
                    Sign In to Account
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-slate-800 text-center text-xs text-slate-400">
                New to CashBook One?
                <a href="{{ route('register') }}" class="text-sky-400 hover:text-sky-300 font-semibold ml-1">Create free account &rarr;</a>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">
            For native mobile app, download the Android application or verify OTP.
        </p>
    </div>
</body>
</html>
