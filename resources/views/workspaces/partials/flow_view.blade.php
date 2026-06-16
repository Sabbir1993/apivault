<template x-if="activeMainView === 'flow-editor' && currentFlow">
    <div class="flex-1 flex flex-col h-full overflow-hidden bg-app">
        <!-- Top Toolbar -->
        <div class="h-12 border-b border-border-theme bg-card px-4 flex items-center justify-between shrink-0">
            <div class="flex items-center space-x-4">
                <div class="flex items-center space-x-2">
                    <span class="text-sm font-bold text-text-main" x-text="currentFlow.name"></span>
                    <button x-show="isWorkspaceOwner" @click="saveFlow()" class="px-3 py-1 bg-accent hover:bg-accent-hover text-white rounded text-xs font-medium transition shadow-sm">
                        Save
                    </button>
                    <!-- Environment Selector -->
                    <select x-show="isWorkspaceOwner" x-model="selectedEnvironmentId" class="bg-card border border-border-theme text-text-main text-xs rounded px-2 py-1 focus:border-accent focus:outline-none h-7">
                        <option value="">No Environment</option>
                        <template x-for="env in environments" :key="env.id">
                            <option :value="env.id" x-text="env.name"></option>
                        </template>
                    </select>

                    <button x-show="isWorkspaceOwner" @click="runFlow()" :disabled="isFlowRunning" class="px-3 py-1 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded text-xs font-medium transition shadow-sm flex items-center">
                        <svg x-show="!isFlowRunning" class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path></svg>
                        <svg x-show="isFlowRunning" class="animate-spin h-3 w-3 mr-1 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Run Flow
                    </button>
                </div>
            </div>

            <div class="flex items-center space-x-2">
                 <!-- Node Adders -->
                 <button x-show="isWorkspaceOwner" @click="addApiNode()" class="px-2 py-1 bg-card hover:bg-accent/10 text-text-dim hover:text-text-main rounded text-[10px] font-bold border border-border-theme transition-colors">
                    + Add Node
                 </button>
                 <button @click="downloadFlowReport()" class="px-2 py-1 bg-card hover:bg-accent/10 text-text-dim hover:text-text-main rounded text-[10px] font-bold border border-border-theme transition-colors" x-show="flowExecutionLogs.length > 0">
                    REPORT (CSV)
                 </button>
                 <div class="w-px h-6 bg-border-theme mx-2"></div>
                 <button @click="currentFlow = null" class="text-text-dim hover:text-text-main transition-colors" title="Close Flow">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                 </button>
            </div>
        </div>

        <!-- Canvas Area -->
        <div class="flex-1 relative overflow-hidden bg-app border-t border-border-theme" id="drawflow-parent" @contextmenu.prevent :class="{ 'read-only-flow': !isWorkspaceOwner }">
            <div id="drawflow" class="w-full h-full" x-init="$nextTick(() => initDrawflow())"></div>
        </div>

        <!-- Node Config Panel (Contextual) -->
        <div x-show="selectedNodeId" 
             @click.stop 
             class="absolute right-4 top-20 bottom-4 w-80 bg-card border border-border-theme rounded-lg shadow-2xl z-20 flex flex-col overflow-hidden"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-x-10"
             x-transition:enter-end="opacity-100 translate-x-0">
             
            <div class="p-3 border-b border-border-theme flex justify-between items-center bg-card select-none">
                <h4 class="text-xs font-bold text-text-main uppercase tracking-wider" x-text="selectedNodeData?.type === 'api' ? 'Node Configuration' : 'Config'"></h4>
                <button @click="selectedNodeId = null" class="text-text-dim hover:text-text-main">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-4 max-h-[80vh]">
                <!-- API Node Config -->
                <template x-if="selectedNodeData?.type === 'api'">
                    <div class="space-y-4">
                        <!-- Starting Node Toggle -->
                        <div class="flex items-center space-x-2 bg-[#1e1e1e] p-2 rounded border border-[#333]">
                            <input type="checkbox" :disabled="!isWorkspaceOwner" x-model="selectedNodeData.is_start" @change="updateNodeDataFromConfig()" class="rounded bg-[#252526] border-[#444] text-indigo-600 focus:ring-0 disabled:opacity-50">
                            <label class="text-[10px] font-bold text-gray-300 uppercase">Starting Node</label>
                            <span x-show="selectedNodeData.is_start" class="text-[9px] text-green-500 font-bold ml-auto flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                START
                            </span>
                        </div>

                        <!-- Wait for All Inputs Toggle -->
                        <div class="flex items-center space-x-2 bg-[#1e1e1e] p-2 rounded border border-[#333]">
                            <input type="checkbox" :disabled="!isWorkspaceOwner" x-model="selectedNodeData.wait_for_all" @change="updateNodeDataFromConfig()" class="rounded bg-[#252526] border-[#444] text-indigo-600 focus:ring-0 disabled:opacity-50">
                            <label class="text-[10px] font-bold text-gray-300 uppercase">Wait for all incoming paths</label>
                            <span class="text-[8px] text-gray-500 ml-auto italic" title="Only execute when ALL connected parent nodes have finished. Use for aggregation.">?</span>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-200 mb-2">Node Name</label>
                            <input type="text" :disabled="!isWorkspaceOwner" x-model="selectedNodeData.name" @input="updateNodeDataFromConfig()" class="w-full bg-[#1e1e1e] border border-[#333] text-gray-300 text-xs rounded px-2 py-1.5 focus:border-indigo-500 focus:outline-none mb-3 disabled:opacity-50 disabled:cursor-not-allowed">
                            
                            <label class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">Select API Request</label>
                            <!-- Fix: Use x-model and ensure value binding is robust -->
                            <!-- Custom Request Selector -->
                            <div x-data="{ open: false, search: '' }" class="relative">
                                <button @click="if(isWorkspaceOwner) open = !open" @click.away="open = false" :disabled="!isWorkspaceOwner"
                                        class="w-full bg-[#1e1e1e] border border-[#333] text-gray-300 text-xs rounded px-2 py-1.5 focus:border-indigo-500 focus:outline-none flex justify-between items-center disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span x-text="selectedNodeData.request_id ? (scopedRequestsTree.find(x => x.id == selectedNodeData.request_id)?.displayName || 'Unknown Request') : 'Choose from collection...'" class="truncate"></span>
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                </button>
                                
                                <div x-show="open" class="absolute left-0 right-0 mt-1 max-h-48 overflow-y-auto bg-[#252526] border border-[#333] rounded shadow-lg z-50">
                                    <div class="sticky top-0 bg-[#252526] p-1 border-b border-[#333]">
                                        <input type="text" x-model="search" placeholder="Filter..." class="w-full bg-[#1e1e1e] text-[10px] text-gray-300 border border-[#444] rounded px-1 py-1 focus:outline-none">
                                    </div>
                                    <template x-for="item in scopedRequestsTree.filter(i => i.displayName.toLowerCase().includes(search.toLowerCase()))" :key="item.uid">
                                        <div>
                                            <div x-show="item.isFolder" class="px-2 py-1 text-[10px] font-bold text-gray-500 bg-[#2a2a2a]" x-text="item.displayName"></div>
                                            <div x-show="!item.isFolder" 
                                                 @click="selectedNodeData.request_id = item.id; updateNodeDataFromConfig(); open = false"
                                                 class="px-2 py-1 text-[10px] text-gray-300 hover:bg-indigo-600 hover:text-white cursor-pointer truncate"
                                                 :class="selectedNodeData.request_id == item.id ? 'bg-indigo-900 text-indigo-200' : ''"
                                                 :title="item.tooltip"
                                                 x-text="item.displayName">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Pre-Request Script -->
                        <div x-data="{ showScript: false }">
                            <div @click="showScript = !showScript" class="flex items-center space-x-2 text-[10px] font-bold text-gray-400 uppercase hover:text-gray-200 mb-1 w-full cursor-pointer select-none">
                                <div class="flex-1 flex items-center">
                                    <span>Pre-Request Script (JS)</span>
                                    <button @click.stop="showScriptHelpModal = true" class="ml-2 text-indigo-400 hover:text-indigo-300 focus:outline-none" title="Script Help">
                                        <i class="fas fa-info-circle"></i>
                                    </button>
                                </div>
                                <span x-text="showScript ? '-' : '+'"></span>
                            </div>
                            <div x-show="showScript" class="space-y-1">
                                 <div class="text-[9px] text-gray-500 italic">
                                    Available: <code>variables</code>, <code>context</code>, <code>utils</code>, <code>files</code><br>
                                    Example: <code>variables.id = utils.randomString(5);</code>
                                </div>
                                <textarea :disabled="!isWorkspaceOwner" x-model="selectedNodeData.pre_script" @input="updateNodeDataFromConfig()" rows="6" class="w-full bg-[#1e1e1e] border border-[#333] text-gray-300 font-mono text-[10px] rounded p-2 focus:border-indigo-500 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed" placeholder="// Code to run BEFORE request..."></textarea>
                                
                                <!-- File Input for Script Usage (Multiple) -->
                                <div class="mt-2 bg-[#1e1e1e] p-2 rounded border border-[#333]">
                                    <label class="block text-[9px] text-gray-500 mb-1">Local Files (Available as <code>files[0], files[1]...</code>)</label>
                                    <div class="flex flex-col space-y-2">
                                        
                                        <!-- File Selector -->
                                        <div x-show="isWorkspaceOwner">
                                            <input type="file" multiple
                                                @change="
                                                    const newFiles = Array.from($event.target.files);
                                                    if(!selectedNodeData.test_files) selectedNodeData.test_files = [];
                                                    
                                                    newFiles.forEach(file => {
                                                        const reader = new FileReader();
                                                        reader.onload = (e) => { 
                                                            selectedNodeData.test_files.push({
                                                                name: file.name,
                                                                data: e.target.result
                                                            });
                                                            updateNodeDataFromConfig();
                                                        };
                                                        reader.readAsDataURL(file);
                                                    });
                                                "
                                                class="hidden" id="node-file-upload"
                                            >
                                            <label for="node-file-upload" class="cursor-pointer px-2 py-1 bg-[#333] hover:bg-[#444] text-[9px] text-gray-300 rounded border border-[#444] inline-block">
                                                + Add Files
                                            </label>
                                        </div>

                                        <!-- File List -->
                                        <div class="space-y-1">
                                            <template x-for="(file, idx) in (selectedNodeData.test_files || [])" :key="idx">
                                                <div class="flex items-center space-x-2 bg-[#252526] px-2 py-1 rounded border border-[#333]">
                                                    <span class="text-[9px] text-gray-400 font-mono" x-text="idx + ':'"></span>
                                                    <span class="text-[9px] text-gray-300 truncate flex-1" x-text="file.name"></span>
                                                    <button x-show="isWorkspaceOwner" @click="selectedNodeData.test_files.splice(idx, 1); updateNodeDataFromConfig();" class="text-gray-600 hover:text-red-400">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                        
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Parameter Mapping -->
                        <div x-show="!selectedNodeData.is_start">
                            <label class="block text-[10px] font-bold text-gray-500 mb-1 uppercase">Parameter Mapping</label>
                            <div class="bg-[#1e1e1e] rounded border border-[#333] p-2 space-y-2">
                                 <div class="text-[9px] text-gray-500 italic mb-1">Pass data from connected parent nodes.</div>
                                 <template x-for="(map, idx) in (selectedNodeData.mappings || [])" :key="idx">
                                     <div class="flex items-center space-x-1">
                                         <input type="text" :disabled="!isWorkspaceOwner" x-model="map.target_param" placeholder="target key" class="w-1/2 bg-[#252526] border border-[#333] text-gray-300 text-[10px] rounded px-1.5 py-1 focus:outline-none disabled:opacity-50">
                                         <span class="text-gray-600">←</span>
                                         <input type="text" :disabled="!isWorkspaceOwner" x-model="map.source_path" placeholder="parent.body.id" class="w-1/2 bg-[#252526] border border-[#333] text-gray-300 text-[10px] rounded px-1.5 py-1 focus:outline-none disabled:opacity-50">
                                         <button x-show="isWorkspaceOwner" @click="selectedNodeData.mappings.splice(idx, 1); updateNodeDataFromConfig()" class="text-gray-600 hover:text-red-400">
                                             <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                         </button>
                                     </div>
                                 </template>
                                 <button x-show="isWorkspaceOwner" @click="if(!selectedNodeData.mappings) selectedNodeData.mappings = []; selectedNodeData.mappings.push({target_param: '', source_path: ''}); updateNodeDataFromConfig()" class="w-full py-1 border border-dashed border-[#444] rounded text-[9px] text-gray-500 hover:text-gray-300 transition-colors">
                                     + Add Mapping
                                 </button>
                            </div>
                        </div>

                        <!-- Outputs / Conditions -->
                         <!-- <div> ... (Commented Out) ... </div> -->
                    </div>
                </template>
            </div>
            
            <div class="p-3 bg-[#1e1e1e] border-t border-[#333] space-y-2">
                 <div class="flex justify-between items-center text-[9px] text-gray-500 italic">
                    <span>Changes auto-saved to Flow</span>
                    <button x-show="isWorkspaceOwner" @click="saveFlow()" class="text-indigo-400 hover:text-indigo-300 font-bold uppercase">Save Flow Now</button>
                 </div>
                 <button x-show="isWorkspaceOwner" @click="removeNode(selectedNodeId)" class="w-full py-2 bg-red-900/30 hover:bg-red-900/50 text-red-400 border border-red-900/50 rounded text-xs transition">
                    Delete Node
                 </button>
            </div>
        </div>
    



<!-- Detailed Report Modal -->
<div x-show="showFlowReportModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-75" style="display: none;">
    <div class="bg-[#252526] w-full max-w-5xl h-[80vh] rounded-lg shadow-xl border border-[#333] flex flex-col overflow-hidden">
        <div class="p-4 border-b border-[#333] flex justify-between items-center bg-[#1e1e1e]">
            <h3 class="text-lg font-bold text-gray-200">Flow Execution Report</h3>
            <button @click="showFlowReportModal = false" class="text-gray-500 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="flex-1 flex overflow-hidden">
            <!-- Summary Sidebar -->
            <div class="w-64 bg-[#1e1e1e] border-r border-[#333] p-4 space-y-4 overflow-y-auto">
                <div>
                     <div class="text-[10px] text-gray-500 uppercase font-bold mb-1">Status</div>
                     <span class="px-2 py-1 rounded text-xs font-bold uppercase" :class="flowReportSummary.status === 'success' ? 'bg-green-900 text-green-300' : 'bg-red-900 text-red-300'" x-text="flowReportSummary.status"></span>
                </div>
                <div>
                     <div class="text-[10px] text-gray-500 uppercase font-bold mb-1">Duration</div>
                     <span class="text-white font-mono text-sm" x-text="flowReportSummary.duration + ' ms'"></span>
                </div>
                 <div>
                     <div class="text-[10px] text-gray-500 uppercase font-bold mb-1">Steps Executed</div>
                     <span class="text-white font-mono text-sm" x-text="flowReportSummary.totalNodes"></span>
                </div>
                
                <hr class="border-[#333]">
                
                 <button @click="downloadFlowReport()" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-xs font-bold transition">
                    Download CSV
                 </button>
            </div>
            
            <!-- Details List -->
            <div class="flex-1 overflow-y-auto bg-[#111] p-4">
                <template x-for="(log, index) in flowExecutionLogs" :key="log.logId">
                    <div class="mb-4 bg-[#1e1e1e] border border-[#333] rounded overflow-hidden">
                        <div class="p-2 border-b border-[#333] flex justify-between items-center cursor-pointer hover:bg-[#252526]" @click="log.expanded = !log.expanded">
                            <div class="flex items-center space-x-3">
                                <span class="w-6 h-6 flex items-center justify-center rounded-full text-xs font-bold" :class="log.status === 'success' ? 'bg-green-900 text-green-400' : 'bg-red-900 text-red-400'">
                                    <span x-show="log.status === 'success'">✓</span>
                                    <span x-show="log.status !== 'success'">✕</span>
                                </span>
                                <span class="text-sm font-bold text-gray-300" x-text="log.type === 'api' ? log.nodeName : 'Script/Condition'"></span>
                                <span class="text-xs text-gray-500 font-mono" x-text="log.nodeId"></span>
                            </div>
                            <div class="flex items-center space-x-3">
                                <span class="text-xs font-mono text-gray-400" x-text="log.duration + 'ms'"></span>
                                <svg class="w-4 h-4 text-gray-500 transform transition-transform" :class="log.expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </div>
                        
                        <div x-show="log.expanded" class="p-3 border-t border-[#333] bg-[#000]">
                            <div x-show="log.error" class="mb-2 p-2 bg-red-900/20 border border-red-900 text-red-300 text-xs rounded">
                                <span class="font-bold">Error:</span> <span x-text="log.error"></span>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4" x-show="log.data">
                                <div>
                                    <h5 class="text-[10px] font-bold text-gray-500 uppercase mb-1">Request Body</h5>
                                     <pre class="text-[10px] font-mono text-gray-400 overflow-x-auto whitespace-pre-wrap bg-[#111] p-2 rounded max-h-40" x-text="JSON.stringify(log.requestBody, null, 2)"></pre>
                                </div>
                                <div>
                                     <h5 class="text-[10px] font-bold text-gray-500 uppercase mb-1">Response Body</h5>
                                     <pre class="text-[10px] font-mono text-green-400 overflow-x-auto whitespace-pre-wrap bg-[#111] p-2 rounded max-h-40" x-text="typeof log.data === 'object' ? JSON.stringify(log.data, null, 2) : log.data"></pre>
                                </div>
                            </div>
                            
                            <!-- Variables Context Dump for Debugging -->
                             <div class="mt-2" x-show="log.contextSnapshot">
                                 <h5 class="text-[10px] font-bold text-gray-500 uppercase mb-1">Context Variables</h5>
                                 <pre class="text-[10px] font-mono text-blue-400 overflow-x-auto whitespace-pre-wrap bg-[#111] p-2 rounded max-h-20" x-text="JSON.stringify(log.contextSnapshot, null, 2)"></pre>
                             </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
<!-- Script Help Modal -->
<div x-show="showScriptHelpModal" class="fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-50" style="display: none;">
    <div class="bg-[#252526] w-[600px] max-h-[80vh] rounded-lg shadow-xl border border-[#333] flex flex-col overflow-hidden" @click.away="showScriptHelpModal = false">
        <div class="p-3 border-b border-[#333] flex justify-between items-center bg-[#1e1e1e]">
            <h3 class="text-sm font-bold text-gray-200">Scripting Guide</h3>
            <button @click="showScriptHelpModal = false" class="text-gray-500 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-4 overflow-y-auto text-xs text-gray-300 space-y-4 font-mono">
            
            <div class="bg-[#1e1e1e] p-3 rounded border border-[#333]">
                <h4 class="font-bold text-indigo-400 mb-2 uppercase">1. Accessing Previous Node Data</h4>
                <p class="mb-2 text-gray-400">Use <code>context.results</code> to access response data from any previous node by its <strong>Name</strong>.</p>
                <div class="bg-[#111] p-2 rounded text-green-400 whitespace-pre">
// Example: Get body from 'Login API' node
const loginRes = context.results['Login API'].body;

// Extract token
variables.token = loginRes.access_token;
                </div>
            </div>

            <div class="bg-[#1e1e1e] p-3 rounded border border-[#333]">
                <h4 class="font-bold text-indigo-400 mb-2 uppercase">2. Manipulating Headers</h4>
                <p class="mb-2 text-gray-400">You can construct headers dynamically using variables.</p>
                <div class="bg-[#111] p-2 rounded text-green-400 whitespace-pre">
// 1. Set a variable in this script
variables.auth_token = context.results['Login'].body.token;

// 2. In the UI "Headers" tab (or request config):
// Key: Authorization
// Value: Bearer @{{auth_token}}
                </div>
                <p class="mt-2 text-gray-500 italic">
                    Note: You cannot directly modify the <code>request.headers</code> object via script yet (read-only). 
                    Use variables substitution instead.
                </p>
            </div>

            <div class="bg-[#1e1e1e] p-3 rounded border border-[#333]">
                 <h4 class="font-bold text-indigo-400 mb-2 uppercase">3. Aggregating Data</h4>
                 <p class="mb-2 text-gray-400">Combine data from multiple parallel nodes.</p>
                 <div class="bg-[#111] p-2 rounded text-green-400 whitespace-pre">
const user = context.results['Get User'].body;
const orders = context.results['Get Orders'].body;

// Create a combined payload for this request
const payload = {
    userId: user.id,
    lastOrder: orders[0].id
};

// Set as body
request.body = JSON.stringify(payload);
                 </div>
            </div>

            <div class="bg-[#1e1e1e] p-3 rounded border border-[#333]">
                 <h4 class="font-bold text-indigo-400 mb-2 uppercase">4. Uploading Files & Form Data</h4>
                 <p class="mb-2 text-gray-400">Select multiple files. They are available as an array: <code>files[0]</code>, <code>files[1]</code>.</p>
                 <div class="bg-[#111] p-2 rounded text-green-400 whitespace-pre">
// Send as Form Data
request.body_type = 'form-data';
request.body = {
    'name': 'My Item',
    'front_img': files[0], 
    'back_img': files[1]
};
                 </div>
            </div>
        </div>
    </div>
</div>


<style>
    #drawflow {
        background: #121212;
        background-image: radial-gradient(#222 1px, transparent 1px);
        background-size: 20px 20px;
    }
    
    /* Critical Drawflow Structural Styles */
    .parent-drawflow {
        display: flex;
        overflow: hidden;
        width: 100%;
        height: 100%;
        touch-action: none;
        outline: none;
    }
    .drawflow {
        width: 100%;
        height: 100%;
        position: relative;
        user-select: none;
        outline: none;
    }

    .drawflow .drawflow-node {
        position: absolute; /* Vital for Drawflow dragging */
        z-index: 2;
        background: #374151 !important; /* Dark Slate Gray */
        border: 2px solid #818cf8 !important; /* Light Indigo Border */
        border-radius: 16px !important; /* Rounded corners */
        color: white;
        min-width: 220px;
        padding: 0;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.5) !important;
        user-select: none;
        -webkit-user-select: none;
        cursor: move; 
        transition: border-color 0.2s;
        overflow: visible !important; /* Ensure X button is seen */
    }
    
    .drawflow .drawflow-node:hover {
        border-color: #6366f1;
    }
    
    .drawflow .drawflow-node.selected {
        border: 2px solid #818cf8;
        background: #333333;
    }
    
    .drawflow .drawflow-node .title-box {
        background: transparent;
        padding: 4px 8px;
        border-bottom: 1px solid rgba(255,255,255,0.1);
        border-radius: 14px 14px 0 0;
        font-size: 11px;
        font-weight: bold;
        color: #e5e7eb;
    }
    
    /* Delete Button Styles */
    .node-delete-x {
        position: absolute;
        top: -10px !important;
        right: -10px !important;
        width: 24px !important;
        height: 24px !important;
        background: #000 !important;
        border: 2px solid white !important;
        border-radius: 50% !important;
        color: white !important;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: sans-serif;
        font-weight: bold;
        font-size: 12px;
        padding-bottom: 2px; /* Visual center adjustment */
        cursor: pointer;
        z-index: 50;
        box-shadow: 0 2px 4px rgba(0,0,0,0.5);
        transition: transform 0.1s;
    }
    
    .node-delete-x:hover {
        transform: scale(1.1);
        background: #222;
    }

    .read-only-flow .node-delete-x {
        display: none !important;
    }
    
    .drawflow .drawflow-node .content-box {
        padding: 10px;
        font-size: 11px;
    }

    .drawflow .connection {
        z-index: 1; 
        pointer-events: none;
        overflow: visible !important;
    }

    .drawflow .connection .main-path {
        stroke: #4f46e5;
        stroke-width: 3px;
        fill: none;
        filter: drop-shadow(0 0 5px rgba(79, 70, 229, 0.3));
    }

    .drawflow .point {
        stroke: #4f46e5;
        fill: white;
        stroke-width: 3px;
        r: 6;
    }

    /* Node Status Indicators */
    .node-status {
        position: absolute;
        top: -8px;
        right: -8px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 2px solid #1e1e1e;
        display: none;
    }
    
    .node-status-running { background: #eab308; display: block; animation: pulse 2s infinite; }
    .node-status-success { background: #22c55e; display: block; }
    .node-status-fail { background: #ef4444; display: block; }

    .drawflow-node .inputs, .drawflow-node .outputs {
        width: 14px;
        display: flex;
        flex-direction: column;
        position: absolute;
        top: 40px;
        z-index: 100;
    }
    
    .drawflow-node .inputs { left: -7px; }
    .drawflow-node .outputs { right: -7px; }
    
    .drawflow .drawflow-node .input {
        left: -5px !important;
        top: 0px !important;
    }

    .drawflow .drawflow-node .output {
        right: 10px !important;
        top: 0px !important;
    }

    .drawflow-node .input, .drawflow-node .output {
        width: 14px !important;
        height: 14px !important;
        background: white !important; 
        border: 3px solid #6366f1 !important; 
        border-radius: 50% !important;
        cursor: crosshair !important;
        margin-bottom: 8px; 
        z-index: 10;
        box-shadow: 0 0 10px rgba(0,0,0,0.5);
    }
    
    .drawflow-node .input:last-child, .drawflow-node .output:last-child {
        margin-bottom: 0;
    }
    
    /* Specific Port Colors */
    .drawflow-node .output_1 { border-color: #22c55e !important; } /* Green 200 */
    .drawflow-node .output_2 { border-color: #ef4444 !important; } /* Red 500 */
    .drawflow-node .output_3 { border-color: #eab308 !important; } /* Yellow Else */

    .drawflow-node .input:hover, .drawflow-node .output:hover {
        transform: scale(1.3);
        box-shadow: 0 0 15px currentColor;
    }

    @keyframes pulse {
        0% { transform: scale(0.9); opacity: 0.7; }
        50% { transform: scale(1.1); opacity: 1; }
        100% { transform: scale(0.9); opacity: 0.7; }
    }
</style>
</div>
</template>
