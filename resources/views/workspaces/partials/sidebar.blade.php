<div class="bg-sidebar border-r border-border-theme flex flex-col shrink-0 relative transition-all duration-200"
     :style="sidebarCollapsed ? 'width: 32px; min-width: 32px; overflow: hidden;' : `width: ${sidebarWidth}px`">
    <!-- Resize Handle (hidden when collapsed) -->
    <div class="absolute right-0 top-0 bottom-0 w-1 cursor-ew-resize hover:bg-accent z-50"
         x-show="!sidebarCollapsed"
         @mousedown="startResizing($event)"></div>

    <!-- Collapsed Strip: just a toggle button -->
    <div x-show="sidebarCollapsed" class="flex flex-col items-center py-3">
        <button @click="toggleSidebar()"
                class="text-text-dim hover:text-accent p-1 transition-colors"
                title="Expand sidebar">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>
    </div>

    <!-- Sidebar full content (hidden when collapsed) -->
    <div x-show="!sidebarCollapsed" class="flex flex-col flex-1 min-h-0">
    <!-- Sidebar Header -->
    <div class="p-3 border-b border-border-theme flex flex-col space-y-2">
        <div class="flex items-center justify-between gap-1">
            <!-- Section title -->
            <h2 class="font-medium text-text-main truncate text-xs"
                x-text="activeActivity === 'collections' ? 'Collections' : (activeActivity === 'environments' ? 'Environments' : (activeActivity === 'mock-servers' ? 'Mock Servers' : (activeActivity === 'flows' ? 'Flows' : (activeActivity === 'monitors' ? 'Monitoring' : 'History'))))"></h2>

            <!-- All icons pushed to right -->
            <div class="flex items-center gap-1 ml-auto">

                <!-- Collections actions -->
                <div class="flex items-center gap-1" x-show="activeActivity === 'collections'">
                    @if($canEdit)
                    <button @click="openImportModal()"
                            class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-text-main hover:bg-border-theme/40 transition-colors"
                            title="Import Collection">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    </button>
                    <button @click="openCollectionModal()"
                            class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-text-main hover:bg-border-theme/40 transition-colors"
                            title="New Collection">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </button>
                    @endif
                </div>

                <!-- Environments actions -->
                <div class="flex items-center gap-1" x-show="activeActivity === 'environments'">
                    <button @click="showImportEnvironmentModal = true"
                            class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-text-main hover:bg-border-theme/40 transition-colors"
                            title="Import Environment">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    </button>
                    <button @click="createEnvironment()"
                            class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-text-main hover:bg-border-theme/40 transition-colors"
                            title="New Environment">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </button>
                </div>

                <!-- Mock Servers actions -->
                <div class="flex items-center gap-1" x-show="activeActivity === 'mock-servers'">
                    @if($canEdit)
                    <button @click="openMockServerModal()"
                            class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-text-main hover:bg-border-theme/40 transition-colors"
                            title="New Mock Server">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </button>
                    @endif
                </div>

                <!-- Flows actions -->
                <div class="flex items-center gap-1" x-show="activeActivity === 'flows'">
                    @if($canEdit)
                    <button @click="openCreateFlowModal()"
                            class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-text-main hover:bg-border-theme/40 transition-colors"
                            title="New Flow">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    </button>
                    @endif
                </div>

                <!-- Collapse button — always visible, circle style -->
                <button @click="toggleSidebar()"
                        class="w-6 h-6 flex items-center justify-center rounded-full text-text-dim hover:text-accent hover:bg-border-theme/40 transition-colors shrink-0"
                        title="Collapse sidebar">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
            </div>
        </div>
        <!-- Search Input -->
        <div x-show="activeActivity === 'collections'" class="relative">
            <input type="text"
                   x-model="searchQuery"
                   placeholder="Filter..."
                   id="collection-filter-input"
                   class="w-full bg-card text-text-dim text-xs border border-border-theme rounded px-2 py-1 focus:outline-none focus:border-accent"
                   :class="searchQuery ? 'pr-6' : ''">
            <button x-show="searchQuery"
                    @click="searchQuery = ''; $nextTick(() => document.getElementById('collection-filter-input').focus())"
                    class="absolute right-1.5 top-1/2 -translate-y-1/2 text-text-dim hover:text-text-main transition-colors"
                    title="Clear filter"
                    tabindex="-1">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div x-show="activeActivity === 'mock-servers'" class="relative">
            <input type="text" x-model="mockServerSearchQuery" placeholder="Filter..." class="w-full bg-card text-text-dim text-xs border border-border-theme rounded px-2 py-1 focus:outline-none focus:border-accent">
        </div>
        <div x-show="activeActivity === 'flows'" class="relative">
            <input type="text" x-model="flowSearchQuery" placeholder="Filter..." class="w-full bg-card text-text-dim text-xs border border-border-theme rounded px-2 py-1 focus:outline-none focus:border-accent">
        </div>
    </div>

    <!-- Collections List -->
    <div class="flex-1 overflow-y-auto" x-show="activeActivity === 'collections'">
        <template x-for="item in filteredCollections" :key="item.id">
            @include('workspaces.partials.collection_item', ['depth' => 0])
        </template>
    </div>

    <!-- Environments List -->
    <div class="flex-1 overflow-y-auto" x-show="activeActivity === 'environments'">
        <div class="px-2 py-2">
            <template x-for="env in environments" :key="env.id">
                <div @click="selectEnvironmentForEdit(env)" class="flex items-center justify-between px-3 py-2 hover:bg-accent-purple/5 cursor-pointer rounded mb-1" :class="{'bg-accent-purple/10 text-text-main font-semibold border-l-2 border-accent': editingEnvironment?.id === env.id}">
                    <div class="flex items-center">
                        <span class="text-sm truncate" x-text="env.name"></span>
                        <span x-show="currentEnvironment?.id === env.id" class="ml-2 text-[10px] bg-green-900/20 text-green-500 border border-green-500/30 px-1 rounded font-bold">Active</span>
                        <span x-show="env.is_local" class="ml-2 text-[8px] bg-card text-text-dim border border-border-theme px-1 rounded font-bold">LOCAL</span>
                    </div>
                    <div class="flex items-center space-x-1 opacity-100 group-hover:opacity-100">
                        <template x-if="!env.is_local">
                            <div class="flex items-center">
                                <button @click.stop="exportEnvironment(env)" class="text-text-dim hover:text-text-main p-1" title="Export">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                </button>
                                <button @click.stop="cloneEnvironment(env)" class="text-text-dim hover:text-text-main p-1" title="Clone">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path></svg>
                                </button>
                            </div>
                        </template>
                        <button @click.stop="deleteEnvironment(env)" class="text-text-dim hover:text-red-400 p-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- History List -->
    <div class="flex-1 overflow-y-auto" x-show="activeActivity === 'history'">
        <div class="px-2 py-2">
            <template x-if="history.length === 0">
                <div class="px-4 py-8 text-center text-text-dim text-sm">
                    <svg class="w-12 h-12 mx-auto mb-2 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p>No history yet</p>
                    <p class="text-xs mt-1">Your request history will appear here</p>
                </div>
            </template>
            
            <template x-for="log in history" :key="log.id">
                <div @click="loadHistoryItem(log)" 
                     class="px-3 py-2 hover:bg-accent/5 cursor-pointer rounded mb-1 border-l-2 transition-colors"
                     :class="statusBorderColor(log.status_code)">
                    <div class="flex items-start justify-between mb-1">
                        <div class="flex items-center flex-1 min-w-0">
                            <span class="text-[10px] font-bold mr-2 shrink-0" :class="methodColor(log.method)" x-text="log.method"></span>
                            <span class="text-xs text-text-dim truncate" x-text="log.url"></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-[10px]">
                        <div class="flex items-center space-x-2">
                            <template x-if="log.status_code && log.status_code > 0">
                                <span :class="statusColor(log.status_code)" x-text="log.status_code"></span>
                            </template>
                            <template x-if="log.status_code && log.status_code > 0 && log.duration_ms && log.duration_ms > 0">
                                <span class="text-text-dim/50">•</span>
                            </template>
                            <template x-if="log.duration_ms && log.duration_ms > 0">
                                <span class="text-text-dim" x-text="log.duration_ms + 'ms'"></span>
                            </template>
                        </div>
                        <span class="text-text-dim/50" x-text="formatHistoryTime(log.created_at)"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Flows List -->
    <div class="flex-1 overflow-y-auto" x-show="activeActivity === 'flows'">
        <template x-if="filteredFlows.length === 0">
            <div class="px-4 py-8 text-center text-text-dim text-sm">
                <svg class="w-12 h-12 mx-auto mb-2 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                <p>No flows yet</p>
                <p class="text-xs mt-1">Create a flow to orchestrate APIs</p>
            </div>
        </template>
        <template x-for="flow in filteredFlows" :key="flow.id">
            <div @click="selectFlow(flow)" 
                 class="flex items-center justify-between px-3 py-2 hover:bg-accent/5 cursor-pointer rounded mb-1 border-l-2 transition-colors"
                 :class="currentFlow?.id === flow.id ? 'bg-accent-purple/10 text-text-main border-accent' : 'border-transparent'">
                <div class="flex items-center flex-1 min-w-0">
                    <svg class="w-4 h-4 mr-2 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <span class="text-xs truncate" x-text="flow.name"></span>
                </div>
                <div x-show="isWorkspaceOwner" class="flex items-center space-x-1 opacity-100">
                    <button @click.stop="deleteFlow(flow)" class="text-text-dim hover:text-red-400 p-1 transition-colors">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- Mock Servers List -->
    <div class="flex-1 overflow-y-auto" x-show="activeActivity === 'mock-servers'">
        <template x-if="filteredMockServers.length === 0">
            <div class="px-4 py-8 text-center text-text-dim text-sm">
                <svg class="w-12 h-12 mx-auto mb-2 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v1m-4 8l-4-4m0 0l-4 4m4-4v12"></path></svg>
                <p>No mock servers yet</p>
                <p class="text-xs mt-1">Create a mock server to get started</p>
            </div>
        </template>
        <template x-for="server in filteredMockServers" :key="server.id">
            <div class="border-b border-border-theme">
                <div class="flex items-center justify-between px-2 py-1 hover:bg-accent/5 group cursor-pointer relative transition-colors"
                     :class="{'bg-accent-purple/10 border-l-2 border-accent': currentMockServer && currentMockServer.id === server.id, 'border-l-2 border-transparent': !(currentMockServer && currentMockServer.id === server.id)}"
                     @click="selectMockServer(server)">
                    <div class="flex items-center flex-1 min-w-0">
                        <div class="w-10 flex items-center justify-center mr-1">
                            <svg class="w-4 h-4 text-text-dim/60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v1m-4 8l-4-4m0 0l-4 4m4-4v12"></path>
                            </svg>
                        </div>
                        
                        <!-- Server Name / Rename Input -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span x-show="!server.isRenaming" x-text="server.name" class="text-xs font-medium text-text-dim truncate block" :class="{'text-text-main': currentMockServer && currentMockServer.id === server.id}"></span>
                                <template x-if="$store.notifications.recentlyUpdatedIds.includes(server.id)">
                                    <span class="w-2 h-2 rounded-full bg-accent animate-pulse shrink-0 shadow-[0_0_8px_rgba(var(--accent-rgb),0.5)]" title="Recently updated"></span>
                                </template>
                            </div>
                            <input x-show="server.isRenaming" :id="'rename-mock-server-' + server.id" type="text" x-model="server.newName" @click.stop @keydown.enter="saveRenamedMockServer(server)" @keydown.escape="server.isRenaming = false" @blur="saveRenamedMockServer(server)" class="w-full bg-app text-xs text-text-main border border-accent rounded px-1 py-0 focus:outline-none">
                            <span x-show="server.is_public" class="text-[8px] bg-green-900/20 text-green-500 border border-green-500/30 px-1 rounded font-bold" title="Public">PUBLIC</span>
                        </div>
                    </div>
                    <div class="opacity-0 group-hover:opacity-100 transition-opacity">
                        <button @click.stop="openMenuId = openMenuId === 'mock-' + server.id ? null : 'mock-' + server.id" class="p-1 text-text-dim hover:text-text-main rounded transition-colors">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" /></svg>
                        </button>
                    </div>

                    <!-- Dropdown Menu -->
                    <div x-show="openMenuId === 'mock-' + server.id" 
                         @click.away="openMenuId = null"
                         x-cloak
                         x-transition
                         class="absolute right-0 top-8 w-48 bg-card border border-border-theme rounded shadow-xl z-50 text-xs py-1">
                        
                        <button x-show="canEditMockServer(server)" @click.stop="openMenuId = null; openMockEndpointModal(server)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                            Add endpoint
                        </button>
                        <button x-show="server.user_id === currentUserId || isWorkspaceOwner" @click.stop="openMenuId = null; startRenamingMockServer(server)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                            Rename
                        </button>
                        <div class="border-t border-border-theme my-1" x-show="server.user_id === currentUserId || isWorkspaceOwner"></div>
                        <button x-show="server.user_id === currentUserId || isWorkspaceOwner" @click.stop="openMenuId = null; openMockServerShareModal(server)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                            Share
                        </button>
                        <button x-show="server.user_id === currentUserId || isWorkspaceOwner" @click.stop="openMenuId = null; deleteMockServer(server)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-red-500 hover:text-red-400">
                            Delete
                        </button>
                    </div>
                </div>
                
                <!-- Endpoints (if expanded) -->
                <div x-show="server.expanded && server.endpoints" class="pl-4">
                    <template x-for="endpoint in server.endpoints" :key="endpoint.id">
                        <div class="flex items-center justify-between px-2 py-1 hover:bg-accent/5 cursor-pointer group transition-colors"
                             :class="{'bg-accent/10': currentMockEndpoint && currentMockEndpoint.id === endpoint.id}"
                             @click.stop="selectMockEndpoint(server, endpoint)">
                            <div class="flex items-center flex-1 min-w-0">
                                <div class="w-10 flex items-center justify-center mr-1">
                                    <span class="text-[10px] font-bold" :class="methodColor(endpoint.method)" x-text="endpoint.method"></span>
                                </div>
                                <span x-text="endpoint.path" class="text-xs text-text-dim truncate" :class="{'text-text-main font-medium': currentMockEndpoint && currentMockEndpoint.id === endpoint.id}"></span>
                            </div>
                            <button x-show="server.user_id === currentUserId || isWorkspaceOwner || endpoint.user_id === currentUserId" @click.stop="deleteMockEndpoint(server, endpoint)" class="text-text-dim hover:text-red-500 opacity-0 group-hover:opacity-100 transition-opacity ml-2 font-bold" title="Delete">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <!-- Monitors List -->
    <div class="flex-1 overflow-y-auto" x-show="activeActivity === 'monitors'">
        <div class="px-2 py-2">
            <template x-if="monitors.length === 0">
                <div class="px-4 py-8 text-center text-text-dim text-sm">
                    <svg class="w-12 h-12 mx-auto mb-2 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    <p>No Monitors</p>
                    <p class="text-xs mt-1">Create one from the dashboard</p>
                </div>
            </template>
            
            <template x-for="mon in monitors" :key="mon.id">
                <div @click="selectedMonitor = mon; fetchMonitorChecks(mon.id, chartHours)" 
                     class="px-3 py-2 hover:bg-accent/5 cursor-pointer rounded mb-1 border-l-2 transition-colors relative"
                     :class="selectedMonitor?.id === mon.id ? 'bg-accent-purple/10 border-accent' : (mon.latestCheck ? (mon.latestCheck.is_success ? 'border-green-400' : 'border-red-400') : 'border-gray-500')">
                    
                    <div class="flex items-start justify-between mb-1">
                        <div class="flex items-center flex-1 min-w-0 pr-6">
                            <span class="text-[10px] font-bold mr-2 shrink-0 py-0.5 px-1 rounded bg-accent/10" :class="methodColor(mon.method)" x-text="mon.method"></span>
                            <span class="text-sm font-medium text-text-main truncate block w-full" x-text="mon.name"></span>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between text-[10px] text-text-dim mt-2">
                        <div class="flex items-center space-x-2">
                            <span :class="MonitoringHelper.statusColor(mon.uptime_24h)" x-text="mon.uptime_24h + '% up'"></span>
                            <span>•</span>
                            <span x-text="MonitoringHelper.formatLatency(mon.avg_latency_24h)"></span>
                        </div>
                        <span x-text="mon.latestCheck ? new Date(mon.latestCheck.checked_at).toLocaleTimeString() : 'Never'"></span>
                    </div>

                    <!-- Mini chart bar inside sidebar item -->
                    <div class="h-1 mt-2 bg-app border border-border-theme/50 rounded overflow-hidden" x-data="{ drawn: false }" x-init="$watch('mon', () => { drawn = false })" x-intersect="if(!drawn && mon._checks) { drawn = true; $nextTick(() => MonitoringHelper.drawUptimeBar($refs['sidebar_bar_' + mon.id], mon._checks)); }">
                        <canvas :x-ref="'sidebar_bar_' + mon.id" class="w-full h-full"></canvas>
                    </div>

                    <!-- Active/Paused Dot -->
                    <div class="absolute right-3 top-2.5 w-2 h-2 rounded-full" :class="mon.is_active ? 'bg-green-500' : 'bg-yellow-500'"></div>
                </div>
            </template>
        </div>
    </div>
    </div><!-- end full-content wrapper -->
</div>
