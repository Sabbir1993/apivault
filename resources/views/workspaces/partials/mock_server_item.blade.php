<div class="border-b border-border-theme">
    <div class="flex items-center justify-between px-2 py-1 hover:bg-accent/5 group cursor-pointer relative"
         :class="{'bg-accent/10': currentMockServer && currentMockServer.id === server.id}"
         @click="selectMockServer(server)">
        <div class="flex items-center flex-1 min-w-0">
            <div class="w-10 flex items-center justify-center mr-1">
                <svg class="w-4 h-4 text-text-dim/60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v1m-4 8l-4-4m0 0l-4 4m4-4v12"></path>
                </svg>
            </div>
            
            <!-- Server Name / Rename Input -->
            <div class="flex-1 min-w-0">
                <div class="flex items-center space-x-2">
                    <span x-show="!server.isRenaming" x-text="server.name" class="text-xs font-medium text-text-dim truncate block" :class="{'text-text-main': currentMockServer && currentMockServer.id === server.id}"></span>
                    <input x-show="server.isRenaming" :id="'rename-mock-server-' + server.id" type="text" x-model="server.newName" @click.stop @keydown.enter="saveRenamedMockServer(server)" @keydown.escape="server.isRenaming = false" @blur="saveRenamedMockServer(server)" class="w-full bg-app text-xs text-text-main border border-accent rounded px-1 py-0 focus:outline-none">
                    <span x-show="server.is_public" class="text-[8px] bg-green-900/20 text-green-500 border border-green-500/30 px-1 rounded" title="Public">PUBLIC</span>
                </div>
            </div>
        </div>
        <div class="opacity-0 group-hover:opacity-100 transition-opacity">
            <button @click.stop="openMenuId = openMenuId === 'mock-' + server.id ? null : 'mock-' + server.id" class="p-1 text-text-dim hover:text-text-main rounded">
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
            <button x-show="server.user_id === currentUserId || isWorkspaceOwner" @click.stop="openMenuId = null; deleteMockServer(server)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-red-500 hover:text-red-400 transition-colors">
                Delete
            </button>
        </div>
    </div>
    
    <!-- Endpoints (if expanded) -->
    <div x-show="server.expanded && server.endpoints" class="pl-4">
        <template x-for="endpoint in server.endpoints" :key="endpoint.id">
            <div class="flex items-center justify-between px-2 py-1 hover:bg-accent/5 cursor-pointer group"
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
