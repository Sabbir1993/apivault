@extends('admin.dashboard.layout')

@section('dashboard_content')
    <div class="w-full flex flex-col p-6 bg-app" x-data="activityDashboard({{ $user->id }})">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-text-main">
                Activity Dashboard: <span class="text-accent">{{ $user->name }}</span>
            </h1>
            <a href="{{ route('admin.users.index') }}" class="text-text-dim hover:text-text-main text-sm transition-colors">
                &larr; Back to Users
            </a>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-card border border-border-theme rounded-lg p-6 shadow-sm">
                <div class="text-text-dim text-sm font-medium uppercase tracking-wider mb-2">Total Request Hits</div>
                <div class="text-3xl font-bold text-text-main line-clamp-1 truncate">{{ $totalRequestHits }}</div>
            </div>
            <div class="bg-card border border-border-theme rounded-lg p-6 shadow-sm">
                <div class="text-text-dim text-sm font-medium uppercase tracking-wider mb-2">Requests Owned</div>
                <div class="text-3xl font-bold text-text-main line-clamp-1 truncate">{{ $totalRequestsOwned }}</div>
            </div>
            <div class="bg-card border border-border-theme rounded-lg p-6 shadow-sm">
                <div class="text-text-dim text-sm font-medium uppercase tracking-wider mb-2">Collections Owned</div>
                <div class="text-3xl font-bold text-text-main line-clamp-1 truncate">{{ $totalCollectionsOwned }}</div>
            </div>
            <div class="bg-card border border-border-theme rounded-lg p-6 shadow-sm">
                <div class="text-text-dim text-sm font-medium uppercase tracking-wider mb-2">Shared Collections</div>
                <div class="text-3xl font-bold text-text-main line-clamp-1 truncate">{{ $totalSharedCollections }}</div>
            </div>
        </div>

        <!-- Chart -->
        <div class="bg-card border border-border-theme rounded-lg p-6 mb-8 shadow-sm">
            <h3 class="text-lg font-bold text-text-main mb-4">Request Activity (Last 7 Days)</h3>
            <div class="h-64">
                <canvas id="activityChart"></canvas>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Requests -->
            <div class="bg-card border border-border-theme rounded-lg overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-border-theme flex justify-between items-center bg-app/50">
                    <h3 class="text-lg font-bold text-text-main">Recent Requests</h3>
                    <span class="text-text-dim text-sm opacity-70" x-text="requestLogs.pagination ? `Showing ${requestLogs.pagination.from || 0} to ${requestLogs.pagination.to || 0} of ${requestLogs.pagination.total} results` : ''"></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-theme border-collapse">
                        <thead class="bg-app">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Method</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">URL</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Root Collection</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Workspace</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-theme">
                            <template x-if="requestLogs.loading">
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500 text-sm">Loading...</td>
                                </tr>
                            </template>
                            <template x-if="!requestLogs.loading && requestLogs.data.length === 0">
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500 text-sm">No recent requests</td>
                                </tr>
                            </template>
                            <template x-for="log in requestLogs.data" :key="log.id">
                                <tr class="hover:bg-accent/5 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold border-r border-border-theme" :class="getMethodColor(log.method)" x-text="log.method"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main opacity-80 truncate max-w-xs border-r border-border-theme" :title="log.url" x-text="log.url"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim border-r border-border-theme" x-text="log.root_collection"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim border-r border-border-theme" x-text="log.workspace"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim opacity-70 border-r border-border-theme" x-text="log.time"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <button @click="showModal = true; modalData = log; activeTab = 'headers'" class="text-text-dim hover:text-text-main transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4 border-t border-border-theme flex justify-end space-x-2 bg-app/30" x-show="requestLogs.pagination && requestLogs.pagination.last_page > 1">
                    <button @click="fetchRequestLogs(requestLogs.pagination.current_page - 1)" :disabled="requestLogs.pagination.current_page <= 1" class="px-3 py-1 text-sm rounded bg-app border border-border-theme text-text-dim hover:bg-card hover:text-text-main transition-colors disabled:opacity-30 disabled:cursor-not-allowed">&lt;</button>
                    <template x-for="(page, index) in getPaginationPages(requestLogs.pagination)" :key="index">
                        <div class="inline-block">
                            <span x-show="page === '...'" class="px-3 py-1 text-sm text-text-dim">...</span>
                            <button x-show="page !== '...'" @click="fetchRequestLogs(page)" :class="page === requestLogs.pagination.current_page ? 'bg-accent text-white border-accent' : 'bg-app text-text-dim border-border-theme hover:bg-card hover:text-text-main'" class="px-3 py-1 text-sm rounded border transition-colors" x-text="page"></button>
                        </div>
                    </template>
                    <button @click="fetchRequestLogs(requestLogs.pagination.current_page + 1)" :disabled="requestLogs.pagination.current_page >= requestLogs.pagination.last_page" class="px-3 py-1 text-sm rounded bg-app border border-border-theme text-text-dim hover:bg-card hover:text-text-main transition-colors disabled:opacity-30 disabled:cursor-not-allowed">&gt;</button>
                </div>
            </div>

            <!-- Audit Logs -->
            <div class="bg-card border border-border-theme rounded-lg overflow-hidden shadow-sm">
                <div class="px-6 py-4 border-b border-border-theme flex justify-between items-center bg-app/50">
                    <h3 class="text-lg font-bold text-text-main">Audit Log</h3>
                    <span class="text-text-dim text-sm opacity-70" x-text="auditLogs.pagination ? `Showing ${auditLogs.pagination.from || 0} to ${auditLogs.pagination.to || 0} of ${auditLogs.pagination.total} results` : ''"></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border-theme border-collapse">
                        <thead class="bg-app">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Action</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Model Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Target</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Time</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-theme">
                            <template x-if="auditLogs.loading">
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500 text-sm">Loading...</td>
                                </tr>
                            </template>
                            <template x-if="!auditLogs.loading && auditLogs.data.length === 0">
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500 text-sm">No audit logs</td>
                                </tr>
                            </template>
                            <template x-for="log in auditLogs.data" :key="log.id">
                                <tr class="hover:bg-accent/5 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-main opacity-80 capitalize border-r border-border-theme" x-text="log.action"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-accent border-r border-border-theme font-medium" x-text="log.model_type"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim border-r border-border-theme" x-text="log.target"></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-text-dim opacity-70" x-text="log.time"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="px-6 py-4 border-t border-border-theme flex justify-end space-x-2 bg-app/30" x-show="auditLogs.pagination && auditLogs.pagination.last_page > 1">
                    <button @click="fetchAuditLogs(auditLogs.pagination.current_page - 1)" :disabled="auditLogs.pagination.current_page <= 1" class="px-3 py-1 text-sm rounded bg-app border border-border-theme text-text-dim hover:bg-card hover:text-text-main transition-colors disabled:opacity-30 disabled:cursor-not-allowed">&lt;</button>
                    <template x-for="(page, index) in getPaginationPages(auditLogs.pagination)" :key="index">
                        <div class="inline-block">
                            <span x-show="page === '...'" class="px-3 py-1 text-sm text-text-dim">...</span>
                            <button x-show="page !== '...'" @click="fetchAuditLogs(page)" :class="page === auditLogs.pagination.current_page ? 'bg-accent text-white border-accent' : 'bg-app text-text-dim border-border-theme hover:bg-card hover:text-text-main'" class="px-3 py-1 text-sm rounded border transition-colors" x-text="page"></button>
                        </div>
                    </template>
                    <button @click="fetchAuditLogs(auditLogs.pagination.current_page + 1)" :disabled="auditLogs.pagination.current_page >= auditLogs.pagination.last_page" class="px-3 py-1 text-sm rounded bg-app border border-border-theme text-text-dim hover:bg-card hover:text-text-main transition-colors disabled:opacity-30 disabled:cursor-not-allowed">&gt;</button>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div x-show="showModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity" aria-hidden="true" @click="showModal = false"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="showModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-border-theme">
                    <div class="bg-app px-4 py-3 border-b border-border-theme flex justify-between items-center">
                        <h3 class="text-lg leading-6 font-medium text-white" id="modal-title">
                            <span x-text="modalData.method" class="font-bold mr-2" :class="getMethodColor(modalData.method)"></span>
                            <span x-text="modalData.url" class="text-gray-300 text-sm"></span>
                        </h3>
                        <button @click="showModal = false" class="text-gray-400 hover:text-white">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <div class="px-4 py-4">
                        <!-- Tabs -->
                        <div class="flex space-x-4 border-b border-border-theme mb-4">
                            <button @click="activeTab = 'headers'" :class="activeTab === 'headers' ? 'border-accent text-accent' : 'border-transparent text-text-dim hover:text-text-main hover:border-text-dim/30'" class="pb-2 border-b-2 font-medium text-sm transition-all">Request Headers</button>
                            <button @click="activeTab = 'body'" :class="activeTab === 'body' ? 'border-accent text-accent' : 'border-transparent text-text-dim hover:text-text-main hover:border-text-dim/30'" class="pb-2 border-b-2 font-medium text-sm transition-all">Request Body</button>
                        </div>

                        <!-- Request Headers Tab -->
                        <div x-show="activeTab === 'headers'">
                            <div class="mb-4 bg-app p-4 rounded border border-border-theme overflow-x-auto shadow-inner" x-html="renderJsonTree(modalData.request_headers)"></div>
                        </div>

                        <!-- Request Body Tab -->
                        <div x-show="activeTab === 'body'">
                            <div class="bg-app p-4 rounded border border-border-theme overflow-x-auto shadow-inner" x-html="renderJsonTree(modalData.request_body)"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        function activityDashboard(userId) {
            return {
                userId: userId,
                showModal: false,
                modalData: {},
                activeTab: 'headers',
                requestLogs: {
                    loading: true,
                    data: [],
                    pagination: null
                },
                auditLogs: {
                    loading: true,
                    data: [],
                    pagination: null
                },

                init() {
                    this.fetchRequestLogs(1);
                    this.fetchAuditLogs(1);
                },

                async fetchRequestLogs(page) {
                    this.requestLogs.loading = true;
                    try {
                        const response = await axios.get(`/admin/users/${this.userId}/request-logs?page=${page}`);
                        this.requestLogs.data = response.data.data;
                        this.requestLogs.pagination = response.data.pagination;
                    } catch (error) {
                        console.error('Error fetching request logs:', error);
                    }
                    this.requestLogs.loading = false;
                },

                async fetchAuditLogs(page) {
                    this.auditLogs.loading = true;
                    try {
                        const response = await axios.get(`/admin/users/${this.userId}/audit-logs?page=${page}`);
                        this.auditLogs.data = response.data.data;
                        this.auditLogs.pagination = response.data.pagination;
                    } catch (error) {
                        console.error('Error fetching audit logs:', error);
                    }
                    this.auditLogs.loading = false;
                },

                getMethodColor(method) {
                    const colors = {
                        'GET': 'text-green-400',
                        'POST': 'text-yellow-400',
                        'PUT': 'text-blue-400',
                        'PATCH': 'text-purple-400',
                        'DELETE': 'text-red-400'
                    };
                    return colors[method] || 'text-gray-400';
                },

                formatJson(data) {
                    if (!data) return 'No Body';
                    try {
                        let obj = typeof data === 'string' ? JSON.parse(data) : data;
                        return JSON.stringify(obj, null, 2);
                    } catch (e) {
                        return data;
                    }
                },

                getPaginationPages(pagination) {
                    if (!pagination || pagination.last_page <= 1) return [];
                    let current = pagination.current_page;
                    let last = pagination.last_page;
                    let p = [];
                    
                    if (last <= 7) {
                        for(let i=1; i<=last; i++) p.push(i);
                        return p;
                    }
                    
                    p.push(1, 2);
                    
                    if (current > 3 && current < last - 2) {
                        p.push('...');
                        p.push(current);
                        p.push('...');
                    } else if (current === 3) {
                        p.push(3);
                        p.push('...');
                    } else if (current === last - 2) {
                        p.push('...');
                        p.push(last - 2);
                    } else {
                        p.push('...');
                    }
                    
                    p.push(last - 1, last);
                    return p;
                }
            }
        }

        // Chart.js initialization
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('activityChart').getContext('2d');
            const chartData = @json($chartData);
            
            const labels = chartData.map(d => d.date);
            const data = chartData.map(d => d.count);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Requests',
                        data: data,
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#8b5cf6',
                        pointBorderColor: '#fff',
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#1f2937',
                            titleColor: '#fff',
                            bodyColor: '#d1d5db',
                            borderColor: '#374151',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(255, 255, 255, 0.05)'
                            },
                            ticks: {
                                color: '#9ca3af',
                                font: { size: 10 }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#9ca3af',
                                font: { size: 10 }
                            }
                        }
                    }
                }
            });
        });

        // JSON Tree Renderer
        function renderJsonTree(data) {
            if (!data) return '<span class="text-gray-500">No Data</span>';
            
            try {
                if (typeof data === 'string') {
                    try {
                        data = JSON.parse(data);
                    } catch (e) {
                        return `<span class="text-green-400">"${data}"</span>`;
                    }
                }
                
                return buildTree(data);
            } catch (e) {
                return '<span class="text-red-500">Error parsing JSON</span>';
            }
        }

        function buildTree(data) {
            if (data === null) return '<span class="text-red-400">null</span>';
            if (typeof data === 'boolean') return `<span class="text-blue-400">${data}</span>`;
            if (typeof data === 'number') return `<span class="text-yellow-400">${data}</span>`;
            if (typeof data === 'string') return `<span class="text-green-400">"${data}"</span>`;

            if (Array.isArray(data) || typeof data === 'object') {
                const isArray = Array.isArray(data);
                const isEmpty = isArray ? data.length === 0 : Object.keys(data).length === 0;
                const openChar = isArray ? '[' : '{';
                const closeChar = isArray ? ']' : '}';
                
                if (isEmpty) {
                    return `<span class="text-gray-400">${openChar}${closeChar}</span>`;
                }

                let html = `<div class="json-node inline-block align-top">`;
                html += `<span class="cursor-pointer text-gray-500 mr-1 hover:text-white select-none" onclick="toggleJson(this)">▼</span>`;
                html += `<span class="text-gray-400">${openChar}</span>`;
                
                html += `<div class="json-content ml-4 border-l border-gray-700 pl-2">`;
                
                const keys = Object.keys(data);
                keys.forEach((key, index) => {
                    html += `<div class="json-row">`;
                    if (!isArray) {
                        html += `<span class="text-purple-400 mr-1">"${key}":</span>`;
                    }
                    html += buildTree(data[key]);
                    if (index < keys.length - 1) {
                        html += `<span class="text-gray-400">,</span>`;
                    }
                    html += `</div>`;
                });
                
                html += `</div>`;
                html += `<span class="text-gray-400 json-close">${closeChar}</span>`;
                html += `<span class="text-gray-500 json-placeholder hidden">... ${closeChar} <span class="text-gray-600 text-xs ml-2">// ${keys.length} items</span></span>`;
                
                html += `</div>`;
                return html;
            }
            return '';
        }

        window.toggleJson = function(element) {
            const node = element.parentElement;
            const content = node.querySelector('.json-content');
            const close = node.querySelector('.json-close');
            const placeholder = node.querySelector('.json-placeholder');
            
            if (content.classList.contains('hidden')) {
                content.classList.remove('hidden');
                close.classList.remove('hidden');
                placeholder.classList.add('hidden');
                element.innerText = '▼';
            } else {
                content.classList.add('hidden');
                close.classList.add('hidden');
                placeholder.classList.remove('hidden');
                element.innerText = '▶';
            }
        };
    </script>
@endsection
