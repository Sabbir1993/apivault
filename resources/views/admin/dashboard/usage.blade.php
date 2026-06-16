@extends('admin.dashboard.layout')

@section('dashboard_content')
<div class="w-full flex flex-col pt-0 pb-6 px-2 md:px-0">
    <div class="flex justify-between items-center mb-6 hidden md:flex">
        <h1 class="text-2xl font-bold text-text-main">User Usage Matrix</h1>
    </div>

    <!-- Filter Card -->
    <div class="bg-card border border-border-theme rounded-lg p-4 mb-6 shadow">
        <form method="GET" action="{{ route('admin.dashboard.usage') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-medium text-text-dim mb-1">User Name</label>
                <input type="text" name="user_name" value="{{ request('user_name') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by user name">
            </div>
            <div>
                <label class="block text-xs font-medium text-text-dim mb-1">User Email</label>
                <input type="text" name="email" value="{{ request('email') }}" class="w-full bg-app border border-border-theme text-text-main text-sm rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Filter by email">
            </div>
            <div>
                <button type="submit" class="w-full bg-accent hover:bg-accent-hover text-white text-sm font-medium rounded px-4 py-2 transition-colors">
                    Filter Usage
                </button>
            </div>
        </form>
    </div>

    <!-- Chart Area -->
    <div class="bg-card border border-border-theme rounded-lg p-6 mb-6 shadow">
        <h2 class="text-lg font-bold text-text-main mb-4">Module Usage Chart</h2>
        <div class="w-full h-80">
            <canvas id="usageChart"></canvas>
        </div>
    </div>

    <!-- Usage Data Table -->
    <div class="bg-card border border-border-theme rounded-lg overflow-hidden shadow">
        <div class="p-4 border-b border-border-theme bg-app">
            <h3 class="text-md font-bold text-text-main">Detailed Audit Data</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border-theme">
                <thead class="bg-app">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-l border-border-theme">Last Activity</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider border-l border-border-theme">Workspaces</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider border-l border-border-theme">Collections</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider border-l border-border-theme">Requests</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-text-dim uppercase tracking-wider border-l border-border-theme">Request Inits</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-theme">
                    @forelse($matrixData as $data)
                        <tr class="border-b border-border-theme last:border-b-0 hover:bg-accent/5 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap border-r border-border-theme last:border-r-0">
                                <div class="flex items-center space-x-3">
                                    <div class="h-8 w-8 rounded-full bg-accent/20 flex items-center justify-center text-sm font-bold text-accent">
                                        {{ substr($data['user'], 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-text-main">{{ $data['user'] }}</div>
                                        <div class="text-xs text-text-dim">{{ $data['email'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim border-r border-border-theme last:border-r-0">
                                {{ $data['last_activity'] ? \Carbon\Carbon::parse($data['last_activity'])->diffForHumans() : 'Never' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center border-r border-border-theme last:border-r-0">
                                @if($data['workspaces'] > 0)
                                    <span class="px-2 py-1 rounded-sm bg-emerald-500/10 text-emerald-400 font-mono">{{ $data['workspaces'] }}</span>
                                @else
                                    <span class="text-text-dim opacity-50">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center border-r border-border-theme last:border-r-0">
                                @if($data['collections'] > 0)
                                    <span class="px-2 py-1 rounded-sm bg-amber-500/10 text-amber-400 font-mono">{{ $data['collections'] }}</span>
                                @else
                                    <span class="text-text-dim opacity-50">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center border-r border-border-theme last:border-r-0">
                                @if($data['requests'] > 0)
                                    <span class="px-2 py-1 rounded-sm bg-pink-500/10 text-pink-400 font-mono">{{ $data['requests'] }}</span>
                                @else
                                    <span class="text-text-dim opacity-50">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center font-bold border-r border-border-theme last:border-r-0 text-white bg-accent/5">
                                {{ $data['request_inits'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-text-dim text-sm italic">
                                No usage data found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const rawData = @json($matrixData);

    const labels = rawData.map(d => d.user);

    const datasets = [
        {
            label: 'Request Inits',
            data: rawData.map(d => d.request_inits),
            backgroundColor: 'rgba(255, 255, 255, 0.8)',
            borderColor: '#ffffff',
            borderWidth: 1,
            borderRadius: 4
        },
        {
            label: 'Workspaces',
            data: rawData.map(d => d.workspaces),
            backgroundColor: 'rgba(16, 185, 129, 0.8)',
            borderColor: 'rgba(16, 185, 129, 1)',
            borderWidth: 1,
            borderRadius: 4
        },
        {
            label: 'Requests',
            data: rawData.map(d => d.requests),
            backgroundColor: 'rgba(236, 72, 153, 0.8)',
            borderColor: 'rgba(236, 72, 153, 1)',
            borderWidth: 1,
            borderRadius: 4
        },
        {
            label: 'Collections',
            data: rawData.map(d => d.collections),
            backgroundColor: 'rgba(245, 158, 11, 0.8)',
            borderColor: 'rgba(245, 158, 11, 1)',
            borderWidth: 1,
            borderRadius: 4
        }
    ];

    const ctx = document.getElementById('usageChart').getContext('2d');
    
    if(window.usageMatrixChart) window.usageMatrixChart.destroy();

    window.usageMatrixChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: '#d1d5db',
                        font: { family: "'Figtree', sans-serif" }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(37, 37, 38, 0.9)',
                    titleColor: '#ffffff',
                    bodyColor: '#d1d5db',
                    borderColor: '#333333',
                    borderWidth: 1
                }
            },
            scales: {
                x: {
                    stacked: false,
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)',
                        borderColor: 'transparent'
                    },
                    ticks: {
                        color: '#9ca3af',
                        font: { family: "'Figtree', sans-serif" }
                    }
                },
                y: {
                    stacked: false,
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)',
                        borderColor: 'transparent'
                    },
                    ticks: {
                        color: '#9ca3af',
                        font: { family: "'Figtree', sans-serif" }
                    }
                }
            }
        }
    });
});
</script>
@endsection
