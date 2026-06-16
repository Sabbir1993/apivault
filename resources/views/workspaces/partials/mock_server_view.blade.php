<template x-if="activeMainView === 'mock-server' && currentMockServer">
    <div class="flex flex-col h-full bg-app">
        <div class="p-4 border-b border-border-theme">
            <div class="flex justify-between items-center mb-2">
                <h2 class="text-lg font-bold text-text-main">Mock Server: <span x-text="currentMockServer.name"></span></h2>
                <button @click="currentMockServer = null; currentMockEndpoint = null" class="text-text-dim hover:text-text-main">&times; Close</button>
            </div>
            <div class="flex items-center space-x-4 text-sm text-text-dim">
                <div class="flex items-center space-x-2">
                    <span x-show="currentMockServer.is_public" class="text-[10px] bg-green-900/20 text-green-500 border border-green-500/30 px-2 py-1 rounded font-bold">PUBLIC</span>
                    <span x-show="!currentMockServer.is_public" class="text-[10px] bg-card text-text-dim border border-border-theme px-2 py-1 rounded font-bold">PRIVATE</span>
                </div>
                <div class="flex items-center space-x-2">
                    <span>Base URL:</span>
                    <code class="bg-card px-2 py-1 rounded text-xs border border-border-theme text-text-main" x-text="getMockServerUrl(currentMockServer)"></code>
                    <button @click="navigator.clipboard.writeText(getMockServerUrl(currentMockServer))" class="text-text-dim hover:text-text-main" title="Copy URL">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="flex-1 overflow-hidden">
            <!-- Endpoint Details -->
            <template x-if="currentMockEndpoint">
                <div class="h-full overflow-y-auto">
                    <div class="p-4">
                        <div class="mb-4">
                            <h3 class="text-md font-semibold text-text-main mb-2">
                                <span class="text-[10px] font-bold mr-2" :class="methodColor(currentMockEndpoint.method)" x-text="currentMockEndpoint.method"></span>
                                <span x-text="currentMockEndpoint.path"></span>
                            </h3>
                            <p x-show="currentMockEndpoint.description" class="text-sm text-text-dim" x-text="currentMockEndpoint.description"></p>
                        </div>

                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <h4 class="text-sm font-medium text-text-main">Responses</h4>
                                <button x-show="canEditMockServer(currentMockServer)" @click="currentMockServer && currentMockEndpoint && openMockResponseModal(currentMockServer, currentMockEndpoint)" class="px-3 py-1 bg-accent hover:bg-accent-hover text-white rounded text-xs transition-colors">
                                    Add Response
                                </button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="response in (currentMockEndpoint.responses || [])" :key="response.id">
                                    <div class="border border-border-theme rounded p-3 bg-app hover:bg-accent/5 transition-colors group">
                                        <div class="flex justify-between items-start mb-2">
                                            <div class="flex items-center space-x-2">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="text-xs font-semibold text-text-main" x-text="response.name"></span>
                                                    <template x-if="$store.notifications.recentlyUpdatedIds.includes(response.id)">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-accent animate-pulse shrink-0" title="Recently updated"></span>
                                                    </template>
                                                </div>
                                                <span :class="statusColor(response.status_code)" class="text-[10px] px-2 py-1 rounded font-bold" x-text="response.status_code"></span>
                                                <span x-show="response.is_default" class="text-[10px] bg-accent/20 text-accent border border-accent/30 px-2 py-1 rounded font-bold">DEFAULT</span>
                                                <span x-show="response.delay > 0" class="text-[10px] text-text-dim" x-text="response.delay + 'ms delay'"></span>
                                            </div>
                                            <div x-show="canEditMockServer(currentMockServer)" class="flex space-x-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <button @click="openMockResponseModal(currentMockServer, currentMockEndpoint, response)" class="text-text-dim hover:text-text-main">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                                </button>
                                                <button @click="deleteMockResponse(currentMockServer, currentMockEndpoint, response)" class="text-text-dim hover:text-red-400">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </div>
                                        </div>
                                        <div x-show="response.conditions && response.conditions.length > 0" class="text-xs text-text-dim mb-2">
                                            <span class="font-medium">Conditions:</span>
                                            <template x-for="(condition, idx) in response.conditions" :key="idx">
                                                <span class="ml-2 font-mono">
                                                    <span x-text="condition.target"></span>.<span x-text="condition.key"></span>
                                                    <span x-text="condition.operator"></span>
                                                    <span x-text="condition.value"></span>
                                                </span>
                                            </template>
                                        </div>
                                        <div class="text-xs text-text-dim max-h-32 overflow-y-auto bg-card/50 p-2 rounded border border-border-theme">
                                            <pre class="font-mono" x-text="response.body ? (response.body.length > 200 ? response.body.substring(0, 200) + '...' : response.body) : '(empty)'"></pre>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <div x-show="!currentMockEndpoint" class="flex-1 flex items-center justify-center text-text-dim">
                <div class="text-center">
                    <svg class="w-16 h-16 mx-auto mb-4 opacity-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v1m-4 8l-4-4m0 0l-4 4m4-4v12"></path></svg>
                    <p>Select an endpoint to view details</p>
                </div>
            </div>
        </div>
    </div>
</template>
