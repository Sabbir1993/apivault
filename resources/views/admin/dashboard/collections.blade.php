@extends('admin.dashboard.layout')

@section('dashboard_content')
<div class="w-full flex flex-col pt-0 pb-6 px-2 md:px-0">
    <div class="flex justify-between items-center mb-6 hidden md:flex">
        <h1 class="text-2xl font-bold text-text-main">Collection List</h1>
    </div>

    <!-- Filter Card -->
    <div class="bg-card border border-border-theme rounded-lg p-4 mb-6 shadow">
        <form method="GET" action="{{ route('admin.dashboard.collections') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-text-dim mb-1">Collection Name</label>
                <input type="text" name="name" value="{{ request('name') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by collection name">
            </div>
            <div>
                <label class="block text-xs font-medium text-text-dim mb-1">Owner Name</label>
                <input type="text" name="owner" value="{{ request('owner') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by owner name">
            </div>
            <div>
                <label class="block text-xs font-medium text-text-dim mb-1">Request URL</label>
                <input type="text" name="url" value="{{ request('url') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by request URL">
            </div>
            <div>
                <button type="submit" class="w-full bg-accent hover:bg-accent-hover text-white text-sm font-medium rounded px-4 py-2 transition-colors">
                    Filter Collections
                </button>
            </div>
        </form>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="bg-card border border-border-theme rounded-lg p-4 flex items-center shadow">
            <div class="p-3 rounded-full bg-green-500/20 text-green-400 mr-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div>
                <p class="text-xs text-text-dim font-medium uppercase tracking-wider">Active Collections</p>
                <p class="text-2xl font-bold text-text-main">{{ $activeCollections }}</p>
            </div>
        </div>
        <div class="bg-card border border-border-theme rounded-lg p-4 flex items-center shadow">
            <div class="p-3 rounded-full bg-accent/20 text-accent mr-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
            </div>
            <div>
                <p class="text-xs text-text-dim font-medium uppercase tracking-wider">Total Collections</p>
                <p class="text-2xl font-bold text-text-main">{{ $totalCollections }}</p>
            </div>
        </div>
    </div>

    @php
        $currentSort = request('sort_by', 'created_at');
        $currentDir = request('sort_dir', 'desc');
        $baseParams = request()->except(['sort_by', 'sort_dir']);
    @endphp

    <div class="bg-card border border-border-theme rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border-theme">
                <thead class="bg-app">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">
                            <a href="{{ route('admin.dashboard.collections', array_merge($baseParams, ['sort_by' => 'name', 'sort_dir' => ($currentSort === 'name' && $currentDir === 'asc') ? 'desc' : 'asc'])) }}" class="flex items-center space-x-1 hover:text-text-main transition-colors">
                                <span>Collection Name</span>
                                @if($currentSort === 'name')
                                    <svg class="w-3 h-3 {{ $currentDir === 'asc' ? '' : 'rotate-180' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M5.293 7.707a1 1 0 011.414 0L10 11l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/></svg>
                                @endif
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Owned User</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider">
                            <a href="{{ route('admin.dashboard.collections', array_merge($baseParams, ['sort_by' => 'shared_users_count', 'sort_dir' => ($currentSort === 'shared_users_count' && $currentDir === 'asc') ? 'desc' : 'asc'])) }}" class="inline-flex items-center space-x-1 hover:text-text-main transition-colors">
                                <span>Shared Users</span>
                                @if($currentSort === 'shared_users_count')
                                    <svg class="w-3 h-3 {{ $currentDir === 'asc' ? '' : 'rotate-180' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M5.293 7.707a1 1 0 011.414 0L10 11l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/></svg>
                                @endif
                            </a>
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider">
                            <a href="{{ route('admin.dashboard.collections', array_merge($baseParams, ['sort_by' => 'total_directories', 'sort_dir' => ($currentSort === 'total_directories' && $currentDir === 'asc') ? 'desc' : 'asc'])) }}" class="inline-flex items-center space-x-1 hover:text-text-main transition-colors">
                                <span>Total Directories</span>
                                @if($currentSort === 'total_directories')
                                    <svg class="w-3 h-3 {{ $currentDir === 'asc' ? '' : 'rotate-180' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M5.293 7.707a1 1 0 011.414 0L10 11l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/></svg>
                                @endif
                            </a>
                        </th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider">
                            <a href="{{ route('admin.dashboard.collections', array_merge($baseParams, ['sort_by' => 'total_requests_count', 'sort_dir' => ($currentSort === 'total_requests_count' && $currentDir === 'asc') ? 'desc' : 'asc'])) }}" class="inline-flex items-center space-x-1 hover:text-text-main transition-colors">
                                <span>Total Requests</span>
                                @if($currentSort === 'total_requests_count')
                                    <svg class="w-3 h-3 {{ $currentDir === 'asc' ? '' : 'rotate-180' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M5.293 7.707a1 1 0 011.414 0L10 11l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/></svg>
                                @endif
                            </a>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">
                            <a href="{{ route('admin.dashboard.collections', array_merge($baseParams, ['sort_by' => 'created_at', 'sort_dir' => ($currentSort === 'created_at' && $currentDir === 'asc') ? 'desc' : 'asc'])) }}" class="flex items-center space-x-1 hover:text-text-main transition-colors">
                                <span>Created</span>
                                @if($currentSort === 'created_at')
                                    <svg class="w-3 h-3 {{ $currentDir === 'asc' ? '' : 'rotate-180' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M5.293 7.707a1 1 0 011.414 0L10 11l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/></svg>
                                @endif
                            </a>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-theme">
                    @forelse($collections as $collection)
                        <tr class="border-b border-border-theme last:border-b-0 hover:bg-accent/5 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main font-medium border-r border-border-theme last:border-r-0">
                                {{ $collection->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim border-r border-border-theme last:border-r-0">
                                <div class="flex items-center space-x-2">
                                    <div class="h-6 w-6 rounded-full bg-accent/20 flex items-center justify-center text-xs font-bold text-accent">
                                        {{ substr($collection->owner->name ?? '?', 0, 1) }}
                                    </div>
                                    <span>{{ $collection->owner->name ?? 'Unknown' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main text-center border-r border-border-theme last:border-r-0">
                                <span class="px-2 py-1 rounded bg-blue-500/10 text-blue-400 font-semibold">{{ $collection->shared_users_count }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main text-center border-r border-border-theme last:border-r-0">
                                <span class="px-2 py-1 rounded bg-yellow-500/10 text-yellow-400 font-semibold">{{ $collection->total_directories }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main text-center border-r border-border-theme last:border-r-0">
                                <span class="px-2 py-1 rounded bg-green-500/10 text-green-400 font-semibold">{{ $collection->total_requests_count }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim border-r border-border-theme last:border-r-0">
                                {{ $collection->created_at->format('M d, Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-text-dim text-sm italic">
                                No parent collections found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($collections->hasPages())
            <div class="bg-app px-4 py-3 border-t border-border-theme">
                {{ $collections->links('vendor.pagination.custom') }}
            </div>
        @endif
    </div>
</div>
@endsection
