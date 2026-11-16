<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') — CashBook One</title>
    <!-- Tailwind CSS CDN for self-contained admin panel -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        code, pre { font-family: 'JetBrains Mono', monospace; }
        /* Smooth transitions for sidebar toggle */
        .sidebar-transition {
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .content-transition {
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex antialiased">
    <!-- Mobile Backdrop -->
    <div id="mobile-backdrop"
         onclick="toggleMobileSidebar()"
         class="fixed inset-0 bg-slate-950/80 z-20 backdrop-blur-sm hidden md:hidden transition-opacity"></div>

    <!-- Sidebar -->
    <aside id="admin-sidebar"
           class="w-64 bg-slate-950 border-r border-slate-800 flex flex-col fixed inset-y-0 z-30 sidebar-transition -translate-x-full md:translate-x-0">
        <!-- Logo & Collapse Button -->
        <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2 truncate">
                <span id="brand-full" class="text-xl font-bold tracking-tight text-white">
                    CashBook <span class="text-emerald-500">One</span>
                </span>
                <span id="brand-mini" class="text-xl font-extrabold text-emerald-500 hidden">
                    C<span class="text-white">1</span>
                </span>
                <span id="brand-badge" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    Admin
                </span>
            </a>
            <!-- Desktop Collapse Toggle -->
            <button type="button"
                    onclick="toggleSidebarCollapse()"
                    title="Collapse / Expand Sidebar"
                    class="hidden md:inline-flex p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900 transition">
                <svg id="collapse-icon" class="w-4 h-4 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
            </button>
            <!-- Mobile Close Button -->
            <button type="button"
                    onclick="toggleMobileSidebar()"
                    class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-900">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
            <a href="{{ route('admin.dashboard') }}"
               title="Dashboard"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span class="nav-label ml-3 truncate">Dashboard</span>
            </a>

            <a href="{{ route('admin.users.index') }}"
               title="User Management"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="nav-label ml-3 truncate">User Management</span>
            </a>

            <a href="{{ route('admin.businesses.index') }}"
               title="Business Management"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.businesses.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="nav-label ml-3 truncate">Business Management</span>
            </a>

            <a href="{{ route('admin.emails.index') }}"
               title="Email Delivery Logs"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.emails.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <span class="nav-label ml-3 truncate">Email Delivery Logs</span>
            </a>

            <a href="{{ route('admin.email-settings.index') }}"
               title="SMTP Settings"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.email-settings.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                </svg>
                <span class="nav-label ml-3 truncate">SMTP Settings</span>
            </a>

            <a href="{{ route('admin.audit.index') }}"
               title="Audit Trail"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.audit.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="nav-label ml-3 truncate">Audit Trail</span>
            </a>

            <a href="{{ route('admin.settings.index') }}"
               title="Security & Settings"
               class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-400 hover:text-white hover:bg-slate-900' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="nav-label ml-3 truncate">Security &amp; Settings</span>
            </a>
        </nav>

        <!-- Profile Footer & Dropdown -->
        <div class="p-3 border-t border-slate-800 relative">
            @auth('admin')
            @php
                $admin = auth('admin')->user();
            @endphp

            <!-- Profile Trigger Button -->
            <button type="button"
                    onclick="toggleProfileDropdown()"
                    id="profile-trigger"
                    class="w-full flex items-center justify-between p-2 rounded-lg hover:bg-slate-900 transition text-left focus:outline-none focus:ring-1 focus:ring-emerald-500">
                <div class="flex items-center min-w-0">
                    <!-- Photo or Initials Avatar -->
                    @if($admin->avatar_url)
                        <img src="{{ $admin->avatar_url }}" alt="{{ $admin->effective_name }}" class="w-9 h-9 shrink-0 rounded-full object-cover ring-1 ring-emerald-400/40 shadow-sm">
                    @else
                        <div class="w-9 h-9 shrink-0 rounded-full bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-bold text-xs shadow-sm ring-1 ring-emerald-400/30">
                            {{ $admin->initials }}
                        </div>
                    @endif
                    <!-- Truncation-safe Name & Role -->
                    <div class="user-meta ml-3 min-w-0 text-left">
                        <p class="text-sm font-semibold text-white truncate" title="{{ $admin->effective_name }}">{{ $admin->effective_name }}</p>
                        <p class="text-xs text-slate-400 capitalize truncate">{{ str_replace('_', ' ', $admin->role) }}</p>
                    </div>
                </div>
                <svg id="profile-chevron" class="w-4 h-4 text-slate-400 user-meta transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <!-- Profile Dropdown Menu (Full 5 required options) -->
            <div id="profile-dropdown"
                 class="hidden absolute bottom-16 left-3 right-3 bg-slate-900 border border-slate-700/80 rounded-xl shadow-2xl p-2 z-50 text-xs space-y-1">
                <div class="px-3 py-2 border-b border-slate-800">
                    <p class="font-semibold text-white truncate">{{ $admin->effective_name }}</p>
                    <p class="text-slate-400 text-[11px] truncate">{{ $admin->email }}</p>
                    <span class="inline-block mt-1.5 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase">
                        {{ str_replace('_', ' ', $admin->role) }}
                    </span>
                </div>

                <!-- 1. My Profile -->
                <a href="{{ route('admin.profile.index') }}"
                   class="flex items-center px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    <svg class="w-4 h-4 mr-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    My Profile
                </a>

                <!-- 2. Edit Profile -->
                <a href="{{ route('admin.profile.index') }}#edit"
                   class="flex items-center px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    <svg class="w-4 h-4 mr-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit Profile
                </a>

                <!-- 3. Change Password -->
                <a href="{{ route('admin.profile.change-password') }}"
                   class="flex items-center px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    <svg class="w-4 h-4 mr-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                    Change Password
                </a>

                <!-- 4. Security Settings -->
                <a href="{{ route('admin.profile.security') }}"
                   class="flex items-center px-3 py-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 transition">
                    <svg class="w-4 h-4 mr-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    Security Settings
                </a>

                <div class="border-t border-slate-800 my-1"></div>

                <!-- 5. Sign Out -->
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center px-3 py-2 rounded-lg text-red-400 hover:text-red-300 hover:bg-red-500/10 transition font-medium">
                        <svg class="w-4 h-4 mr-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Sign Out
                    </button>
                </form>
            </div>
            @endauth
        </div>
    </aside>

    <!-- Main Content Area -->
    <div id="main-content" class="flex-1 md:ml-64 flex flex-col min-h-screen content-transition">
        <!-- Top Bar -->
        <header class="h-16 bg-slate-950/80 backdrop-blur border-b border-slate-800 flex items-center justify-between px-4 sm:px-8 sticky top-0 z-20">
            <div class="flex items-center space-x-3">
                <!-- Mobile Menu Button -->
                <button type="button"
                        onclick="toggleMobileSidebar()"
                        class="md:hidden p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h2 class="text-base sm:text-lg font-semibold text-white">@yield('page_title', 'Dashboard')</h2>
            </div>

            <!-- Health Status & Header Actions -->
            <div class="flex items-center space-x-2 sm:space-x-3">
                <!-- Refresh Button -->
                <a href="?refresh=1"
                   title="Refresh dashboard data"
                   class="inline-flex items-center px-2.5 py-1.5 text-xs font-medium text-slate-300 bg-slate-800/80 hover:bg-slate-700 hover:text-white rounded-lg border border-slate-700/60 transition shadow-sm group">
                    <svg class="w-3.5 h-3.5 mr-1 text-slate-400 group-hover:rotate-180 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span class="hidden sm:inline">Refresh</span>
                </a>

                <!-- API Health Badge -->
                @php
                    $apiHealthy = $metrics['apiHealth']['healthy'] ?? true;
                @endphp
                <span class="inline-flex items-center text-[11px] sm:text-xs font-medium {{ $apiHealthy ? 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20' : 'text-amber-400 bg-amber-500/10 border-amber-500/20' }} px-2.5 py-1 rounded-full border" title="Database PDO & Storage Writability Check">
                    <span class="w-2 h-2 rounded-full {{ $apiHealthy ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400' }} mr-1.5"></span>
                    <span>API {{ $apiHealthy ? 'Operational' : 'Degraded' }}</span>
                </span>

                <!-- SMTP Health Badge -->
                @php
                    $smtpHealthy = $metrics['smtpHealth']['healthy'] ?? true;
                @endphp
                <span class="hidden sm:inline-flex items-center text-xs font-medium {{ $smtpHealthy ? 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20' : 'text-amber-400 bg-amber-500/10 border-amber-500/20' }} px-2.5 py-1 rounded-full border" title="{{ $metrics['smtpHealth']['reason'] ?? 'SMTP Status' }}">
                    <span class="w-2 h-2 rounded-full {{ $smtpHealthy ? 'bg-emerald-400' : 'bg-amber-400' }} mr-1.5"></span>
                    <span>SMTP {{ $smtpHealthy ? 'Ready' : 'Attention' }}</span>
                </span>

                <!-- Date & Timezone -->
                <span class="hidden lg:inline text-xs text-slate-400 font-mono">
                    {{ now()->setTimezone(config('app.timezone', 'Asia/Kolkata'))->format('D, M d · h:i A') }} ({{ config('app.timezone', 'Asia/Kolkata') }})
                </span>

                <!-- Admin Avatar Quick Access in Header -->
                @auth('admin')
                @php
                    $headerAdmin = auth('admin')->user();
                @endphp
                <a href="{{ route('admin.profile.index') }}" title="Manage Profile: {{ $headerAdmin->effective_name }}" class="inline-flex items-center p-0.5 rounded-full ring-2 ring-emerald-500/30 hover:ring-emerald-400 transition">
                    @if($headerAdmin->avatar_url)
                        <img src="{{ $headerAdmin->avatar_url }}" alt="{{ $headerAdmin->effective_name }}" class="w-8 h-8 rounded-full object-cover">
                    @else
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white font-bold text-xs">
                            {{ $headerAdmin->initials }}
                        </div>
                    @endif
                </a>
                @endauth
            </div>
        </header>

        <!-- Flash Messages -->
        @if(session('status'))
        <div class="mx-4 sm:mx-8 mt-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm flex items-center shadow-lg">
            <svg class="w-5 h-5 mr-3 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="mx-4 sm:mx-8 mt-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-300 text-sm shadow-lg">
            <div class="flex items-center mb-1 font-semibold text-red-400">
                <svg class="w-5 h-5 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                There were issues with your submission:
            </div>
            <ul class="list-disc list-inside ml-6 text-xs space-y-1">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Page Content -->
        <main class="flex-1 p-4 sm:p-8">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="px-4 sm:px-8 py-4 border-t border-slate-800 text-xs text-slate-500 flex flex-col sm:flex-row justify-between items-center gap-2">
            <span>CashBook One &bull; Digital Khata &amp; Cashbook Management System</span>
            <div class="flex items-center space-x-3">
                <span>Domain: barakwebsoft.com</span>
                <span>&bull;</span>
                <span class="text-slate-400 font-mono">PHP {{ PHP_VERSION }}</span>
            </div>
        </footer>
    </div>

    <!-- UI Scripts for Sidebar, Mobile Drawer, and Profile Dropdown -->
    <script>
        function toggleSidebarCollapse() {
            const sidebar = document.getElementById('admin-sidebar');
            const mainContent = document.getElementById('main-content');
            const brandFull = document.getElementById('brand-full');
            const brandMini = document.getElementById('brand-mini');
            const brandBadge = document.getElementById('brand-badge');
            const collapseIcon = document.getElementById('collapse-icon');
            const labels = document.querySelectorAll('.nav-label');
            const userMetas = document.querySelectorAll('.user-meta');

            const isCollapsed = sidebar.classList.contains('w-20');

            if (isCollapsed) {
                // Expand
                sidebar.classList.remove('w-20');
                sidebar.classList.add('w-64');
                mainContent.classList.remove('md:ml-20');
                mainContent.classList.add('md:ml-64');
                brandFull.classList.remove('hidden');
                brandMini.classList.add('hidden');
                brandBadge.classList.remove('hidden');
                collapseIcon.classList.remove('rotate-180');
                labels.forEach(el => el.classList.remove('hidden'));
                userMetas.forEach(el => el.classList.remove('hidden'));
                localStorage.setItem('admin_sidebar_collapsed', 'false');
            } else {
                // Collapse
                sidebar.classList.remove('w-64');
                sidebar.classList.add('w-20');
                mainContent.classList.remove('md:ml-64');
                mainContent.classList.add('md:ml-20');
                brandFull.classList.add('hidden');
                brandMini.classList.remove('hidden');
                brandBadge.classList.add('hidden');
                collapseIcon.classList.add('rotate-180');
                labels.forEach(el => el.classList.add('hidden'));
                userMetas.forEach(el => el.classList.add('hidden'));
                localStorage.setItem('admin_sidebar_collapsed', 'true');
            }
        }

        function toggleMobileSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('mobile-backdrop');
            const isHidden = sidebar.classList.contains('-translate-x-full');

            if (isHidden) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profile-dropdown');
            const chevron = document.getElementById('profile-chevron');
            dropdown.classList.toggle('hidden');
            if (chevron) {
                chevron.classList.toggle('rotate-180');
            }
        }

        // Close dropdown when clicked outside
        document.addEventListener('click', function(e) {
            const trigger = document.getElementById('profile-trigger');
            const dropdown = document.getElementById('profile-dropdown');
            if (trigger && dropdown && !trigger.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
                const chevron = document.getElementById('profile-chevron');
                if (chevron) chevron.classList.remove('rotate-180');
            }
        });

        // Initialize state on load
        document.addEventListener('DOMContentLoaded', function() {
            if (localStorage.getItem('admin_sidebar_collapsed') === 'true' && window.innerWidth >= 768) {
                toggleSidebarCollapse();
            }
        });
    </script>
</body>
</html>
