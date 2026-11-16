<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CashBook One — Smart Digital Khata & Cashbook for Indian Businesses</title>
    <meta name="description" content="Manage customers, suppliers, and daily cash transactions with 100% offline security, automated reminders, and zero data loss.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 flex flex-col selection:bg-sky-500 selection:text-white">
    <!-- Navigation Bar -->
    <header class="border-b border-slate-800/80 bg-slate-950/80 backdrop-blur sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center space-x-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-500 to-blue-700 flex items-center justify-center shadow-lg shadow-sky-500/20 group-hover:scale-105 transition">
                    <span class="text-white font-black text-lg">C1</span>
                </div>
                <div class="flex flex-col">
                    <span class="text-xl font-extrabold text-white tracking-tight">CashBook <span class="text-sky-400">One</span></span>
                    <span class="text-[10px] uppercase font-bold tracking-widest text-slate-400">Smart Digital Khata</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-300">
                <a href="#features" class="hover:text-white transition">Features</a>
                <a href="#cashbook" class="hover:text-white transition">Cashbook</a>
                <a href="#ledger" class="hover:text-white transition">Customer Ledger</a>
                <a href="{{ route('api.health') }}" target="_blank" class="text-emerald-400 hover:text-emerald-300 flex items-center text-xs font-mono bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 mr-2 animate-pulse"></span>
                    API Status
                </a>
            </nav>

            <div class="flex items-center space-x-4">
                @auth('web')
                    <a href="{{ route('profile') }}" class="text-sm font-medium text-slate-200 hover:text-white">My Khata ({{ auth('web')->user()->name }})</a>
                    <a href="{{ route('profile') }}" class="bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs px-4 py-2.5 rounded-lg transition shadow-md shadow-sky-900/30">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-slate-300 hover:text-white transition">Sign In</a>
                    <a href="{{ route('register') }}" class="bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs px-4 py-2.5 rounded-lg transition shadow-md shadow-sky-900/30">Get Started Free</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <main class="flex-1">
        <section class="relative overflow-hidden py-20 lg:py-28">
            <!-- Background Radial Glows -->
            <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-sky-500/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute top-1/2 right-10 w-80 h-80 bg-blue-600/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="max-w-7xl mx-auto px-6 relative z-10 text-center">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-sky-500/10 text-sky-400 border border-sky-500/20 text-xs font-semibold mb-6">
                    <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                    Digital Khata Built for Indian Businesses
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight leading-tight max-w-4xl mx-auto">
                    Your Business. Your Books. <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 to-blue-500">One App.</span>
                </h1>

                <p class="mt-6 text-lg sm:text-xl text-slate-400 max-w-2xl mx-auto leading-relaxed">
                    Replace manual bahi-khata notebooks with high-speed digital credit and debit tracking, instant WhatsApp reminders, daily cashbook, and 100% offline data security.
                </p>

                <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('register') }}"
                       class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-sky-500 to-blue-600 text-white font-bold text-sm hover:from-sky-400 hover:to-blue-500 transition shadow-xl shadow-sky-500/25">
                        Start Digital Khata Free
                    </a>
                    <a href="{{ route('login') }}"
                       class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 font-bold text-sm hover:bg-slate-850 hover:text-white transition">
                        Sign In to Your Account
                    </a>
                </div>

                <!-- Trust Badges -->
                <div class="mt-16 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto text-left">
                    <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-4">
                        <span class="text-emerald-400 text-xs font-bold block mb-1">100% Offline First</span>
                        <span class="text-slate-300 text-xs">Record entries without internet; auto-syncs when online</span>
                    </div>
                    <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-4">
                        <span class="text-sky-400 text-xs font-bold block mb-1">Bank-Grade Precision</span>
                        <span class="text-slate-300 text-xs">Exact decimal arithmetic, zero floating-point discrepancies</span>
                    </div>
                    <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-4">
                        <span class="text-amber-400 text-xs font-bold block mb-1">WhatsApp Reminders</span>
                        <span class="text-slate-300 text-xs">Free, localized 1-tap reminders for 3x faster payment collection</span>
                    </div>
                    <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-4">
                        <span class="text-purple-400 text-xs font-bold block mb-1">Automated Backups</span>
                        <span class="text-slate-300 text-xs">Zero data loss with encrypted daily cloud backups</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Feature Grid Section -->
        <section id="features" class="py-20 bg-slate-900/40 border-t border-slate-800/80">
            <div class="max-w-7xl mx-auto px-6">
                <div class="text-center max-w-3xl mx-auto mb-16">
                    <h2 class="text-3xl font-extrabold text-white tracking-tight">Engineered for Indian Commerce</h2>
                    <p class="mt-4 text-slate-400 text-sm">Designed specifically for retail stores, kirana shops, wholesalers, distributors, and service providers.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Feature 1: Customer & Supplier Khata -->
                    <div class="bg-slate-950 border border-slate-800 rounded-2xl p-8 hover:border-slate-700 transition">
                        <div class="w-12 h-12 rounded-xl bg-red-500/10 text-red-400 flex items-center justify-center font-bold text-xl mb-6 border border-red-500/20">
                            ₹
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Customer &amp; Supplier Ledger</h3>
                        <p class="text-slate-400 text-xs leading-relaxed">
                            Maintain running balances for all customers and suppliers. Record "You Gave" (Debit) and "You Got" (Credit) entries in seconds with bills and notes.
                        </p>
                    </div>

                    <!-- Feature 2: Daily Cashbook -->
                    <div class="bg-slate-950 border border-slate-800 rounded-2xl p-8 hover:border-slate-700 transition">
                        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-xl mb-6 border border-emerald-500/20">
                            ⇄
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Daily Cashbook Flow</h3>
                        <p class="text-slate-400 text-xs leading-relaxed">
                            Separate store cash in hand from party credit entries. Record daily sales income, store expenses, bank withdrawals, and transfer adjustments.
                        </p>
                    </div>

                    <!-- Feature 3: Statements & Reports -->
                    <div class="bg-slate-950 border border-slate-800 rounded-2xl p-8 hover:border-slate-700 transition">
                        <div class="w-12 h-12 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center font-bold text-xl mb-6 border border-sky-500/20">
                            📄
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">PDF &amp; CSV Statements</h3>
                        <p class="text-slate-400 text-xs leading-relaxed">
                            Generate date-range ledger statements and aging reports (0–30, 31–60, 61–90, 90+ days). Share statements directly with parties via WhatsApp.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800 bg-slate-950 py-12 text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-6 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center space-x-3">
                <span class="font-bold text-slate-300">CashBook One</span>
                <span>&bull;</span>
                <span>Smart Digital Khata</span>
                <span>&bull;</span>
                <span>&copy; {{ date('Y') }} Barak Websoft</span>
            </div>

            <div class="flex items-center space-x-6">
                <a href="{{ route('admin.login') }}" class="text-slate-400 hover:text-white transition">Admin Console</a>
                <a href="{{ route('api.health') }}" target="_blank" class="text-slate-400 hover:text-white transition">API Health</a>
                <a href="{{ route('login') }}" class="text-slate-400 hover:text-white transition">User Sign In</a>
            </div>
        </div>
    </footer>
</body>
</html>
