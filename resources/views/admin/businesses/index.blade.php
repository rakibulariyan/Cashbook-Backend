@extends('admin.layout')

@section('title', 'Business Management')
@section('page_title', 'Registered Merchant Businesses')

@section('content')
<div class="space-y-6">
    <!-- Search & Filter Controls -->
    <div class="flex flex-col sm:flex-row gap-4 items-center justify-between">
        <form method="GET" action="{{ route('admin.businesses.index') }}" class="flex-1 flex gap-3 max-w-lg">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Search by business name, category, GSTIN, or city..."
                   class="w-full bg-slate-900 border border-slate-800 rounded-lg px-4 py-2 text-sm text-white focus:outline-none focus:border-emerald-500">
            <button type="submit"
                    class="bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs px-4 py-2 rounded-lg transition">
                Search
            </button>
            @if(!empty($search))
            <a href="{{ route('admin.businesses.index') }}"
               class="bg-slate-800/50 hover:bg-slate-800 text-slate-400 font-semibold text-xs px-3 py-2 rounded-lg transition flex items-center">
                Clear
            </a>
            @endif
        </form>

        <div class="text-xs text-slate-400">
            Showing {{ $businesses->firstItem() ?? 0 }}–{{ $businesses->lastItem() ?? 0 }} of {{ $businesses->total() }} businesses
        </div>
    </div>

    <!-- Businesses Table -->
    <div class="bg-slate-950 border border-slate-800 rounded-xl overflow-hidden shadow-sm">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-900 text-slate-400 font-semibold uppercase tracking-wider text-[11px] border-b border-slate-800">
                <tr>
                    <th class="py-3.5 px-6">Business Name</th>
                    <th class="py-3.5 px-6">Category</th>
                    <th class="py-3.5 px-6">Owner / Creator</th>
                    <th class="py-3.5 px-6">Location</th>
                    <th class="py-3.5 px-6">GSTIN</th>
                    <th class="py-3.5 px-6">Members</th>
                    <th class="py-3.5 px-6">Created At</th>
                    <th class="py-3.5 px-6 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse($businesses as $b)
                <tr class="hover:bg-slate-900/50 transition">
                    <td class="py-4 px-6 font-semibold text-white">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 font-bold flex items-center justify-center border border-emerald-500/20 text-xs">
                                {{ strtoupper(substr($b->name, 0, 1)) }}
                            </div>
                            <span class="truncate max-w-xs">{{ $b->name }}</span>
                        </div>
                    </td>
                    <td class="py-4 px-6">
                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-800 text-slate-300">
                            {{ $b->category ?: 'General' }}
                        </span>
                    </td>
                    <td class="py-4 px-6">
                        @if($b->creator)
                            <a href="{{ route('admin.users.show', $b->creator->id) }}" class="text-emerald-400 hover:underline">
                                {{ $b->creator->email }}
                            </a>
                        @else
                            <span class="text-slate-500">N/A</span>
                        @endif
                    </td>
                    <td class="py-4 px-6 text-slate-300">
                        {{ $b->city ? $b->city . ($b->state ? ', ' . $b->state : '') : '—' }}
                    </td>
                    <td class="py-4 px-6 font-mono text-[11px] text-slate-400">
                        {{ $b->gstin ?: '—' }}
                    </td>
                    <td class="py-4 px-6 text-slate-400">
                        {{ $b->members_count }}
                    </td>
                    <td class="py-4 px-6 text-slate-400">
                        {{ $b->created_at->format('M d, Y') }}
                    </td>
                    <td class="py-4 px-6 text-right">
                        <a href="{{ route('admin.businesses.show', $b->id) }}"
                           class="text-xs text-emerald-400 hover:text-emerald-300 font-medium">
                            View &rarr;
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="py-8 text-center text-slate-500">
                        No businesses registered yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div>
        {{ $businesses->links() }}
    </div>
</div>
@endsection
