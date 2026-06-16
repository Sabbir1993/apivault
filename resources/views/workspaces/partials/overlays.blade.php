        <!-- Code Snippet Sidebar -->
        <div x-show="showCodeSnippet" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             class="fixed top-0 right-0 h-full w-[500px] bg-card border-l border-border-theme shadow-2xl z-50 flex flex-col"
             @click.away="showCodeSnippet = false"
             x-cloak>
            
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-border-theme bg-app">
                <h3 class="text-lg font-semibold text-text-main">Code Snippet</h3>
                <button @click="showCodeSnippet = false" class="text-text-dim hover:text-text-main transition-colors p-1 rounded-md hover:bg-white/5">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Language Selector -->
            <div class="px-6 py-4 border-b border-border-theme">
                <label class="block text-xs font-bold text-text-dim uppercase mb-2">Language</label>
                <select x-model="selectedCodeLanguage" class="w-full bg-app border border-border-theme text-text-main rounded-md px-3 py-2 focus:border-accent focus:ring-0 text-sm">
                    <option value="curl">cURL</option>
                    <option value="http">HTTP</option>
                    <option value="go">Go - Native</option>
                    <option value="python-requests">Python - Requests</option>
                    <option value="javascript-fetch">JavaScript - Fetch</option>
                    <option value="javascript-jquery">JavaScript - jQuery</option>
                    <option value="javascript-xhr">JavaScript - XHR</option>
                    <option value="nodejs-axios">NodeJs - Axios</option>
                    <option value="nodejs-native">NodeJs - Native</option>
                    <option value="php-curl">PHP - cURL</option>
                    <option value="php-guzzle">PHP - Guzzle</option>
                    <option value="ruby-nethttp">Ruby - Net::HTTP</option>
                    <option value="java-okhttp">Java - OkHttp</option>
                    <option value="kotlin-okhttp">Kotlin - OkHttp</option>
                    <option value="c-httpclient">C# - HttpClient</option>
                    <option value="rust-reqwest">Rust - reqwest</option>
                    <option value="dart-http">Dart - http</option>
                    <option value="swift-urlsession">Swift - URLSession</option>
                </select>
            </div>

            <!-- Code Display -->
            <div class="flex-1 overflow-hidden flex flex-col pt-0">
                <div class="flex-1 overflow-auto p-6 scrollbar-thin scrollbar-thumb-border-theme">
                    <div class="relative group">
                        <button @click="copyCodeSnippet()" class="absolute top-3 right-3 px-3 py-1.5 bg-accent hover:bg-accent-hover text-white text-[10px] font-bold rounded shadow-lg transition-all transform active:scale-95 opacity-0 group-hover:opacity-100">
                            Copy
                        </button>
                        <pre class="bg-app border border-border-theme text-text-main p-6 rounded-lg text-xs font-mono overflow-x-auto whitespace-pre leading-relaxed shadow-inner" x-text="generateCodeSnippet()"></pre>
                    </div>
                </div>
            </div>
        </div>


    <!-- Tab Context Menu -->
    <div x-show="tabContextMenu.show" 
         x-cloak
         :style="{ top: tabContextMenu.y + 'px', left: tabContextMenu.x + 'px', zIndex: 9999 }"
         class="fixed bg-[#252526] border border-[#444] rounded shadow-lg w-56 text-sm flex flex-col py-1" 
         @click.away="tabContextMenu.show = false"
         @contextmenu.prevent>
        <button @click="closeRequestTab(tabContextMenu.reqId); tabContextMenu.show = false" class="px-3 py-2 text-left hover:bg-[#333] text-gray-300">Close this tab</button>
        <div class="border-t border-[#444] my-1"></div>
        <button @click="closeAllRightTabs(tabContextMenu.reqId)" class="px-3 py-2 text-left hover:bg-[#333] text-gray-300">Close all right side tabs</button>
        <button @click="closeAllLeftTabs(tabContextMenu.reqId)" class="px-3 py-2 text-left hover:bg-[#333] text-gray-300">Close all left side tabs</button>
        <button @click="closeOtherTabs(tabContextMenu.reqId)" class="px-3 py-2 text-left hover:bg-[#333] text-gray-300">Close Rest all</button>
        <div class="border-t border-[#444] my-1"></div>
        <button @click="closeAllTabs()" class="px-3 py-2 text-left hover:bg-[#333] text-gray-300">Close All</button>
    </div>

     <!-- Custom Context Menu -->
    <div x-show="selectionMenu.show" 
         @click.outside="selectionMenu.show = false"
         :style="`top: ${selectionMenu.y}px; left: ${selectionMenu.x}px`"
         class="fixed z-50 bg-card border border-border-theme rounded shadow-xl py-1 min-w-[200px]"
         style="display: none;">
        <div class="px-3 py-1 text-xs text-text-dim border-b border-border-theme mb-1 truncate max-w-[250px]" 
             x-text="selectionMenu.text ? 'Text: ' + selectionMenu.text : 'No selection'"></div>
        
        <!-- Header -->
        <div class="px-3 py-1 text-xs font-semibold text-text-dim/80 uppercase tracking-wider mb-1 mt-2 flex justify-between items-center">
            <span>Update Variable:</span>
            <template x-if="currentEnvironmentObj">
                <span x-text="currentEnvironmentObj.name" class="text-[10px] bg-accent/10 text-accent px-1.5 rounded"></span>
            </template>
        </div>
        
        <!-- Variable List -->
        <template x-if="currentEnvironmentObj">
            <div class="max-h-[200px] overflow-y-auto">
                <template x-for="(variable, index) in currentEnvironmentObj.variables" :key="variable.id || index">
                    <button @click="setVariableFromSelection(variable)" 
                            class="w-full text-left px-4 py-1.5 text-xs text-text-main hover:bg-accent/10 transition-colors flex items-center justify-between group">
                        <span x-text="variable.key" class="truncate font-mono mr-2"></span>
                        <span class="text-text-dim text-[10px] opacity-0 group-hover:opacity-100 transition-opacity">Update</span>
                    </button>
                </template>
                 <div x-show="!currentEnvironmentObj.variables?.length" class="px-4 py-2 text-xs text-text-dim italic">
                    No variables in this environment
                </div>
            </div>
        </template>

        <!-- Fallbacks -->
        <div x-show="!currentEnvironmentId" class="px-4 py-2 text-xs text-yellow-500 italic">
            No environment selected
        </div>

        <div class="border-t border-border-theme my-1"></div>

        <!-- Create New -->
        <button @click="createVariableFromSelection" 
                class="w-full text-left px-4 py-2 text-xs text-accent hover:bg-accent/10 transition-colors font-medium flex items-center">
            <svg class="w-3 h-3 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Create New Variable
        </button>
        
        <div x-show="!selectionMenu.text" class="px-4 py-2 text-xs text-text-dim opacity-50 cursor-not-allowed">
            Select text to set variable
        </div>
    </div>
