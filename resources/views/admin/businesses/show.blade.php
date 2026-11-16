@extends('admin.layout')

@section('title', 'Business Details — ' . $business->name)
@section('page_title', 'Business Profile')

@section('content')
<div class="space-y-6 max-w-5xl">
    <!-- Header with Back Link -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.businesses.index') }}" class="text-xs text-slate-400 hover:text-white transition flex items-center">
            &larr; Back to Business List
        </a>
    </div>

    <!-- Business Metadata Card -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl p-6">
        <div class="flex items-start justify-between pb-6 border-b border-slate-800">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 rounded-xl bg-emerald-500/10 text-emerald-400 font-bold flex items-center justify-center border border-emerald-500/20 text-xl">
                    {{ strtoupper(substr($business->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-xl font-bold text-white">{{ $business->name }}</h2>
                    <p class="text-xs text-slate-400 mt-1 font-mono">ID: {{ $business->id }}</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                {{ $business->category ?: 'General Store' }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 pt-6 text-xs">
            <div>
                <span class="text-slate-400 block font-medium">GSTIN</span>
                <span class="text-white font-mono mt-1 block">{{ $business->gstin ?: 'Not Registered' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Currency</span>
                <span class="text-emerald-400 font-bold mt-1 block">{{ $business->currency }} (₹ INR)</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Registered Address</span>
                <span class="text-slate-200 mt-1 block">{{ $business->address ?: '—' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">City / State / Pincode</span>
                <span class="text-white mt-1 block">
                    {{ $business->city ? $business->city . ', ' . $business->state . ' ' . $business->pincode : '—' }}
                </span>
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Creator / Primary Owner</span>
                @if($business->creator)
                    <a href="{{ route('admin.users.show', $business->creator->id) }}" class="text-emerald-400 hover:underline mt-1 block">
                        {{ $business->creator->email }} ({{ $business->creator->name ?: 'Named User' }})
                    </a>
                @else
                    <span class="text-slate-500 mt-1 block">N/A</span>
                @endif
            </div>
            <div>
                <span class="text-slate-400 block font-medium">Registration Date</span>
                <span class="text-white mt-1 block">{{ $business->created_at->format('M d, Y h:i A') }}</span>
            </div>
        </div>
    </div>

    <!-- Business Members Table -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl overflow-hidden shadow-sm">
        <div class="px-6 py-4 border-b border-slate-800">
            <h3 class="text-sm font-semibold text-white">Authorized Business Members &amp; Staff ({{ $business->members->count() }})</h3>
        </div>
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-900 text-slate-400 font-semibold uppercase tracking-wider text-[11px] border-b border-slate-800">
                <tr>
                    <th class="py-3.5 px-6">Member Name / Email</th>
                    <th class="py-3.5 px-6">Role</th>
                    <th class="py-3.5 px-6">Status</th>
                    <th class="py-3.5 px-6">Joined At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse($business->members as $member)
                <tr class="hover:bg-slate-900/50 transition">
                    <td class="py-4 px-6 font-semibold text-white">
                        @if($member->user)
                            <a href="{{ route('admin.users.show', $member->user->id) }}" class="text-emerald-400 hover:underline">
                                {{ $member->user->name ?: $member->user->email }}
                            </a>
                            <p class="text-slate-400 text-[11px] font-normal">{{ $member->user->email }}</p>
                        @else
                            <span class="text-slate-500">Deleted User</span>
                        @endif
                    </td>
                    <td class="py-4 px-6">
                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-800 text-slate-300 capitalize">
                            {{ $member->role }}
                        </span>
                    </td>
                    <td class="py-4 px-6">
                        <span class="px-2 py-0.5 rounded text-[11px] font-medium {{ $member->status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-red-500/10 text-red-400' }}">
                            {{ ucfirst($member->status) }}
                        </span>
                    </td>
                    <td class="py-4 px-6 text-slate-400">
                        {{ $member->created_at->format('M d, Y') }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="py-6 text-center text-slate-500">
                        No members assigned.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
