<style>
@keyframes conflictPulse {
    0%   { opacity: 0; transform: translateY(-4px); }
    100% { opacity: 1; transform: translateY(0); }
}
.conflict-banner {
    animation: conflictPulse 0.35s cubic-bezier(0, 0, 0.2, 1) both;
}
</style>
<template x-if="activeMainView === 'request' && currentRequest">
    <div class="flex flex-col h-full" @mousemove.window="if(isResizing) { responseHeight = Math.max(100, Math.min($el.clientHeight - 100, $el.clientHeight - $event.clientY + $el.getBoundingClientRect().top)); }" @mouseup.window="isResizing = false">
        
        <!-- Top Pane (Request) -->
        <div class="flex-1 flex flex-col min-h-0" :style="`margin-bottom: ${responseHeight}px`">
            <!-- Tab Bar -->
            <div class="flex border-b border-border-theme bg-app pt-1 px-2 overflow-x-auto">
                <template x-for="req in openRequests" :key="req.id">
                    <div @click="switchRequestTab(req.id)" 
                         @dblclick="pinRequest(req.id)"
                         @contextmenu.prevent.stop="handleTabContextMenu($event, req.id)"
                         class="px-4 py-2 border-t border-l border-r border-border-theme text-sm flex items-center cursor-pointer group min-w-[120px] max-w-[200px]"
                         :class="{'bg-app text-text-main border-t-accent-purple font-semibold': activeRequestId === req.id, 'bg-accent-purple/5 text-text-dim opacity-70 hover:bg-accent-purple/10 border-t-transparent': activeRequestId !== req.id}">
                        <span class="text-[10px] font-bold mr-2" :class="methodColor(req.method)" x-text="req.method"></span>
                        <span x-text="req.name" class="truncate flex-1" :class="{'line-through opacity-50': req.is_deleted, 'italic font-normal': !req.pinned}"></span>
                        <button @click.stop="closeRequestTab(req.id)" class="ml-2 text-gray-500 hover:text-gray-300 opacity-0 group-hover:opacity-100">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                </template>
                <!-- New Request Tab Placeholder -->

            </div>

            <!-- ── Remote Conflict Banner ──────────────────────────────────── -->
            <!-- Shown when another collaborator saved this request while it is open -->
            <template x-if="currentRequest && remoteConflicts && remoteConflicts[currentRequest.id]">
                <div class="conflict-banner flex items-center justify-between px-4 py-2 bg-amber-500/10 border-b border-amber-500/30">
                    <div class="flex items-center space-x-2 text-amber-400 text-xs">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span>
                            <span class="font-semibold"
                                  x-text="remoteConflicts[currentRequest.id].updatedBy"></span>
                            updated this request — your local changes may conflict.
                        </span>
                    </div>
                    <div class="flex items-center space-x-2 ml-4 shrink-0">
                        <button @click="acceptRemoteChanges(currentRequest.id)"
                                class="px-2.5 py-1 bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 hover:text-amber-100 rounded text-[11px] font-semibold transition-colors border border-amber-500/30">
                            Accept Theirs
                        </button>
                        <button @click="dismissConflict(currentRequest.id)"
                                class="px-2.5 py-1 bg-card hover:bg-accent/5 text-text-dim hover:text-text-main rounded text-[11px] transition-colors border border-border-theme">
                            Keep Mine
                        </button>
                    </div>
                </div>
            </template>

            <!-- Request Bar -->
            <div class="p-4 border-b border-border-theme flex space-x-2">
                <div class="flex rounded bg-card border border-border-theme divide-x divide-border-theme flex-1">
                    <select x-model="currentRequest.method" @change="let v = $event.target.value; let isRT = (v === 'WS' || v === 'SSE'); if(isRT) { wsDisconnect(); wsMessages = []; wsConnected = false; activeTab = v === 'WS' ? 'ws_message' : 'headers'; if(responseHeight < 250) responseHeight = 300; } else { activeTab = 'body'; }" class="bg-transparent border-none text-text-main text-sm focus:ring-0 w-24 font-bold">
                        <option class="bg-card">GET</option>
                        <option class="bg-card">POST</option>
                        <option class="bg-card">PUT</option>
                        <option class="bg-card">DELETE</option>
                        <option class="bg-card">PATCH</option>
                        <option class="bg-card" style="color: #10b981;">WS</option>
                        <option class="bg-card" style="color: #8b5cf6;">SSE</option>
                    </select>
                    <input type="text" x-model="currentRequest.url" class="bg-transparent border-none text-text-main text-sm focus:ring-0 flex-1" placeholder="Enter request URL">
                </div>
                
                <!-- SSL Verification Toggle (per request) - only if environment has certs -->
                <template x-if="window.apiVaultNative && currentRequest.method !== 'WS' && currentRequest.method !== 'SSE' && environments.find(e => e.id == currentEnvironmentId && e.tls_cert_path && e.tls_key_path)">
                    <button @click="currentRequest.tls_verify = !currentRequest.tls_verify" 
                            :class="currentRequest.tls_verify ? 'bg-green-600/20 border-green-500 text-green-400' : 'bg-card border-border-theme text-text-dim opacity-50 hover:opacity-100'"
                            class="h-9 w-9 rounded flex items-center justify-center transition-all border" 
                            :title="currentRequest.tls_verify ? 'SSL Verification: ON (certs from environment will be used)' : 'SSL Verification: OFF (click to enable mTLS)'">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
                    </button>
                </template>

                <!-- Proxy Toggle (per request) - only if environment has proxy configured -->
                <template x-if="window.apiVaultNative && currentRequest.method !== 'WS' && currentRequest.method !== 'SSE' && environments.find(e => e.id == currentEnvironmentId && e.proxy_url)">
                    <button @click="currentRequest.use_proxy = !currentRequest.use_proxy" 
                            :class="currentRequest.use_proxy ? 'bg-blue-600/20 border-blue-500 text-blue-400' : 'bg-card border-border-theme text-text-dim opacity-50 hover:opacity-100'"
                            class="h-9 w-9 rounded flex items-center justify-center transition-all border" 
                            :title="currentRequest.use_proxy ? 'Proxy: ON (requests routed through proxy)' : 'Proxy: OFF (click to enable proxy for this request)'">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
                    </button>
                </template>

                <!-- Send Button (HTTP methods) -->
                <button x-show="currentRequest.method !== 'WS' && currentRequest.method !== 'SSE'" @click="executeRequest" class="h-9 w-9 bg-accent hover:bg-accent-hover text-white rounded flex items-center justify-center transition-colors" :disabled="isLoading" title="Send Request">
                    <svg x-show="isLoading" class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <svg x-show="!isLoading" class="w-5 h-5 ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                </button>

                <!-- Connect/Disconnect Button (WS/SSE) -->
                <template x-if="currentRequest.method === 'WS' || currentRequest.method === 'SSE'">
                    <div class="flex items-center space-x-2">
                        <!-- Connection Status Badge -->
                        <div class="flex items-center space-x-1.5 px-2 py-1 rounded border border-border-theme text-[10px] font-semibold"
                             :class="wsConnected ? 'bg-green-500/10 text-green-400 border-green-500/30' : wsConnecting ? 'bg-yellow-500/10 text-yellow-400 border-yellow-500/30' : 'bg-gray-500/10 text-gray-400 border-gray-500/30'">
                            <span class="w-2 h-2 rounded-full" :class="wsConnected ? 'bg-green-400 animate-pulse' : wsConnecting ? 'bg-yellow-400 animate-pulse' : 'bg-gray-500'"></span>
                            <span x-text="wsConnected ? 'Connected' : wsConnecting ? 'Connecting...' : 'Disconnected'"></span>
                        </div>

                        <!-- Connect -->
                        <button x-show="!wsConnected && !wsConnecting" @click="wsConnect()"
                                class="h-9 px-4 bg-green-600 hover:bg-green-700 text-white rounded flex items-center space-x-1.5 transition-colors text-sm font-semibold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <span>Connect</span>
                        </button>

                        <!-- Disconnect -->
                        <button x-show="wsConnected || wsConnecting" @click="wsDisconnect()"
                                class="h-9 px-4 bg-red-600 hover:bg-red-700 text-white rounded flex items-center space-x-1.5 transition-colors text-sm font-semibold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            <span>Disconnect</span>
                        </button>
                    </div>
                </template>
                
                <!-- Request Actions -->
                <div class="flex items-center space-x-2">
                    <!-- Saved Responses Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="h-9 px-2 bg-card hover:bg-accent/5 text-text-dim rounded flex items-center justify-center space-x-1 transition-colors border border-border-theme" title="Examples">
                            <svg class="w-5 h-5 text-text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                            <span class="bg-app text-[10px] px-1.5 py-0.5 rounded-full border border-border-theme" x-text="(currentRequest.saved_responses || []).length"></span>
                        </button>
                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-64 bg-card border border-border-theme rounded shadow-lg z-50" style="display: none;">
                            <template x-if="(currentRequest.saved_responses || []).length === 0">
                                <div class="px-4 py-2 text-xs text-gray-500">No saved examples</div>
                            </template>
                            <template x-for="res in (currentRequest.saved_responses || [])" :key="res.id">
                                <div class="flex items-center justify-between px-4 py-2 hover:bg-accent/5 group">
                                    <button @click="viewSavedResponse(res); open = false" class="text-left flex-1">
                                        <div class="text-xs text-text-main font-medium" x-text="res.name"></div>
                                        <div class="text-[10px] text-gray-500">
                                            <span :class="statusColor(res.status_code)" x-text="res.status_code"></span>
                                            <span class="mx-1">•</span>
                                            <span x-text="res.duration_ms + 'ms'"></span>
                                        </div>
                                    </button>
                                    <button @click.stop="deleteSavedResponse(res.id)" class="text-gray-500 hover:text-red-500 opacity-0 group-hover:opacity-100 transition-opacity">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Code Snippet Button -->
                    <button @click="showCodeSnippet = !showCodeSnippet" class="h-9 w-9 bg-card hover:bg-accent/10 text-text-main rounded transition-colors flex items-center justify-center shrink-0 border border-border-theme" title="Code Snippet">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path></svg>
                    </button>

                    <!-- AI Test Button -->
                    <button @click="startAiTest()" class="h-9 w-9 bg-accent/20 hover:bg-accent/30 text-accent rounded transition-colors flex items-center justify-center shrink-0 border border-border-theme" title="AI Test">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                    </button>

                    <!-- Save Button -->
                    <button @click="saveRequest" class="h-9 w-9 bg-green-600 hover:bg-green-700 text-white rounded transition-colors flex items-center justify-center shrink-0" title="Save Request">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V7l-4-4zm-5 16c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm3-10H5V5h10v4z"/></svg>
                    </button>
                </div>
            </div>
            <div class="flex border-b border-border-theme">
                <button x-show="currentRequest.method !== 'WS' && currentRequest.method !== 'SSE'" @click="activeTab = 'params'" :class="{'border-b-2 border-accent-purple text-text-main': activeTab === 'params'}" class="px-4 py-2 text-sm font-medium text-text-dim opacity-70 hover:opacity-100">Params</button>
                <button @click="activeTab = 'headers'" :class="{'border-b-2 border-accent-purple text-text-main': activeTab === 'headers'}" class="px-4 py-2 text-sm font-medium text-text-dim opacity-70 hover:opacity-100">Headers</button>
                <button x-show="currentRequest.method !== 'WS' && currentRequest.method !== 'SSE'" @click="activeTab = 'body'" :class="{'border-b-2 border-accent-purple text-text-main': activeTab === 'body'}" class="px-4 py-2 text-sm font-medium text-text-dim opacity-70 hover:opacity-100">Body</button>
                <button x-show="currentRequest.method === 'WS'" @click="activeTab = 'ws_message'" :class="{'border-b-2 border-green-400 text-green-400': activeTab === 'ws_message'}" class="px-4 py-2 text-sm font-medium text-text-dim opacity-70 hover:opacity-100 flex items-center">
                    <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    Message
                </button>
                <button x-show="currentRequest.method !== 'WS' && currentRequest.method !== 'SSE'" @click="activeTab = 'scripts'" :class="{'border-b-2 border-accent-purple text-text-main': activeTab === 'scripts'}" class="px-4 py-2 text-sm font-medium text-text-dim opacity-70 hover:opacity-100">Scripts</button>
                <button x-show="currentRequest.method !== 'WS' && currentRequest.method !== 'SSE'" @click="activeTab = 'comments'; fetchComments(currentRequest.id)" :class="{'border-b-2 border-accent-purple text-text-main': activeTab === 'comments'}" class="px-4 py-2 text-sm font-medium text-text-dim opacity-70 hover:opacity-100 flex items-center">
                    Comments
                    <span x-show="activeComments.length > 0" class="ml-1.5 bg-accent/20 text-accent text-[10px] px-1.5 py-0.5 rounded-full" x-text="activeComments.length"></span>
                </button>
            </div>

            <!-- Tab Content -->
            <div class="flex-1 overflow-y-auto p-4">
                <!-- WS Message Compose -->
                <div x-show="activeTab === 'ws_message'">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold text-green-400 uppercase flex items-center">
                            <svg class="w-3.5 h-3.5 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                            Compose Message
                        </h3>
                        <div class="flex items-center space-x-2">
                            <label class="flex items-center text-[10px] text-text-dim cursor-pointer">
                                <input type="checkbox" x-model="wsAutoScroll" class="rounded text-accent bg-app border-border-theme mr-1 h-3 w-3">
                                Auto-scroll
                            </label>
                        </div>
                    </div>
                    <div class="border border-border-theme rounded overflow-hidden bg-[#1a1a2e]">
                        <textarea x-model="wsMessageInput"
                                  @keydown.ctrl.enter="wsSendMessage()"
                                  class="w-full bg-transparent border-none text-green-400 font-mono text-xs focus:ring-0 resize-none p-3 min-h-[160px]"
                                  placeholder='Type your message here...

Examples:
  Hello, WebSocket!
  {"event": "subscribe", "channel": "test"}

Press Ctrl+Enter to send'
                                  spellcheck="false"
                                  :disabled="!wsConnected"></textarea>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <div class="text-[10px] text-text-dim">
                            <span x-show="wsConnected" class="text-green-400">● Connected — Type a message and press Ctrl+Enter or click Send</span>
                            <span x-show="!wsConnected" class="text-red-400">● Disconnected — Connect first to send messages</span>
                        </div>
                        <button @click="wsSendMessage()"
                                :disabled="!wsConnected || !wsMessageInput.trim()"
                                class="px-4 py-1.5 bg-green-600 hover:bg-green-700 disabled:opacity-40 disabled:cursor-not-allowed text-white rounded text-xs font-semibold transition-colors flex items-center space-x-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            <span>Send</span>
                        </button>
                    </div>
                </div>

                <!-- Params -->
                <div x-show="activeTab === 'params'">
                    <h3 class="text-xs font-bold text-gray-500 uppercase mb-2">Query Params</h3>
                    <div class="border border-border-theme rounded overflow-hidden">
                        <div x-show="!bulkModeParams">
                            <table class="min-w-full divide-y divide-border-theme">
                                <thead class="bg-card">
                                    <tr>
                                        <th class="w-8 px-2 py-1"></th>
                                        <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Key</th>
                                        <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Value</th>
                                        <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Description</th>
                                        <th class="w-20 px-2 py-1 text-right">
                                            <button @click="toggleBulkParams()" class="text-[10px] text-text-dim hover:text-text-main">Bulk Edit</button>
                                        </th>
                                    </tr>
                                </thead>
                            <tbody class="bg-app divide-y divide-border-theme">
                                <template x-for="(param, index) in currentRequest.params_list" :key="index">
                                    <tr class="group">
                                        <td class="px-2 py-1 text-center">
                                            <input type="checkbox" x-model="param.enabled" @change="updateUrlFromParams()" class="rounded bg-card border-border-theme text-accent focus:ring-0">
                                        </td>
                                         <td class="px-0 py-0 border-r border-border-theme">
                                            <input type="text" x-model="param.key" @input="handleAutoRow(currentRequest.params_list, index, $el); updateUrlFromParams()" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/40" placeholder="Key" :title="resolveString(param.key)">
                                        </td>
                                        <td class="px-0 py-0 border-r border-border-theme">
                                            <input type="text" x-model="param.value" @input="handleAutoRow(currentRequest.params_list, index, $el); updateUrlFromParams()" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Value" :title="resolveString(param.value)">
                                        </td>
                                        <td class="px-0 py-0">
                                            <input type="text" x-model="param.description" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Description">
                                        </td>
                                        <td class="px-2 py-1 text-center">
                                            <button @click="removeKeyValueRow(currentRequest.params_list, index); updateUrlFromParams()" class="text-gray-500 hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity" title="Delete">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            </table>
                        </div>
                        <div x-show="bulkModeParams" class="bg-app">
                            <div class="flex justify-end px-2 py-1 bg-card border-b border-border-theme">
                                    <button @click="saveBulkParams()" class="text-xs text-text-dim hover:text-text-main">Key-Value Edit</button>
                            </div>
                            <textarea x-model="bulkParamsText" class="w-full h-64 bg-app border-none text-text-dim font-mono text-xs focus:ring-0 resize-none p-2" placeholder="key:value"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Headers -->
                <div x-show="activeTab === 'headers'">
                    <h3 class="text-xs font-bold text-gray-500 uppercase mb-2">Headers</h3>
                    <div class="border border-border-theme rounded overflow-hidden">
                        <div x-show="!bulkModeHeaders">
                            <table class="min-w-full divide-y divide-border-theme">
                                <thead class="bg-card">
                                    <tr>
                                        <th class="w-8 px-2 py-1"></th>
                                        <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Key</th>
                                        <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Value</th>
                                        <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Description</th>
                                        <th class="w-20 px-2 py-1 text-right">
                                            <button @click="toggleBulkHeaders()" class="text-[10px] text-text-dim hover:text-text-main">Bulk Edit</button>
                                        </th>
                                    </tr>
                                </thead>
                            <tbody class="bg-app divide-y divide-border-theme">
                                <template x-for="(header, index) in currentRequest.headers_list" :key="index">
                                    <tr class="group">
                                         <td class="px-2 py-1 text-center">
                                            <input type="checkbox" x-model="header.enabled" class="rounded bg-card border-border-theme text-accent focus:ring-0">
                                        </td>
                                        <td class="px-0 py-0 border-r border-border-theme relative" x-data="{
                                            showSuggestions: false,
                                            filter: '',
                                            cursorIndex: 0,
                                            
                                            checkInput(e) {
                                                const val = e.target.value;
                                                const cursor = e.target.selectionStart;
                                                this.cursorIndex = cursor;
                                                
                                                // Check for variable start before cursor
                                                const lastOpen = val.lastIndexOf('\x7b\x7b', cursor);
                                                if (lastOpen !== -1 && val.indexOf('\x7d\x7d', lastOpen) === -1) {
                                                    // We are inside an open variable
                                                    this.filter = val.substring(lastOpen + 2, cursor);
                                                    this.showSuggestions = true;
                                                } else {
                                                    this.showSuggestions = false;
                                                }
                                                
                                                handleAutoRow(currentRequest.headers_list, index, e.target);
                                            },
                                            
                                            selectVariable(vKey) {
                                                const val = header.key;
                                                const lastOpen = val.lastIndexOf('\x7b\x7b', this.cursorIndex);
                                                if (lastOpen !== -1) {
                                                    const before = val.substring(0, lastOpen);
                                                    const after = val.substring(this.cursorIndex);
                                                    header.key = before + '\x7b\x7b' + vKey + '\x7d\x7d' + after;
                                                    this.showSuggestions = false;
                                                }
                                            },
                                            
                                            get suggestions() {
                                                if (!this.showSuggestions) return [];
                                                const env = environments.find(e => e.id == currentEnvironmentId);
                                                if (!env || !env.variables) return [];
                                                return env.variables.filter(v => v.key.toLowerCase().includes(this.filter.toLowerCase()));
                                            }
                                        }">
                                            <input type="text" x-model="header.key" @input="checkInput($event)" @keydown.escape="showSuggestions = false" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/40" placeholder="Key" :title="resolveString(header.key)">
                                            
                                            <!-- Autocomplete Dropdown -->
                                            <div x-show="showSuggestions && suggestions.length > 0" class="absolute z-50 left-0 mt-1 w-64 bg-card border border-border-theme rounded shadow-lg max-h-48 overflow-y-auto" @click.away="showSuggestions = false">
                                                <template x-for="v in suggestions" :key="v.id || v.tempId">
                                                    <div @click="selectVariable(v.key)" class="px-2 py-1 hover:bg-accent/10 cursor-pointer flex justify-between items-center group">
                                                        <span class="text-xs text-yellow-400 font-mono" x-text="v.key"></span>
                                                        <span class="text-[10px] text-text-dim/60 truncate max-w-[100px]" x-text="v.value"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="px-0 py-0 border-r border-border-theme relative" x-data="{
                                            showSuggestions: false,
                                            filter: '',
                                            cursorIndex: 0,
                                            
                                            checkInput(e) {
                                                const val = e.target.value;
                                                const cursor = e.target.selectionStart;
                                                this.cursorIndex = cursor;
                                                
                                                const lastOpen = val.lastIndexOf('\x7b\x7b', cursor);
                                                if (lastOpen !== -1 && val.indexOf('\x7d\x7d', lastOpen) === -1) {
                                                    this.filter = val.substring(lastOpen + 2, cursor);
                                                    this.showSuggestions = true;
                                                } else {
                                                    this.showSuggestions = false;
                                                }
                                                
                                                handleAutoRow(currentRequest.headers_list, index, e.target);
                                            },
                                            
                                            selectVariable(vKey) {
                                                const val = header.value;
                                                const lastOpen = val.lastIndexOf('\x7b\x7b', this.cursorIndex);
                                                if (lastOpen !== -1) {
                                                    const before = val.substring(0, lastOpen);
                                                    const after = val.substring(this.cursorIndex);
                                                    header.value = before + '\x7b\x7b' + vKey + '\x7d\x7d' + after;
                                                    this.showSuggestions = false;
                                                }
                                            },
                                            
                                            get suggestions() {
                                                if (!this.showSuggestions) return [];
                                                const env = environments.find(e => e.id == currentEnvironmentId);
                                                if (!env || !env.variables) return [];
                                                return env.variables.filter(v => v.key.toLowerCase().includes(this.filter.toLowerCase()));
                                            }
                                        }">
                                            <input type="text" x-model="header.value" @input="checkInput($event)" @keydown.escape="showSuggestions = false" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/40" placeholder="Value" :title="resolveString(header.value)">
                                            
                                            <!-- Autocomplete Dropdown -->
                                            <div x-show="showSuggestions && suggestions.length > 0" class="absolute z-50 left-0 mt-1 w-64 bg-card border border-border-theme rounded shadow-lg max-h-48 overflow-y-auto" @click.away="showSuggestions = false">
                                                <template x-for="v in suggestions" :key="v.id || v.tempId">
                                                    <div @click="selectVariable(v.key)" class="px-2 py-1 hover:bg-accent/10 cursor-pointer flex justify-between items-center group">
                                                        <span class="text-xs text-yellow-400 font-mono" x-text="v.key"></span>
                                                        <span class="text-[10px] text-text-dim truncate max-w-[100px]" x-text="v.value"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="px-0 py-0">
                                            <input type="text" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/40" placeholder="Description" x-model="header.description">
                                        </td>
                                        <td class="px-2 py-1 text-center">
                                            <button @click="removeKeyValueRow(currentRequest.headers_list, index)" class="text-gray-500 hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity" title="Delete">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            </table>
                        </div>
                        <div x-show="bulkModeHeaders" class="bg-app">
                            <div class="flex justify-end px-2 py-1 bg-card border-b border-border-theme">
                                    <button @click="saveBulkHeaders()" class="text-xs text-text-dim hover:text-text-main">Key-Value Edit</button>
                            </div>
                            <textarea x-model="bulkHeadersText" class="w-full h-64 bg-app border-none text-text-main font-mono text-xs focus:ring-0 resize-none p-2" placeholder="key:value"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Body -->
                <div x-show="activeTab === 'body'">
                    <div class="mb-2 text-text-dim">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="radio" x-model="currentRequest.body_type" value="none" class="text-accent bg-app border-border-theme">
                            <span class="ml-2 text-sm">None</span>
                        </label>
                        <label class="inline-flex items-center ml-4 cursor-pointer">
                            <input type="radio" x-model="currentRequest.body_type" value="json" @change="if(typeof currentRequest.body === 'object') currentRequest.body = ''" class="text-accent bg-app border-border-theme">
                            <span class="ml-2 text-sm">JSON</span>
                        </label>
                        <label class="inline-flex items-center ml-4 cursor-pointer">
                            <input type="radio" x-model="currentRequest.body_type" value="form-data" class="text-accent bg-app border-border-theme">
                            <span class="ml-2 text-sm">Form Data</span>
                        </label>
                        <label class="inline-flex items-center ml-4 cursor-pointer">
                            <input type="radio" x-model="currentRequest.body_type" value="x-www-form-urlencoded" class="text-accent bg-app border-border-theme">
                            <span class="ml-2 text-sm">x-www-form-urlencoded</span>
                        </label>
                        <label class="inline-flex items-center ml-4 cursor-pointer">
                            <input type="radio" x-model="currentRequest.body_type" value="graphql" @change="if(!currentRequest.graphql_query) currentRequest.graphql_query = ''; if(!currentRequest.graphql_variables) currentRequest.graphql_variables = '{}'; currentRequest.method = 'POST'" class="text-accent bg-app border-border-theme">
                            <span class="ml-2 text-sm font-medium" style="color: #e535ab;">GraphQL</span>
                        </label>
                    </div>
                    
                    <!-- JSON Body -->
                    <div x-show="currentRequest.body_type === 'json'" x-data="{
                        beautifyJson() {
                            try {
                                const parsed = JSON.parse(currentRequest.body || '{}');
                                currentRequest.body = JSON.stringify(parsed, null, 2);
                            } catch (e) {
                                toastr.error('Invalid JSON: ' + e.message);
                            }
                        }
                    }">
                        <div class="flex justify-end mb-1">
                            <button @click="beautifyJson()" class="text-[10px] bg-accent/10 hover:bg-accent/20 text-accent px-2 py-1 rounded transition-colors" title="Format JSON">
                                <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                                Beautify JSON
                            </button>
                        </div>
                        <textarea x-model="currentRequest.body" class="w-full h-64 bg-app border border-border-theme text-text-main rounded font-mono text-sm p-2 focus:border-accent focus:ring-0" placeholder="Request Body content..."></textarea>
                    </div>

                    <!-- Form Data Body -->
                    <div x-show="currentRequest.body_type === 'form-data'">
                        <div class="border border-border-theme rounded overflow-hidden">
                            <div x-show="!bulkModeBody">
                                <table class="min-w-full divide-y divide-border-theme">
                                    <thead class="bg-card">
                                        <tr>
                                            <th class="w-8 px-2 py-1"></th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme w-1/4">Key</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme w-16">Type</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Value</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Description</th>
                                            <th class="w-20 px-2 py-1 text-right">
                                                <button @click="toggleBulkBody()" class="text-[10px] text-text-dim hover:text-text-main">Bulk Edit</button>
                                            </th>
                                        </tr>
                                    </thead>
                                <tbody class="bg-app divide-y divide-border-theme">
                                    <template x-for="(field, index) in currentRequest.body_form_data_list" :key="index">
                                        <tr class="group">
                                            <td class="px-2 py-1 text-center">
                                                <input type="checkbox" x-model="field.enabled" class="rounded bg-card border-border-theme text-accent focus:ring-0">
                                            </td>
                                            <td class="px-0 py-0 border-r border-border-theme">
                                                <input type="text" x-model="field.key" @input="handleAutoRow(currentRequest.body_form_data_list, index, $el)" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Key" :title="resolveString(field.key)">
                                            </td>
                                            <td class="px-0 py-0 border-r border-border-theme">
                                                <select x-model="field.type" @change="if(field.type === 'file') field.value = ''" class="w-full bg-transparent border-none text-text-dim text-[10px] px-1 py-1 focus:ring-0 appearance-none cursor-pointer">
                                                    <option value="text" class="bg-card">Text</option>
                                                    <option value="json" class="bg-card">JSON</option>
                                                    <option value="file" class="bg-card">File</option>
                                                </select>
                                            </td>
                                            <td class="px-0 py-0 border-r border-border-theme">
                                                <template x-if="field.type === 'text'">
                                                    <input type="text" x-model="field.value" @input="handleAutoRow(currentRequest.body_form_data_list, index, $el)" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Value" :title="resolveString(field.value)">
                                                </template>
                                                <template x-if="field.type === 'json'">
                                                    <div class="relative" x-data="{ preview: false }">
                                                        <div class="absolute top-1 right-1 z-10">
                                                            <button @click="preview = !preview" class="text-[10px] bg-card hover:bg-accent/5 text-text-dim px-1.5 py-0.5 rounded border border-border-theme opacity-70 hover:opacity-100 transition-opacity" x-text="preview ? 'Edit' : 'View'"></button>
                                                        </div>
                                                        <textarea x-show="!preview"
                                                                    x-model="field.value" 
                                                                    @input="handleAutoRow(currentRequest.body_form_data_list, index, $el); 
                                                                            try { 
                                                                                const parsed = JSON.parse($el.value); 
                                                                                $el.value = JSON.stringify(parsed, null, 2); 
                                                                                field.value = $el.value;
                                                                            } catch(e) {}" 
                                                                    class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50 font-mono h-24 resize-y" 
                                                                    placeholder="{ ... }"></textarea>
                                                        <div x-show="preview" 
                                                                class="w-full bg-app text-text-main text-xs px-2 py-1 font-mono h-24 overflow-auto border border-transparent"
                                                                x-html="renderJsonTree(field.value)"></div>
                                                    </div>
                                                </template>
                                                <template x-if="field.type === 'file'">
                                                    <div class="flex items-center px-2 py-1">
                                                        <input type="file" @change="field.file = $event.target.files[0]; field.value = field.file.name" class="hidden" :id="'file-input-' + index">
                                                        <label :for="'file-input-' + index" class="text-[10px] bg-card hover:bg-accent/5 text-text-dim px-2 py-0.5 rounded cursor-pointer truncate max-w-[150px] border border-border-theme" x-text="field.file ? field.file.name : 'Select File'"></label>
                                                        <button x-show="field.file" @click="field.file = null; field.value = ''" class="ml-1 text-text-dim hover:text-red-400">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                        </button>
                                                    </div>
                                                </template>
                                            </td>
                                            <td class="px-0 py-0">
                                                <input type="text" x-model="field.description" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Description">
                                            </td>
                                            <td class="px-2 py-1 text-center">
                                                <button @click="removeKeyValueRow(currentRequest.body_form_data_list, index)" class="text-gray-500 hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity" title="Delete">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                                </table>
                            </div>
                            <div x-show="bulkModeBody" class="bg-app">
                                <div class="flex justify-end px-2 py-1 bg-card border-b border-border-theme">
                                        <button @click="saveBulkBody()" class="text-xs text-text-dim hover:text-text-main">Key-Value Edit</button>
                                </div>
                                <textarea x-model="bulkBodyText" class="w-full h-64 bg-app border-none text-text-dim font-mono text-xs focus:ring-0 resize-none p-2" placeholder="key:value"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Url Encoded Body -->
                    <div x-show="currentRequest.body_type === 'x-www-form-urlencoded'">
                        <div class="border border-border-theme rounded overflow-hidden">
                            <div x-show="!bulkModeUrlEncoded">
                                <table class="min-w-full divide-y divide-border-theme">
                                    <thead class="bg-card">
                                        <tr>
                                            <th class="w-8 px-2 py-1"></th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme w-1/4">Key</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme w-16">Type</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Value</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Description</th>
                                            <th class="w-20 px-2 py-1 text-right">
                                                <button @click="toggleBulkUrlEncoded()" class="text-[10px] text-text-dim hover:text-text-main">Bulk Edit</button>
                                            </th>
                                        </tr>
                                    </thead>
                                <tbody class="bg-app divide-y divide-border-theme">
                                    <template x-for="(field, index) in currentRequest.body_urlencoded_list" :key="index">
                                        <tr class="group">
                                            <td class="px-2 py-1 text-center">
                                                <input type="checkbox" x-model="field.enabled" class="rounded bg-card border-border-theme text-accent focus:ring-0">
                                            </td>
                                            <td class="px-0 py-0 border-r border-border-theme">
                                                <input type="text" x-model="field.key" @input="handleAutoRow(currentRequest.body_urlencoded_list, index, $el)" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Key" :title="resolveString(field.key)">
                                            </td>
                                            <td class="px-0 py-0 border-r border-border-theme">
                                                <select x-model="field.type" class="w-full bg-transparent border-none text-text-dim text-[10px] px-1 py-1 focus:ring-0 appearance-none cursor-pointer">
                                                    <option value="text" class="bg-card">Text</option>
                                                </select>
                                            </td>
                                            <td class="px-0 py-0 border-r border-border-theme">
                                                <input type="text" x-model="field.value" @input="handleAutoRow(currentRequest.body_urlencoded_list, index, $el)" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Value" :title="resolveString(field.value)">
                                            </td>
                                            <td class="px-0 py-0">
                                                <input type="text" x-model="field.description" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50" placeholder="Description">
                                            </td>
                                            <td class="px-2 py-1 text-center">
                                                <button @click="removeKeyValueRow(currentRequest.body_urlencoded_list, index)" class="text-gray-500 hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity" title="Delete">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                                </table>
                            </div>
                            <div x-show="bulkModeUrlEncoded" class="bg-app">
                                <div class="flex justify-end px-2 py-1 bg-card border-b border-border-theme">
                                        <button @click="saveBulkUrlEncoded()" class="text-xs text-text-dim hover:text-text-main">Key-Value Edit</button>
                                </div>
                                <textarea x-model="bulkUrlEncodedText" class="w-full h-64 bg-app border-none text-text-dim font-mono text-xs focus:ring-0 resize-none p-2" placeholder="key:value"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- GraphQL Editor -->
                <div x-show="currentRequest.body_type === 'graphql'" class="flex flex-col h-full">
                    <!-- GraphQL Toolbar -->
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center space-x-2">
                            <span class="text-xs font-bold text-text-dim uppercase flex items-center">
                                <svg class="w-4 h-4 mr-1.5" viewBox="0 0 400 400" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M57.468 302.66l-14.376-8.3 160.15-277.38 14.376 8.3z" fill="#e535ab"/>
                                    <path d="M39.8 272.2h320.3v16.6H39.8z" fill="#e535ab"/>
                                    <path d="M206.348 374.026l-160.21-92.5 8.3-14.376 160.21 92.5zM345.522 132.947l-160.21-92.5 8.3-14.376 160.21 92.5z" fill="#e535ab"/>
                                    <path d="M54.482 132.883l8.3-14.375 160.21 92.5-8.3 14.375z" fill="#e535ab"/>
                                    <path d="M342.568 302.663l-160.15-277.38 14.376-8.3 160.15 277.38zM52.5 107.5h16.6v185H52.5zM330.9 107.5h16.6v185h-16.6z" fill="#e535ab"/>
                                    <path d="M203.522 367l-7.25-12.558 139.34-80.45 7.25 12.558z" fill="#e535ab"/>
                                    <path d="M369.5 297.9c-9.6 16.7-31 22.4-47.7 12.8-16.7-9.6-22.4-31-12.8-47.7 9.6-16.7 31-22.4 47.7-12.8 16.8 9.7 22.5 31 12.8 47.7M90.9 137c-9.6 16.7-31 22.4-47.7 12.8-16.7-9.6-22.4-31-12.8-47.7 9.6-16.7 31-22.4 47.7-12.8 16.7 9.7 22.4 31 12.8 47.7M30.5 297.9c-9.6-16.7-3.9-38 12.8-47.7 16.7-9.6 38-3.9 47.7 12.8 9.6 16.7 3.9 38-12.8 47.7-16.8 9.6-38.1 3.9-47.7-12.8M309.1 137c-9.6-16.7-3.9-38 12.8-47.7 16.7-9.6 38-3.9 47.7 12.8 9.6 16.7 3.9 38-12.8 47.7-16.7 9.6-38.1 3.9-47.7-12.8M200 395.8c-19.3 0-34.9-15.6-34.9-34.9 0-19.3 15.6-34.9 34.9-34.9 19.3 0 34.9 15.6 34.9 34.9 0 19.2-15.6 34.9-34.9 34.9M200 74c-19.3 0-34.9-15.6-34.9-34.9 0-19.3 15.6-34.9 34.9-34.9 19.3 0 34.9 15.6 34.9 34.9 0 19.3-15.6 34.9-34.9 34.9" fill="#e535ab"/>
                                </svg>
                                GraphQL
                            </span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button @click="graphqlBeautify()" class="text-[10px] bg-accent/10 hover:bg-accent/20 text-accent px-2 py-1 rounded transition-colors" title="Format Query">
                                <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                                Beautify
                            </button>
                            <button @click="graphqlIntrospect()" 
                                    class="text-[10px] px-2 py-1 rounded transition-colors border border-border-theme"
                                    :class="graphqlIntrospecting ? 'bg-pink-500/20 text-pink-400 animate-pulse' : 'bg-card hover:bg-pink-500/10 text-text-dim hover:text-pink-400'"
                                    :disabled="graphqlIntrospecting"
                                    title="Fetch Schema">
                                <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                <span x-text="graphqlIntrospecting ? 'Fetching...' : 'Introspect'"></span>
                            </button>
                            <button @click="showGraphqlSchema = !showGraphqlSchema" 
                                    :class="showGraphqlSchema ? 'bg-pink-500/20 text-pink-400' : 'bg-card text-text-dim hover:text-pink-400'"
                                    class="text-[10px] px-2 py-1 rounded border border-border-theme transition-colors"
                                    :disabled="!graphqlSchema"
                                    title="Schema Explorer">
                                <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                Schema
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-1 border border-border-theme rounded overflow-hidden min-h-[280px]">
                        <!-- Query + Variables Editors -->
                        <div class="flex-1 flex flex-col min-w-0">
                            <!-- Query Editor -->
                            <div class="flex-1 flex flex-col border-b border-border-theme">
                                <div class="flex items-center justify-between px-3 py-1.5 bg-card border-b border-border-theme">
                                    <span class="text-[10px] font-bold text-text-dim uppercase tracking-wider">Query</span>
                                    <span class="text-[10px] text-pink-400/60 font-mono">POST</span>
                                </div>
                                <div class="flex-1 relative bg-[#1a1a2e]">
                                    <textarea x-model="currentRequest.graphql_query"
                                              @input="graphqlHighlightUpdate()"
                                              @keydown.tab.prevent="
                                                  const start = $el.selectionStart;
                                                  const end = $el.selectionEnd;
                                                  currentRequest.graphql_query = currentRequest.graphql_query.substring(0, start) + '  ' + currentRequest.graphql_query.substring(end);
                                                  $nextTick(() => { $el.selectionStart = $el.selectionEnd = start + 2; });
                                              "
                                              class="w-full h-full bg-transparent border-none text-green-400 font-mono text-xs focus:ring-0 resize-none p-3 min-h-[140px]"
                                              placeholder="# Write your GraphQL query here
{
  countries {
    name
    code
    capital
  }
}" spellcheck="false"></textarea>
                                </div>
                            </div>
                            <!-- Variables Editor -->
                            <div class="h-[120px] flex flex-col">
                                <div class="flex items-center justify-between px-3 py-1.5 bg-card border-b border-border-theme">
                                    <span class="text-[10px] font-bold text-text-dim uppercase tracking-wider">Query Variables</span>
                                    <button @click="graphqlBeautifyVariables()" class="text-[10px] text-text-dim hover:text-accent transition-colors" title="Format Variables">
                                        <svg class="w-3 h-3 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                                    </button>
                                </div>
                                <textarea x-model="currentRequest.graphql_variables"
                                          class="flex-1 bg-[#1a1a2e] border-none text-yellow-300 font-mono text-xs focus:ring-0 resize-none p-3"
                                          placeholder='{ "key": "value" }' spellcheck="false"></textarea>
                            </div>
                        </div>

                        <!-- Schema Explorer Sidebar -->
                        <div x-show="showGraphqlSchema && graphqlSchema" x-transition 
                             class="w-72 border-l border-border-theme bg-card overflow-y-auto flex flex-col">
                            <div class="px-3 py-2 border-b border-border-theme bg-card sticky top-0 z-10">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-pink-400 uppercase tracking-wider">Schema Explorer</span>
                                    <button @click="showGraphqlSchema = false" class="text-text-dim hover:text-text-main">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Queries -->
                            <template x-if="graphqlParsedSchema && graphqlParsedSchema.queries.length > 0">
                                <div class="border-b border-border-theme">
                                    <button @click="graphqlSchemaSection = graphqlSchemaSection === 'queries' ? '' : 'queries'" 
                                            class="w-full flex items-center justify-between px-3 py-2 text-xs font-semibold text-green-400 hover:bg-accent/5 transition-colors">
                                        <span>Queries</span>
                                        <span class="text-[10px] bg-green-500/10 text-green-400 px-1.5 py-0.5 rounded-full" x-text="graphqlParsedSchema.queries.length"></span>
                                    </button>
                                    <div x-show="graphqlSchemaSection === 'queries'" x-collapse>
                                        <template x-for="q in graphqlParsedSchema.queries" :key="q.name">
                                            <div @click="graphqlInsertField(q.name)" 
                                                 class="px-4 py-1.5 hover:bg-accent/5 cursor-pointer border-t border-border-theme/30 group">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[11px] text-text-main font-mono" x-text="q.name"></span>
                                                    <span class="text-[9px] text-text-dim/60 font-mono" x-text="q.returnType"></span>
                                                </div>
                                                <template x-if="q.args && q.args.length > 0">
                                                    <div class="text-[9px] text-text-dim/40 mt-0.5 font-mono" x-text="GraphQLHelper.argsToString(q.args)"></div>
                                                </template>
                                                <template x-if="q.description">
                                                    <div class="text-[9px] text-text-dim/50 mt-0.5 italic" x-text="q.description"></div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Mutations -->
                            <template x-if="graphqlParsedSchema && graphqlParsedSchema.mutations.length > 0">
                                <div class="border-b border-border-theme">
                                    <button @click="graphqlSchemaSection = graphqlSchemaSection === 'mutations' ? '' : 'mutations'" 
                                            class="w-full flex items-center justify-between px-3 py-2 text-xs font-semibold text-orange-400 hover:bg-accent/5 transition-colors">
                                        <span>Mutations</span>
                                        <span class="text-[10px] bg-orange-500/10 text-orange-400 px-1.5 py-0.5 rounded-full" x-text="graphqlParsedSchema.mutations.length"></span>
                                    </button>
                                    <div x-show="graphqlSchemaSection === 'mutations'" x-collapse>
                                        <template x-for="m in graphqlParsedSchema.mutations" :key="m.name">
                                            <div @click="graphqlInsertField(m.name)" 
                                                 class="px-4 py-1.5 hover:bg-accent/5 cursor-pointer border-t border-border-theme/30">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[11px] text-text-main font-mono" x-text="m.name"></span>
                                                    <span class="text-[9px] text-text-dim/60 font-mono" x-text="m.returnType"></span>
                                                </div>
                                                <template x-if="m.description">
                                                    <div class="text-[9px] text-text-dim/50 mt-0.5 italic" x-text="m.description"></div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Types -->
                            <template x-if="graphqlParsedSchema && graphqlParsedSchema.types.length > 0">
                                <div>
                                    <button @click="graphqlSchemaSection = graphqlSchemaSection === 'types' ? '' : 'types'" 
                                            class="w-full flex items-center justify-between px-3 py-2 text-xs font-semibold text-yellow-400 hover:bg-accent/5 transition-colors">
                                        <span>Types</span>
                                        <span class="text-[10px] bg-yellow-500/10 text-yellow-400 px-1.5 py-0.5 rounded-full" x-text="graphqlParsedSchema.types.length"></span>
                                    </button>
                                    <div x-show="graphqlSchemaSection === 'types'" x-collapse>
                                        <template x-for="t in graphqlParsedSchema.types" :key="t.name">
                                            <div class="border-t border-border-theme/30">
                                                <div class="px-4 py-1.5 hover:bg-accent/5">
                                                    <div class="flex items-center justify-between">
                                                        <span class="text-[11px] text-text-main font-semibold" x-text="t.name"></span>
                                                        <span class="text-[9px] bg-card text-text-dim px-1.5 py-0.5 rounded border border-border-theme" x-text="t.kind"></span>
                                                    </div>
                                                    <template x-if="t.description">
                                                        <div class="text-[9px] text-text-dim/50 mt-0.5 italic" x-text="t.description"></div>
                                                    </template>
                                                    <template x-if="t.fields && t.fields.length > 0">
                                                        <div class="mt-1 space-y-0.5">
                                                            <template x-for="f in t.fields" :key="f.name">
                                                                <div class="flex items-center text-[10px] text-text-dim/70 font-mono pl-2">
                                                                    <span class="text-cyan-400" x-text="f.name"></span>
                                                                    <span class="mx-1 text-text-dim/30">:</span>
                                                                    <span class="text-yellow-300/70" x-text="f.type"></span>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                    <template x-if="t.enumValues && t.enumValues.length > 0">
                                                        <div class="mt-1 flex flex-wrap gap-1">
                                                            <template x-for="v in t.enumValues" :key="v.name">
                                                                <span class="text-[9px] bg-purple-500/10 text-purple-400 px-1.5 py-0.5 rounded font-mono" x-text="v.name"></span>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Empty State -->
                            <template x-if="!graphqlParsedSchema || (graphqlParsedSchema.queries.length === 0 && graphqlParsedSchema.mutations.length === 0 && graphqlParsedSchema.types.length === 0)">
                                <div class="flex flex-col items-center justify-center py-8 text-text-dim/40">
                                    <svg class="w-8 h-8 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                    <p class="text-[10px]">Click "Introspect" to load schema</p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Scripts -->
                <div x-show="activeTab === 'scripts'" class="flex min-h-[300px] border border-border-theme rounded overflow-hidden relative z-10">
                    <!-- Left Sidebar: Script Type Toggle -->
                    <div class="w-36 border-r border-border-theme flex flex-col shrink-0 bg-card">
                        <button @click="scriptType = 'pre'" 
                                :class="{'bg-accent/20 text-accent border-l-4 border-accent font-semibold': scriptType === 'pre', 'text-text-dim hover:bg-accent/5 border-l-4 border-transparent': scriptType !== 'pre'}"
                                class="px-3 py-3 text-xs text-left transition-colors">
                            <svg class="w-3 h-3 inline-block mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Pre-request
                        </button>
                        <button @click="scriptType = 'post'" 
                                :class="{'bg-accent/20 text-accent border-l-4 border-accent font-semibold': scriptType === 'post', 'text-text-dim hover:bg-accent/5 border-l-4 border-transparent': scriptType !== 'post'}"
                                class="px-3 py-3 text-xs text-left transition-colors">
                            <svg class="w-3 h-3 inline-block mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Post-response
                        </button>
                    </div>
                    
                    <!-- Main Script Editor -->
                    <div class="flex-1 flex flex-col min-w-0">
                        <!-- Toolbar -->
                        <div class="flex items-center justify-between px-3 py-2 border-b border-border-theme bg-card">
                            <span class="text-xs text-text-dim" x-text="scriptType === 'pre' ? 'Runs before request is sent' : 'Runs after response is received'"></span>
                            <div class="flex items-center space-x-2">
                                <button @click="beautifyScript()" class="text-[10px] bg-accent/10 hover:bg-accent/20 text-accent px-2 py-1 rounded transition-colors" title="Format JavaScript">
                                    <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg>
                                    Beautify
                                </button>
                                <button @click="showSnippets = !showSnippets" 
                                        :class="{'bg-accent text-white': showSnippets}"
                                        class="text-[10px] bg-card hover:bg-accent/10 text-text-dim px-2 py-1 rounded border border-border-theme transition-colors" title="Show Snippets">
                                    <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path></svg>
                                    Snippets
                                </button>
                            </div>
                        </div>
                        
                        <!-- Editor Area -->
                        <div class="flex-1 flex min-h-[260px]">
                            <div class="flex-1 relative bg-[#1a1a2e] border border-border-theme/30">
                                <textarea x-show="scriptType === 'pre'"
                                          x-model="currentRequest.pre_script"
                                          class="w-full min-h-[260px] bg-transparent border-none text-green-400 font-mono text-xs focus:ring-0 resize-none p-3"
                                          placeholder="// Pre-request script runs before the request is sent
// Use pm.environment.set() and pm.environment.get() to manage variables

// Example:
// pm.environment.set('timestamp', Date.now());"></textarea>
                                <textarea x-show="scriptType === 'post'"
                                          x-model="currentRequest.post_script"
                                          class="w-full min-h-[260px] bg-transparent border-none text-green-400 font-mono text-xs focus:ring-0 resize-none p-3"
                                          placeholder="// Post-response script runs after response is received
// Use pm.response to access response data

// Example:
// let data = pm.response.json();
// pm.environment.set('token', data.token);"></textarea>
                            </div>
                            
                            <!-- Snippets Panel (Right) -->
                            <div x-show="showSnippets" x-transition class="w-64 border-l border-border-theme bg-card overflow-y-auto">
                                <div class="p-2 border-b border-border-theme">
                                    <span class="text-[10px] font-bold text-text-dim uppercase">Common Snippets</span>
                                </div>
                                <template x-for="snippet in (scriptType === 'pre' ? preSnippets : postSnippets)" :key="snippet.name">
                                    <button @click="insertSnippet(snippet.code)" 
                                            class="w-full text-left px-3 py-2 text-xs text-text-dim hover:bg-accent/5 hover:text-text-main border-b border-border-theme/50 transition-colors">
                                        <div class="flex items-center">
                                            <svg class="w-3 h-3 mr-2 text-accent/60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                            <span x-text="snippet.name"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>
                </div>
            </div>

            <!-- Comments -->
                <!-- Comments -->
                <div x-show="activeTab === 'comments'" 
                     x-init="if(activeTab === 'comments' && currentRequest) fetchComments(currentRequest.id); $watch('activeRequestId', (id) => { if(activeTab === 'comments' && id) fetchComments(id) }); $watch('activeTab', (tab) => { if(tab === 'comments' && currentRequest) fetchComments(currentRequest.id) })"
                     class="flex flex-col h-full">
                    <div class="flex-1 overflow-y-auto space-y-2 pr-1 mb-2 scrollbar-thin">
                        <template x-if="activeComments.length === 0">
                            <div class="flex flex-col items-center justify-center py-6 text-text-dim opacity-40">
                                <svg class="w-8 h-8 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                                <p class="text-[10px]">No comments yet.</p>
                            </div>
                        </template>

                        <template x-for="comment in activeComments" :key="comment.id">
                            <div class="flex space-x-2 group animate-fade-in py-0.5">
                                <template x-if="comment.user && comment.user.profile_photo_url">
                                    <img :src="comment.user.profile_photo_url" class="w-6 h-6 rounded-full border border-border-theme shrink-0 mt-0.5">
                                </template>
                                <template x-if="!comment.user || !comment.user.profile_photo_url">
                                    <div class="w-6 h-6 rounded-full bg-accent/20 flex items-center justify-center text-accent text-[9px] font-bold border border-border-theme shrink-0 mt-0.5" x-text="(comment.user?.name || 'U').charAt(0).toUpperCase()"></div>
                                </template>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center space-x-1.5 leading-none mb-0.5">
                                        <span class="text-[10px] font-bold text-text-main truncate" x-text="comment.user?.name || 'Unknown User'"></span>
                                        <span class="text-[8px] text-text-dim/50" x-text="formatCommentDate(comment.created_at)"></span>
                                        <button x-show="comment.user_id === currentUserId" @click="deleteComment(currentRequest.id, comment.id)" class="text-text-dim hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                    <div class="text-[11px] text-text-main leading-snug break-words opacity-90" x-text="comment.content"></div>
                                </div>
                            </div>
                        </template>
                        <div id="comment-end-marker"></div>
                    </div>

                    <!-- New Comment Input -->
                    <div class="mt-auto border-t border-border-theme pt-3 bg-app sticky bottom-0">
                        <div class="flex items-start space-x-2">
                            <textarea x-model="newCommentText" 
                                      @keydown.enter.prevent="if(!isPostingComment && newCommentText.trim()) postComment(currentRequest.id)"
                                      class="flex-1 bg-card border border-border-theme rounded-lg text-xs text-text-main px-3 py-2 focus:border-accent focus:ring-1 focus:ring-accent resize-none h-10 shadow-inner" 
                                      placeholder="Write a comment..."></textarea>
                            <button @click="postComment(currentRequest.id)" 
                                    :disabled="isPostingComment || !newCommentText.trim()"
                                    class="px-3 py-2 bg-accent hover:bg-accent-hover text-white rounded text-xs font-bold transition-all disabled:opacity-50 flex items-center space-x-1 shadow h-10">
                                <span x-show="!isPostingComment">Send</span>
                                <svg x-show="isPostingComment" class="animate-spin h-3 w-3" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span x-show="isPostingComment">...</span>
                            </button>
                        </div>
                        <div class="mt-1 text-[9px] text-text-dim text-right pr-1">Press Enter to send</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resizer Handle (hidden when minimized) -->
        <div x-show="!responseMinimized" class="h-1 bg-border-theme hover:bg-accent cursor-ns-resize absolute w-full z-20" :style="`bottom: ${responseHeight}px`" @mousedown="isResizing = true; responseMinimized = false"></div>

        <!-- Response Viewer (Bottom Pane) -->
        <template x-if="currentRequest.method !== 'WS' && currentRequest.method !== 'SSE'">
        <div class="absolute bottom-0 left-0 right-0 border-t border-border-theme flex flex-col bg-app"
             :style="`height: ${responseHeight}px`"
             :class="responseMinimized ? 'overflow-hidden' : ''">
            <!-- Top Bar: Tabs + Status (relative so the abs button is contained here) -->
            <div class="relative flex justify-between items-center bg-app border-b border-border-theme px-4 h-10 shrink-0">
                <!-- Minimize / Maximize button — absolute inside header bar -->
                <button @click="toggleResponseMinimize()"
                        class="absolute top-1/2 right-3 -translate-y-1/2 z-30 w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-accent hover:bg-border-theme/40 transition-colors"
                        :title="responseMinimized ? 'Expand response panel' : 'Minimize response panel'">
                    <svg x-show="!responseMinimized" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                    <svg x-show="responseMinimized" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </button>
                <!-- Tabs -->
                <div class="flex space-x-6 h-full">
                    <button @click="activeResponseTab = 'body'" :class="{'border-b-2 border-accent-purple text-text-main font-semibold': activeResponseTab === 'body', 'text-text-dim opacity-70 hover:opacity-100': activeResponseTab !== 'body'}" class="text-sm font-medium px-1 h-full flex items-center transition-colors">Body</button>
                    <button @click="activeResponseTab = 'cookies'" :class="{'border-b-2 border-accent-purple text-text-main font-semibold': activeResponseTab === 'cookies', 'text-text-dim opacity-70 hover:opacity-100': activeResponseTab !== 'cookies'}" class="text-sm font-medium px-1 h-full flex items-center transition-colors">Cookies</button>
                    <button @click="activeResponseTab = 'headers'" :class="{'border-b-2 border-accent-purple text-text-main font-semibold': activeResponseTab === 'headers', 'text-text-dim opacity-70 hover:opacity-100': activeResponseTab !== 'headers'}" class="text-sm font-medium px-1 h-full flex items-center transition-colors">
                        Headers <span class="ml-1 text-xs opacity-70" x-text="response ? '(' + Object.keys(response.response_headers || {}).length + ')' : ''"></span>
                    </button>
                    <button @click="activeResponseTab = 'tests'" :class="{'border-b-2 border-accent-purple text-text-main font-semibold': activeResponseTab === 'tests', 'text-text-dim opacity-70 hover:opacity-100': activeResponseTab !== 'tests'}" class="text-sm font-medium px-1 h-full flex items-center transition-colors">Test Results</button>
                    <button @click="activeResponseTab = 'visualizer'" :class="{'border-b-2 border-accent-purple text-text-main font-semibold': activeResponseTab === 'visualizer', 'text-text-dim opacity-70 hover:opacity-100': activeResponseTab !== 'visualizer'}" class="text-sm font-medium px-1 h-full flex items-center transition-colors" x-show="response && response.visualizer">Visualize</button>
                </div>

                <!-- Status Info (Right side, leaves room for abs button) -->
                <div class="flex items-center space-x-4 text-xs pr-10" x-show="response">
                    <div class="flex items-center">
                        <span class="font-medium px-2 py-0.5 rounded border border-border-theme" :class="statusColor(response?.status_code)">
                            <span x-text="response?.status_code"></span> <span x-text="statusText(response?.status_code)"></span>
                        </span>
                    </div>
                    <div class="text-text-dim font-medium">
                        <span x-text="response?.duration_ms"></span> ms
                    </div>
                    <div class="text-text-dim font-medium">
                        <span x-text="response?.size_bytes"></span> B
                    </div>
                </div>
            </div>

            <!-- Toolbar (Body options) - Only visible if Body tab is active -->
            <div class="flex items-center justify-between px-4 py-2 border-b border-border-theme bg-app shrink-0" x-show="activeResponseTab === 'body' && response">
                <div class="flex items-center space-x-4">
                    <!-- View Switcher -->
                    <div class="flex bg-card border border-border-theme rounded p-0.5">
                        <button @click="responseBodyView = 'pretty'" :class="{'bg-accent-purple/10 text-accent-purple font-semibold': responseBodyView === 'pretty', 'text-text-dim opacity-70 hover:opacity-100': responseBodyView !== 'pretty'}" class="px-3 py-0.5 text-xs rounded transition-colors">Pretty</button>
                        <button @click="responseBodyView = 'raw'" :class="{'bg-accent-purple/10 text-accent-purple font-semibold': responseBodyView === 'raw', 'text-text-dim opacity-70 hover:opacity-100': responseBodyView !== 'raw'}" class="px-3 py-0.5 text-xs rounded transition-colors">Raw</button>
                        <button @click="responseBodyView = 'preview'" :class="{'bg-accent-purple/10 text-accent-purple font-semibold': responseBodyView === 'preview', 'text-text-dim opacity-70 hover:opacity-100': responseBodyView !== 'preview'}" class="px-3 py-0.5 text-xs rounded transition-colors">Preview</button>
                    </div>
                    
                    <!-- Format Label -->
                    <span class="text-xs text-text-dim font-medium" x-show="responseBodyView !== 'preview'" x-text="detectContentType(response?.response_body, response?.response_headers)"></span>
                </div>
                <div class="flex items-center space-x-3">
                    <button class="text-text-dim hover:text-text-main flex items-center space-x-1 text-xs transition-colors" @click="saveResponseAsFile" x-show="isResponseFile">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        <span>Save in a file</span>
                    </button>
                    <button class="text-text-dim hover:text-text-main flex items-center space-x-1 text-xs transition-colors" @click="saveCurrentResponse">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                        <span>Save Response</span>
                    </button>
                    <button class="text-text-dim hover:text-text-main flex items-center space-x-1 text-xs transition-colors" @click="clearResponse">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        <span>Clear</span>
                    </button>
                    <button class="text-text-dim hover:text-text-main flex items-center space-x-1 text-xs transition-colors" @click="copyResponse">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        <span>Copy</span>
                    </button>
                </div>
            </div>

            <!-- Content Area -->
            <div class="flex-1 overflow-auto bg-app relative">
                    <!-- Body Content -->
                    <div x-show="activeResponseTab === 'body'" class="h-full">
                        <template x-if="requestError">
                            <div class="flex flex-col items-center justify-center h-full p-8 text-center select-none">
                                <div class="mb-4">
                                    <svg class="w-32 h-32 text-text-dim opacity-20" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M100 180C144.183 180 180 144.183 180 100C180 55.8172 144.183 20 100 20C55.8172 20 20 55.8172 20 100C20 144.183 55.8172 180 100 180Z" stroke="currentColor" stroke-width="2" stroke-dasharray="8 8"/>
                                        <path d="M70 85C70 70 85 60 100 60C115 60 130 70 130 85C130 110 110 120 110 135" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                                        <circle cx="110" cy="155" r="4" fill="currentColor"/>
                                    </svg>
                                </div>
                                <h3 class="text-base font-medium text-text-dim/80 mb-4">Could not send request</h3>
                                <div class="bg-red-500/10 border border-red-500/20 rounded-md p-4 max-w-xl w-full flex items-start space-x-3 text-left">
                                    <div class="mt-0.5">
                                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-xs font-mono text-red-400 leading-relaxed" x-text="requestError"></p>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="!requestError && response">
                            <div class="h-full" @contextmenu="handleContextMenu($event)">
                                <!-- Pretty View -->
                                <div x-show="responseBodyView === 'pretty'" class="h-full overflow-auto bg-app">
                                    <template x-if="detectContentType(response.response_body, response.response_headers) === 'JSON'">
                                        <div class="p-4 text-xs font-mono" x-html="renderJsonTree(response.response_body)"></div>
                                    </template>
                                    <template x-if="detectContentType(response.response_body, response.response_headers) !== 'JSON'">
                                        <pre class="m-0 p-4 text-xs font-mono h-full"><code class="language-json" x-html="highlightBody(response.response_body)"></code></pre>
                                    </template>
                                </div>
                                
                                <!-- Raw View -->
                                <pre x-show="responseBodyView === 'raw'" class="m-0 p-4 text-xs font-mono h-full whitespace-pre-wrap text-text-main" x-text="response.response_body"></pre>
                                
                                <!-- Preview View -->
                                <div x-show="responseBodyView === 'preview'" class="h-full bg-white">
                                    <iframe :srcdoc="response.response_body" class="w-full h-full border-none"></iframe>
                                </div>
                            </div>
                        </template>
                        <template x-if="!requestError && !response">
                            <div class="flex flex-col items-center justify-center h-full p-8 text-center select-none opacity-50">
                                <div class="mb-4">
                                     <svg class="w-48 h-48 text-text-dim opacity-40" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <!-- Astronaut Body -->
                                        <path d="M100 150C110 150 120 145 125 135V110C125 100 115 90 100 90C85 90 75 100 75 110V135C80 145 90 150 100 150Z" stroke="currentColor" stroke-width="2"/>
                                        <!-- Helmet -->
                                        <circle cx="100" cy="75" r="25" stroke="currentColor" stroke-width="2"/>
                                        <path d="M85 75C85 65 92 60 100 60C108 60 115 65 115 75" stroke="currentColor" stroke-width="2" fill="none"/>
                                        <!-- Rocket -->
                                        <path d="M140 60L160 40L155 35L135 55L140 60Z" fill="#ec3336"/> <!-- Rocket Body -->
                                        <path d="M160 40C165 35 165 30 160 25L155 20C150 15 145 15 140 20L160 40Z" fill="#ec3336"/> <!-- Rocket Nose -->
                                        <!-- Fire/Trail -->
                                        <path d="M135 55L120 70M130 60L115 75" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
                                        <!-- Small stars/circles -->
                                        <circle cx="50" cy="50" r="2" fill="currentColor"/>
                                        <circle cx="150" cy="100" r="2" fill="currentColor"/>
                                        <circle cx="30" cy="120" r="1" fill="currentColor"/>
                                    </svg>
                                </div>
                                <p class="text-sm font-medium text-text-dim/80">Click Send to get a response</p>
                            </div>
                        </template>
                    </div>

                    <!-- Headers Content -->
                    <div x-show="activeResponseTab === 'headers'" class="h-full p-0">
                        <template x-if="response && response.response_headers">
                            <table class="min-w-full divide-y divide-border-theme">
                                <thead class="bg-card">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-text-dim uppercase tracking-wider w-1/3">Key</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Value</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border-theme">
                                    <template x-for="(value, key) in response.response_headers" :key="key">
                                        <tr>
                                            <td class="px-4 py-1 text-xs text-text-main font-medium" x-text="key"></td>
                                            <td class="px-4 py-1 text-xs text-text-dim" x-text="value"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </template>
                        <template x-if="!response">
                            <div class="flex flex-col items-center justify-center h-full text-text-dim text-sm">
                                <p>No response headers</p>
                            </div>
                        </template>
                    </div>
                    
                    <!-- Cookies / Tests Placeholders -->
                    <div x-show="activeResponseTab === 'cookies' || activeResponseTab === 'tests'" class="h-full flex items-center justify-center text-text-dim text-sm">
                        <p>No data available</p>
                    </div>

                    <!-- Visualizer Content -->
                    <div x-show="activeResponseTab === 'visualizer'" class="h-full bg-white relative" x-data="{
                        renderVisualizer() {
                            if (!this.response || !this.activeResponseTab === 'visualizer' || !this.response.visualizer) return;
                            
                            const frame = this.$refs.vizFrame;
                            const template = this.response.visualizer.template;
                            const data = this.response.visualizer.data;
                            
                            try {
                                const compiled = Handlebars.compile(template);
                                const html = compiled(data);
                                frame.srcdoc = html;
                            } catch (e) {
                                frame.srcdoc = `<div style='color:red; font-family:sans-serif; padding:20px'>Error rendering visualizer: ${e.message}</div>`;
                            }
                        }
                    }" x-init="$watch('activeResponseTab', val => { if(val === 'visualizer') renderVisualizer() }); $watch('response', val => { if(activeResponseTab === 'visualizer') renderVisualizer() })">
                        <iframe x-ref="vizFrame" class="w-full h-full border-none"></iframe>
                    </div>
        </div>
        </template>

        <!-- WebSocket/SSE Message Log (Bottom Pane) -->
        <template x-if="currentRequest.method === 'WS' || currentRequest.method === 'SSE'">
        <div class="absolute bottom-0 left-0 right-0 border-t-2 border-accent-purple/60 flex flex-col bg-app" :style="`height: ${Math.max(responseHeight, 250)}px`">
            <!-- Message Log Header -->
            <div class="flex justify-between items-center bg-app border-b border-border-theme px-4 h-10 shrink-0">
                <div class="flex items-center space-x-3">
                    <span class="text-sm font-semibold text-text-main flex items-center">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        Message Log
                    </span>
                    <span class="text-[10px] bg-accent/10 text-accent px-2 py-0.5 rounded-full font-mono" x-text="wsMessages.length + ' messages'"></span>
                </div>
                <div class="flex items-center space-x-2">
                    <button @click="wsClearMessages()" class="text-[10px] bg-card hover:bg-red-500/10 text-text-dim hover:text-red-400 px-2 py-1 rounded border border-border-theme transition-colors">
                        <svg class="w-3 h-3 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Clear
                    </button>
                </div>
            </div>

            <!-- Message List -->
            <div id="ws-message-log" class="flex-1 overflow-y-auto font-mono text-xs">
                <!-- Empty State -->
                <template x-if="wsMessages.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-text-dim/40">
                        <svg class="w-12 h-12 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                        <p class="text-sm">No messages yet</p>
                        <p class="text-[10px] mt-1">Connect to start receiving messages</p>
                    </div>
                </template>

                <!-- Messages -->
                <template x-for="(msg, idx) in wsMessages" :key="idx">
                    <div class="border-b border-border-theme/20 hover:bg-accent/3 transition-colors"
                         :class="{
                             'bg-green-500/3': msg.type === 'sent',
                             'bg-blue-500/3': msg.type === 'received',
                             'bg-purple-500/3': msg.type === 'event',
                             'bg-gray-500/5': msg.type === 'system'
                         }">
                        <div class="flex items-start px-4 py-2">
                            <!-- Direction Icon -->
                            <div class="w-6 shrink-0 mt-0.5">
                                <template x-if="msg.type === 'sent'">
                                    <span class="text-green-400" title="Sent">↑</span>
                                </template>
                                <template x-if="msg.type === 'received'">
                                    <span class="text-blue-400" title="Received">↓</span>
                                </template>
                                <template x-if="msg.type === 'event'">
                                    <span class="text-purple-400" title="Event">⚡</span>
                                </template>
                                <template x-if="msg.type === 'system'">
                                    <span class="text-gray-500" title="System">⚙</span>
                                </template>
                            </div>

                            <!-- Timestamp -->
                            <div class="w-24 shrink-0 text-text-dim/50" x-text="msg.timestamp"></div>

                            <!-- Message Content -->
                            <div class="flex-1 min-w-0">
                                <template x-if="msg.type === 'system'">
                                    <span class="text-gray-500 italic" x-text="msg.data"></span>
                                </template>
                                <template x-if="msg.type !== 'system'">
                                    <div>
                                        <pre class="whitespace-pre-wrap break-words m-0"
                                             :class="{
                                                 'text-green-400': msg.type === 'sent',
                                                 'text-blue-300': msg.type === 'received',
                                                 'text-purple-300': msg.type === 'event'
                                             }"
                                             x-text="msg.data"></pre>
                                    </div>
                                </template>
                            </div>

                            <!-- Message Size -->
                            <div class="w-16 shrink-0 text-right text-text-dim/30 text-[10px]" x-show="msg.size" x-text="msg.size"></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
        </template>
    </div>
</template>
