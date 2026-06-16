<x-app-layout>
    <div class="h-full flex flex-col p-6 space-y-6" x-init="
        const saved = localStorage.getItem('last_full_check');
        if (saved) results = JSON.parse(saved);
    " x-data="{ 
        isRunning: false,
        targetUrl: null,
        device: 'desktop',
        throttling: 'none',
        results: null,
        history: [],
        currentTab: 'audit',
        showPreview: false,
        previewDevice: 'desktop',
        auditProgress: { phase: 'IDLE', status: 'Ready to audit' },
        currentStep: 0,
        showAdvanced: false,
        showMacroSample: false,
        customHeaders: '',
        macroScript: '',
        isInteractive: false,
        disableCache: false,
        async runAudit() {
            if (!this.targetUrl) {
                toastr.error('Please enter a valid URL');
                return;
            }

            // Sync Preview Modal
            this.showPreview = true;
            this.previewDevice = this.device;
            this.isRunning = true;
            this.results = null;
            this.auditProgress = { phase: 'STARTING', status: 'Waking up engine...' };
            
            localStorage.removeItem('last_full_check');

            try {
                const engine = new FullCheckEngine();
                
                // Find the preview iframe inside the modal
                // Note: We wait a tick for teleport/x-show to ensure element exists
                await this.$nextTick(); 
                const iframe = document.querySelector('#preview-iframe');

                this.results = await engine.runAll(
                    this.targetUrl, 
                    { 
                        device: this.device, 
                        throttling: this.throttling,
                        headers: this.parseHeaders(),
                        macro: this.parseMacro(),
                        interactive: this.isInteractive,
                        disableCache: this.disableCache,
                        existingIframe: iframe
                    },
                    (progress) => {
                        this.auditProgress = progress;
                        // Logic to map phase to a 0-100 step for a progress bar if needed
                        const phases = ['INITIALIZING', 'LOADING', 'ANALYZING', 'PERFORMANCE', 'SEO', 'UI_CHECK', 'ACCESSIBILITY', 'BEST_PRACTICES', 'CONNECTIVITY', 'COMPLETED'];
                        this.currentStep = phases.indexOf(progress.phase) + 1;
                    }
                );

                localStorage.setItem('last_full_check', JSON.stringify(this.results));
                await this.saveResult(this.results);
                toastr.success('Audit completed successfully');
                this.showPreview = false; // Close after success for clean view of results
            } catch (e) {
                console.error(e);
                toastr.error('Audit failed: ' + e.message);
                this.auditProgress = { phase: 'ERROR', status: e.message };
            } finally {
                this.isRunning = false;
            }
        },
        async saveResult(data) {
            try {
                const res = await axios.post('/api/full-checks', {
                    url: this.targetUrl,
                    status: 'completed',
                    performance_score: data.performance.score,
                    seo_score: data.seo.score,
                    orientation_score: data.orientation.score,
                    network_score: data.network.score,
                    accessibility_score: data.accessibility.score,
                    best_practices_score: data.bestPractices.score,
                    overall_score: data.overall,
                    report_data: data
                });
                window.location.reload(); 
            } catch (e) {
                console.error(e);
            }
        },
        getSuggestions() {
            if (!this.results) return [];
            let suggestions = [];
            
            const categories = [
                { id: 'runtime', name: 'Runtime Health' },
                { id: 'macro', name: 'User Journey' },
                { id: 'ui', name: 'UI Validation' },
                { id: 'performance', name: 'Performance' },
                { id: 'seo', name: 'SEO' },
                { id: 'accessibility', name: 'Accessibility' },
                { id: 'bestPractices', name: 'Best Practices' },
                { id: 'security', name: 'Security' },
                { id: 'technologies', name: 'Technologies' },
                { id: 'uxContent', name: 'UX & Content' },
                { id: 'orientation', name: 'UI Resilience' },
                { id: 'network', name: 'Network' }
            ];

            categories.forEach(cat => {
                const res = this.results[cat.id];
                if (!res) return;

                if (res.metrics?.status === 'CROSS_ORIGIN_RESTRICTED') {
                    suggestions.push({ 
                        cat: cat.name, 
                        text: 'Security restricted depth. Use Native App for 100% audit accuracy.',
                        type: 'warning'
                    });
                } else if (res.score < 90) {
                    if (res.metrics?.errors && res.metrics.errors.length > 0) {
                        res.metrics.errors.forEach(err => suggestions.push({ cat: cat.name, text: err.issue, fix: err.fix, type: 'error' }));
                    } else if (res.metrics?.issues && res.metrics.issues.length > 0) {
                        res.metrics.issues.forEach(issue => suggestions.push({ cat: cat.name, text: issue, type: 'error' }));
                    } else if (cat.id === 'performance' && res.metrics.slowAssets?.length > 0) {
                        res.metrics.slowAssets.slice(0, 3).forEach(asset => {
                            suggestions.push({ 
                                cat: 'Performance', 
                                text: `Slow ${asset.type}: ${asset.name} (${asset.duration}). Consider minifying or using a CDN.`, 
                                type: 'warning' 
                            });
                        });
                    } else if (cat.id === 'performance' && parseFloat(res.metrics.jitter) > 150) {
                        suggestions.push({ 
                            cat: 'Performance', 
                            text: `High interaction jitter (${res.metrics.jitter}). The page 'stutters' during interaction. Optimize main-thread scripts.`, 
                            type: 'error' 
                        });
                    } else if (cat.id === 'performance' && res.metrics.lateArrivalDelay) {
                        suggestions.push({ 
                            cat: 'Performance', 
                            text: `Significant post-load delay (${res.metrics.lateArrivalDelay}). Check 'Late Arrivals' for blocking scripts/assets.`, 
                            type: 'warning' 
                        });
                    } else if (cat.id === 'performance') {
                        suggestions.push({ cat: 'Performance', text: 'TTI is high. Optimize asset loading and reduce script payloads.', type: 'info' });
                    }
                }
                
                // Security Nudge
                if (cat.id === 'security' && res.score < 100) {
                     if (res.metrics?.message) {
                        suggestions.push({ cat: 'Security', text: res.metrics.message, type: 'warning' });
                     }
                }

                // Tech & UX Nudges
                if (cat.id === 'technologies') {
                    if (res.metrics?.eco?.grade === 'F') suggestions.push({ cat: 'Eco-Index', text: 'Heavy carbon footprint. Optimize assets to reduce CO2.', type: 'error' });
                    if (res.metrics?.pwa?.score < 100) suggestions.push({ cat: 'PWA', text: 'App is not installable. Add manifest & theme-color.', type: 'info' });
                }
                
                if (cat.id === 'uxContent') {
                    if (res.metrics?.social?.ogImage === false) suggestions.push({ cat: 'Social', text: 'Missing Open Graph Image. Links will look broken on social media.', type: 'warning' });
                    if (res.metrics?.links?.unsafe > 0) suggestions.push({ cat: 'Security', text: 'Unsafe target=\'_blank\' links detected. Add rel=\'noopener\'.', type: 'error' });
                }
            });
            
            return suggestions;
        },
        scoreColor(score) {
            if (score >= 90) return 'text-green-500';
            if (score >= 70) return 'text-yellow-500';
            return 'text-red-500';
        },
        parseHeaders() {
            if (!this.customHeaders.trim()) return {};
            try {
                return JSON.parse(this.customHeaders);
            } catch (e) {
                toastr.error('Invalid JSON in Custom Headers');
                throw new Error('Invalid JSON Headers');
            }
        },
        parseMacro() {
            if (!this.macroScript.trim()) return null;
            try {
                return JSON.parse(this.macroScript);
            } catch (e) {
                toastr.error('Invalid JSON in Journey Script');
                throw new Error('Invalid JSON Macro');
            }
        }
    }">

    <!-- Live Preview Modal -->
    <template x-teleport="body">
        <div x-show="showPreview" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/80 backdrop-blur-sm p-4"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100" @keydown.escape.window="showPreview = false">
            <div class="bg-card border border-border-theme w-full max-w-6xl h-[90vh] flex flex-col rounded-3xl overflow-hidden shadow-2xl">
                <!-- Modal Header -->
                <div class="p-6 bg-app border-b border-border-theme flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <h3 class="font-black text-text-main text-xl tracking-tighter uppercase">Live Audit Preview</h3>
                        <div class="flex bg-accent/10 border border-accent/20 rounded-xl p-1">
                            <button @click="previewDevice = 'desktop'" :class="previewDevice === 'desktop' ? 'bg-accent text-white' : 'text-text-dim hover:text-text-main'" class="px-3 py-1 rounded-lg text-xs font-bold transition-all">Desktop</button>
                            <button @click="previewDevice = 'mobile'" :class="previewDevice === 'mobile' ? 'bg-accent text-white' : 'text-text-dim hover:text-text-main'" class="px-3 py-1 rounded-lg text-xs font-bold transition-all">Mobile</button>
                        </div>
                    </div>
                    <button @click="showPreview = false" class="p-2 hover:bg-accent/10 rounded-full transition-all text-text-dim hover:text-accent">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <!-- Preview Body -->
                <div class="flex-1 bg-app p-8 flex justify-center items-start overflow-hidden relative">
                    <!-- Progress Overlay -->
                    <template x-if="isRunning">
                        <div x-show="auditProgress.phase !== 'WAITING_FOR_USER'" 
                             class="absolute inset-0 z-50 flex flex-col items-center justify-center p-8 text-center bg-black/60 backdrop-blur-sm transition-all duration-700">
                           <div class="w-full max-w-md space-y-6">
                                <div class="relative">
                                    <div class="w-16 h-16 border-4 border-accent/20 border-t-accent rounded-full animate-spin mx-auto"></div>
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="text-[10px] font-black text-accent" x-text="currentStep + '/10'"></span>
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <h4 class="text-xl font-black text-white uppercase tracking-tighter" x-text="auditProgress.phase.replace('_', ' ')"></h4>
                                    <p class="text-xs text-text-dim lowercase" x-text="auditProgress.status"></p>
                                </div>
                                <!-- Progress Bar -->
                                <div class="w-full h-1 bg-white/10 rounded-full overflow-hidden">
                                    <div class="h-full bg-accent transition-all duration-500" :style="'width: ' + (currentStep * 10) + '%'"></div>
                                </div>
                           </div>
                        </div>
                    </template>

                    <!-- Interactive Mode Overlay Button -->
                    <template x-if="isRunning && auditProgress.phase === 'WAITING_FOR_USER'">
                        <div class="absolute bottom-10 z-[100] flex justify-center w-full pointer-events-none gap-4">
                            <button @click="showPreview = false; isRunning = false" 
                                    class="pointer-events-auto bg-red-500/80 hover:bg-red-600 text-white px-6 py-3 rounded-full font-bold text-sm shadow-xl backdrop-blur-md transition-all flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                Cancel Audit
                            </button>
                            <button @click="window.__startFullCheckAnalysis()" 
                                    class="pointer-events-auto bg-green-500 hover:bg-green-600 text-white px-8 py-3 rounded-full font-black text-lg shadow-2xl shadow-green-500/30 transform hover:scale-105 transition-all flex items-center gap-2 animate-bounce">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                Start Analysis Now
                            </button>
                        </div>
                    </template>

                    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden transition-all duration-500 relative"
                         :style="previewDevice === 'mobile' ? 'width: 375px; height: 667px;' : 'width: 100%; height: 100%;'">
                        <iframe id="preview-iframe" class="w-full h-full border-none"></iframe>
                    </div>
                </div>
                <!-- Footer Info -->
                <div class="p-4 bg-app border-t border-border-theme text-center">
                    <p class="text-[10px] text-text-dim uppercase tracking-widest font-black">Auditing: <span x-text="targetUrl"></span></p>
                </div>
            </div>
        </div>
    </template>

    <!-- Macro Sample Modal -->
    <template x-teleport="body">
        <div x-show="showMacroSample" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/80 backdrop-blur-sm p-4"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100" @keydown.escape.window="showMacroSample = false">
            <div class="bg-card border border-border-theme w-full max-w-lg rounded-3xl overflow-hidden shadow-2xl p-8 space-y-6" @click.away="showMacroSample = false">
                <div class="flex justify-between items-center border-b border-border-theme pb-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-accent/10 rounded-xl">
                            <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <h3 class="text-xl font-black text-text-main tracking-tighter uppercase">Login Journey Template</h3>
                    </div>
                    <button @click="showMacroSample = false" class="p-2 hover:bg-accent/10 rounded-full transition-all text-text-dim hover:text-accent">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="space-y-4">
                    <p class="text-xs text-text-dim leading-relaxed">Copy and paste this JSON into the script box. Adjust the <code class="text-accent font-bold">target</code> selectors to match your site's HTML.</p>
                    <div class="bg-app p-6 rounded-2xl border border-border-theme overflow-x-auto relative group">
                        <pre class="text-[11px] text-text-main font-mono leading-relaxed overflow-x-auto"><code>[
  { 
    "action": "type", 
    "target": "input[name='email']", 
    "value": "your-email@example.com" 
  },
  { 
    "action": "type", 
    "target": "input[name='password']", 
    "value": "your-secure-password" 
  },
  { 
    "action": "click", 
    "target": "button[type='submit']" 
  },
  { 
    "action": "wait", 
    "value": 3000 
  },
  { 
    "action": "assert", 
    "value": "Welcome" 
  }
]</code></pre>
                        <button @click="navigator.clipboard.writeText($el.previousElementSibling.innerText); toastr.success('Script copied!')" 
                                class="absolute top-4 right-4 p-2 bg-accent/10 hover:bg-accent text-accent hover:text-white rounded-lg transition-all opacity-0 group-hover:opacity-100">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button @click="showMacroSample = false" class="px-8 py-3 bg-accent text-white rounded-xl font-black text-sm hover:bg-accent-hover transition-all shadow-lg shadow-accent/20 uppercase tracking-widest">Close</button>
                </div>
            </div>
        </div>
    </template>
        <!-- Header -->
        <div class="flex justify-between items-center bg-card p-6 rounded-xl border border-border-theme shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-text-main">Full Check Hub</h1>
                <p class="text-text-dim text-sm italic">Full top-to-bottom UI & Performance audit (Client-Side)</p>
            </div>
            
            <div class="flex items-center gap-4 flex-1 max-w-3xl px-8">
                <input type="text" x-model="targetUrl" placeholder="Enter URL to audit (e.g. https://example.com)" 
                       class="flex-1 bg-app border border-border-theme rounded-lg px-4 py-2 text-text-main focus:ring-2 focus:ring-accent outline-none">
                
                <div class="flex bg-app border border-border-theme rounded-lg p-1">
                    <button @click="device = 'desktop'" :class="device === 'desktop' ? 'bg-accent text-white shadow-sm' : 'text-text-dim hover:text-text-main'" class="px-3 py-1 rounded-md text-xs font-bold transition-all flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        Desktop
                    </button>
                    <button @click="device = 'mobile'" :class="device === 'mobile' ? 'bg-accent text-white shadow-sm' : 'text-text-dim hover:text-text-main'" class="px-3 py-1 rounded-md text-xs font-bold transition-all flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        Mobile
                    </button>
                </div>

                <div class="flex bg-app border border-border-theme rounded-lg p-1">
                    <button @click="throttling = 'none'" :class="throttling === 'none' ? 'bg-accent text-white shadow-sm' : 'text-text-dim hover:text-text-main'" class="px-2 py-1 rounded-md text-[10px] uppercase font-black transition-all whitespace-nowrap">
                        No Throttling
                    </button>
                    <button @click="throttling = 'fast3g'" :class="throttling === 'fast3g' ? 'bg-accent text-white shadow-sm' : 'text-text-dim hover:text-text-main'" class="px-3 py-1 rounded-md text-[10px] uppercase font-black transition-all whitespace-nowrap">
                        Fast 3G
                    </button>
                    <button @click="throttling = 'slow3g'" :class="throttling === 'slow3g' ? 'bg-accent text-white shadow-sm' : 'text-text-dim hover:text-text-main'" class="px-3 py-1 rounded-md text-[10px] uppercase font-black transition-all whitespace-nowrap">
                        Slow 3G
                    </button>
                </div>
            </div>

            <!-- Advanced Options Toggle -->
            <div class="relative mr-4">
                <button @click="showAdvanced = !showAdvanced" class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-text-dim hover:text-accent transition-colors">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    Advanced
                </button>
                
                <div x-show="showAdvanced" style="display: none;" 
                     @click.away="showAdvanced = false"
                     class="absolute top-8 right-0 w-96 bg-card border border-border-theme rounded-xl shadow-2xl z-50 p-4 space-y-3"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0">
                    
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" x-model="isInteractive" class="w-4 h-4 rounded border-border-theme text-accent focus:ring-accent bg-app">
                            <div>
                                <span class="text-xs font-bold text-text-main group-hover:text-accent transition-colors">Interactive Mode (Manual Navigation)</span>
                                <p class="text-[10px] text-text-dim">Pause audit to login/navigate manually before analysis.</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2 cursor-pointer group">
                            <input type="checkbox" x-model="disableCache" class="w-4 h-4 rounded border-border-theme text-accent focus:ring-accent bg-app">
                            <div>
                                <span class="text-xs font-bold text-text-main group-hover:text-accent transition-colors">Disable Cache</span>
                                <p class="text-[10px] text-text-dim">Force fresh reload (no-cache headers + timestamp).</p>
                            </div>
                        </label>
                        
                        <div class="pt-2 border-t border-border-theme">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-bold text-text-main">Journey Script (JSON)</span>
                                <button @click="showMacroSample = true" class="text-accent hover:text-accent-hover transition-colors" title="View Sample Script">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </button>
                            </div>
                            <p class="text-[10px] text-text-dim mb-1">Automate interactions (e.g. login).</p>
                            <textarea x-model="macroScript" class="w-full bg-app border border-border-theme rounded-lg px-3 py-2 text-xs text-text-main focus:ring-2 focus:ring-accent outline-none font-mono" rows="4" placeholder='[{"action":"click", "target":"#btn"}]'></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <button @click="runAudit()" :disabled="isRunning" 
                    class="bg-accent hover:bg-accent-hover text-white px-4 py-1 rounded-lg font-bold flex items-center gap-2 transition-all disabled:opacity-50 whitespace-nowrap">
                <template x-if="!isRunning">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </template>
                <template x-if="isRunning">
                    <svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </template>
                <span x-text="isRunning ? 'Auditing...' : 'Start Audit'"></span>
            </button>
        </div>

        <div class="flex gap-6 flex-1 min-h-0">
            <!-- Main Audit Results -->
            <div class="flex-1 bg-card rounded-xl border border-border-theme border-theme flex flex-col overflow-hidden shadow-lg">
                <div class="flex border-b border-border-theme bg-[#252526]">
                    <button @click="currentTab = 'audit'" :class="currentTab === 'audit' ? 'border-accent text-accent' : 'border-transparent text-text-dim'" class="px-6 py-3 border-b-2 font-medium transition-colors">Current Results</button>
                    <button @click="currentTab = 'history'" :class="currentTab === 'history' ? 'border-accent text-accent' : 'border-transparent text-text-dim'" class="px-6 py-3 border-b-2 font-medium transition-colors text-[#94a3b8]">Audit History</button>
                </div>

                <div class="p-6 overflow-y-auto flex-1 bg-app">
                    <template x-if="currentTab === 'audit'">
                        <div class="space-y-6">
                            <template x-if="!results && !isRunning">
                                <div class="h-64 flex flex-col items-center justify-center text-text-dim gap-4 border-2 border-dashed border-border-theme rounded-xl bg-card">
                                    <svg class="w-16 h-16 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                    <span class="italic">Ready to run the audit on the current page environment.</span>
                                </div>
                            </template>

                            <template x-if="results">
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                    <!-- Overall Score -->
                                    <div class="col-span-full bg-card border border-border-theme p-8 rounded-xl flex items-center justify-between shadow-2xl relative overflow-hidden">
                                        <div class="flex items-center gap-6 relative z-10">
                                            <div class="flex-1">
                                                <h2 class="text-3xl font-black text-text-main tracking-tighter uppercase mb-1">Overall Score: <span :class="scoreColor(results.overall)" x-text="results.overall"></span></h2>
                                                <p class="text-text-dim text-sm font-medium">Lighthouse-standard audit based on <span x-text="results.performance.metrics.device"></span> health markers.</p>
                                            </div>
                                            <div class="text-[14rem] font-black opacity-[0.07] select-none tracking-tighter leading-none absolute -right-6 -bottom-10 pointer-events-none z-0" :class="scoreColor(results.overall)" x-text="results.overall"></div>
                                        </div>
                                    </div>

                                    <!-- Key Suggestions Block -->
                                    <template x-if="getSuggestions().length > 0">
                                        <div class="col-span-full space-y-4">
                                            <h4 class="font-black text-text-main text-xs uppercase tracking-widest pl-1">Key Recommendations</h4>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                <template x-for="sug in getSuggestions()">
                                                    <div class="bg-card border-l-4 p-4 rounded-xl flex items-start gap-4 shadow-sm hover:shadow-md transition-all group"
                                                         :class="sug.type === 'error' ? 'border-red-500 bg-red-500/5' : sug.type === 'warning' ? 'border-yellow-500 bg-yellow-500/5' : 'border-accent bg-accent/5'">
                                                        <div class="mt-0.5">
                                                            <template x-if="sug.type === 'error'"><svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></template>
                                                            <template x-if="sug.type === 'warning'"><svg class="w-4 h-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg></template>
                                                            <template x-if="sug.type === 'info'"><svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></template>
                                                        </div>
                                                        <div>
                                                            <p class="text-[10px] font-black uppercase tracking-tighter mb-1 opacity-60" x-text="sug.cat"></p>
                                                            <p class="text-xs text-text-main font-bold leading-relaxed group-hover:text-accent transition-colors" x-text="sug.text"></p>
                                                            <template x-if="sug.fix">
                                                                <p class="text-[11px] mt-2 p-2 bg-green-500/10 text-green-500 border border-green-500/20 rounded-md font-medium" x-text="'💡 Fix: ' + sug.fix"></p>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Category Cards -->
                                    <template x-for="cat in ['performance', 'seo', 'accessibility', 'bestPractices', 'security', 'technologies', 'uxContent', 'orientation', 'network', 'runtime', 'macro', 'ui']">
                                        <div class="bg-card border border-border-theme p-8 rounded-2xl flex flex-col shadow-xl min-h-[380px] transition-all hover:border-accent/30 group">
                                            <div class="flex justify-between items-start mb-8">
                                                <h4 class="font-black text-text-main text-xs uppercase tracking-[0.2em] opacity-70 group-hover:opacity-100 transition-opacity" x-text="cat"></h4>
                                                <div class="px-3 py-1 rounded-lg text-xs font-black shadow-inner" :class="scoreColor(results[cat].score) + ' bg-app'" x-text="results[cat].score"></div>
                                            </div>
                                            
                                            <div class="space-y-4 flex-1">
                                                <!-- Performance Metrics -->
                                                <template x-if="cat === 'performance'">
                                                    <div class="space-y-2">
                                                        <div class="flex justify-between text-[10px]">
                                                            <span class="text-text-dim uppercase font-black">Load Time</span>
                                                            <span class="text-text-main font-bold" x-text="results.performance.metrics.loadTime"></span>
                                                        </div>
                                                        <template x-if="results.performance.metrics.domReady">
                                                            <div class="flex justify-between text-[10px]">
                                                                <span class="text-text-dim uppercase font-black">Structure Ready</span>
                                                                <span class="text-text-main font-bold" x-text="results.performance.metrics.domReady"></span>
                                                            </div>
                                                        </template>
                                                        <template x-if="results.performance.metrics.fullyLoaded">
                                                            <div class="flex justify-between text-[10px]">
                                                                <span class="text-text-dim uppercase font-black">Fully Loaded</span>
                                                                <span class="text-accent font-bold" x-text="results.performance.metrics.fullyLoaded"></span>
                                                            </div>
                                                        </template>
                                                        <template x-if="results.performance.metrics.jitter">
                                                            <div class="flex justify-between text-[10px]">
                                                                <span class="text-text-dim uppercase font-black">Interaction Jitter</span>
                                                                <span :class="parseFloat(results.performance.metrics.jitter) > 150 ? 'text-red-500' : 'text-green-500'" class="font-bold" x-text="results.performance.metrics.jitter"></span>
                                                            </div>
                                                        </template>
                                                        <template x-if="results.performance.metrics.slowAssets?.length > 0">
                                                            <div class="pt-2 mt-2 border-t border-border-theme/30">
                                                                <p class="text-[9px] text-red-500 font-black uppercase mb-2">Bottlenecks (>200ms)</p>
                                                                <div class="space-y-1">
                                                                    <template x-for="asset in results.performance.metrics.slowAssets.slice(0, 5)">
                                                                        <div class="flex justify-between text-[9px] text-text-dim italic">
                                                                            <span class="truncate max-w-[120px]" x-text="asset.name"></span>
                                                                            <span class="text-red-500 font-bold shrink-0" x-text="asset.duration"></span>
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </template>
                                                        <template x-if="results.performance.metrics.lateArrivals?.length > 0">
                                                            <div class="pt-2 mt-2 border-t border-border-theme/30">
                                                                <p class="text-[9px] text-yellow-500 font-black uppercase mb-2">Late Arrivals (Post-Draft)</p>
                                                                <div class="space-y-1">
                                                                    <template x-for="asset in results.performance.metrics.lateArrivals">
                                                                        <div class="flex justify-between text-[9px] text-text-dim italic">
                                                                            <span class="truncate max-w-[120px]" x-text="asset.name"></span>
                                                                            <span class="text-yellow-500 font-bold shrink-0" x-text="asset.startTime"></span>
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </template>

                                                        <!-- Resource Breakdown -->
                                                        <template x-if="results.performance.metrics.assetStats">
                                                            <div class="pt-4 mt-4 border-t border-border-theme/30">
                                                                <div class="flex justify-between items-end mb-2">
                                                                    <p class="text-[9px] text-text-dim font-black uppercase">Resource Weight</p>
                                                                    <div class="text-[9px] text-text-main font-bold">
                                                                        <span x-text="results.performance.metrics.assetStats.totalCount"></span> reqs / 
                                                                        <span x-text="(results.performance.metrics.assetStats.totalSize / 1024).toFixed(0) + 'KB'"></span>
                                                                    </div>
                                                                </div>
                                                                
                                                                <!-- Stacked Bar -->
                                                                <div class="h-2 w-full bg-accent/10 rounded-full flex overflow-hidden">
                                                                    <template x-if="results.performance.metrics.assetStats.totalSize > 0">
                                                                        <div class="contents">
                                                                            <div class="h-full bg-yellow-500" :style="'width: ' + ((results.performance.metrics.assetStats.breakdown.js / results.performance.metrics.assetStats.totalSize) * 100) + '%'" title="JS"></div>
                                                                            <div class="h-full bg-blue-500" :style="'width: ' + ((results.performance.metrics.assetStats.breakdown.css / results.performance.metrics.assetStats.totalSize) * 100) + '%'" title="CSS"></div>
                                                                            <div class="h-full bg-purple-500" :style="'width: ' + ((results.performance.metrics.assetStats.breakdown.img / results.performance.metrics.assetStats.totalSize) * 100) + '%'" title="Images"></div>
                                                                            <div class="h-full bg-green-500" :style="'width: ' + ((results.performance.metrics.assetStats.breakdown.font / results.performance.metrics.assetStats.totalSize) * 100) + '%'" title="Fonts"></div>
                                                                        </div>
                                                                    </template>
                                                                </div>

                                                                <!-- Legend -->
                                                                <div class="flex flex-wrap gap-2 mt-2 justify-between">
                                                                    <div class="flex items-center gap-1 text-[8px] text-text-dim uppercase tracking-wider"><div class="w-1.5 h-1.5 rounded-full bg-yellow-500"></div> JS</div>
                                                                    <div class="flex items-center gap-1 text-[8px] text-text-dim uppercase tracking-wider"><div class="w-1.5 h-1.5 rounded-full bg-blue-500"></div> CSS</div>
                                                                    <div class="flex items-center gap-1 text-[8px] text-text-dim uppercase tracking-wider"><div class="w-1.5 h-1.5 rounded-full bg-purple-500"></div> IMG</div>
                                                                    <div class="flex items-center gap-1 text-[8px] text-text-dim uppercase tracking-wider"><div class="w-1.5 h-1.5 rounded-full bg-green-500"></div> FONT</div>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- Technologies Specific -->
                                                <template x-if="cat === 'technologies'">
                                                    <div class="space-y-4">
                                                        <!-- Stack -->
                                                        <div class="flex flex-wrap gap-3">
                                                            <template x-if="results.technologies.metrics.stack.length === 0">
                                                                <span class="text-[10px] text-text-dim italic">No specific frameworks detected.</span>
                                                            </template>
                                                            <template x-for="tech in results.technologies.metrics.stack">
                                                                <div class="flex flex-col gap-1">
                                                                    <div class="flex items-center gap-2">
                                                                        <span class="px-2 py-1 bg-accent/10 text-accent rounded-md text-[10px] font-bold border border-accent/20" x-text="tech.name"></span>
                                                                        <template x-if="tech.vulnerabilities">
                                                                            <span class="px-1.5 py-0.5 bg-red-500/10 text-red-500 rounded border border-red-500/20 text-[8px] font-black uppercase tracking-tighter">Vulnerable</span>
                                                                        </template>
                                                                    </div>
                                                                    <span class="text-[8px] text-text-dim/60 ml-1 font-mono" x-text="'v' + tech.version"></span>
                                                                </div>
                                                            </template>
                                                        </div>

                                                        <!-- Eco Index -->
                                                        <div class="p-3 bg-app rounded-lg border border-border-theme flex items-center justify-between">
                                                            <div>
                                                                <div class="text-[9px] text-text-dim uppercase font-black">Eco-Index Score</div>
                                                                <div class="text-xs text-text-main mt-1"><span x-text="results.technologies.metrics.eco.co2"></span>g CO2 / visit</div>
                                                            </div>
                                                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-sm border-2"
                                                                 :class="results.technologies.metrics.eco.grade === 'A' ? 'border-green-500 text-green-500' : (results.technologies.metrics.eco.grade === 'F' ? 'border-red-500 text-red-500' : 'border-yellow-500 text-yellow-500')"
                                                                 x-text="results.technologies.metrics.eco.grade">
                                                            </div>
                                                        </div>

                                                        <!-- PWA -->
                                                        <div class="flex justify-between text-[10px] pt-2 border-t border-border-theme/30">
                                                            <span class="text-text-dim uppercase font-black">PWA Ready</span>
                                                            <span class="font-bold" :class="results.technologies.metrics.pwa.score >= 100 ? 'text-green-500' : 'text-yellow-500'" x-text="results.technologies.metrics.pwa.score >= 100 ? 'Yes' : 'Partial'"></span>
                                                        </div>
                                                        
                                                        <!-- Third Party -->
                                                        <div class="flex justify-between text-[10px]">
                                                            <span class="text-text-dim uppercase font-black">3rd Party Blocking</span>
                                                            <span class="text-text-main font-bold" x-text="results.technologies.metrics.thirdParty.blockingTime"></span>
                                                        </div>
                                                    </div>
                                                </template>

                                                <!-- UX & Content Specific -->
                                                <template x-if="cat === 'uxContent'">
                                                    <div class="space-y-3">
                                                        <div class="grid grid-cols-2 gap-2">
                                                            <div class="p-2 bg-app rounded border border-border-theme">
                                                                <div class="text-[8px] text-text-dim uppercase font-black mb-1">Social Preview</div>
                                                                <div class="flex gap-1">
                                                                    <div class="w-2 h-2 rounded-full" :class="results.uxContent.metrics.social.ogImage ? 'bg-green-500' : 'bg-red-500'"></div>
                                                                    <span class="text-[9px]">Image</span>
                                                                    <div class="w-2 h-2 rounded-full ml-1" :class="results.uxContent.metrics.social.ogTitle ? 'bg-green-500' : 'bg-red-500'"></div>
                                                                    <span class="text-[9px]">Title</span>
                                                                </div>
                                                            </div>
                                                            <div class="p-2 bg-app rounded border border-border-theme">
                                                                <div class="text-[8px] text-text-dim uppercase font-black mb-1">Privacy</div>
                                                                <div class="text-[9px]" x-text="results.uxContent.metrics.privacy.pixels.length + ' Trackers'"></div>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="flex justify-between text-[10px] pt-2 border-t border-border-theme/30">
                                                            <span class="text-text-dim uppercase font-black">Modern Images</span>
                                                            <span class="text-accent font-bold"><span x-text="results.uxContent.metrics.images.modern"></span> / <span x-text="results.uxContent.metrics.images.modern + results.uxContent.metrics.images.legacy"></span></span>
                                                        </div>
                                                        <div class="flex justify-between text-[10px]">
                                                            <span class="text-text-dim uppercase font-black">Safe Links</span>
                                                            <span class="font-bold" :class="results.uxContent.metrics.links.unsafe > 0 ? 'text-red-500' : 'text-green-500'" x-text="results.uxContent.metrics.links.unsafe > 0 ? results.uxContent.metrics.links.unsafe + ' Unsafe' : 'All Safe'"></span>
                                                        </div>
                                                    </div>
                                                </template>

                                                <!-- General Metrics (Passed Checks) -->
                                                <template x-if="cat !== 'performance' && cat !== 'technologies' && cat !== 'uxContent' && results[cat].metrics">
                                                    <div class="grid grid-cols-1 gap-2 border-t border-border-theme/30 pt-4">
                                                        <template x-for="(val, key) in results[cat].metrics">
                                                            <template x-if="key !== 'issues' && key !== 'status' && key !== 'title'">
                                                                <div class="flex justify-between text-[10px]">
                                                                    <span class="text-text-dim uppercase font-black" x-text="key"></span>
                                                                    <span class="text-accent font-bold" x-text="val"></span>
                                                                </div>
                                                            </template>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- SEO/Acc/Best/UI Issues -->
                                                <template x-if="results[cat].metrics?.issues && results[cat].metrics.issues.length > 0">
                                                    <div class="space-y-2">
                                                        <div class="text-[9px] text-text-dim uppercase font-black border-b border-border-theme pb-1 mb-2">Detailed Issues</div>
                                                        <template x-for="issue in results[cat].metrics.issues">
                                                            <div class="flex items-start gap-2 text-[10px] text-text-dim leading-tight group">
                                                                <div class="w-1 h-1 rounded-full bg-red-500 mt-1 shrink-0 group-hover:scale-150 transition-all"></div>
                                                                <span x-text="issue"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <!-- CORS Warning -->
                                                <template x-if="results[cat].metrics?.status === 'CROSS_ORIGIN_RESTRICTED'">
                                                    <div class="bg-red-500/10 border border-red-500/20 p-3 rounded-lg">
                                                        <p class="text-[9px] text-red-500 font-bold leading-tight">CORS RESTRICTION</p>
                                                        <p class="text-[10px] text-text-dim leading-tight mt-1">Cross-origin security prevents deep analysis. Attempting Native bypass or use Same-Domain testing.</p>
                                                    </div>
                                                </template>

                                                <!-- Metadata (Title/Origin) -->
                                                <template x-if="results[cat].metrics?.title">
                                                    <div class="pt-2 border-t border-border-theme">
                                                        <p class="text-[9px] text-text-dim uppercase font-black">Detected Title</p>
                                                        <p class="text-[10px] text-text-main font-medium mt-1 truncate" x-text="results[cat].metrics.title"></p>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="currentTab === 'history'">
                        <div class="space-y-4">
                            @foreach($results as $res)
                                <div class="bg-card border border-border-theme p-4 rounded-xl flex justify-between items-center hover:bg-accent/5 transition-colors shadow-sm">
                                    <div class="flex items-center gap-6">
                                        <div class="w-12 h-12 rounded-full border-2 flex items-center justify-center font-bold {{ $res->overall_score >= 90 ? 'text-green-500 border-green-500' : ($res->overall_score >= 70 ? 'text-yellow-500 border-yellow-500' : 'text-red-500 border-red-500') }}">
                                            {{ $res->overall_score }}
                                        </div>
                                        <div>
                                            <div class="text-text-main font-bold">Audit for {{ $res->url }}</div>
                                            <div class="text-[10px] text-text-dim flex gap-4 uppercase tracking-widest mt-1 opacity-70">
                                                <span>Perf: {{ $res->performance_score }}</span>
                                                <span>SEO: {{ $res->seo_score }}</span>
                                                <span>Acc: {{ $res->accessibility_score }}</span>
                                                <span>Best: {{ $res->best_practices_score }}</span>
                                                <span class="{{ ($res->report_data['security']['score'] ?? 0) < 50 ? 'text-red-500' : '' }}">Sec: {{ $res->report_data['security']['score'] ?? '-' }}</span>
                                                <span>Tech: {{ $res->report_data['technologies']['score'] ?? '-' }}</span>
                                                <span>UX: {{ $res->report_data['uxContent']['score'] ?? '-' }}</span>
                                                <span>UI: {{ $res->orientation_score }}</span>
                                                <span class="{{ ($res->report_data['runtime']['score'] ?? 100) < 90 ? 'text-red-500' : '' }}">RT: {{ $res->report_data['runtime']['score'] ?? '-' }}</span>
                                                <span class="{{ ($res->report_data['macro']['score'] ?? 100) < 90 ? 'text-red-500' : '' }}">QA: {{ $res->report_data['macro']['score'] ?? '-' }}</span>
                                                <span class="text-accent">{{ $res->report_data['network']['metrics']['simulatedThrottling'] ?? 'No' }} Thr</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <span class="text-xs text-text-dim italic">{{ $res->created_at->diffForHumans() }}</span>
                                        <button @click="axios.delete(`/full-checks/{{ $res->id }}`).then(() => window.location.reload())" 
                                                class="text-red-500/40 hover:text-red-500 transition-colors">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                            <div class="mt-4">
                                {{ $results->links('vendor.pagination.custom') }}
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Methodology & Recommendations Sidebar -->
            <div class="w-80 flex flex-col gap-6 shrink-0 min-h-0">
                <div class="flex-1 flex flex-col gap-6 overflow-y-auto pr-2 custom-scrollbar">
                <!-- Suggestions (Dynamic) -->
                <template x-if="results">
                    <div class="bg-accent/10 border border-accent/30 p-6 rounded-xl shadow-lg animate-pulse-subtle">
                        <h3 class="font-bold text-accent mb-4 flex items-center gap-2 border-b border-accent/20 pb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Key Suggestions
                        </h3>
                        <div class="space-y-4">
                            <template x-for="item in getSuggestions()">
                                <div class="text-xs">
                                    <span class="font-black text-text-main" x-text="item.cat + ': '"></span>
                                    <span class="text-text-dim" x-text="item.text"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="bg-card border border-border-theme p-6 rounded-xl shadow-lg">
                    <h3 class="font-bold text-text-main mb-6 flex items-center gap-2 border-b border-border-theme pb-2">
                        <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        How it works
                    </h3>
                    <div class="space-y-6 text-xs text-text-dim leading-relaxed">
                        <div>
                            <span class="text-accent font-bold block mb-1">Performance</span>
                            Uses Browser Navigation & Paint Timing APIs to measure LCP and Dom Readiness.
                        </div>
                        <div>
                            <span class="text-accent font-bold block mb-1">SEO Audit</span>
                            Analyzes DOM structure for critical meta-tags, heading hierarchy, and accessibility markers.
                        </div>
                        <div>
                            <span class="text-accent font-bold block mb-1">UI Orientation</span>
                            Checks cross-viewport layouts using <code>matchMedia</code> and viewport overflow detection.
                        </div>
                        <div>
                            <span class="text-accent font-bold block mb-1">Network Quality</span>
                            Monitors <code>navigator.connection</code> to identify bottleneck effective connection types.
                        </div>
                    </div>
                </div>
                
                <div class="p-6 rounded-xl bg-accent/5 border border-accent/20 text-xs text-text-dim">
                    <p class="font-bold mb-2">Pro Tip:</p>
                    Run audits in Incognito mode for the most accurate performance metrics without extension interference.
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Scripts -->
    <script src="{{ asset('assets/js/FullCheckEngine.js') }}?v={{ time() }}"></script>
</x-app-layout>
