    <!-- Collection Modal -->
    <div x-show="showCollectionModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showCollectionModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg font-medium text-text-main mb-4" x-text="targetCollectionId ? 'Create Folder' : 'Create Collection'"></h3>
                    <input type="text" x-model="newCollectionName" @keydown.enter="submitCollection" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Collection Name">
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="submitCollection" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm">Create</button>
                    <button @click="showCollectionModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Modal -->
    <div x-show="showRequestModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showRequestModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg font-medium text-text-main mb-4">Create Request</h3>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-text-dim mb-1">Name</label>
                        <input type="text" x-model="newRequestName" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Request Name">
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-text-dim mb-1">Method</label>
                        <select x-model="newRequestMethod" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0">
                            <option>GET</option>
                            <option>POST</option>
                            <option>PUT</option>
                            <option>DELETE</option>
                            <option>PATCH</option>
                        </select>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="submitRequest" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm">Create</button>
                    <button @click="showRequestModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Share Collection Modal -->
    <div x-show="showShareModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showShareModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4 bg-card">
                    <h3 class="text-lg font-medium text-text-main mb-4">Share Collection: <span x-text="sharingCollection?.name"></span></h3>
                    
                    <!-- Add User Form -->
                    <div class="flex space-x-2 mb-6">
                        <div class="flex-1 relative">
                            <input type="text" 
                                   x-model="userSearchQuery" 
                                   @focus="openDropdown()" 
                                   @click.stop="openDropdown()"
                                   @input="shareEmail = ''"
                                   class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" 
                                   placeholder="Search user by name or email...">
                            <button x-show="userSearchQuery" @click.stop="clearSelection()" type="button" class="absolute right-2 top-1/2 -translate-y-1/2 text-text-dim hover:text-text-main">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                            <div x-show="userSearchOpen" 
                                 x-transition
                                 @click.outside="userSearchOpen = false" 
                                 class="absolute z-50 w-full mt-1 bg-card border border-border-theme rounded shadow-lg max-h-48 overflow-y-auto">
                                <template x-if="filteredUsers.length === 0">
                                    <div class="px-3 py-2 text-text-dim text-sm">No users found</div>
                                </template>
                                <template x-for="user in filteredUsers" :key="user.id">
                                    <div @click.stop="selectUser(user)" 
                                         class="px-3 py-2 hover:bg-accent/10 cursor-pointer text-sm text-text-main flex flex-col">
                                        <span x-text="user.name" class="font-medium"></span>
                                        <span x-text="user.email" class="text-xs text-text-dim"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="w-32">
                            <select x-model="sharePermission" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0">
                                <option value="view">Viewer</option>
                                <option value="edit">Editor</option>
                            </select>
                        </div>
                        <button @click="addCollectionPermission" class="bg-accent text-white px-4 py-2 rounded hover:bg-accent-hover">Add</button>
                    </div>

                    <!-- Permissions List -->
                    <div class="mt-4">
                        <h4 class="text-sm font-medium text-text-dim mb-2">Users with access</h4>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-2">
                            <template x-for="perm in collectionPermissions" :key="perm.id">
                                <div class="flex items-center justify-between bg-app p-2 rounded border border-border-theme">
                                    <div class="flex flex-col">
                                        <span class="text-sm text-text-main" x-text="perm.user.name"></span>
                                        <span class="text-xs text-text-dim" x-text="perm.user.email"></span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs px-2 py-1 rounded bg-card text-text-dim border border-border-theme" x-text="perm.permission"></span>
                                        <button @click="removeCollectionPermission(perm)" class="text-text-dim hover:text-red-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="showShareModal = false" class="w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:w-auto sm:text-sm">Close</button>
                </div>
            </div>
        </div>
    </div>



    <!-- Mock Server Modal -->
    <div x-show="showMockServerModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showMockServerModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-[#252526] rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full relative z-10">
                <div class="bg-[#252526] px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-white mb-4" x-text="editingMockServer ? 'Edit Mock Server' : 'Create Mock Server'"></h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Name</label>
                            <input type="text" x-model="newMockServerName" class="w-full bg-[#1e1e1e] border border-[#444] text-white rounded px-3 py-2 focus:border-indigo-500 focus:ring-0" placeholder="My Mock Server">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Description</label>
                            <textarea x-model="newMockServerDescription" rows="3" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Optional description"></textarea>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" x-model="newMockServerIsPublic" id="mock-server-public" class="w-4 h-4 text-accent bg-app border-border-theme rounded focus:ring-accent">
                            <label for="mock-server-public" class="ml-2 text-sm text-text-dim">Make server public (accessible without authentication)</label>
                        </div>
                    </div>
                </div>
                <div class="bg-app px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-border-theme">
                    <button @click="submitMockServer()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm transition-colors">Save</button>
                    <button @click="showMockServerModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mock Endpoint Modal -->
    <div x-show="showMockEndpointModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showMockEndpointModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="bg-card px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme">
                    <h3 class="text-lg leading-6 font-medium text-text-main mb-4" x-text="editingMockEndpoint ? 'Edit Endpoint' : 'Create Endpoint'"></h3>
                    <div class="space-y-4">
                        <div class="flex space-x-2">
                            <div class="w-32">
                                <label class="block text-sm font-medium text-text-dim mb-1">Method</label>
                                <select x-model="newMockEndpointMethod" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0">
                                    <option>GET</option>
                                    <option>POST</option>
                                    <option>PUT</option>
                                    <option>PATCH</option>
                                    <option>DELETE</option>
                                    <option>HEAD</option>
                                    <option>OPTIONS</option>
                                </select>
                            </div>
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-text-dim mb-1">Path</label>
                                <input type="text" x-model="newMockEndpointPath" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="/users or /users/{id}">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Name</label>
                            <input type="text" x-model="newMockEndpointName" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Get Users">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Description</label>
                            <textarea x-model="newMockEndpointDescription" rows="2" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Optional description"></textarea>
                        </div>
                    </div>
                </div>
                <div class="bg-app px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-border-theme">
                    <button @click="submitMockEndpoint()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm transition-colors">Save</button>
                    <button @click="showMockEndpointModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mock Response Modal -->
    <div x-show="showMockResponseModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showMockResponseModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full max-h-[90vh] overflow-y-auto border border-border-theme relative z-10">
                <div class="bg-card px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme">
                    <h3 class="text-lg leading-6 font-medium text-text-main mb-4" x-text="editingMockResponse ? 'Edit Response' : 'Create Response'"></h3>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-text-dim mb-1">Name</label>
                                <input type="text" x-model="newMockResponseName" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Success Response">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text-dim mb-1">Status Code</label>
                                <input type="number" x-model="newMockResponseStatusCode" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" min="100" max="599">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-text-dim mb-1">Delay (ms)</label>
                                <input type="number" x-model="newMockResponseDelay" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" min="0" max="60000">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text-dim mb-1">Order</label>
                                <input type="number" x-model="newMockResponseOrder" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" min="0">
                            </div>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" x-model="newMockResponseIsDefault" id="mock-response-default" class="w-4 h-4 text-accent bg-app border-border-theme rounded focus:ring-accent">
                            <label for="mock-response-default" class="ml-2 text-sm text-text-dim">Set as default response</label>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-sm font-medium text-text-dim">Headers</label>
                                <button @click="addMockResponseHeader()" type="button" class="text-xs text-accent hover:text-accent-hover">Add Header</button>
                            </div>
                            <div class="border border-border-theme rounded overflow-hidden">
                                <table class="min-w-full divide-y divide-border-theme">
                                    <thead class="bg-card">
                                        <tr>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider border-r border-border-theme">Key</th>
                                            <th class="px-2 py-1 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Value</th>
                                            <th class="w-8 px-2 py-1"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-app divide-y divide-border-theme">
                                        <template x-for="(header, index) in newMockResponseHeadersList" :key="index">
                                            <tr class="group hover:bg-accent/5 transition-colors">
                                                <td class="px-2 py-1 border-r border-border-theme">
                                                    <input type="text" x-model="header.key" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50 font-mono" placeholder="Header Key">
                                                </td>
                                                <td class="px-2 py-1">
                                                    <input type="text" x-model="header.value" class="w-full bg-transparent border-none text-text-main text-xs px-2 py-1 focus:ring-0 placeholder-text-dim/50 font-mono" placeholder="Header Value">
                                                </td>
                                                <td class="px-2 py-1 text-center">
                                                    <button @click="removeMockResponseHeader(index)" type="button" class="text-text-dim hover:text-red-400 opacity-0 group-hover:opacity-100 transition-opacity" title="Delete">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-if="newMockResponseHeadersList.length === 0">
                                            <tr>
                                                <td colspan="3" class="px-4 py-3 text-center text-xs text-text-dim italic">
                                                    No headers. Click "Add Header" to add one.
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-medium text-text-dim">Body</label>
                                <button @click="mockResponseBodyPreview = !mockResponseBodyPreview" type="button" class="text-xs text-accent hover:text-accent-hover" x-text="mockResponseBodyPreview ? 'Edit' : 'View JSON'"></button>
                            </div>
                            <div class="relative">
                                <textarea x-show="!mockResponseBodyPreview" 
                                          x-model="newMockResponseBody" 
                                          @input="formatMockResponseBody($event.target)" 
                                          rows="8" 
                                          class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0 font-mono text-xs" 
                                          placeholder='{"message": "Success"}'></textarea>
                                <div x-show="mockResponseBodyPreview" 
                                     class="w-full bg-app border border-border-theme rounded px-3 py-2 min-h-[200px] max-h-[400px] overflow-auto text-xs font-mono"
                                     x-html="renderJsonTree(newMockResponseBody)"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-sm font-medium text-text-dim">Conditions</label>
                                <button @click="addMockResponseCondition()" class="text-xs text-accent hover:text-accent-hover">Add Condition</button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(condition, index) in newMockResponseConditions" :key="index">
                                    <div class="flex items-center space-x-2 bg-app p-2 rounded border border-border-theme">
                                        <select x-model="condition.target" class="w-24 bg-card border border-border-theme text-text-main rounded px-2 py-1 text-xs focus:border-accent">
                                            <option value="query">Query</option>
                                            <option value="path">Path</option>
                                            <option value="header">Header</option>
                                            <option value="body">Body</option>
                                            <option value="cookie">Cookie</option>
                                        </select>
                                        <input type="text" x-model="condition.key" placeholder="key" class="flex-1 bg-card border border-border-theme text-text-main rounded px-2 py-1 text-xs focus:border-accent">
                                        <select x-model="condition.operator" class="w-24 bg-card border border-border-theme text-text-main rounded px-2 py-1 text-xs focus:border-accent">
                                            <option value="=">=</option>
                                            <option value="!=">!=</option>
                                            <option value=">">&gt;</option>
                                            <option value=">=">&gt;=</option>
                                            <option value="<">&lt;</option>
                                            <option value="<=">&lt;=</option>
                                            <option value="contains">contains</option>
                                            <option value="!contains">!contains</option>
                                            <option value="empty">empty</option>
                                            <option value="!empty">!empty</option>
                                            <option value="regex">regex</option>
                                        </select>
                                        <input type="text" x-model="condition.value" placeholder="value" class="flex-1 bg-card border border-border-theme text-text-main rounded px-2 py-1 text-xs focus:border-accent">
                                        <button @click="removeMockResponseCondition(index)" class="text-red-400 hover:text-red-300">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                </template>
                                <p x-show="newMockResponseConditions.length === 0" class="text-xs text-text-dim italic">No conditions. This response will be used as fallback if no conditions match.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-app px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-border-theme">
                    <button @click="submitMockResponse()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm transition-colors">Save</button>
                    <button @click="showMockResponseModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Share Mock Server Modal -->
    <div x-show="showMockServerShareModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showMockServerShareModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme bg-card">
                    <h3 class="text-lg font-medium text-text-main mb-4">Share Mock Server: <span x-text="sharingMockServer?.name"></span></h3>
                    
                    <!-- Add User Form -->
                    <div class="flex space-x-2 mb-6">
                        <div class="flex-1 relative">
                            <input type="text" 
                                   x-model="userSearchQuery" 
                                   @focus="openDropdown()" 
                                   @click.stop="openDropdown()"
                                   @input="shareEmail = ''"
                                   class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" 
                                   placeholder="Search user by name or email...">
                            <button x-show="userSearchQuery" @click.stop="clearSelection()" type="button" class="absolute right-2 top-1/2 -translate-y-1/2 text-text-dim hover:text-text-main transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                            <div x-show="userSearchOpen" 
                                 x-transition
                                 @click.outside="userSearchOpen = false" 
                                 class="absolute z-50 w-full mt-1 bg-card border border-border-theme rounded shadow-lg max-h-48 overflow-y-auto">
                                <template x-if="filteredUsers.length === 0">
                                    <div class="px-3 py-2 text-text-dim text-sm">No users found</div>
                                </template>
                                <template x-for="user in filteredUsers" :key="user.id">
                                    <div @click.stop="selectUser(user)" 
                                         class="px-3 py-2 hover:bg-accent/10 cursor-pointer text-sm text-text-main flex flex-col transition-colors">
                                        <span x-text="user.name" class="font-medium"></span>
                                        <span x-text="user.email" class="text-xs text-text-dim"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="w-32">
                            <select x-model="sharePermission" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0">
                                <option value="view">Viewer</option>
                                <option value="edit">Editor</option>
                            </select>
                        </div>
                        <button @click="shareMockServer()" class="bg-accent text-white px-4 py-2 rounded hover:bg-accent-hover transition-colors font-medium">Add</button>
                    </div>

                    <!-- Permissions List -->
                    <div class="mt-4">
                        <h4 class="text-sm font-medium text-text-dim mb-2 uppercase tracking-tight">Users with access</h4>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-2">
                            <template x-for="perm in mockServerPermissions" :key="perm.id">
                                <div class="flex items-center justify-between bg-card p-2 rounded border border-border-theme group hover:bg-accent/5 transition-colors">
                                    <div class="flex flex-col">
                                        <span class="text-sm text-text-main font-medium" x-text="perm.user?.name || perm.user?.email"></span>
                                        <span class="text-xs text-text-dim" x-text="perm.user?.email"></span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-accent/10 text-accent font-bold uppercase" x-text="perm.permission"></span>
                                        <button @click="revokeMockServerPermission(perm)" class="text-text-dim hover:text-red-400 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="showMockServerShareModal = false" class="w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:w-auto sm:text-sm transition-colors">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Modal -->
    <div x-show="showImportModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showImportModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme bg-card">
                    <h3 class="text-lg font-medium text-text-main mb-4">Import Postman Collection</h3>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-text-dim mb-2">Select Postman Collection JSON (v2.1.0)</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-border-theme border-dashed rounded-md hover:border-accent transition-colors cursor-pointer relative bg-app">
                            <input type="file" @change="importFile = $event.target.files[0]" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-text-dim" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-text-dim">
                                    <span class="relative rounded-md font-medium text-accent hover:text-accent-hover focus-within:outline-none">
                                        <span x-text="importFile ? importFile.name : 'Upload a file'"></span>
                                    </span>
                                </div>
                                <p class="text-xs text-text-dim/50 italic">JSON or TXT up to 10MB</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="importCollection" :disabled="!importFile || importing" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <span x-show="!importing">Import</span>
                        <span x-show="importing">Importing...</span>
                    </button>
                    <button @click="showImportModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Environment Modal -->
    <div x-show="showImportEnvironmentModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showImportEnvironmentModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme bg-card">
                    <h3 class="text-lg font-medium text-text-main mb-4">Import Environment</h3>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-text-dim mb-2">Select Postman Environment JSON</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-border-theme border-dashed rounded-md hover:border-accent transition-colors cursor-pointer relative bg-app">
                            <input type="file" @change="importEnvironmentFile = $event.target.files[0]" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-text-dim" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-text-dim">
                                    <span class="relative rounded-md font-medium text-accent hover:text-accent-hover focus-within:outline-none">
                                        <span x-text="importEnvironmentFile ? importEnvironmentFile.name : 'Upload a file'"></span>
                                    </span>
                                </div>
                                <p class="text-xs text-text-dim/50 italic">JSON or TXT up to 10MB</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="importEnvironment" :disabled="!importEnvironmentFile || importingEnvironment" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <span x-show="!importingEnvironment">Import</span>
                        <span x-show="importingEnvironment">Importing...</span>
                    </button>
                    <button @click="showImportEnvironmentModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Create Flow Modal -->
    <div x-show="showCreateFlowModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showCreateFlowModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme bg-card">
                    <h3 class="text-lg font-medium text-text-main mb-4">Create Flow</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Flow Name</label>
                            <input type="text" x-model="newFlowName" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="My Workflow">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Collection Scope</label>
                            <select x-model="newFlowCollectionId" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" required>
                                <option value="">Select Collection</option>
                                <template x-for="col in collections" :key="col.id">
                                    <option :value="col.id" x-text="col.name"></option>
                                </template>
                            </select>
                            <p class="text-[10px] text-text-dim mt-1 italic">API nodes will be filtered to this collection.</p>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="submitCreateFlow" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm transition-colors">Create Flow</button>
                    <button @click="showCreateFlowModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Environment Modal -->
    <div x-show="showEnvironmentModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showEnvironmentModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg font-medium text-text-main mb-4" x-text="editingEnvironment ? 'Edit Environment' : 'Create Environment'"></h3>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-text-dim mb-1">Name</label>
                        <input type="text" x-model="newEnvironmentName" @keydown.enter="submitEnvironment" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Environment Name">
                    </div>
                    <!-- Only show Local option when creating new environment -->
                    <div class="mb-4" x-show="!editingEnvironment">
                         <div class="flex items-center">
                            <input type="checkbox" x-model="newEnvironmentIsLocal" id="env-is-local" class="w-4 h-4 text-accent bg-app border-border-theme rounded focus:ring-0">
                            <label for="env-is-local" class="ml-2 text-sm text-text-dim">Local Environment (Not synced to server)</label>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse bg-app">
                    <button @click="submitEnvironment" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-accent text-base font-medium text-white hover:bg-accent-hover sm:ml-3 sm:w-auto sm:text-sm">Save</button>
                    <button @click="showEnvironmentModal = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-border-theme shadow-sm px-4 py-2 bg-card text-base font-medium text-text-dim hover:bg-accent/5 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Flow Execution Report Modal -->
    <div x-show="showFlowReportModal" class="fixed inset-0 z-[60] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showFlowReportModal = false">
                <div class="absolute inset-0 bg-black opacity-80 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-border-theme relative z-10">
                <div class="bg-card px-6 py-4 border-b border-border-theme flex justify-between items-center">
                    <h3 class="text-xl font-bold text-text-main flex items-center">
                        <svg class="w-6 h-6 mr-2 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Flow Execution Report
                    </h3>
                    <button @click="showFlowReportModal = false" class="text-text-dim hover:text-text-main transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="p-6 bg-app font-sans">
                    <!-- Summary Cards -->
                    <div class="grid grid-cols-3 gap-4 mb-8">
                        <div class="bg-card p-4 rounded-lg border border-border-theme">
                            <div class="text-[10px] text-text-dim uppercase font-bold tracking-widest mb-1">Status</div>
                            <div class="text-2xl font-bold" :class="flowReportSummary.status === 'success' ? 'text-green-500' : 'text-red-500'" x-text="flowReportSummary.status.toUpperCase()"></div>
                        </div>
                        <div class="bg-card p-4 rounded-lg border border-border-theme">
                            <div class="text-[10px] text-text-dim uppercase font-bold tracking-widest mb-1">Duration</div>
                            <div class="text-2xl font-bold text-accent" x-text="flowReportSummary.duration + 'ms'"></div>
                        </div>
                        <div class="bg-card p-4 rounded-lg border border-border-theme">
                            <div class="text-[10px] text-text-dim uppercase font-bold tracking-widest mb-1">Total Nodes</div>
                            <div class="text-2xl font-bold text-text-main" x-text="flowReportSummary.totalNodes"></div>
                        </div>
                    </div>

                    <!-- Detailed Logs Table -->
                    <div class="bg-card rounded-lg border border-border-theme overflow-hidden">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-card text-text-dim font-bold text-[10px] uppercase border-b border-border-theme">
                                <tr>
                                    <th class="px-4 py-3">Node</th>
                                    <th class="px-4 py-3">Request Name</th>
                                    <th class="px-4 py-3">Type</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Duration</th>
                                    <th class="px-4 py-3">Details/Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-theme">
                                <template x-for="(log, index) in flowExecutionLogs" :key="log.logId || index">
                                    <tr class="hover:bg-accent/5 transition-colors">
                                        <td class="px-4 py-3 font-mono text-xs text-text-dim" x-text="'#' + log.nodeId"></td>
                                        <td class="px-4 py-3 text-xs text-accent font-medium" x-text="log.requestName || log.nodeName"></td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase" 
                                                  :class="log.type === 'api' ? 'bg-blue-500/20 text-blue-400' : 'bg-yellow-500/20 text-yellow-400'"
                                                  x-text="log.type"></span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="flex items-center" :class="log.status === 'success' ? 'text-green-500' : 'text-red-500'">
                                                <svg x-show="log.status === 'success'" class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                                <svg x-show="log.status !== 'success'" class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                                                <span x-text="log.status === 'success' ? 'Passed' : 'Failed'"></span>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-text-dim font-mono text-xs" x-text="log.duration + 'ms'"></td>
                                        <td class="px-4 py-3">
                                            <div class="text-xs text-text-dim italic max-w-xs truncate" :class="log.error ? 'text-red-400 not-italic' : ''" :title="log.error || log.branch" x-text="log.error || (log.branch ? 'Branch: ' + log.branch : '-')"></div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="px-6 py-4 bg-app border-t border-border-theme flex justify-between items-center">
                    <div class="text-xs text-text-dim italic">
                        Tip: You can download this report as CSV from the Flow menu.
                    </div>
                    <button @click="showFlowReportModal = false" class="px-6 py-2 bg-card hover:bg-accent/5 text-text-main border border-border-theme rounded-lg font-bold transition shadow-sm">
                        Close Report
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Documentation List Modal -->
    <div x-show="showDocumentationListModal" class="fixed inset-0 z-[65] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showDocumentationListModal = false">
                <div class="absolute inset-0 bg-black opacity-75 pointer-events-auto"></div>
            </div>
            <!-- Ghost element for centering in block mode -->
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full border border-border-theme relative z-10">
                <div class="bg-card px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-border-theme flex justify-between items-center">
                    <h3 class="text-lg font-medium text-text-main">
                        Documentation: <span x-text="documentationCollection?.name"></span>
                    </h3>
                    <button @click="showDocumentationListModal = false" class="text-text-dim hover:text-text-main">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="bg-app px-4 py-4 sm:p-6 min-h-[300px]">
                    <div class="flex justify-between items-center mb-4">
                        <div class="text-xs text-text-dim">Manage your public documentation links.</div>
                        <button @click="openDocumentationModal(documentationCollection); showDocumentationListModal = false" class="bg-accent text-white px-3 py-1.5 rounded text-sm hover:bg-accent-hover font-medium">Create New</button>
                    </div>

                    <div x-show="documentationListLoading" class="text-center py-8 text-text-dim">
                        <svg class="animate-spin h-8 w-8 mx-auto mb-2 text-accent" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        Loading...
                    </div>

                    <div x-show="!documentationListLoading && documentationList.length === 0" class="text-center py-12 border-2 border-dashed border-border-theme rounded-lg">
                        <p class="text-text-dim mb-2">No documentation found for this collection.</p>
                        <button @click="openDocumentationModal(documentationCollection); showDocumentationListModal = false" class="text-accent hover:underline text-sm">Create your first documentation</button>
                    </div>

                    <div x-show="!documentationListLoading && documentationList.length > 0" class="space-y-3">
                        <template x-for="doc in documentationList" :key="doc.id">
                            <div class="bg-card border border-border-theme rounded p-4 flex justify-between items-start group hover:border-accent/50 transition-colors">
                                <div>
                                    <h4 class="text-text-main font-bold text-base mb-1" x-text="doc.title"></h4>
                                    <p class="text-text-dim text-xs mb-2" x-text="doc.description || 'No description'"></p>
                                    <div class="flex items-center space-x-3 text-[10px] text-text-dim">
                                        <span class="bg-white/5 px-2 py-0.5 rounded" x-text="doc.created_at"></span>
                                        <span x-text="doc.request_count + ' requests'"></span>
                                        <a :href="doc.url" target="_blank" class="text-accent hover:underline flex items-center">
                                            View Public Link <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        </a>
                                    </div>
                                </div>
                                <div class="flex space-x-2 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity">
                                    <button @click="copyDocumentationLink(doc)" class="p-1.5 text-text-dim hover:text-accent hover:bg-accent/10 rounded" title="Copy Public Link">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                                    </button>
                                    <button @click="editDocumentation(doc)" class="p-1.5 text-text-dim hover:text-text-main hover:bg-white/10 rounded" title="Edit">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    <button @click="duplicateDocumentation(doc)" class="p-1.5 text-text-dim hover:text-text-main hover:bg-white/10 rounded" title="Duplicate">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path></svg>
                                    </button>
                                    <button @click="deleteDocumentation(doc)" class="p-1.5 text-text-dim hover:text-red-400 hover:bg-red-500/10 rounded" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="px-6 py-4 bg-app border-t border-border-theme flex justify-end items-center">
                    <button @click="showDocumentationListModal = false" class="px-4 py-2 border border-border-theme rounded text-text-dim hover:text-text-main hover:bg-card">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Publish Documentation Modal -->
    <div x-show="showDocumentationModal" class="fixed inset-0 z-[70] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center">
            <div class="fixed inset-0 transition-opacity pointer-events-none" @click="showDocumentationModal = false">
                <div class="absolute inset-0 bg-black opacity-80 pointer-events-auto"></div>
            </div>
            <div class="inline-block align-bottom bg-card rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-border-theme flex flex-col max-h-[90vh] relative z-10">
                <div class="bg-card px-6 py-4 border-b border-border-theme flex justify-between items-center shrink-0">
                    <h3 class="text-xl font-bold text-text-main" x-text="documentationForm.uuid ? 'Edit Documentation' : 'Publish Documentation'">
                        Publish Documentation
                    </h3>
                    <button @click="showDocumentationModal = false" class="text-text-dim hover:text-text-main transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="p-6 bg-app font-sans overflow-y-auto flex-1">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Title</label>
                            <input type="text" x-model="documentationForm.title" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="My API Documentation">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Description</label>
                            <textarea x-model="documentationForm.description" rows="3" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 focus:border-accent focus:ring-0" placeholder="Description of the API..."></textarea>
                        </div>
                        
                        <div class="border-t border-border-theme pt-4 flex-1 flex flex-col min-h-[400px]">
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-sm font-medium text-text-dim">Content Editor</label>
                                <div class="flex space-x-2">
                                    <button @click="addBlock('text')" class="px-2 py-1 text-xs bg-card border border-border-theme rounded hover:bg-accent/10 hover:text-accent flex items-center">
                                        <span class="mr-1">+</span> Text
                                    </button>
                                    <button @click="addBlock('image')" class="px-2 py-1 text-xs bg-card border border-border-theme rounded hover:bg-accent/10 hover:text-accent flex items-center">
                                        <span class="mr-1">+</span> Image
                                    </button>
                                    <button @click="addBlock('request')" class="px-2 py-1 text-xs bg-card border border-border-theme rounded hover:bg-accent/10 hover:text-accent flex items-center">
                                        <span class="mr-1">+</span> Request
                                    </button>
                                    <button @click="addBlock('flow')" class="px-2 py-1 text-xs bg-card border border-border-theme rounded hover:bg-accent/10 hover:text-accent flex items-center">
                                        <span class="mr-1">+</span> Flow
                                    </button>
                                </div>
                            </div>
                            
                            <div class="bg-app border border-border-theme rounded-md p-3 flex-1 overflow-y-auto space-y-3">
                                <template x-if="documentationForm.blocks.length === 0">
                                    <div class="text-center py-10 text-text-dim italic border-2 border-dashed border-border-theme rounded">
                                        Add content blocks to build your documentation.
                                    </div>
                                </template>

                                <template x-for="(block, index) in documentationForm.blocks" :key="block.id">
                                    <div class="bg-card border border-border-theme rounded p-3 relative group hover:border-accent/30 transition-colors">
                                        <!-- Block Controls -->
                                        <div class="absolute top-2 right-2 flex space-x-1 opacity-10 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity bg-card rounded shadow-sm">
                                            <button @click="moveBlockUp(index)" class="p-1 text-text-dim hover:text-text-main" title="Move Up" :disabled="index === 0">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
                                            </button>
                                            <button @click="moveBlockDown(index)" class="p-1 text-text-dim hover:text-text-main" title="Move Down" :disabled="index === documentationForm.blocks.length - 1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                            </button>
                                            <button @click="removeBlock(index)" class="p-1 text-text-dim hover:text-red-400" title="Delete">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                            </button>
                                        </div>

                                        <!-- Text Block -->
                                        <template x-if="block.type === 'text'">
                                            <div class="space-y-1">
                                                <div class="flex items-center text-xs font-bold text-text-dim uppercase tracking-wider">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                                                    Markdown Text
                                                </div>
                                                <textarea x-model="block.content" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 text-sm focus:border-accent focus:ring-0 font-mono" rows="3" placeholder="## Heading..."></textarea>
                                            </div>
                                        </template>

                                        <!-- Image Block -->
                                        <template x-if="block.type === 'image'">
                                            <div class="space-y-2">
                                                <div class="flex items-center text-xs font-bold text-text-dim uppercase tracking-wider gap-3">
                                                    <div class="flex items-center">
                                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                        Image
                                                    </div>
                                                    <div class="flex items-center space-x-1">
                                                        <button @click="block.uploadMode = 'url'" 
                                                                :class="(block.uploadMode || 'url') === 'url' ? 'bg-accent text-white' : 'bg-card text-text-dim'"
                                                                class="px-2 py-0.5 rounded text-[10px] hover:bg-accent/80 transition whitespace-nowrap">URL</button>
                                                        <button @click="block.uploadMode = 'file'" 
                                                                :class="block.uploadMode === 'file' ? 'bg-accent text-white' : 'bg-card text-text-dim'"
                                                                class="px-2 py-0.5 rounded text-[10px] hover:bg-accent/80 transition whitespace-nowrap">Upload</button>
                                                    </div>
                                                </div>
                                                
                                                <!-- URL Mode -->
                                                <template x-if="(block.uploadMode || 'url') === 'url'">
                                                    <div class="space-y-2">
                                                        <input type="text" x-model="block.url" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 text-xs focus:border-accent focus:ring-0" placeholder="Image URL (https://...)">
                                                        <input type="text" x-model="block.caption" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 text-xs focus:border-accent focus:ring-0" placeholder="Caption (optional)">
                                                        <template x-if="block.url">
                                                            <div class="mt-2 h-20 w-full bg-black/20 rounded flex items-center justify-center overflow-hidden">
                                                                <img :src="block.url" class="max-h-full max-w-full object-contain" onerror="this.style.display='none'">
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                                
                                                <!-- File Upload Mode -->
                                                <template x-if="block.uploadMode === 'file'">
                                                    <div class="space-y-2">
                                                        <div class="relative">
                                                            <input 
                                                                type="file" 
                                                                :id="'image-upload-' + block.id"
                                                                @change="handleImageUpload($event, block)"
                                                                accept="image/*"
                                                                class="hidden">
                                                            <label 
                                                                :for="'image-upload-' + block.id"
                                                                class="w-full flex items-center justify-center px-4 py-2 border-2 border-dashed border-border-theme rounded cursor-pointer hover:border-accent transition bg-app">
                                                                <svg class="w-4 h-4 mr-2 text-text-dim" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                                                </svg>
                                                                <span class="text-xs text-text-dim" x-text="block.fileName || 'Choose Image File'"></span>
                                                            </label>
                                                        </div>
                                                        <input type="text" x-model="block.caption" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 text-xs focus:border-accent focus:ring-0" placeholder="Caption (optional)">
                                                        
                                                        <!-- File Preview -->
                                                        <template x-if="block.previewUrl">
                                                            <div class="mt-2 relative">
                                                                <div class="h-32 w-full bg-black/20 rounded flex items-center justify-center overflow-hidden">
                                                                    <img :src="block.previewUrl" class="max-h-full max-w-full object-contain">
                                                                </div>
                                                                <button 
                                                                    @click="clearImageUpload(block)"
                                                                    class="absolute top-1 right-1 p-1 bg-red-500 hover:bg-red-600 text-white rounded-full transition"
                                                                    title="Remove image">
                                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>

                                        <!-- Request Block -->
                                        <template x-if="block.type === 'request'">
                                            <div class="space-y-1">
                                                <div class="flex items-center text-xs font-bold text-text-dim uppercase tracking-wider">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                    Request
                                                </div>
                                                <div class="relative">
                                                    <input type="text" 
                                                           x-model="requestSearchQuery[block.id]"
                                                           x-init="requestSearchQuery[block.id] = getSelectedRequestName(block)"
                                                           @focus="requestSearchOpen[block.id] = true"
                                                           @click.stop="requestSearchOpen[block.id] = true"
                                                           class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 text-sm focus:border-accent focus:ring-0"
                                                           placeholder="Search requests...">
                                                    <button x-show="block.requestId" 
                                                            @click.stop="clearRequestSelection(block)" 
                                                            type="button" 
                                                            class="absolute right-2 top-1/2 -translate-y-1/2 text-text-dim hover:text-text-main">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                    </button>
                                                    <div x-show="requestSearchOpen[block.id]" 
                                                         x-transition
                                                         @click.outside="requestSearchOpen[block.id] = false"
                                                         class="absolute z-50 w-full mt-1 bg-card border border-border-theme rounded shadow-lg max-h-48 overflow-y-auto">
                                                        <template x-if="getFilteredRequests(block.id).length === 0">
                                                            <div class="px-3 py-2 text-text-dim text-sm">No requests found</div>
                                                        </template>
                                                        <template x-for="req in getFilteredRequests(block.id)" :key="'search-' + req.id">
                                                            <div @click.stop="selectRequestForBlock(block, req)"
                                                                 class="px-3 py-2 hover:bg-accent/10 cursor-pointer text-sm text-text-main"
                                                                 :class="{ 'bg-accent/20': block.requestId === req.id }">
                                                                <span x-text="req.name"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                                <div class="text-[10px] text-text-dim italic" x-show="block.requestId">
                                                    Request will be rendered with full details.
                                                </div>
                                            </div>
                                        </template>

                                        <!-- Flow Block -->
                                        <template x-if="block.type === 'flow'">
                                            <div class="space-y-1">
                                                <div class="flex items-center text-xs font-bold text-text-dim uppercase tracking-wider">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                                    Flow Reference
                                                </div>
                                                <!-- Assuming flows are available globally or we fetch them. For now, referencing global 'flows' if available, otherwise just text input -->
                                                <select x-show="typeof flows !== 'undefined'" x-model="block.flowId" class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-2 text-sm focus:border-accent focus:ring-0">
                                                    <option value="">Select a Flow</option>
                                                    <template x-for="flow in (typeof flows !== 'undefined' ? flows : [])" :key="flow.id">
                                                        <option :value="flow.id" x-text="flow.name"></option>
                                                    </template>
                                                </select>
                                                <div x-show="typeof flows === 'undefined'" class="text-red-400 text-xs">
                                                    Flows data not available in this context.
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Published URL -->
                         <div x-show="documentationPublishedUrl" class="bg-green-500/10 border border-green-500/20 p-4 rounded-md">
                            <p class="text-green-400 text-sm font-bold mb-2">Documentation Published!</p>
                            <div class="flex items-center space-x-2">
                                <input type="text" readonly :value="documentationPublishedUrl" class="flex-1 bg-app border border-border-theme text-text-dim text-xs rounded px-2 py-1 select-all">
                                <button @click="navigator.clipboard.writeText(documentationPublishedUrl); toastr.success('Copied to clipboard')" class="p-1 bg-card border border-border-theme rounded text-text-main hover:bg-white/5" title="Copy">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                                </button>
                                <a :href="documentationPublishedUrl" target="_blank" class="p-1 bg-card border border-border-theme rounded text-text-main hover:bg-white/5" title="Open">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                </a>
                            </div>
                        </div>

                    </div>
                </div>
                
                <div class="px-6 py-4 bg-app border-t border-border-theme flex justify-end items-center shrink-0">
                    <button @click="showDocumentationModal = false" class="px-4 py-2 text-text-dim hover:text-text-main mr-2 transition-colors">Close</button>
                    <button @click="publishDocumentation()" :disabled="isPublishingDocs" class="px-6 py-2 bg-accent hover:bg-accent-hover text-white rounded font-bold transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center">
                        <svg x-show="isPublishingDocs" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="isPublishingDocs ? 'Publishing...' : 'Publish'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Save Example Response Modal -->
    <div x-show="showSaveResponseModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showSaveResponseModal" 
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 class="fixed inset-0 transition-opacity" aria-hidden="true" @click="showSaveResponseModal = false">
                <div class="absolute inset-0 bg-black opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div x-show="showSaveResponseModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-6 py-5">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-text-main">Save as Example</h3>
                        <button @click="showSaveResponseModal = false" class="text-text-dim hover:text-text-main transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1">Response Name</label>
                            <input type="text" 
                                   id="new-response-example-name"
                                   x-model="newResponseExampleName" 
                                   @keydown.enter="confirmSaveResponse"
                                   autocomplete="off"
                                   class="w-full bg-app border border-border-theme rounded px-3 py-2 text-text-main focus:border-accent focus:ring-1 focus:ring-accent transition-all" 
                                   placeholder="e.g. Success Response">
                            <p class="text-[10px] text-text-dim opacity-50 mt-1">Enter a clear name to identify this response later.</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-app px-6 py-4 flex justify-end items-center gap-3 border-t border-border-theme">
                    <button @click="showSaveResponseModal = false" class="px-4 py-2 text-sm text-text-dim hover:text-text-main transition-colors font-medium">Cancel</button>
                    <button @click="confirmSaveResponse" class="px-5 py-2 bg-accent hover:bg-accent-hover text-white rounded text-sm font-bold transition shadow-sm">
                        Save Example
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Create Variable Modal -->
    <div x-show="showVariableModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showVariableModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 class="fixed inset-0 transition-opacity" aria-hidden="true" @click="showVariableModal = false">
                <div class="absolute inset-0 bg-black opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div x-show="showVariableModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-6 py-5">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-text-main">Create Variable</h3>
                        <button @click="showVariableModal = false" class="text-text-dim hover:text-text-main transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-text-dim mb-1" x-text="targetVarEnv ? `Variable Name (in ${targetVarEnv.name})` : 'Variable Name'"></label>
                            <input type="text" 
                                   id="new-variable-name"
                                   x-model="newVariableName" 
                                   @keydown.enter="confirmCreateVariable"
                                   autocomplete="off"
                                   class="w-full bg-app border border-border-theme rounded px-3 py-2 text-text-main focus:border-accent focus:ring-1 focus:ring-accent transition-all" 
                                   placeholder="e.g. auth_token">
                            <p class="text-[10px] text-text-dim opacity-50 mt-1">Value will be based on your current selection.</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-app px-6 py-4 flex justify-end items-center gap-3 border-t border-border-theme">
                    <button @click="showVariableModal = false" class="px-4 py-2 text-sm text-text-dim hover:text-text-main transition-colors font-medium">Cancel</button>
                    <button @click="confirmCreateVariable" class="px-5 py-2 bg-accent hover:bg-accent-hover text-white rounded text-sm font-bold transition shadow-sm">
                        Create Variable
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- User Condition Modal -->
    <div x-show="showUserConditionModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showUserConditionModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 class="fixed inset-0 transition-opacity" aria-hidden="true" @click="showUserConditionModal = false">
                <div class="absolute inset-0 bg-black opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div x-show="showUserConditionModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-border-theme relative z-10">
                <div class="px-6 py-5 text-left">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-lg font-bold text-text-main">AI Penetration Test</h3>
                        <button @click="showUserConditionModal = false" class="text-text-dim hover:text-text-main transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="p-3 bg-accent/5 border border-accent/10 rounded">
                            <p class="text-[13px] text-text-main leading-relaxed">
                                This test will run <span class="font-bold text-accent" x-text="aiTestVariantCount"></span> security test variants including SQLi, XSS, Path Traversal, and more.
                            </p>
                        </div>

                        <div>
                            <h4 class="text-sm font-bold text-text-main mb-1">Custom Success Condition (Optional)</h4>
                            <p class="text-[11px] text-text-dim mb-3 leading-snug">Useful if your API returns 200 OK for errors. Enter a JavaScript condition to evaluate the response content.</p>
                            
                            <textarea 
                                   id="user-condition-value"
                                   x-model="userConditionValue" 
                                   autocomplete="off"
                                   class="w-full h-24 bg-app border border-border-theme rounded px-3 py-2 text-text-main focus:border-accent focus:ring-1 focus:ring-accent transition-all font-mono text-xs" 
                                   placeholder="res.data.code === 200"></textarea>
                            
                            <div class="mt-3 bg-white/5 rounded p-3">
                                <p class="text-[10px] font-bold text-accent uppercase tracking-wider mb-2">Examples:</p>
                                <ul class="text-[10px] text-text-dim space-y-1">
                                    <li>• <code class="text-text-main">res.data.status === 'success'</code></li>
                                    <li>• <code class="text-text-main">res.data.error === false</code></li>
                                    <li>• <code class="text-text-main">res.data.code === 200</code></li>
                                </ul>
                            </div>
                            <p class="text-[10px] text-text-dim opacity-50 mt-2 italic">Leave empty for Standard Mode (HTTP 200 check).</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-app px-6 py-4 flex justify-end items-center gap-3 border-t border-border-theme">
                    <button @click="showUserConditionModal = false" class="px-4 py-2 text-sm text-text-dim hover:text-text-main transition-colors font-medium">Cancel</button>
                    <button @click="confirmAiTest" class="px-5 py-2 bg-accent hover:bg-accent-hover text-white rounded text-sm font-bold transition shadow-sm">
                        Run Penetration Test
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Keyboard Shortcuts Cheat Sheet Modal -->
    <div x-show="showShortcutModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="showShortcutModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 class="fixed inset-0 transition-opacity" aria-hidden="true" @click="showShortcutModal = false">
                <div class="absolute inset-0 bg-black opacity-75"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div x-show="showShortcutModal"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 class="inline-block align-bottom bg-card rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-border-theme relative z-10">
                
                <div class="px-6 py-5 border-b border-border-theme flex items-center justify-between">
                    <h3 class="text-lg font-bold text-text-main flex items-center">
                        <svg class="w-5 h-5 mr-2 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        Keyboard Shortcuts
                    </h3>
                    <button @click="showShortcutModal = false" class="text-text-dim hover:text-text-main transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                
                <div class="p-6 space-y-3 bg-app">
                    <div class="flex items-center justify-between py-2 border-b border-border-theme border-dashed border-opacity-30">
                        <span class="text-sm text-text-main">Send Request</span>
                        <div class="flex space-x-1">
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">Ctrl</kbd>
                            <span class="text-text-dim">+</span>
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">Enter</kbd>
                        </div>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-border-theme border-dashed border-opacity-30">
                        <span class="text-sm text-text-main">Save Request</span>
                        <div class="flex space-x-1">
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">Ctrl</kbd>
                            <span class="text-text-dim">+</span>
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">S</kbd>
                        </div>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-border-theme border-dashed border-opacity-30">
                        <span class="text-sm text-text-main">Switch Environment</span>
                        <div class="flex space-x-1">
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">Ctrl</kbd>
                            <span class="text-text-dim">+</span>
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">E</kbd>
                        </div>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-border-theme border-dashed border-opacity-30">
                        <span class="text-sm text-text-main">Focus URL Bar</span>
                        <div class="flex space-x-1">
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">Ctrl</kbd>
                            <span class="text-text-dim">+</span>
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">L</kbd>
                        </div>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-sm text-text-main">Toggle Shortcuts</span>
                        <div class="flex space-x-1">
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">Ctrl</kbd>
                            <span class="text-text-dim">+</span>
                            <kbd class="px-2 py-1 bg-card border border-border-theme rounded text-xs font-mono text-text-main shadow-sm">/</kbd>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
