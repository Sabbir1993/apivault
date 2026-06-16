<div class="border-b border-border-theme">
    <div class="flex items-center justify-between px-2 py-1 hover:bg-accent/5 group cursor-pointer relative transition-colors"
         :draggable="item.parent_id ? 'true' : 'false'"
         @dragstart="handleCollectionDragStart($event, item)"
         @dragover.prevent.stop="item.dragOver = true" 
         @dragleave.prevent.stop="item.dragOver = false" 
         @drop.prevent.stop="handleItemDrop($event, item); item.dragOver = false"
         :class="{'bg-accent/10': item.dragOver, 'bg-accent/5 border-l-2 border-accent/50': activeFolderId == item.id && (!currentRequest || currentRequest.collection_id != item.id)}">
        <div class="flex items-center flex-1 min-w-0" @click="toggleCollection(item); activeFolderId = item.id;">
            <div class="w-10 flex items-center justify-center mr-1">
                <svg class="w-3 h-3 text-text-dim transform transition-transform" :class="{'rotate-90': item.expanded}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
            
            <!-- Collection Name / Rename Input -->
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span x-show="!item.isRenaming" x-text="item.name" class="text-xs font-medium text-text-main truncate block"></span>
                    <template x-if="$store.notifications.recentlyUpdatedIds.includes(item.id)">
                        <span class="w-2 h-2 rounded-full bg-accent animate-pulse shrink-0 shadow-[0_0_8px_rgba(var(--accent-rgb),0.5)]" title="Recently updated"></span>
                    </template>
                </div>
                <input x-show="item.isRenaming" :id="'rename-collection-' + item.id" type="text" x-model="item.newName" @click.stop @keydown.enter="saveRenamedCollection(item)" @keydown.escape="item.isRenaming = false" @blur="saveRenamedCollection(item)" class="w-full bg-app text-xs text-text-main border border-accent rounded px-1 py-0 focus:outline-none">
            </div>
        </div>
        
        <!-- Menu Icon -->
        <div class="opacity-0 group-hover:opacity-100 transition-opacity">
            <button @click.stop="openMenuId = openMenuId === 'col-' + item.id ? null : 'col-' + item.id" class="p-1 text-text-dim hover:text-text-main rounded transition-colors">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" /></svg>
            </button>
        </div>

        <!-- Dropdown Menu -->
        <div x-show="openMenuId === 'col-' + item.id" 
             @click.away="openMenuId = null"
             x-cloak
             x-transition
             class="absolute right-0 top-8 w-48 bg-card border border-border-theme rounded shadow-xl z-50 text-xs py-1">
            
            <button x-show="item.can_edit" @click.stop="openMenuId = null; openRequestModal(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Add request
            </button>
            <button x-show="item.can_edit" @click.stop="openMenuId = null; openSubCollectionModal(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Add folder
            </button>
            <button x-show="item.can_edit" @click.stop="openMenuId = null; startRenamingCollection(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Rename
            </button>
            <div class="border-t border-border-theme my-1"></div>
             <a :href="window.APP_URL + '/workspaces/' + item.workspace_id + '/collections/' + item.id + '/runner'" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Run
            </a>
            <div class="border-t border-border-theme my-1"></div>
            <button x-show="item.is_owner || isWorkspaceOwner" @click.stop="openMenuId = null; openDocumentationList(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Documentation
            </button>
            <button x-show="item.is_owner || isWorkspaceOwner" @click.stop="openMenuId = null; openShareModal(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Share
            </button>
            <button @click.stop="openMenuId = null; exportCollection(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                Export
            </button>
            <div x-show="item.is_owner || isWorkspaceOwner" class="border-t border-border-theme my-1"></div>
             <button x-show="item.is_owner || isWorkspaceOwner" @click.stop="openMenuId = null; deleteCollection(item)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-red-400 hover:text-red-300">
                Delete
            </button>
        </div>
    </div>
    
    <div x-show="item.expanded" class="pl-4">
        <!-- Recursive Children (Folders) -->
        <template x-for="item in item.all_children" :key="item.id">
            @if($depth < 5)
                @include('workspaces.partials.collection_item', ['depth' => $depth + 1])
            @endif
        </template>

        <!-- Requests -->
        <template x-for="req in item.requests" :key="req.id">
            <div class="flex items-center justify-between px-2 py-1 hover:bg-accent/5 cursor-pointer group relative" 
                 :class="{'bg-accent-purple/10 border-l-2 border-accent': currentRequest && currentRequest.id === req.id}" 
                 @click="selectRequest(req)"
                 draggable="true"
                 @dragstart="handleRequestDragStart($event, req)">
                <div class="flex items-center flex-1 min-w-0">
                    <div class="w-10 flex items-center justify-center mr-1">
                        <span class="text-[10px] font-bold" :class="methodColor(req.method)" x-text="req.method"></span>
                    </div>
                    
                    <!-- Request Name / Rename Input -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span x-show="!req.isRenaming" x-text="req.name" class="text-xs text-text-dim truncate block" :class="{'text-text-main font-semibold': currentRequest && currentRequest.id === req.id}"></span>
                            <template x-if="$store.notifications.recentlyUpdatedIds.includes(req.id)">
                                <span class="w-1.5 h-1.5 rounded-full bg-accent animate-pulse shrink-0" title="Recently updated"></span>
                            </template>
                        </div>
                        <input x-show="req.isRenaming" :id="'rename-request-' + req.id" type="text" x-model="req.newName" @click.stop @keydown.enter="saveRenamedRequest(req)" @keydown.escape="req.isRenaming = false" @blur="saveRenamedRequest(req)" class="w-full bg-app text-xs text-text-main border border-accent rounded px-1 py-0 focus:outline-none">
                    </div>
                </div>

                 <!-- Menu Icon -->
                <div class="opacity-0 group-hover:opacity-100 transition-opacity">
                    <button @click.stop="openMenuId = openMenuId === 'req-' + req.id ? null : 'req-' + req.id" class="p-1 text-text-dim hover:text-text-main rounded transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" /></svg>
                    </button>
                </div>

                <!-- Dropdown Menu -->
                <div x-show="openMenuId === 'req-' + req.id" 
                     @click.away="openMenuId = null"
                     x-cloak
                     x-transition
                     class="absolute right-0 top-8 w-40 bg-card border border-border-theme rounded shadow-xl z-50 text-xs py-1">
                    
                    <a :href="window.APP_URL + '/workspaces/' + item.workspace_id + '/collections/' + item.id + '/requests/' + req.id + '/runner'" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                        Run
                    </a>
                    <button x-show="item.can_edit" @click.stop="openMenuId = null; duplicateRequest(req)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                        Duplicate
                    </button>
                    <button x-show="item.can_edit" @click.stop="openMenuId = null; startRenamingRequest(req)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-text-dim hover:text-text-main">
                        Rename
                    </button>
                     <div x-show="req.user_id === currentUserId || isWorkspaceOwner" class="border-t border-border-theme my-1"></div>
                    <button x-show="req.user_id === currentUserId || isWorkspaceOwner" @click.stop="openMenuId = null; deleteRequest(req)" class="block w-full text-left px-4 py-2 hover:bg-accent/5 text-red-400 hover:text-red-300">
                        Delete
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
