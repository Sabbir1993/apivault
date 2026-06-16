<template x-if="activeMainView === 'monitors'">
    <div class="flex flex-col h-full">

        <!-- Header Bar -->
        <div class="p-4 border-b border-border-theme flex items-center justify-between bg-app shrink-0">
            <div class="flex items-center space-x-3">
                <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <h1 class="text-lg font-bold text-text-main">API Monitors</h1>
                <span class="text-xs bg-accent/10 text-accent px-2 py-0.5 rounded-full font-mono" x-text="monitors.length + ' monitors'"></span>
            </div>
            <div class="flex items-center space-x-2">
                <button @click="fetchMonitors(); fetchMonitorDashboard();" class="px-3 py-1.5 bg-card hover:bg-accent/10 text-text-dim rounded border border-border-theme text-xs transition-colors flex items-center space-x-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    <span>Refresh</span>
                </button>
                <button @click="monitorFormMode = 'create'; monitorForm = {name:'', url:'', method:'GET', headers:[], headers_text:'', body:'', expected_status:200, interval_minutes:5, is_active:true, alert_email:'', alert_webhook:'', alert_slack:''}; showMonitorModal = true" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded text-xs font-semibold transition-colors flex items-center space-x-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>New Monitor</span>
                </button>
            </div>
        </div>

<!-- Dashboard Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 p-4 border-b border-border-theme bg-app/50 shrink-0">
            <div class="bg-card rounded-lg border border-border-theme p-3">
                <div class="text-[10px] text-text-dim uppercase font-bold mb-1">Total Monitors</div>
                <div class="text-2xl font-bold text-text-main" x-text="monitorDashboard.total_monitors || 0"></div>
            </div>
            <div class="bg-card rounded-lg border border-border-theme p-3">
                <div class="text-[10px] text-text-dim uppercase font-bold mb-1">Active</div>
                <div class="text-2xl font-bold text-green-400" x-text="monitorDashboard.active_monitors || 0"></div>
            </div>
            <div class="bg-card rounded-lg border border-border-theme p-3">
                <div class="text-[10px] text-text-dim uppercase font-bold mb-1">Overall Uptime</div>
                <div class="text-2xl font-bold" :class="MonitoringHelper.statusColor(monitorDashboard.overall_uptime || 100)" x-text="(monitorDashboard.overall_uptime || 100) + '%'"></div>
            </div>
            <div class="bg-card rounded-lg border border-border-theme p-3">
                <div class="text-[10px] text-text-dim uppercase font-bold mb-1">Avg Latency</div>
                <div class="text-2xl font-bold text-purple-400" x-text="MonitoringHelper.formatLatency(monitorDashboard.avg_latency || 0)"></div>
            </div>
            <div class="bg-card rounded-lg border border-border-theme p-3">
                <div class="text-[10px] text-text-dim uppercase font-bold mb-1">Incidents (24h)</div>
                <div class="text-2xl font-bold" :class="(monitorDashboard.incidents_24h || 0) > 0 ? 'text-red-400' : 'text-green-400'" x-text="monitorDashboard.incidents_24h || 0"></div>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 overflow-y-auto w-full p-4 relative flex flex-col min-h-0">
            
            <!-- Empty State if no monitors exist -->
            <template x-if="monitors.length === 0 && !monitorLoading">
                <div class="flex flex-col items-center justify-center p-12 text-center text-text-dim border border-border-theme bg-card rounded h-full min-h-[400px]">
                    <svg class="w-12 h-12 mb-4 opacity-50 text-accent" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                        <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                    </svg>
                    <p class="mb-4">You haven't created any API Monitors yet.</p>
                    <button @click="monitorFormMode = 'create'; monitorForm = {name:'', url:'', method:'GET', headers:[], headers_text:'', body:'', expected_status:200, interval_minutes:5, is_active:true, alert_email:'', alert_webhook:'', alert_slack:''}; showMonitorModal = true" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded text-sm font-semibold transition-colors">
                        + Create Monitor
                    </button>
                </div>
            </template>

            <!-- Loading Spinner -->
            <template x-if="monitorLoading">
                <div class="flex items-center justify-center h-full">
                    <svg class="animate-spin h-8 w-8 text-accent" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </div>
            </template>

            <!-- Only shown when no monitor is selected from sidebar -->
            <template x-if="!selectedMonitor && !monitorLoading && monitors.length > 0">
                <div class="flex flex-col items-center justify-center p-12 text-center text-text-dim border border-border-theme bg-card rounded h-full min-h-[400px]">
                    <svg class="w-12 h-12 mb-4 opacity-50 text-accent" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                        <path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"></path>
                    </svg>
                    <p class="mb-2">Select a monitor from the sidebar to view detailed statistics.</p>
                </div>
            </template>

        <!-- Detail Panel (Selected Monitor) -->
        <!-- Detail Panel (Selected Monitor) -->
        <template x-if="selectedMonitor">
            <div class="bg-card rounded-lg border border-border-theme w-full flex-1 flex flex-col min-h-0">
                <div class="flex items-center justify-between px-6 py-4 border-b border-border-theme rounded-t-lg bg-app/50 shrink-0">
                    <div class="flex items-start space-x-3 min-w-0 flex-1 mr-4">
                        <div class="w-3 h-3 rounded-full shadow-md shrink-0 mt-2" :class="selectedMonitor.latestCheck?.is_success ? 'bg-green-400 shadow-green-400/50' : 'bg-red-400 shadow-red-400/50 animate-pulse'"></div>
                        <div class="flex flex-col min-w-0">
                            <div class="flex items-center space-x-2">
                                <span class="text-lg font-bold text-text-main truncate" x-text="selectedMonitor.name"></span>
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-accent/10 text-accent shrink-0" x-text="selectedMonitor.method"></span>
                            </div>
                            <span class="text-xs text-text-dim truncate mt-0.5" x-text="selectedMonitor.url"></span>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2 shrink-0">
                        <!-- Timeframe Filter -->
                        <select x-model="chartHours" @change="fetchMonitorChecks(selectedMonitor.id, chartHours)" class="text-xs bg-app text-text-main px-2 py-1.5 rounded border border-border-theme transition-colors mr-2 outline-none focus:border-accent cursor-pointer">
                            <option value="1">Last 1 Hour</option>
                            <option value="2">Last 2 Hours</option>
                            <option value="4">Last 4 Hours</option>
                            <option value="6">Last 6 Hours</option>
                            <option value="12">Last 12 Hours</option>
                            <option value="24">Last 24 Hours</option>
                        </select>

                        <!-- Run Now -->
                        <button @click.stop="runMonitorNow(selectedMonitor.id)" class="text-xs bg-accent hover:bg-accent-hover text-white px-3 py-1.5 rounded transition-colors" :disabled="monitorRunning === selectedMonitor.id">
                            <span x-show="monitorRunning !== selectedMonitor.id" class="flex items-center"><svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" /></svg> Run Now</span>
                            <svg x-show="monitorRunning === selectedMonitor.id" class="animate-spin h-4 w-4 inline" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        </button>
                        <!-- Edit -->
                        <button @click.stop="editMonitor(selectedMonitor)" class="text-xs bg-card hover:bg-accent/10 text-text-dim px-3 py-1.5 rounded border border-border-theme transition-colors">Edit Config</button>
                        <!-- Delete -->
                        <button @click.stop="deleteMonitor(selectedMonitor.id)" class="text-xs bg-card hover:bg-red-500/10 text-text-dim hover:text-red-400 px-3 py-1.5 rounded border border-border-theme transition-colors">Delete</button>
                        
                        <button @click="selectedMonitor = null; monitorChecks = []" class="ml-4 text-text-dim hover:text-text-main text-xl">&times;</button>
                    </div>
                </div>
                
                <template x-if="monitorChecksLoading">
                    <div class="flex-1 flex flex-col items-center justify-center p-12 text-center text-text-dim">
                        <svg class="animate-spin h-8 w-8 text-accent mb-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <p>Loading check data...</p>
                    </div>
                </template>

                <template x-if="!monitorChecksLoading && monitorChecks.length === 0">
                    <div class="flex-1 flex flex-col items-center justify-center p-12 text-center text-text-dim">
                        <svg class="w-12 h-12 mb-4 opacity-50 text-accent" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                        </svg>
                        <p>No checks recorded for this timeframe.</p>
                    </div>
                </template>

                <template x-if="!monitorChecksLoading && monitorChecks.length > 0">
                    <div class="flex-1 flex flex-col min-h-0">
                        <!-- Quick Stats Grid -->
                        <div class="grid grid-cols-4 gap-4 px-6 py-4 bg-app/50 border-b border-border-theme shrink-0">
                            <div>
                                <div class="text-[10px] text-text-dim uppercase tracking-wider mb-1">Uptime</div>
                                <div class="text-sm font-bold" :class="MonitoringHelper.statusColor(monitorCheckStats.uptime)" x-text="monitorCheckStats.uptime + '%'"></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-text-dim uppercase tracking-wider mb-1">Avg Latency</div>
                                <div class="text-sm font-bold text-purple-400" x-text="MonitoringHelper.formatLatency(monitorCheckStats.avg_latency)"></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-text-dim uppercase tracking-wider mb-1">Max Latency</div>
                                <div class="text-sm font-bold text-yellow-400" x-text="MonitoringHelper.formatLatency(monitorCheckStats.max_latency)"></div>
                            </div>
                            <div>
                                <div class="text-[10px] text-text-dim uppercase tracking-wider mb-1">Total Checks</div>
                                <div class="text-sm text-text-dim" x-text="monitorCheckStats.total"></div>
                            </div>
                        </div>

                        <div class="p-6 flex-1 flex flex-col min-h-0 relative" x-init="$nextTick(() => MonitoringHelper.drawDetailedLatencyChart($refs.detailChart, monitorChecks)); $watch('monitorChecks', () => { if(!monitorChecksLoading && monitorChecks.length > 0) { $nextTick(() => MonitoringHelper.drawDetailedLatencyChart($refs.detailChart, monitorChecks)); } })">
                            <h3 class="text-xs font-bold text-text-dim uppercase mb-4 shrink-0">Response Latency</h3>
                            <div class="flex-1 relative w-full h-full min-h-[300px]">
                                <canvas x-ref="detailChart" class="absolute inset-0 w-full h-full"></canvas>
                            </div>
                        </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div> <!-- End Main Content Area -->

        <!-- Create/Edit Monitor Modal -->
        <template x-if="showMonitorModal">
            <div class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center" @click.self="showMonitorModal = false">
                <div class="bg-card border border-border-theme rounded-xl w-[560px] max-h-[85vh] overflow-y-auto shadow-2xl">
                    <div class="p-5 border-b border-border-theme flex items-center justify-between">
                        <h2 class="text-base font-bold text-text-main" x-text="monitorFormMode === 'create' ? 'New Monitor' : 'Edit Monitor'"></h2>
                        <button @click="showMonitorModal = false" class="text-text-dim hover:text-text-main text-lg">&times;</button>
                    </div>
                    <div class="p-5 space-y-4">
                        <!-- Name -->
                        <div>
                            <label class="block text-xs font-bold text-text-dim uppercase mb-1">Name</label>
                            <input x-model="monitorForm.name" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-sm text-text-main focus:border-accent focus:ring-1 focus:ring-accent" placeholder="My API Health Check">
                        </div>
                        <!-- URL + Method -->
                        <div class="flex space-x-3">
                            <div class="w-28">
                                <label class="block text-xs font-bold text-text-dim uppercase mb-1">Method</label>
                                <select x-model="monitorForm.method" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-sm text-text-main focus:border-accent">
                                    <option>GET</option><option>POST</option><option>PUT</option><option>DELETE</option><option>PATCH</option><option>HEAD</option>
                                </select>
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs font-bold text-text-dim uppercase mb-1">URL</label>
                                <input x-model="monitorForm.url" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-sm text-text-main focus:border-accent focus:ring-1 focus:ring-accent font-mono" placeholder="https://api.example.com/health">
                            </div>
                        </div>
                        <!-- Expected Status + Interval -->
                        <div class="flex space-x-3">
                            <div class="w-1/2">
                                <label class="block text-xs font-bold text-text-dim uppercase mb-1">Expected Status</label>
                                <input type="number" x-model.number="monitorForm.expected_status" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-sm text-text-main focus:border-accent focus:ring-1 focus:ring-accent" min="100" max="599">
                            </div>
                            <div class="w-1/2">
                                <label class="block text-xs font-bold text-text-dim uppercase mb-1">Check Interval</label>
                                <select x-model.number="monitorForm.interval_minutes" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-sm text-text-main focus:border-accent">
                                    <option value="1">Every 1 minute</option>
                                    <option value="5">Every 5 minutes</option>
                                    <option value="15">Every 15 minutes</option>
                                    <option value="60">Every 1 hour</option>
                                </select>
                            </div>
                        </div>
                        <!-- Headers & Body -->
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-bold text-text-dim mb-1 flex justify-between">
                                    <span class="uppercase">Headers (JSON)</span>
                                    <span class="text-[10px] font-normal opacity-70">Optional</span>
                                </label>
                                <textarea x-model="monitorForm.headers_text" rows="2" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-xs text-text-main focus:border-accent focus:ring-1 focus:ring-accent font-mono" placeholder='{"Authorization": "Bearer token", "Content-Type": "application/json"}'></textarea>
                            </div>
                            <div x-show="['POST', 'PUT', 'PATCH', 'DELETE'].includes(monitorForm.method)">
                                <label class="block text-xs font-bold text-text-dim mb-1 flex justify-between">
                                    <span class="uppercase">Request Body</span>
                                    <span class="text-[10px] font-normal opacity-70">Optional</span>
                                </label>
                                <textarea x-model="monitorForm.body" rows="3" class="w-full bg-app border border-border-theme rounded px-3 py-2 text-xs text-text-main focus:border-accent focus:ring-1 focus:ring-accent font-mono" placeholder='{"key": "value"}'></textarea>
                            </div>
                        </div>
                        <!-- Active Toggle -->
                        <div class="flex items-center space-x-2">
                            <input type="checkbox" x-model="monitorForm.is_active" class="rounded text-green-500 bg-app border-border-theme h-4 w-4" id="mon-active">
                            <label for="mon-active" class="text-sm text-text-main">Active (monitoring enabled)</label>
                        </div>
                        <!-- Alerts Section -->
                        <div class="border-t border-border-theme pt-4">
                            <h3 class="text-xs font-bold text-text-dim uppercase mb-3 flex items-center">
                                <svg class="w-3.5 h-3.5 mr-1.5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                                Alert on Failure
                            </h3>
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[10px] font-bold text-text-dim uppercase mb-1">Email</label>
                                    <input x-model="monitorForm.alert_email" type="email" class="w-full bg-app border border-border-theme rounded px-3 py-1.5 text-xs text-text-main focus:border-accent focus:ring-1 focus:ring-accent" placeholder="alerts@company.com">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-text-dim uppercase mb-1">Webhook URL</label>
                                    <input x-model="monitorForm.alert_webhook" class="w-full bg-app border border-border-theme rounded px-3 py-1.5 text-xs text-text-main focus:border-accent focus:ring-1 focus:ring-accent font-mono" placeholder="https://hooks.example.com/alert">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-text-dim uppercase mb-1">Slack Webhook</label>
                                    <input x-model="monitorForm.alert_slack" class="w-full bg-app border border-border-theme rounded px-3 py-1.5 text-xs text-text-main focus:border-accent focus:ring-1 focus:ring-accent font-mono" placeholder="https://hooks.slack.com/services/...">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="p-5 border-t border-border-theme flex justify-end space-x-3">
                        <button @click="showMonitorModal = false" class="px-4 py-2 bg-card hover:bg-app text-text-dim border border-border-theme rounded text-sm transition-colors">Cancel</button>
                        <button @click="saveMonitor()" :disabled="monitorSaving" class="px-4 py-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded text-sm font-semibold transition-colors flex items-center space-x-1">
                            <svg x-show="monitorSaving" class="animate-spin h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            <span x-text="monitorFormMode === 'create' ? 'Create Monitor' : 'Save Changes'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
