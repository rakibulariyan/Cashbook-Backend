@extends('admin.layout')

@section('title', 'Admin Profile')
@section('page_title', 'Administrator Profile')

@section('content')
<div class="space-y-6 max-w-5xl">
    <!-- Profile Hero Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl relative overflow-hidden">
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-[#013161] via-[#1688D4] to-emerald-500"></div>

        <div class="flex flex-col sm:flex-row items-center sm:items-start space-y-4 sm:space-y-0 sm:space-x-6">
            <!-- Avatar with Upload Overlay -->
            <div class="relative group shrink-0">
                <div id="avatarContainer" class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden ring-2 ring-emerald-500/30 bg-slate-900 flex items-center justify-center shadow-lg">
                    @if($admin->avatar_url)
                        <img id="avatarImage" src="{{ $admin->avatar_url }}" alt="{{ $admin->name }}" class="w-full h-full object-cover">
                    @else
                        <div id="avatarInitials" class="w-full h-full bg-gradient-to-tr from-[#013161] via-[#044A85] to-emerald-600 flex items-center justify-center text-white text-3xl font-extrabold tracking-tight">
                            {{ $admin->initials }}
                        </div>
                    @endif
                </div>

                <!-- Quick Action Buttons -->
                <div class="mt-2.5 flex items-center justify-center space-x-2">
                    <button type="button" onclick="document.getElementById('avatarFileInput').click()"
                            class="px-2.5 py-1 text-[11px] font-semibold text-slate-300 bg-slate-900 hover:bg-slate-800 border border-slate-700 rounded-lg transition">
                        Change Photo
                    </button>
                    @if($admin->avatar_path)
                    <form action="{{ route('admin.profile.avatar.remove') }}" method="POST" onsubmit="return confirm('Remove your profile photo?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-2 py-1 text-[11px] font-semibold text-red-400 hover:text-red-300 bg-red-500/10 hover:bg-red-500/20 border border-red-500/30 rounded-lg transition" title="Remove photo">
                            Remove
                        </button>
                    </form>
                    @endif
                </div>
            </div>

            <!-- Profile Overview Info -->
            <div class="flex-1 text-center sm:text-left min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-xl sm:text-2xl font-bold text-white tracking-tight truncate">
                            {{ $admin->effective_name }}
                        </h3>
                        @if($admin->display_name && $admin->display_name !== $admin->name)
                            <p class="text-xs text-slate-400">Full Name: {{ $admin->name }}</p>
                        @endif
                    </div>
                    <span class="inline-flex self-center sm:self-start items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                        {{ str_replace('_', ' ', $admin->role) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-4 text-xs text-slate-300">
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                        </svg>
                        <span class="truncate">{{ $admin->email }}</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <span>{{ $admin->phone ?: 'No phone provided' }}</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span>{{ $admin->job_title ?: 'Administrator' }} &bull; {{ $admin->department ?: 'Operations' }}</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Last login: {{ $admin->last_login_at ? $admin->last_login_at->diffForHumans() : 'Current session' }}</span>
                    </div>
                </div>

                @if($admin->bio)
                    <p class="mt-3 text-xs text-slate-400 bg-slate-900/60 border border-slate-800 rounded-xl p-3 leading-relaxed">
                        {{ $admin->bio }}
                    </p>
                @endif
            </div>
        </div>
    </div>

    <!-- Hidden Photo Upload Form with Client-Side Preview Modal -->
    <form id="avatarUploadForm" action="{{ route('admin.profile.avatar.upload') }}" method="POST" enctype="multipart/form-data" class="hidden">
        @csrf
        <input type="file" id="avatarFileInput" name="avatar" accept="image/jpeg,image/png,image/webp" onchange="handleAvatarSelected(event)">
    </form>

    <!-- Photo Crop / Confirmation Modal -->
    <div id="cropModal" class="fixed inset-0 bg-slate-950/80 z-50 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 max-w-md w-full shadow-2xl">
            <h3 class="text-base font-bold text-white mb-2">Confirm Profile Photo</h3>
            <p class="text-xs text-slate-400 mb-4">Preview before saving. Photo will be scaled and optimized (Max 2MB, JPG/PNG/WebP).</p>

            <div class="flex justify-center mb-5">
                <div class="w-36 h-36 rounded-2xl overflow-hidden ring-4 ring-emerald-500/40 bg-black flex items-center justify-center shadow-xl">
                    <img id="modalPreviewImg" src="" alt="Preview" class="w-full h-full object-cover">
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <button type="button" onclick="cancelAvatarUpload()"
                        class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-xl transition">
                    Cancel
                </button>
                <button type="button" onclick="submitAvatarForm()"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-xl transition shadow-lg shadow-emerald-900/30">
                    Save Profile Photo
                </button>
            </div>
        </div>
    </div>

    <!-- Personal Information Form -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex items-center justify-between mb-6 border-b border-slate-800 pb-4">
            <div>
                <h3 class="text-lg font-bold text-white">Personal Information</h3>
                <p class="text-xs text-slate-400 mt-0.5">Manage your display name, contact phone, department, and bio.</p>
            </div>
        </div>

        <form action="{{ route('admin.profile.update') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Full Name -->
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Full Legal Name <span class="text-red-400">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name', $admin->name) }}" required
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <!-- Display Name -->
                <div>
                    <label for="display_name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Display / Preferred Name
                    </label>
                    <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $admin->display_name) }}"
                           placeholder="e.g. Ariyan"
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <!-- Phone Number -->
                <div>
                    <label for="phone" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Phone Number
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $admin->phone) }}"
                           placeholder="+91 98765 43210"
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <!-- Job Title -->
                <div>
                    <label for="job_title" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Job Title
                    </label>
                    <input type="text" id="job_title" name="job_title" value="{{ old('job_title', $admin->job_title) }}"
                           placeholder="Lead Systems Architect"
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <!-- Department -->
                <div>
                    <label for="department" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Department
                    </label>
                    <input type="text" id="department" name="department" value="{{ old('department', $admin->department) }}"
                           placeholder="Operations &amp; Security"
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <!-- Role (Read Only) -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Role &amp; Permissions Level
                    </label>
                    <input type="text" disabled value="{{ strtoupper(str_replace('_', ' ', $admin->role)) }}"
                           class="w-full px-4 py-2.5 bg-slate-950/60 border border-slate-800 rounded-xl text-slate-400 text-sm cursor-not-allowed">
                    <p class="text-[11px] text-slate-500 mt-1">Role assignments can only be modified by Super Administrators.</p>
                </div>
            </div>

            <!-- Bio -->
            <div>
                <label for="bio" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                    Professional Bio
                </label>
                <textarea id="bio" name="bio" rows="3"
                          placeholder="Brief description of responsibilities and area of administrative oversight..."
                          class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">{{ old('bio', $admin->bio) }}</textarea>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-xl transition shadow-lg shadow-emerald-950/40">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Email Address Management (Requires Verification) -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-4">
            <div>
                <h3 class="text-lg font-bold text-white">Administrator Email Address</h3>
                <p class="text-xs text-slate-400 mt-0.5">Changing your email address requires confirmation of your current password and OTP verification to the new inbox.</p>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-slate-950 border border-slate-800 rounded-xl gap-3">
            <div>
                <p class="text-xs text-slate-400 uppercase font-semibold">Current Active Email</p>
                <p class="text-sm font-semibold text-white mt-0.5 font-mono">{{ $admin->email }}</p>
            </div>
            <button type="button" onclick="openEmailChangeModal()"
                    class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-xl border border-slate-700 transition">
                Change Email Address
            </button>
        </div>

        <!-- Inline Verification Step if challenge in progress -->
        @if(session('admin_email_change_challenge_id') && session('admin_email_change_new_email'))
        <div class="mt-5 p-5 bg-emerald-500/10 border border-emerald-500/30 rounded-xl">
            <h4 class="text-sm font-bold text-emerald-300 mb-1">Verify New Email: {{ session('admin_email_change_new_email') }}</h4>
            <p class="text-xs text-slate-300 mb-4">Enter the 6-digit verification code sent to your new email address to complete the update.</p>

            <form action="{{ route('admin.profile.email.verify-otp') }}" method="POST" class="flex flex-col sm:flex-row items-center gap-3">
                @csrf
                <input type="hidden" name="challenge_id" value="{{ session('admin_email_change_challenge_id') }}">
                <input type="hidden" name="new_email" value="{{ session('admin_email_change_new_email') }}">

                <input type="text" name="otp" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" placeholder="6-Digit OTP"
                       class="w-full sm:w-48 text-center px-4 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono font-bold tracking-widest text-lg">

                <button type="submit"
                        class="w-full sm:w-auto px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-xl transition">
                    Confirm Email Change
                </button>
            </form>
        </div>
        @endif
    </div>

    <!-- Email Change Modal -->
    <div id="emailModal" class="fixed inset-0 bg-slate-950/80 z-50 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-7 max-w-md w-full shadow-2xl">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-white">Change Administrator Email</h3>
                <button type="button" onclick="closeEmailChangeModal()" class="text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.profile.email.request-otp') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="new_email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        New Email Address
                    </label>
                    <input type="email" id="new_email" name="new_email" required placeholder="newadmin@barakwebsoft.com"
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                        Confirm Current Password
                    </label>
                    <input type="password" id="current_pw_email" name="password" required placeholder="••••••••••••"
                           class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                </div>

                <div class="flex justify-end space-x-3 pt-2">
                    <button type="button" onclick="closeEmailChangeModal()"
                            class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-xl transition shadow-lg shadow-emerald-900/30">
                        Send Verification Code
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function handleAvatarSelected(event) {
        const file = event.target.files[0];
        if (!file) return;

        // Size check (max 2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('Image exceeds maximum allowed size of 2MB.');
            event.target.value = '';
            return;
        }

        // Preview in modal
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('modalPreviewImg').src = e.target.result;
            document.getElementById('cropModal').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    function cancelAvatarUpload() {
        document.getElementById('cropModal').classList.add('hidden');
        document.getElementById('avatarFileInput').value = '';
    }

    function submitAvatarForm() {
        document.getElementById('cropModal').classList.add('hidden');
        document.getElementById('avatarUploadForm').submit();
    }

    function openEmailChangeModal() {
        document.getElementById('emailModal').classList.remove('hidden');
    }

    function closeEmailChangeModal() {
        document.getElementById('emailModal').classList.add('hidden');
    }
</script>
@endsection
