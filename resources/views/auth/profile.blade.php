<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile — CashBook One</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col selection:bg-sky-500 selection:text-white">
    <!-- Navigation Bar -->
    <header class="border-b border-slate-800 bg-slate-950/80 backdrop-blur sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center space-x-3">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-500 to-blue-700 flex items-center justify-center font-bold text-white text-sm">
                    C1
                </div>
                <span class="text-lg font-bold text-white tracking-tight">CashBook <span class="text-sky-400">One</span></span>
            </a>

            <div class="flex items-center space-x-4">
                <span class="text-xs text-slate-400">{{ $user->email }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg transition">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-4xl mx-auto px-6 py-10 w-full space-y-8">
        @if(session('status'))
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-medium">
            {{ session('status') }}
        </div>
        @endif

        <!-- Profile Header Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-sky-500 to-blue-600 flex items-center justify-center text-white font-extrabold text-2xl shadow-lg shadow-sky-500/20">
                    {{ strtoupper(substr($user->name ?: $user->email, 0, 1)) }}
                </div>
                <div>
                    <h1 class="text-xl font-bold text-white">{{ $user->name ?: 'Merchant User' }}</h1>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $user->email }}</p>
                    <div class="flex items-center gap-2 mt-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider">
                            {{ $user->status }}
                        </span>
                        @if($user->phone)
                        <span class="text-xs text-slate-400 font-mono">{{ $user->phone }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Associated Businesses -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-xl space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                <div>
                    <h2 class="text-base font-bold text-white">Your Business Khatas</h2>
                    <p class="text-xs text-slate-400">Stores and ledgers linked to this account</p>
                </div>
                <span class="text-xs text-sky-400 font-semibold bg-sky-500/10 px-2.5 py-1 rounded-full border border-sky-500/20">
                    {{ $businesses->count() }} Active
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @forelse($businesses as $b)
                <div class="bg-slate-950 border border-slate-800 rounded-xl p-5 hover:border-slate-700 transition">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-white">{{ $b->name }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $b->category ?: 'General Store' }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-800 text-sky-400">
                            {{ $b->pivot->role }}
                        </span>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-850 flex items-center justify-between text-xs text-slate-400">
                        <span>Currency: <strong class="text-white">₹ INR</strong></span>
                        <span>{{ $b->members_count }} member(s)</span>
                    </div>
                </div>
                @empty
                <div class="col-span-2 text-center py-8 text-slate-500 text-xs">
                    No business accounts linked yet. Open the Android application to initialize your store.
                </div>
                @endforelse
            </div>
        </div>

        <!-- Mobile App Sync Notice -->
        <div class="bg-sky-950/30 border border-sky-800/40 rounded-2xl p-6 text-xs text-sky-200 flex items-center space-x-4">
            <div class="w-10 h-10 rounded-xl bg-sky-500/20 flex items-center justify-center text-sky-400 font-bold shrink-0 text-base">
                📱
            </div>
            <div>
                <p class="font-semibold text-white">Full-Featured Android Mobile Khata</p>
                <p class="text-slate-300 mt-0.5">Use the native CashBook One Android app on your phone for daily Gave/Got entries, cashbook calculations, and instant WhatsApp customer payment reminders.</p>
            </div>
        </div>
    </main>
</body>
</html>
