<x-app-layout>
    <div class="h-screen flex flex-col bg-app text-text-main" x-data="loadRunnerApp()" style="width:100%;">
        <!-- Header & Config Bar -->
        <!-- Header & Config Bar (2-Line Layout) -->
        <div class="px-4 border-b border-border-theme bg-card shadow-sm flex flex-col shrink-0">
            <!-- Row 1: Context & Core Config -->
            <div class="flex items-center justify-between py-2 border-b border-border-theme/30">
                <div class="flex items-center space-x-6">
                    <div class="max-w-[400px] truncate">
                        <h1 class="text-[11px] font-bold flex items-center text-gray-200 whitespace-nowrap uppercase tracking-wider">
                            <span class="text-indigo-400 mr-2 shrink-0">Runner:</span>
                            @if(isset($requestModel))
                                <span class="text-gray-400 truncate">{{ $collection->name }} / {{ $requestModel->name }}</span>
                            @else
                                <span class="text-gray-400 truncate">{{ $collection->name }}</span>
                            @endif
                        </h1>
                    </div>

                    <div class="flex items-center space-x-4 border-l border-border-theme/50 pl-6 h-4">
                        <!-- Load Profile Selector -->
                        <div class="flex items-center space-x-2">
                            <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Profile</label>
                            <select x-model="config.loadProfile" :disabled="isRunning" class="bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6">
                                <option value="fixed">Fixed VUs</option>
                                <option value="arrival">Arrival Rate</option>
                            </select>
                        </div>

                        <div class="flex items-center space-x-2">
                            <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Iterations</label>
                            <input type="number" x-model.number="config.iterations" :disabled="isRunning" class="w-20 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6">
                        </div>

                        <div class="flex items-center space-x-2">
                            <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">VUs</label>
                            <input type="number" x-model.number="config.concurrency" :disabled="isRunning" min="1" max="500" class="w-16 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6" title="Max Concurrent Workers">
                        </div>
                    </div>
                </div>

                <div class="flex items-center space-x-3">
                    <div class="w-56">
                        <select x-model="currentEnvironmentId" 
                                class="block w-full rounded border-border-theme bg-app text-text-main shadow-sm focus:border-accent focus:ring focus:ring-accent focus:ring-opacity-50 text-[10px] py-0.5 h-7">
                            <option value="" class="bg-card">No Environment</option>
                            <template x-for="env in runnerEnvironments" :key="env.id">
                                <option :value="env.id" x-text="env.name" class="bg-card"></option>
                            </template>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Row 2: Advanced Tunables & Controls -->
            <div class="flex items-center justify-between py-2 bg-black/5">
                <div class="flex items-center space-x-6">
                    <!-- Arrival Rate Specific Fields -->
                    <template x-if="config.loadProfile === 'arrival'">
                        <div class="flex items-center space-x-4">
                            <div class="flex items-center space-x-2">
                                <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Target TPS</label>
                                <input type="number" x-model.number="config.targetTps" :disabled="isRunning" class="w-16 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6" title="Target Transactions Per Second">
                            </div>
                            <div class="flex items-center space-x-2">
                                <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Init TPS</label>
                                <input type="number" x-model.number="config.initialTps" :disabled="isRunning" class="w-16 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6" title="Initial TPS">
                            </div>
                            <div class="flex items-center space-x-2">
                                <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Ramp Step</label>
                                <input type="number" x-model.number="config.rampStep" :disabled="isRunning" class="w-16 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6" title="Increase TPS after every X requests">
                            </div>
                            <div class="flex items-center space-x-2">
                                <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Batch Delay</label>
                                <input type="number" x-model.number="config.batchDelay" :disabled="isRunning" class="w-16 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6" title="Delay between slots (ms)">
                            </div>
                        </div>
                    </template>

                    <!-- Fixed Concurrency Delay -->
                    <template x-if="config.loadProfile === 'fixed'">
                        <div class="flex items-center space-x-2">
                            <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Delay</label>
                            <input type="number" x-model.number="config.delay" :disabled="isRunning" class="w-20 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6">
                        </div>
                    </template>

                    <div class="flex items-center space-x-2 border-l border-border-theme/50 pl-6 h-4">
                        <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Timeout</label>
                        <input type="number" x-model.number="config.timeout" :disabled="isRunning" class="w-20 bg-app border border-border-theme rounded px-2 py-0.5 text-[10px] text-text-main focus:border-accent focus:outline-none h-6" title="Request Timeout (ms)">
                    </div>

                    <div class="flex items-center space-x-2 border-l border-border-theme/50 pl-6 h-4">
                        <label class="text-text-dim font-bold text-[9px] uppercase tracking-tighter">Success If</label>
                        <input type="text" x-model="config.assertionScript" :disabled="isRunning" 
                               class="w-64 bg-app border border-border-theme rounded px-2 py-0.5 text-text-main text-[10px] focus:border-accent focus:outline-none font-mono h-6" 
                               placeholder="body.code === 200" title="JS condition: res (response), body/data (response content)">
                    </div>
                </div>

                <div class="flex items-center space-x-3">
                    <button 
                        @click="startRun"
                        x-show="!isRunning" 
                        class="px-4 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded transition text-[10px] font-bold uppercase tracking-wider flex items-center shadow-md h-7"
                        title="Start Run">
                        <svg class="w-3.5 h-3.5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Run Test
                    </button>
                    
                    <button 
                        @click="stopRun"
                        x-show="isRunning" 
                        class="px-4 py-1 bg-red-600 hover:bg-red-700 text-white rounded transition text-[10px] font-bold uppercase tracking-wider flex items-center animate-pulse shadow-md h-7"
                        title="Stop Run">
                        <svg class="w-3.5 h-3.5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"></path></svg>
                        Stop
                    </button>

                    <button @click="backToWorkspace" class="px-3 py-1 bg-card border border-border-theme hover:bg-accent/5 rounded text-[10px] font-bold uppercase tracking-wider text-text-dim hover:text-text-main transition shadow-sm h-7">
                        Exit
                    </button>
                </div>
            </div>
        </div>

        <div class="flex-1 flex overflow-hidden">
             <!-- Sidebar: History -->
             <div class="w-64 bg-app border-r border-border-theme flex flex-col shrink-0">
                 <div class="p-3 bg-card border-b border-border-theme text-xs font-bold text-text-dim">
                     SESSION HISTORY
                 </div>
                 <div class="flex-1 overflow-y-auto p-2">
                     <template x-for="(run, index) in history" :key="index">
                        <div class="bg-card p-2 rounded border border-border-theme cursor-pointer hover:bg-accent/5 transition mb-2 group" @click="loadFromHistory(run)">
                            <div class="flex justify-between items-center">
                                <span class="font-bold text-gray-300 text-xs">Run #<span x-text="history.length - index"></span></span>
                                <span class="text-[10px] text-gray-500" x-text="formatTime(run.timestamp)"></span>
                            </div>
                            <div class="flex justify-between mt-2 text-[10px] font-mono">
                                <div class="flex space-x-2">
                                     <span class="text-green-400"><span x-text="run.stats.passed"></span> P</span>
                                     <span class="text-red-400"><span x-text="run.stats.failed"></span> F</span>
                                </div>
                                <span class="text-blue-400" x-text="run.stats.avgDuration + 'ms'"></span>
                            </div>
                        </div>
                    </template>
                 </div>
             </div>

            <!-- Main Dashboard -->
            <div class="flex-1 flex flex-col bg-app overflow-hidden">
                <!-- Metrics Grid -->
                <div class="grid grid-cols-8 gap-0 border-b border-border-theme bg-app">
                    <div class="p-4 border-r border-border-theme">
                        <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1">Total Requests</div>
                        <div class="text-xl font-mono text-text-main">
                            <span x-text="stats.total">0</span> <span class="text-sm text-text-dim">/ <span x-text="calculateTotalExpected()"></span></span>
                        </div>
                         <div class="w-full bg-card h-1 rounded-full mt-2 overflow-hidden">
                            <div class="bg-accent h-full transition-all duration-300" :style="'width: ' + progressPercentage() + '%'"></div>
                        </div>
                    </div>
                    <div class="p-4 border-r border-border-theme bg-orange-500/5 relative">
                        <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1 flex justify-between">
                            Init TPS 
                            <template x-if="isNativeMode">
                                <span class="flex items-center text-green-400 text-[9px] animate-pulse">
                                    <div class="w-1 h-1 rounded-full bg-green-500 mr-1"></div>
                                    NATIVE
                                </span>
                            </template>
                        </div>
                        <div class="text-xl font-mono text-orange-400" x-text="stats.initTps">0</div>
                         <div class="text-[10px] text-text-dim mt-1 opacity-50">initiated / sec</div>
                    </div>
                    <div class="p-4 border-r border-border-theme bg-accent/5 relative">
                        <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1">Success TPS</div>
                        <div class="text-xl font-mono text-accent" x-text="stats.tps">0</div>
                         <div class="text-[10px] text-text-dim mt-1 opacity-50">finished / sec</div>
                    </div>
                    <div class="p-4 border-r border-border-theme bg-blue-500/5">
                        <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1">Potential TPS</div>
                        <div class="text-xl font-mono text-blue-400" x-text="predictMaxTps()">0</div>
                        <div class="text-[10px] text-text-dim mt-1 opacity-50" title="Based on VUs / Avg Latency. If real TPS is close to this, increase VUs to go faster.">(Max for current VUs)</div>
                    </div>
                    <div class="p-4 border-r border-border-theme">
                        <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1">p95 Latency</div>
                        <div class="text-xl font-mono text-purple-400">
                            <span x-text="stats.p95">0</span> <span class="text-xs text-text-dim">ms</span>
                            <span class="text-[10px] text-text-dim block opacity-50">(95% are faster)</span>
                        </div>
                    </div>
                    <div class="p-4 border-r border-border-theme">
                         <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1">Active Workers</div>
                         <div class="text-xl font-mono text-purple-400">
                              <span x-text="activeWorkers">0</span> <span class="text-xs text-text-dim">/ <span x-text="config.concurrency">0</span></span>
                         </div>
                         <div class="text-[10px] text-text-dim mt-1 opacity-50">(Parallel Streams)</div>
                    </div>
                    <div class="p-4 border-r border-border-theme">
                        <div class="text-[10px] text-text-dim uppercase tracking-widest mb-1">Error Rate</div>
                        <div class="text-xl font-mono" :class="errorRate() > 0 ? 'text-red-500' : 'text-green-500'">
                           <span x-text="errorRate() + '%'"></span>
                           <span class="text-[10px] text-text-dim block opacity-50">(Lower is better)</span>
                        </div>
                    </div>
                    <div class="p-4 flex flex-col justify-center space-y-2">
                        <div class="flex justify-between text-xs items-center">
                             <div class="flex items-center">
                                 <div class="w-2 h-2 rounded-full bg-green-500 mr-2"></div>
                                 <span class="text-gray-400 font-medium uppercase tracking-tighter">Passed</span>
                             </div>
                             <span class="font-mono font-bold text-green-400" x-text="stats.passed">0</span>
                        </div>
                        <div class="flex justify-between text-xs items-center">
                             <div class="flex items-center">
                                 <div class="w-2 h-2 rounded-full bg-red-500 mr-2"></div>
                                 <span class="text-gray-400 font-medium uppercase tracking-tighter">Failed</span>
                             </div>
                             <span class="font-mono font-bold text-red-400" x-text="stats.failed">0</span>
                        </div>
                    </div>
                </div>

                <!-- Scaling Tip -->
                <div x-show="config.iterations < config.concurrency && !isRunning" class="px-4 py-1.5 bg-yellow-500/10 border-b border-yellow-500/20 text-[10px] text-yellow-500/80 flex items-center">
                    <svg class="w-3 h-3 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Scaling Tip: Your <b>Iterations</b> are lower than your <b>VUs</b>. Set Iterations to 1000+ to see maximum TPS performance.</span>
                </div>

                <div class="flex-1 flex flex-col overflow-hidden">
                    <div class="flex-1 flex min-h-0">
                        <!-- Chart Area -->
                        <div class="flex-1 flex flex-col bg-app border-r border-border-theme overflow-hidden">
                            <div class="p-2 border-b border-border-theme bg-card">
                                <h3 class="text-xs font-bold text-text-dim uppercase">Response Time Distribution</h3>
                            </div>
                            <div class="flex-1 p-4 relative overflow-hidden">
                                <div class="h-full w-full">
                                    <canvas id="latencyChart"></canvas>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Log Area -->
                        <div class="flex-1 flex flex-col bg-app border-l border-border-theme">
                            <div class="p-2 border-b border-border-theme flex justify-between items-center bg-card">
                                <h3 class="text-xs font-bold text-text-dim">LIVE LOGS & REPORTS</h3>
                                <div x-show="!isRunning && stats.total > 0" class="flex space-x-2">
                                    <button @click="downloadSummaryReport" class="text-[10px] px-2 py-1 bg-accent hover:bg-accent-hover text-white rounded transition-colors">Summary</button>
                                    <button @click="downloadDetailedReport" class="text-[10px] px-2 py-1 bg-card border border-border-theme hover:bg-accent/5 text-text-main rounded transition-colors">CSV</button>
                                </div>
                            </div>
                            <div class="flex-1 overflow-y-auto font-mono text-[10px] p-2 space-y-1" id="log-container">
                                 <template x-for="log in logs" :key="log.id">
                                    <div class="flex space-x-2 border-b border-border-theme pb-1 hover:bg-accent/5 cursor-pointer items-center" @click="showResponse(log)">
                                        <span class="text-text-dim w-12" x-text="formatTimeOnly(log.timestamp)"></span>
                                        <div class="flex items-center w-12 space-x-1">
                                            <div :class="log.isSuccess ? 'bg-green-500' : 'bg-red-500'" class="w-1.5 h-1.5 rounded-full shrink-0"></div>
                                            <span class="font-bold overflow-hidden" :class="statusColor(log.status)" x-text="log.status"></span>
                                        </div>
                                        <span class="text-text-dim w-10 text-right shrink-0" x-text="log.duration + 'ms'"></span>
                                        <span class="flex-1 truncate text-text-main opacity-80" :title="log.name" x-text="log.name"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


    <!-- Response Details Modal -->
    <style>
        .json-key { color: #9cdcfe; }      /* VSCode Light Blue */
        .json-string { color: #ce9178; }   /* VSCode Orange/Brown */
        .json-number { color: #b5cea8; }   /* VSCode Light Green */
        .json-boolean { color: #569cd6; }  /* VSCode Dark Blue */
        .json-null { color: #569cd6; }
    </style>
    <div x-show="modalOpen" 
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="modalOpen" @click="modalOpen = false" class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-black opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-border-theme">
                <div class="px-6 py-4 border-b border-border-theme">
                    <h3 class="text-lg font-medium text-text-main">Response Details</h3>
                </div>
                <div class="px-6 py-4" x-show="selectedLog">
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-bold text-text-dim">Status</label>
                            <span class="font-mono text-sm" :class="selectedLog?.status >= 200 && selectedLog?.status < 300 ? 'text-green-400' : 'text-red-400'" x-text="selectedLog?.status"></span>
                        </div>
                         <div>
                            <label class="block text-xs font-bold text-text-dim">Duration</label>
                            <span class="font-mono text-sm text-yellow-400" x-text="selectedLog?.duration + 'ms'"></span>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="mb-4">
                            <label class="block text-xs font-bold text-text-dim mb-1">Request Body</label>
                            <div class="bg-app p-2 rounded border border-border-theme h-64 overflow-auto">
                                <pre class="text-xs font-mono whitespace-pre" x-html="formatJson(selectedLog?.requestBody)"></pre>
                            </div>
                        </div>
                        <div class="mb-4">
                             <label class="block text-xs font-bold text-text-dim mb-1">Response Body</label>
                             <div class="bg-app p-2 rounded border border-border-theme h-64 overflow-auto">
                                 <pre class="text-xs font-mono whitespace-pre" x-html="formatJson(selectedLog?.response)"></pre>
                             </div>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-3 bg-app flex flex-row-reverse">
                    <button type="button" @click="modalOpen = false" class="w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:text-text-main focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    </div>
    </div>

    <script>
        function loadRunnerApp() {
            // Non-reactive closure variable for Chart instance
            let chartInstance = null;
            let shadowStats = {
                total: 0, passed: 0, failed: 0, totalDuration: 0, avgDuration: 0,
                p95: 0, min: 0, max: 0, tps: 0, initiated: 0, initTps: 0,
                codes: { '2xx': 0, '3xx': 0, '4xx': 0, '5xx': 0, 'other': 0 }
            };
            let shadowTillErrorStats = { total: 0, totalDuration: 0, avgDuration: 0, tps: 0 };
            let shadowFullLogs = [];
            let shadowAllDurations = [];

            return {
                collection: @json($collection),
                targetRequest: @json($requestModel ?? null),
                requestCount: 0, // Reactive counter
                activeWorkers: 0, // REAL-TIME CONCURRENCY MONITOR
                runnerEnvironments: [],
                currentEnvironmentId: '',
                isRunning: false,
                shouldStop: false,
                modalOpen: false, // Moved from nested x-data
                selectedLog: null, // Moved from nested x-data
                isNativeMode: false,
                // chart: null, // REMOVED: Do not store Chart.js instance in Alpine data
                config: {
                    loadProfile: 'fixed',
                    iterations: 50,
                    concurrency: 6, 
                    delay: 50,
                    timeout: 5000,
                    targetTps: 100,
                    initialTps: 20,
                    rampStep: 100,
                    batchDelay: 0,
                    assertionScript: "res.status === 200"
                },
                tillErrorStats: {
                    total: 0,
                    totalDuration: 0,
                    avgDuration: 0,
                    tps: 0
                },
                enforceConcurrency() {
                    const maxVUs = 500;
                    if (this.config.concurrency > maxVUs) {
                        this.config.concurrency = maxVUs;
                    }
                },
                stats: {
                    total: 0,
                    passed: 0,
                    failed: 0,
                    totalDuration: 0,
                    avgDuration: 0,
                    p95: 0,
                    min: 0,
                    max: 0,
                    tps: 0, // Success TPS
                    initTps: 0, // Request Start TPS
                    codes: { '2xx': 0, '3xx': 0, '4xx': 0, '5xx': 0, 'other': 0 }
                },
                logs: [],
                history: [],
                
                formatJson(obj) {
                    if (obj == null || obj === 'undefined') return '<span class="text-gray-500">No Content</span>';
                    
                    try {
                        // If it's a string, try to parse it first
                        if (typeof obj === 'string') {
                            // If literal "undefined", return placeholder
                            if (obj.trim() === 'undefined') return '<span class="text-gray-500">No Content</span>';
                            try { 
                                obj = JSON.parse(obj); 
                            } catch(e) { 
                                // Return as string if not valid JSON
                                return obj; 
                            }
                        }
                        
                        const json = JSON.stringify(obj, null, 2);
                        
                        // Syntax Highlight
                        return json.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                            .replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
                                let cls = 'json-number';
                                if (/^"/.test(match)) {
                                    if (/:$/.test(match)) {
                                        cls = 'json-key';
                                    } else {
                                        cls = 'json-string';
                                    }
                                } else if (/true|false/.test(match)) {
                                    cls = 'json-boolean';
                                } else if (/null/.test(match)) {
                                    cls = 'json-null';
                                }
                                return '<span class="' + cls + '">' + match + '</span>';
                            });
                    } catch (e) {
                         return obj;
                    }
                },

                // Buffers for high-performance updates
                buffer: {
                    stats: null,
                    logs: [],
                    chartPoints: []
                },
                uiInterval: null,
                startTime: 0,

                async init() {
                   this.isNativeMode = !!(window.apiVaultNative && window.apiVaultNative.isNative);
                   this.enforceConcurrency();
                   this.$watch('config.iterations', () => this.enforceConcurrency());
                   this.$watch('config.concurrency', () => this.enforceConcurrency());
                   this.initChart();
                   try {
                       let url = `/api/collections/${this.collection.id}/runner-data`;
                       if (this.targetRequest) {
                           url = `/api/collections/${this.collection.id}/requests/${this.targetRequest.id}/runner-data`;
                       }

                       const res = await axios.get(url);
                       this.requests = res.data.requests || [];
                       this.runnerEnvironments = res.data.environments || []; // Store environments
                       
                       // Initialize global requests for the runner to avoid Alpine Proxies
                       window.runnerRequests = JSON.parse(JSON.stringify(res.data.requests));
                       this.requestCount = window.runnerRequests.length;

                       // Load default environment from localStorage
                       const savedEnvId = localStorage.getItem('postman_current_env_id');
                       if (savedEnvId && this.runnerEnvironments.find(e => e.id == savedEnvId)) {
                           this.currentEnvironmentId = savedEnvId;
                       }
                       
                       // Watch for changes to sync back to localStorage
                       this.$watch('currentEnvironmentId', (value) => {
                           if (value) {
                               localStorage.setItem('postman_current_env_id', value);
                           } else {
                               localStorage.removeItem('postman_current_env_id');
                           }
                       });
                   } catch (e) {
                       console.error(e);
                       toastr.error('Failed to load runner data');
                   }
                },

                initChart() {
                    const ctx = document.getElementById('latencyChart').getContext('2d');
                    // Store in closure variable, NOT this.chart
                    chartInstance = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: [],
                            datasets: [{
                                label: 'Latency (ms)',
                                data: [],
                                borderColor: '#8b5cf6',
                                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                                borderWidth: 1.5,
                                tension: 0.4,
                                fill: true,
                                pointRadius: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: false, 
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { display: false },
                                 y: { 
                                    grid: { color: 'rgba(255,255,255,0.05)' },
                                    ticks: { color: '#6b7280', font: { size: 10 } },
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                },

                updateChart(label, value) {
                    if (!chartInstance) return;
                    
                    if (chartInstance.data.labels.length > 100) {
                        chartInstance.data.labels.shift();
                        chartInstance.data.datasets[0].data.shift();
                    }
                    
                    chartInstance.data.labels.push(label);
                    chartInstance.data.datasets[0].data.push(value);
                    chartInstance.update('none'); 
                },

                backToWorkspace() {
                    window.location.href = "{{ route('workspaces.show', $workspace->id) }}";
                },

                calculateTotalExpected() {
                    return this.config.iterations * this.requestCount;
                },

                progressPercentage() {
                    const total = this.calculateTotalExpected();
                    if (total === 0) return 0;
                    return Math.min(100, Math.round((shadowStats.total / total) * 100));
                },
                
                errorRate() {
                    if (shadowStats.total === 0) return 0;
                    return Math.round((shadowStats.failed / shadowStats.total) * 100);
                },

                predictMaxTps() {
                    // Use P95 for a more realistic speed limit when server is struggling
                    const latency = shadowStats.p95 || 0;
                    const delay = this.config.delay || 0;
                    const effectiveTime = Math.max(latency, delay) || 500; 
                    return Math.round(this.config.concurrency / (effectiveTime / 1000));
                },
                
                showResponse(log) {
                    this.selectedLog = log;
                    this.modalOpen = true;
                },

                statusColor(status) {
                    if (status >= 200 && status < 300) return 'text-green-500';
                    if (status >= 400 && status < 500) return 'text-yellow-500';
                    if (status >= 500) return 'text-red-500';
                    return 'text-gray-500';
                },

                formatTime(ts) { return new Date(ts).toLocaleString(); },
                formatTimeOnly(ts) { 
                    const d = new Date(ts);
                    return d.getHours() + ':' + d.getMinutes() + ':' + d.getSeconds();
                },

                async startRun() {
                    if (this.requests.length === 0) {
                        toastr.error('No requests in this collection');
                        return;
                    }
                    
                    // Reset state
                    this.isRunning = true;
                    this.shouldStop = false;
                    this.resetStats();
                    this.logs = [];
                    this.buffer = { stats: null, logs: [], chartPoints: [] };
                    this.startTime = Date.now();
                    
                    // Reset Chart
                    chartInstance.data.labels = [];
                    chartInstance.data.datasets[0].data = [];
                    chartInstance.update();

                    // Use global non-reactive requests
                    const safeRequests = window.runnerRequests || [];
                    
                    if (safeRequests.length === 0) {
                        toastr.error('No requests loaded');
                        return;
                    }

                    // Start UI Update Loop (Throttling)
                    this.uiInterval = setInterval(() => this.flushUI(), 500);

                    const context = {
                        runsCompleted: 0,
                        totalRuns: this.config.iterations,
                        requests: safeRequests,
                        stop: false,
                        // Pass selected environment data to workers
                        environment: this.currentEnvironmentId ? this.runnerEnvironments.find(e => e.id == this.currentEnvironmentId) : null
                    };

                    const workerCount = this.config.concurrency;

                    try {
                        if (this.config.loadProfile === 'arrival') {
                            await this.runArrivalRateOrchestrator(context);
                        } else {
                            const workers = [];
                            for (let i = 0; i < workerCount; i++) {
                                workers.push(this.runWorker(i, context));
                                if (i % 10 === 0) await new Promise(r => setTimeout(r, 10));
                            }
                            await Promise.all(workers);
                        }
                    } catch (e) {
                        console.error("Run error", e);
                    } finally {
                        // Ensure cleanup always happens
                        this.flushUI();
                        clearInterval(this.uiInterval);
                        this.isRunning = false;
                        this.shouldStop = false;
                        this.saveRunToHistory();
                        
                        // Submit report to server
                        await this.submitReportToServer();
                        
                        toastr.success('Load test completed');
                    }
                },

                async submitReportToServer() {
                    try {
                        const payload = {
                            collection_id: this.collection.id,
                            environment_id: this.currentEnvironmentId || null,
                            request_id: this.targetRequest ? this.targetRequest.id : null,
                            duration: Date.now() - this.startTime,
                            total_requests: this.stats.total,
                            success_count: this.stats.passed,
                            failure_count: shadowStats.failed,
                            avg_latency: shadowStats.avgDuration,
                            tps: shadowStats.tps,
                            config: this.config
                        };
                        
                        await axios.post('/api/runs/report', payload);
                    } catch (e) {
                        console.error('Failed to submit report', e);
                    }
                },

                stopRun() {
                    this.shouldStop = true;
                    toastr.info('Stopping...');
                },

                flushUI() {
                    if (!this.isRunning) return;
                    
                    const elapsed = (Date.now() - this.startTime) / 1000;
                    if (elapsed > 0) {
                        shadowStats.tps = Math.round(shadowStats.passed / elapsed);
                        shadowStats.initTps = Math.round(shadowStats.initiated / elapsed);
                        shadowTillErrorStats.tps = shadowStats.tps;
                    }

                    // Sync summary stats to reactive UI (Alpine)
                    this.stats.total = shadowStats.total;
                    this.stats.passed = shadowStats.passed;
                    this.stats.failed = shadowStats.failed;
                    this.stats.avgDuration = shadowStats.avgDuration;
                    this.stats.tps = shadowStats.tps;
                    this.stats.initTps = shadowStats.initTps;
                    this.stats.codes = { ...shadowStats.codes };
                    
                    this.tillErrorStats.tps = shadowTillErrorStats.tps;
                    this.tillErrorStats.avgDuration = shadowTillErrorStats.avgDuration;

                    // Append logs
                    if (this.buffer.logs.length > 0) {
                        this.logs = [...this.buffer.logs, ...this.logs].slice(0, 100);
                        this.buffer.logs = [];
                    }

                    // Update Chart
                    if (this.buffer.chartPoints.length > 0) {
                         const points = this.buffer.chartPoints; // Take all
                         this.buffer.chartPoints = [];
                         
                         if (chartInstance.data.labels.length > 100) {
                             const remove = chartInstance.data.labels.length - 100 + points.length;
                             if (remove > 0) {
                                 chartInstance.data.labels.splice(0, remove);
                                 chartInstance.data.datasets[0].data.splice(0, remove);
                             }
                         }
                         
                         points.forEach(p => {
                             chartInstance.data.labels.push('');
                             chartInstance.data.datasets[0].data.push(p);
                         });
                         chartInstance.update('none');
                    }

                    // p95 Calc (Sync shadow to UI)
                    if (shadowAllDurations.length > 0) {
                         const sorted = [...shadowAllDurations].sort((a, b) => a - b);
                         const idx = Math.floor(sorted.length * 0.95);
                         this.stats.p95 = sorted[idx];
                         shadowStats.p95 = this.stats.p95;
                    }
                },

                async runWorker(workerId, context) {
                     while (context.runsCompleted < context.totalRuns && !this.shouldStop) {
                        context.runsCompleted++; 
                        const runsLeft = context.totalRuns - context.runsCompleted;
                        if (runsLeft < 0) break;
                        
                        for (const req of context.requests) {
                             if (this.shouldStop) break;
                             
                             const cycleStartTime = Date.now();
                                                           // 1. Start Request
                              this.activeWorkers++;
                              shadowStats.initiated++;
                             try {
                                 await this.executeRequest(req, context.environment);
                             } finally {
                                 this.activeWorkers--;
                             }
                             
                             // 2. Overlapping Delay Logic:
                             // Calculate remaining delay based on actual execution time.
                             // This ensures that the next request starts exactly 'delay' ms after
                             // the previous one STARTED, rather than after it FINISHED.
                             const elapsed = Date.now() - cycleStartTime;
                             const remainingDelay = Math.max(0, this.config.delay - elapsed);
                             
                             if (remainingDelay > 0 && !this.shouldStop) {
                                 await new Promise(r => setTimeout(r, remainingDelay));
                             }
                        }
                     }
                },

                async runArrivalRateOrchestrator(context) {
                    let currentTps = this.config.initialTps || 1;
                    const targetTps = this.config.targetTps || 1;
                    const rampStep = this.config.rampStep || 0;
                    const batchDelay = this.config.batchDelay || 0;
                    
                    let requestsInStep = 0;
                    let lastRampCheckTotal = 0;

                    while (context.runsCompleted < context.totalRuns && !this.shouldStop) {
                        const slotStartTime = Date.now();
                        
                        // 1. Calculate how many requests to send in this 1-second slot
                        // We use the current TPS as the "Batch Size" for this second
                        const requestsToTrigger = Math.min(
                            currentTps, 
                            (context.totalRuns * context.requests.length) - shadowStats.initiated
                        );

                        if (requestsToTrigger <= 0) break;

                        // 2. Trigger requests up to Concurrency Cap (VUs)
                        for (let i = 0; i < requestsToTrigger; i++) {
                            if (this.shouldStop) break;
                            
                            // If we hit concurrency cap, wait for a worker to be free
                            while (this.activeWorkers >= this.config.concurrency && !this.shouldStop) {
                                await new Promise(r => setTimeout(r, 5));
                            }

                            if (this.shouldStop) break;

                            // Select request from collection (round robin or sequence)
                            const reqIndex = shadowStats.initiated % context.requests.length;
                            const req = context.requests[reqIndex];
                            
                            // Track iterations
                            if (reqIndex === 0) context.runsCompleted++;

                            // Fire and forget (orchestrator doesn't wait for response, workers handle it)
                            this.activeWorkers++;
                            shadowStats.initiated++;
                            this.executeRequest(req, context.environment).finally(() => {
                                this.activeWorkers--;
                            });

                            // Sub-second staggering to prevent atomic bursts
                            if (requestsToTrigger > 50) {
                                if (i % 10 === 0) await new Promise(r => setTimeout(r, 1));
                            }
                        }

                        // 3. Ramp-up Logic
                        if (rampStep > 0 && currentTps < targetTps) {
                            const totalSinceLastRamp = shadowStats.total - lastRampCheckTotal;
                            if (totalSinceLastRamp >= rampStep) {
                                // Increase TPS (e.g., increase by 10% or a fixed amount)
                                // Let's do a linear increase towards target
                                currentTps = Math.min(targetTps, currentTps + Math.ceil(targetTps * 0.1));
                                lastRampCheckTotal = shadowStats.total;
                                console.log(`[Ramp] Increased TPS to ${currentTps}`);
                            }
                        }

                        // 4. Slot Timing & Batch Delay
                        const elapsed = Date.now() - slotStartTime;
                        const sleepTime = Math.max(0, 1000 - elapsed) + batchDelay;
                        
                        if (sleepTime > 0 && !this.shouldStop) {
                            await new Promise(r => setTimeout(r, sleepTime));
                        }
                    }

                    // Final wait for outstanding requests
                    while (this.activeWorkers > 0 && !this.shouldStop) {
                        await new Promise(r => setTimeout(r, 100));
                    }
                },

                async executeRequest(req, env) {
                    const start = Date.now();
                    let status = 0;
                    let responseData = null;
                    let isSuccess = false;
                    let body = req.body; // Defined outer scope
                    let displayBody = req.body; // Body for logging (plain object)
                    let url = req.url;
                    let headers = req.headers || {};

                    try {
                        // Execute pre-request script
                        if (!this.executeRunnerPreScript(req, env)) {
                            throw new Error('Pre-request script failed');
                        }

                        // 1. Substitute variables
                        
                        // Prepare variables map
                        let variables = {};
                        if (env && env.variables) {
                             if (Array.isArray(env.variables)) {
                                 env.variables.forEach(v => variables[v.key] = v.value);
                             } else if (typeof env.variables === 'object') {
                                 variables = env.variables;
                             }
                        }

                        const sub = (str) => {
                            if (typeof str !== 'string') return str;
                            return str.replace(/\{\{(.+?)\}\}/g, (match, key) => {
                                return variables[key.trim()] || match;
                            });
                        };

                        url = sub(url);
                        // Header substitution
                        const finalHeaders = {};
                        if (Array.isArray(headers)) {
                             // If headers is array of {key, value}
                             headers.forEach(h => {
                                 if (h.key) finalHeaders[sub(h.key)] = sub(h.value);
                             });
                        } else if (typeof headers === 'object') {
                             Object.keys(headers).forEach(k => {
                                 finalHeaders[sub(k)] = sub(headers[k]);
                             });
                        }
                        
                        if (body) {
                            if (req.body_type === 'form-data') {
                                try {
                                    // Parse the body as JSON array of form fields
                                    const formFields = typeof body === 'string' ? JSON.parse(body) : body;
                                    const displayObj = {}; // For visualization

                                    if (Array.isArray(formFields)) {
                                        const formData = new FormData();
                                        formFields.forEach(field => {
                                            // BUG FIX: Only include ENABLED items
                                            if (field.key && field.enabled !== false) {
                                                const key = sub(field.key);
                                                const value = sub(field.value);
                                                formData.append(key, value);
                                                displayObj[key] = value;
                                            }
                                        });
                                        body = formData;
                                        displayBody = displayObj; // Use object for display
                                        delete finalHeaders['Content-Type'];
                                    } else if (typeof formFields === 'object' && formFields !== null) {
                                        // Handle case where body is stored as a flat key-value object
                                        const formData = new FormData();
                                        Object.keys(formFields).forEach(k => {
                                            const key = sub(k);
                                            const value = sub(formFields[k]);
                                            formData.append(key, value);
                                            displayObj[key] = value;
                                        });
                                        body = formData;
                                        displayBody = displayObj; // Use object for display
                                        delete finalHeaders['Content-Type'];
                                    }
                                } catch (e) {
                                    console.error('Failed to parse form-data body', e);
                                    body = sub(body);
                                    displayBody = body;
                                }
                            } else {
                                body = sub(body);
                                displayBody = body;
                            }
                        }

                        const axiosConfig = {
                            method: req.method || 'GET',
                            url: url,
                            headers: finalHeaders,
                            data: body,
                            timeout: this.config.timeout || 5000,
                            validateStatus: () => true 
                        };

                        let res;
                        // NATIVE BRIDGE: If running in Electron Native App, bypass browser connection limits
                        if (window.apiVaultNative && window.apiVaultNative.isNative && typeof window.apiVaultNative.sendRequest === 'function') {
                            // Prepare a clean configuration that can be cloned across IPC bridge
                            // (We must remove functions like validateStatus and complex objects like FormData)
                            const nativeConfig = {
                                method: axiosConfig.method,
                                url: axiosConfig.url,
                                headers: axiosConfig.headers,
                                // If it's form-data, we pass the plain object (displayBody) instead of the browser's FormData instance
                                data: (req.body_type === 'form-data') ? displayBody : axiosConfig.data,
                                timeout: axiosConfig.timeout
                            };
                            res = await window.apiVaultNative.sendRequest(nativeConfig);
                        } else {
                            res = await axios(axiosConfig);
                        }
                        
                        status = res.status;
                        responseData = res.data;

                        // ASSERTIONS: Use custom assertion if defined
                        if (this.config.assertionScript) {
                             try {
                                 // Context: res (axios response), data/body (actual response content)
                                 const scriptBody = this.config.assertionScript.trim();
                                 const assertFunc = new Function('res', 'data', 'body', `return (!!(${scriptBody}))`);
                                 isSuccess = assertFunc(res, responseData, responseData);
                             } catch (e) {
                                 console.warn('Assertion failed to evaluate', e);
                                 // If assertion script itself is broken, we count as failure to be safe
                                 // unless user explicitly wants fallback. For now, strict failure.
                                 isSuccess = false;
                             }
                        } else {
                             isSuccess = status >= 200 && status < 300;
                        }

                        // Execute post-response script
                        this.executeRunnerPostScript(req, env, responseData);
                    } catch (e) {
                         console.error('Runner: Request failed', e);
                         status = e.response ? e.response.status : 0;
                         responseData = e.response ? e.response.data : e.message;
                         isSuccess = false;
                    }

                    const duration = Date.now() - start;
                    // Pass the SUBSTITUTED body and SUCCESS state
                    this.recordResult(req, status, duration, responseData, displayBody, isSuccess);
                },
                
                recordResult(req, status, duration, response, requestBody, isSuccess) {
                    shadowStats.total++;
                    
                    const wasSuccessful = !!isSuccess;

                    if (wasSuccessful) {
                        shadowStats.passed++;
                        if (status >= 200 && status < 300) shadowStats.codes['2xx']++;
                        else shadowStats.codes['other']++;
                        
                        shadowTillErrorStats.total++;
                        shadowTillErrorStats.totalDuration += duration;
                        shadowTillErrorStats.avgDuration = Math.round(shadowTillErrorStats.totalDuration / shadowTillErrorStats.total);
                    } else {
                        shadowStats.failed++;
                        if (status >= 400 && status < 500) shadowStats.codes['4xx']++;
                        else if (status >= 500) shadowStats.codes['5xx']++;
                        else shadowStats.codes['other']++;
                    }
                    
                    shadowStats.totalDuration += duration;
                    shadowStats.avgDuration = Math.round(shadowStats.totalDuration / shadowStats.total);
                    
                    shadowAllDurations.push(duration);

                    const logItem = {
                        id: Date.now() + Math.random(),
                        timestamp: Date.now(),
                        name: req.name,
                        status: status,
                        duration: duration,
                        response: response,
                        requestBody: requestBody,
                        isSuccess: wasSuccessful
                    };
                    
                    this.buffer.logs.unshift(logItem);
                    shadowFullLogs.push(logItem); 
                    this.buffer.chartPoints.push(duration);
                },

                resetStats() {
                    // Reset Shadow Variables
                    shadowStats = {
                        total: 0, passed: 0, failed: 0, totalDuration: 0, avgDuration: 0,
                        p95: 0, min: 0, max: 0, tps: 0, initiated: 0, initTps: 0,
                        codes: { '2xx': 0, '3xx': 0, '4xx': 0, '5xx': 0, 'other': 0 }
                    };
                    shadowTillErrorStats = { total: 0, totalDuration: 0, avgDuration: 0, tps: 0 };
                    shadowFullLogs = [];
                    shadowAllDurations = [];

                    // Reset Reactive Stats (UI)
                    this.stats = {
                        total: 0, passed: 0, failed: 0, totalDuration: 0, avgDuration: 0,
                        p95: 0, min: 0, max: 0, tps: 0, initTps: 0,
                        codes: { '2xx': 0, '3xx': 0, '4xx': 0, '5xx': 0, 'other': 0 }
                    };
                    this.tillErrorStats = {
                        total: 0, totalDuration: 0, avgDuration: 0, tps: 0
                    };
                },
                
                saveRunToHistory() {
                    this.history.unshift({
                        timestamp: Date.now(),
                        config: {...this.config},
                        stats: {...shadowStats},
                        logs: [...this.logs]
                    });
                },

                loadFromHistory(run) {
                    if (this.isRunning) return;
                    this.stats = run.stats;
                    this.logs = run.logs;
                    this.config = run.config;
                    toastr.info('Loaded past run results');
                },

                // Script Execution for Runner
                createRunnerPmObject(req, env, responseData = null) {
                    const variables = {};
                    if (env && env.variables) {
                        if (Array.isArray(env.variables)) {
                            env.variables.forEach(v => variables[v.key] = v.value);
                        } else if (typeof env.variables === 'object') {
                            Object.assign(variables, env.variables);
                        }
                    }

                    const pm = {
                        environment: {
                            get: (key) => variables[key] || undefined,
                            set: (key, value) => {
                                variables[key] = String(value);
                                // Update in env.variables array as well
                                if (env && env.variables && Array.isArray(env.variables)) {
                                    const existing = env.variables.find(v => v.key === key);
                                    if (existing) {
                                        existing.value = String(value);
                                    } else {
                                        env.variables.push({ key, value: String(value), enabled: true });
                                    }
                                }
                            }
                        },
                        request: {
                            url: req.url || '',
                            method: req.method || 'GET',
                            headers: {},
                            body: req.body || ''
                        }
                    };

                    if (responseData) {
                        pm.response = {
                            json: () => {
                                try {
                                    if (typeof responseData === 'object') return responseData;
                                    return JSON.parse(responseData);
                                } catch (e) {
                                    return null;
                                }
                            },
                            text: () => typeof responseData === 'string' ? responseData : JSON.stringify(responseData),
                            code: responseData.status_code || 0,
                            status: responseData.status_code || 0
                        };
                    }

                    return pm;
                },

                executeRunnerPreScript(req, env) {
                    const script = req.pre_script;
                    if (!script || !script.trim()) return true;

                    try {
                        const pm = this.createRunnerPmObject(req, env);
                        const scriptFunction = new Function('pm', 'console', script);
                        scriptFunction(pm, console);
                        return true;
                    } catch (err) {
                        console.error('[Runner Pre-script Error]', req.name, err);
                        return false;
                    }
                },

                executeRunnerPostScript(req, env, responseData) {
                    const script = req.post_script;
                    if (!script || !script.trim()) return;

                    try {
                        const pm = this.createRunnerPmObject(req, env, responseData);
                        const scriptFunction = new Function('pm', 'console', script);
                        scriptFunction(pm, console);
                    } catch (err) {
                        console.error('[Runner Post-script Error]', req.name, err);
                    }
                },

                downloadSummaryReport() {
                    const grade = this.errorRate() < 1 ? 'A' : (this.errorRate() < 5 ? 'B' : 'F');
                    const content = 
`LOAD TEST SUMMARY REPORT
===========================
Date: ${new Date().toISOString()}
Collection: ${this.collection.name}
Request: ${this.targetRequest ? this.targetRequest.name : 'All'}

PERFORMANCE GRADE: ${grade}
(${this.errorRate()}% Error Rate)

CONFIGURATION
-------------
Virtual Users: ${this.config.concurrency}
Iterations: ${this.config.iterations}
Delay: ${this.config.delay}ms
Timeout: ${this.config.timeout}ms

RESULTS (Overall)
-----------------
Total Requests: ${this.stats.total}
Passed: ${this.stats.passed}
Failed: ${this.stats.failed}

SUCCESS-ONLY METRICS (Till Error Efficiency)
-------------------------------------------
Avg TPS: ${this.tillErrorStats.tps}/s (Successful requests per second)
Avg Latency: ${this.tillErrorStats.avgDuration}ms (Excludes failures)
p95 Latency: ${this.stats.p95}ms

Status Codes:
2xx: ${this.stats.codes['2xx']}
4xx: ${this.stats.codes['4xx']}
5xx: ${this.stats.codes['5xx']}
`;
                    this.downloadFile('summary_report.txt', content, 'text/plain');
                },

                downloadDetailedReport() {
                    // CSV Header
                    let csv = `Load Test Detailed Report\nGenerated: ${new Date().toISOString()}\n`;
                    csv += `Config: ${this.config.iterations} iterations, ${this.config.concurrency} VUs, ${this.config.delay}ms delay, ${this.config.timeout}ms timeout\n\n`;
                    csv += 'Timestamp,Request Name,Status,Duration (ms),Result,Response Data\n';
                    
                    shadowFullLogs.forEach(log => {
                        const time = new Date(log.timestamp).toISOString();
                        const result = log.isSuccess ? 'PASS' : 'FAIL';
                        
                        let cleanResponse = '';
                        try {
                            cleanResponse = typeof log.response === 'object' 
                                ? JSON.stringify(log.response) 
                                : String(log.response);
                            cleanResponse = cleanResponse.replace(/"/g, '""');
                        } catch (e) {
                            cleanResponse = 'Error stringifying response';
                        }
 
                         csv += `${time},"${log.name}",${log.status},${log.duration},${result},"${cleanResponse}"\n`;
                     });
 
                     this.downloadFile('detailed_report.csv', csv, 'text/csv');
                 },

                downloadFile(filename, content, mime) {
                    const blob = new Blob([content], { type: mime });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                }
            }
        }
    </script>
</x-app-layout>
