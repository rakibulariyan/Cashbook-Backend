@extends('admin.layout')

@section('title', 'User Management')
@section('page_title', 'User Management')

@section('content')
<div class="space-y-6">
    <!-- Filter Bar -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col md:flex-row gap-4 items-center justify-between">
            <div class="flex-1 flex gap-3 w-full">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Search by name, email, or phone..."
                       class="flex-1 px-4 py-2 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">

                <select name="status"
                        class="px-3 py-2 bg-slate-900 border border-slate-700 rounded-lg text-white text-xs focus:outline-none focus:border-emerald-500">
                    <option value="">All Statuses</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>

                <button type="submit"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-medium text-xs rounded-lg transition">
                    Filter
                </button>
            </div>

            @if($search || $status)
            <a href="{{ route('admin.users.index') }}" class="text-xs text-slate-400 hover:text-white underline">
                Clear filters
            </a>
            @endif
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl overflow-hidden shadow-xl">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-900/80 text-slate-400 uppercase font-semibold border-b border-slate-800">
                <tr>
                    <th class="px-6 py-4">User Identifier</th>
                    <th class="px-6 py-4">Auth Identities</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Businesses</th>
                    <th class="px-6 py-4">Registered</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse($users as $user)
                <tr class="hover:bg-slate-900/40 transition">
                    <td class="px-6 py-4">
                        <div class="font-medium text-white">
                            {{ $user->email ?: $user->phone }}
                        </div>
                        @if($user->name)
                        <div class="text-[11px] text-slate-400 mt-0.5">{{ $user->name }}</div>
                        @endif
                        <div class="text-[10px] font-mono text-slate-500 mt-0.5">{{ substr($user->id, 0, 13) }}...</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center space-x-1.5">
                            @foreach($user->identities as $id)
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold uppercase {{ $id->provider === 'google' ? 'bg-blue-500/10 text-blue-400 border border-blue-500/20' : 'bg-slate-800 text-slate-300' }}">
                                {{ $id->provider }}
                            </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2.5 py-1 rounded text-[11px] font-semibold {{ $user->status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                            {{ ucfirst($user->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <span class="text-slate-300 font-medium">{{ $user->businesses_count }}</span>
                    </td>
                    <td class="px-6 py-4 text-slate-400">
                        {{ $user->created_at->format('M d, Y') }}
                        <div class="text-[11px] text-slate-500">{{ $user->created_at->diffForHumans() }}</div>
                    </td>
                    <td class="px-6 py-4 text-right space-x-2">
                        <a href="{{ route('admin.users.show', $user->id) }}"
                           class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium transition inline-block">
                            View
                        </a>

                        <form action="{{ route('admin.users.toggle-status', $user->id) }}" method="POST" class="inline-block"
                              onsubmit="return confirm('Are you sure you want to {{ $user->status === 'active' ? 'suspend' : 'activate' }} this user?');">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $user->status === 'active' ? 'bg-red-500/10 hover:bg-red-500/20 text-red-400 border border-red-500/20' : 'bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-400 border border-emerald-500/20' }}">
                                {{ $user->status === 'active' ? 'Suspend' : 'Activate' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                        No users found matching current filters.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        @if($users->hasPages())
        <div class="p-4 border-t border-slate-800">
            {{ $users->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
