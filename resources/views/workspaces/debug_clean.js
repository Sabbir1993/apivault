        // Global toggle function for JSON viewer
        window.toggleJson = function(element) {
            const node = element.parentElement;
            const content = node.querySelector('.json-content');
            const close = node.querySelector('.json-close');
            const placeholder = node.querySelector('.json-placeholder');
            
            if (content.classList.contains('hidden')) {
                // Expand
                content.classList.remove('hidden');
                close.classList.remove('hidden');
                placeholder.classList.add('hidden');
                element.innerText = 'â–¼';
            } else {
                // Collapse
                content.classList.add('hidden');
                close.classList.add('hidden');
                placeholder.classList.remove('hidden');
                element.innerText = 'â–¶';
            }
        };

        function workspaceApp(workspaceId, appUrl) {
            return {
                workspaceId: workspaceId,
                appUrl: appUrl || window.location.origin,
                activeActivity: 'collections', // 'collections', 'environments', 'history', 'mock-servers'
                activeMainView: 'request', // 'request', 'environment_settings', 'mock-server'
                
                collections: [],
                environments: [],
                history: [], // Request history logs
                mockServers: [],
                currentMockServer: null,
                currentMockEndpoint: null,
                mockServerSearchQuery: '',
                
                // Code Snippet State
                showCodeSnippet: false,
                selectedCodeLanguage: 'curl',
                
                // Sharing State
                showShareModal: false,
                sharingCollection: null,
                shareEmail: '',
                sharePermission: 'view',
                collectionPermissions: [],
                
                currentRequest: null,
                openRequests: [],
                activeRequestId: null,
                currentEnvironmentId: '', // Selected for execution
                
                // Sidebar Resizing
                sidebarWidth: 320,
                isResizingSidebar: false,
                
                // Search
                searchQuery: '',
                currentEnvironment: null, 
                editingEnvironment: null, 
                
                // Environment State
                showEnvironmentModal: false,
                showImportEnvironmentModal: false,
                newEnvironmentName: '',
                newEnvironmentIsLocal: false,
                importEnvironmentFile: null,
                importingEnvironment: false,

                showCollectionModal: false,
                showRequestModal: false,
                showImportModal: false,
                importing: false,
                importFile: null,
                
                // Mock Server Modals
                showMockServerModal: false,
                showMockEndpointModal: false,
                showMockResponseModal: false,
                showMockServerShareModal: false,
                editingMockServer: null,
                editingMockEndpoint: null,
                editingMockResponse: null,
                sharingMockServer: null,
                mockServerPermissions: [],
                
                newCollectionName: '',
                newRequestName: '',
                newRequestMethod: 'GET',
                targetCollectionId: null,
                
                // Mock Server Form Data
                newMockServerName: '',
                newMockServerDescription: '',
                newMockServerIsPublic: false,
                newMockEndpointMethod: 'GET',
                newMockEndpointPath: '',
                newMockEndpointName: '',
                newMockEndpointDescription: '',
                newMockResponseName: '',
                newMockResponseStatusCode: 200,
                newMockResponseHeaders: {},
                newMockResponseHeadersList: [],
                newMockResponseBody: '',
                mockResponseBodyPreview: false,
                newMockResponseIsDefault: false,
                newMockResponseConditions: [],
                newMockResponseDelay: 0,
                newMockResponseOrder: 0,
                currentUserId: 0,

                activeTab: 'params',
                isLoading: false,
                response: null,
                
                // Response Pane
                activeResponseTab: 'body',
                responseBodyView: 'pretty', // 'pretty', 'raw', 'preview'
                responseHeight: 300,
                isResizing: false,
                
                systemUsers: [],
                selectionMenu: { show: false, x: 0, y: 0, text: '' },
                tabContextMenu: { show: false, x: 0, y: 0, reqId: null },
                showCodeSnippet: false,
                selectedCodeLanguage: 'curl',
                
                // Bulk Edit State
                bulkModeParams: false,
                bulkParamsText: '',
                bulkModeHeaders: false,
                bulkHeadersText: '',
                bulkModeBody: false,
                bulkBodyText: '',

                toggleBulkParams() {
                    this.bulkModeParams = true;
                    // Standard Key:Value format works for multiline if the parser handles it
                    this.bulkParamsText = this.currentRequest.params_list
                        .map(p => {
                            const line = `${p.key}:${p.value}`;
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkParams() {
                    const text = this.bulkParamsText.trim();
                    let newList = [];

                    // 1. Try pure JSON Parsing
                    if (text.startsWith('{') && text.endsWith('}')) {
                        try {
                            const json = JSON.parse(text);
                            if (typeof json === 'object' && json !== null) {
                                Object.entries(json).forEach(([key, value]) => {
                                     newList.push({ 
                                         key, 
                                         value: (typeof value === 'object') ? JSON.stringify(value) : String(value), 
                                         description: '', 
                                         enabled: true 
                                     });
                                });
                                this.currentRequest.params_list = newList;
                                this.updateUrlFromParams();
                                this.bulkModeParams = false;
                                return;
                            }
                        } catch (e) { }
                    }

                    // 2. Smart Line Parsing (Handles multiline values)
                    const lines = this.bulkParamsText.split('\n');
                    let currentKey = null;
                    let currentValue = '';
                    let currentEnabled = true;

                    lines.forEach(line => {
                        // Regex to detect new key: start of line, no spaces, characters, then colon
                        // Supports //key:value for disabled
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.]+)\s*:(.*)/);

                        if (keyMatch) {
                            // Save previous if exists
                            if (currentKey !== null) {
                                newList.push({ key: currentKey, value: currentValue.trim(), description: '', enabled: currentEnabled });
                            }
                            
                            // Start new
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey = keyMatch[2];
                            currentValue = keyMatch[3] || '';
                        } else {
                            // Append to previous value (continuation)
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            } else if (line.trim() !== '') {
                                // Content before any key? Treat as raw or ignore
                            }
                        }
                    });
                    
                    // Push last
                    if (currentKey !== null) {
                        newList.push({ key: currentKey, value: currentValue.trim(), description: '', enabled: currentEnabled });
                    }

                    this.currentRequest.params_list = newList;
                    this.updateUrlFromParams();
                    this.bulkModeParams = false;
                },

                toggleBulkHeaders() {
                    this.bulkModeHeaders = true;
                    this.bulkHeadersText = this.currentRequest.headers_list
                        .map(p => {
                            const line = `${p.key}:${p.value}`;
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkHeaders() {
                    const text = this.bulkHeadersText.trim();
                    let newList = [];

                    // 1. Try JSON Parsing
                    if (text.startsWith('{') && text.endsWith('}')) {
                        try {
                            const json = JSON.parse(text);
                            if (typeof json === 'object' && json !== null) {
                                Object.entries(json).forEach(([key, value]) => {
                                     newList.push({ 
                                         key, 
                                         value: (typeof value === 'object') ? JSON.stringify(value) : String(value), 
                                         description: '', 
                                         enabled: true 
                                     });
                                });
                                this.currentRequest.headers_list = newList;
                                this.bulkModeHeaders = false;
                                return;
                            }
                        } catch (e) { }
                    }

                    // 2. Smart Line Parsing
                    const lines = this.bulkHeadersText.split('\n');
                    let currentKey = null;
                    let currentValue = '';
                    let currentEnabled = true;

                    lines.forEach(line => {
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.]+)\s*:(.*)/);

                        if (keyMatch) {
                            if (currentKey !== null) {
                                newList.push({ key: currentKey, value: currentValue.trim(), description: '', enabled: currentEnabled });
                            }
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey = keyMatch[2];
                            currentValue = keyMatch[3] || '';
                        } else {
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            }
                        }
                    });
                    
                    if (currentKey !== null) {
                        newList.push({ key: currentKey, value: currentValue.trim(), description: '', enabled: currentEnabled });
                    }

                    this.currentRequest.headers_list = newList;
                    this.bulkModeHeaders = false;
                },

                toggleBulkBody() {
                    this.bulkModeBody = true;
                    this.bulkBodyText = this.currentRequest.body_form_data_list
                        .map(p => {
                            const val = p.type === 'file' && p.file ? (p.file.name || '') : p.value;
                            const line = `${p.key}:${val}`;
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkBody() {
                    const text = this.bulkBodyText.trim();
                    let newList = [];

                    // 1. Try JSON Parsing
                    if (text.startsWith('{') && text.endsWith('}')) {
                        try {
                            const json = JSON.parse(text);
                            if (typeof json === 'object' && json !== null) {
                                Object.entries(json).forEach(([key, value]) => {
                                     newList.push({ 
                                         key, 
                                         value: (typeof value === 'object') ? JSON.stringify(value) : String(value), 
                                         type: 'text',
                                         description: '', 
                                         enabled: true,
                                         file: null
                                     });
                                });
                                this.currentRequest.body_form_data_list = newList;
                                this.bulkModeBody = false;
                                return;
                            }
                        } catch (e) { }
                    }

                    // 2. Smart Line Parsing
                    const lines = this.bulkBodyText.split('\n');
                    let currentKey = null;
                    let currentValue = '';
                    let currentEnabled = true;

                    lines.forEach(line => {
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.]+)\s*:(.*)/);

                        if (keyMatch) {
                            if (currentKey !== null) {
                                newList.push({ key: currentKey, value: currentValue.trim(), type: 'text', description: '', enabled: currentEnabled, file: null });
                            }
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey = keyMatch[2];
                            currentValue = keyMatch[3] || '';
                        } else {
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            }
                        }
                    });
                    
                    if (currentKey !== null) {
                        newList.push({ key: currentKey, value: currentValue.trim(), type: 'text', description: '', enabled: currentEnabled, file: null });
                    }

                    this.currentRequest.body_form_data_list = newList;
                    this.bulkModeBody = false;
                },

                init() {
                    toastr.success('Workspace App Loaded');
                    this.fetchCollections();
                    this.fetchSystemUsers();
                    this.fetchMockServers();
                    
                    this.fetchEnvironments().then(() => {
                        // Load from localStorage after environments are loaded
                        const savedEnvId = localStorage.getItem('postman_current_env_id');
                        if (savedEnvId) {
                            const num = parseInt(savedEnvId, 10);
                            // Check if the saved ID actually exists in the loaded environments
                            // This prevents selecting an ID that no longer exists
                            const exists = this.environments.some(e => e.id == savedEnvId);
                            if (exists) {
                                this.currentEnvironmentId = !isNaN(num) ? num : savedEnvId;
                            }
                        }
                        
                        // Watch for changes
                        this.$watch('currentEnvironmentId', (value) => {
                            if (value) {
                                localStorage.setItem('postman_current_env_id', value);
                            } else {
                                localStorage.removeItem('postman_current_env_id');
                            }
                        });

                        this.$watch('activeRequestId', (value) => {
                            if (value) {
                                localStorage.setItem('postman_active_request_id', value);
                            } else {
                                localStorage.removeItem('postman_active_request_id');
                            }
                        });

                        this.$watch('activeTab', (value) => {
                            if (value) {
                                localStorage.setItem('postman_active_tab', value);
                            }
                        });
                        
                        // Watch for history tab activation
                        this.$watch('activeActivity', (value) => {
                            if (value === 'history') {
                                this.fetchHistory();
                            }
                        });
                    });

                    // Restore active request after collections are loaded

                    this.fetchCollections().then(() => {
                        const savedReqId = localStorage.getItem('postman_active_request_id');
                        const savedTab = localStorage.getItem('postman_active_tab');
                        
                        if (savedTab) {
                            this.activeTab = savedTab;
                        }

                            if (savedReqId) {
                                this.expandTreeToRequest(savedReqId, true);
                            }
                        });
                    
                    // Global click listener to hide menu if clicked outside (handled by @click.away on element, but good to have backup if needed)
                },

                handleContextMenu(e) {
                    const selection = window.getSelection();
                    const text = selection.toString().trim();
                    
                    // Only show if text is selected
                    if (text && text.length > 0) {
                        // Prevent default context menu only if we have a selection
                        e.preventDefault();
                        
                        // Calculate position to keep within viewport
                        const menuHeight = 300; // Approx max height
                        let y = e.clientY;
                        if (y + menuHeight > window.innerHeight) {
                            y = Math.max(0, y - menuHeight);
                        }
                        
                        this.selectionMenu.show = true;
                        this.selectionMenu.x = e.clientX;
                        this.selectionMenu.y = y;
                        this.selectionMenu.text = text;
                    } else {
                        // If no text selected, hide our menu (and let default context menu show)
                        this.selectionMenu.show = false;
                    }
                },

                setVariableFromSelection(variable) {
                    if (!variable || !this.selectionMenu.text) return;
                    
                    // Optimistic update
                    const originalValue = variable.value;
                    variable.value = this.selectionMenu.text;
                    
                    axios.put(`/api/variables/${variable.id}`, {
                        value: this.selectionMenu.text
                    }).then(() => {
                        toastr.success(`Set ${variable.key} to "${this.selectionMenu.text}"`);
                        this.selectionMenu.show = false;
                        window.getSelection().removeAllRanges();
                    }).catch(err => {
                        variable.value = originalValue; // Revert
                        console.error(err);
                        toastr.error('Failed to update variable: ' + (err.response?.data?.message || err.message));
                    });
                },

                createVariableFromSelection() {
                    if (!this.selectionMenu.text) return;
                    
                    if (!this.currentEnvironmentId) {
                        toastr.error('Please select an environment first');
                        return;
                    }
                    
                    const key = prompt("Enter variable name:");
                    if (!key) return;
                    
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (!env) {
                        toastr.error('Environment not found');
                        return;
                    }
                    
                    axios.post('/api/variables', {
                        environment_id: env.id,
                        key: key,
                        value: this.selectionMenu.text,
                        is_secret: false
                    }).then(res => {
                        if (!env.variables) env.variables = [];
                        env.variables.push(res.data);
                        toastr.success(`Created variable ${key}`);
                        this.selectionMenu.show = false;
                        window.getSelection().removeAllRanges();
                    }).catch(err => {
                        toastr.error(err.response?.data?.message || 'Error creating variable');
                    });
                },

                fetchSystemUsers() {
                    axios.get('/api/users')
                        .then(res => {
                            this.systemUsers = res.data;
                        });
                },

                get isResponseFile() {
                    if (!this.response || !this.response.response_headers) return false;
                    const headers = this.response.response_headers;
                    const dispositionKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-disposition');
                    if (dispositionKey && headers[dispositionKey].toLowerCase().includes('attachment')) return true;

                    const typeKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-type');
                    if (!typeKey) return false;
                    const type = headers[typeKey].toLowerCase();
                    
                    const fileTypes = [
                        'application/pdf', 'application/zip', 'application/octet-stream', 
                        'image/', 'audio/', 'video/', 'application/vnd', 'text/csv'
                    ];
                    return fileTypes.some(t => type.includes(t));
                },

                async saveResponseAsFile() {
                    if (!this.response) return;
                    
                    let filename = null;
                    const headers = this.response.response_headers;
                    
                    // 1. Try Content-Disposition Header
                    const dispositionKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-disposition');
                    if (dispositionKey) {
                        const disposition = headers[dispositionKey];
                        // Try filename* (UTF-8)
                        let match = disposition.match(/filename\*=UTF-8''([^;]+)/i);
                        if (match) {
                            filename = decodeURIComponent(match[1]);
                        } else {
                            // Try quoted filename
                            match = disposition.match(/filename="([^"]+)"/i);
                            if (match) {
                                filename = match[1];
                            } else {
                                // Try unquoted filename
                                match = disposition.match(/filename=([^;]+)/i);
                                if (match) {
                                    filename = match[1].trim();
                                }
                            }
                        }
                    }

                    // 2. Try URL path if no filename from header
                    if (!filename && this.currentRequest && this.currentRequest.url) {
                        try {
                            // Create a dummy base if URL is relative, though it should be absolute
                            const urlObj = new URL(this.currentRequest.url, 'http://localhost');
                            const pathname = urlObj.pathname;
                            const lastSegment = pathname.split('/').pop();
                            if (lastSegment && lastSegment.includes('.')) {
                                filename = lastSegment;
                            }
                        } catch (e) {
                            console.warn('Failed to parse URL for filename', e);
                        }
                    }
                    
                    // 3. Fallback: Default name + Extension Guessing
                    if (!filename) {
                         filename = 'response';
                         const typeKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-type');
                         if (typeKey) {
                             const type = headers[typeKey].toLowerCase().split(';')[0].trim();
                             const mimeMap = {
                                 'application/json': '.json',
                                 'text/html': '.html',
                                 'text/xml': '.xml',
                                 'application/xml': '.xml',
                                 'text/plain': '.txt',
                                 'text/csv': '.csv',
                                 'application/pdf': '.pdf',
                                 'image/png': '.png',
                                 'image/jpeg': '.jpg',
                                 'image/gif': '.gif',
                                 'image/svg+xml': '.svg',
                                 'application/zip': '.zip',
                                 'application/x-zip-compressed': '.zip',
                                 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': '.xlsx',
                                 'application/vnd.ms-excel': '.xls',
                                 'application/vnd.openxmlformats-officedocument.wordprocessingml.document': '.docx',
                                 'application/msword': '.doc',
                                 'application/octet-stream': '.bin'
                             };
                             if (mimeMap[type]) filename += mimeMap[type];
                             else filename += '.txt'; // Ultimate fallback
                         }
                    }

                    const blob = new Blob([this.response.raw_body || this.response.response_body], { type: 'application/octet-stream' });

                    // Try Native File System API (Chrome/Edge)
                    if (window.showSaveFilePicker) {
                        try {
                            const handle = await window.showSaveFilePicker({
                                suggestedName: filename
                            });
                            const writable = await handle.createWritable();
                            await writable.write(blob);
                            await writable.close();
                            return;
                        } catch (err) {
                            if (err.name === 'AbortError') return; // User cancelled
                            console.error('File save picker failed, falling back to download', err);
                        }
                    }

                    // Fallback: Anchor tag download
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                },

                renderJsonTree(data) {
                    if (!data) return '<span class="text-gray-500">No Data</span>';
                    try {
                        if (typeof data === 'string') {
                            try {
                                data = JSON.parse(data);
                            } catch (e) {
                                return `<span class="text-green-400">"${data}"</span>`;
                            }
                        }
                        return this.buildTree(data);
                    } catch (e) {
                        return '<span class="text-red-500">Error parsing JSON</span>';
                    }
                },

                buildTree(data) {
                    if (data === null) return '<span class="text-red-400">null</span>';
                    if (typeof data === 'boolean') return `<span class="text-blue-400">${data}</span>`;
                    if (typeof data === 'number') return `<span class="text-yellow-400">${data}</span>`;
                    if (typeof data === 'string') return `<span class="text-green-400">"${data}"</span>`;

                    if (Array.isArray(data) || typeof data === 'object') {
                        const isArray = Array.isArray(data);
                        const isEmpty = isArray ? data.length === 0 : Object.keys(data).length === 0;
                        const openChar = isArray ? '[' : '{';
                        const closeChar = isArray ? ']' : '}';
                        
                        if (isEmpty) {
                            return `<span class="text-gray-400">${openChar}${closeChar}</span>`;
                        }

                        let html = `<div class="json-node inline-block align-top">`;
                        html += `<span class="cursor-pointer text-gray-500 mr-1 hover:text-white select-none" onclick="toggleJson(this)">â–¼</span>`;
                        html += `<span class="text-gray-400">${openChar}</span>`;
                        
                        html += `<div class="json-content ml-4 border-l border-gray-700 pl-2">`;
                        
                        const keys = Object.keys(data);
                        keys.forEach((key, index) => {
                            html += `<div class="json-row">`;
                            if (!isArray) {
                                html += `<span class="text-purple-400 mr-1">"${key}":</span>`;
                            }
                            html += this.buildTree(data[key]);
                            if (index < keys.length - 1) {
                                html += `<span class="text-gray-400">,</span>`;
                            }
                            html += `</div>`;
                        });
                        
                        html += `</div>`;
                        html += `<span class="text-gray-400 json-close">${closeChar}</span>`;
                        html += `<span class="text-gray-500 json-placeholder hidden">... ${closeChar} <span class="text-gray-600 text-xs ml-2">// ${keys.length} items</span></span>`;
                        html += `</div>`;
                        return html;
                    }
                    return '';
                },

                highlightBody(content) {
                    if (!content) return '';
                    // Try JSON
                    try {
                        const json = JSON.parse(content);
                        const formatted = JSON.stringify(json, null, 2);
                        return Prism.highlight(formatted, Prism.languages.json, 'json');
                    } catch (e) {
                        // Not JSON. Check for HTML
                        if (typeof content === 'string' && content.trim().startsWith('<')) {
                            // Use Prism markup/html if available, otherwise simple escape
                            if (Prism.languages.markup) {
                                return Prism.highlight(content, Prism.languages.markup, 'html');
                            }
                            return content.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
                        }
                        return content;
                    }
                },

                detectContentType(content, headers) {
                    // Check headers first
                    if (headers) {
                        const contentTypeKey = Object.keys(headers).find(key => key.toLowerCase() === 'content-type');
                        if (contentTypeKey) {
                            const contentType = headers[contentTypeKey].toLowerCase();
                            if (contentType.includes('html')) return 'HTML';
                            if (contentType.includes('json')) return 'JSON';
                            if (contentType.includes('xml')) return 'XML';
                        }
                    }

                    // Fallback to content sniffing
                    if (!content) return 'Text';
                    try {
                        JSON.parse(content);
                        return 'JSON';
                    } catch (e) {
                        if (typeof content === 'string' && content.trim().startsWith('<')) {
                            return 'HTML';
                        }
                        return 'Text';
                    }
                },

                exportCollection(collection) {
                    const baseUrl = '0';
                    window.location.href = `${baseUrl}/api/collections/${collection.id}/export`;
                },

                fetchCollections() {
                    return axios.get(`/api/workspaces/${this.workspaceId}/collections`)
                        .then(res => {
                            this.collections = this.prepareCollections(res.data);
                        });
                },

                prepareCollections(collections) {
                    return collections.map(c => ({
                        ...c, 
                        expanded: false,
                        dragOver: false,
                        all_children: c.all_children ? this.prepareCollections(c.all_children) : []
                    }));
                },

                // Mock Server Methods
                fetchMockServers() {
                    return axios.get(`/api/workspaces/${this.workspaceId}/mock-servers`)
                        .then(res => {
                            this.mockServers = res.data.map(s => ({
                                ...s,
                                expanded: false,
                                isRenaming: false
                            }));
                        })
                        .catch(err => {
                            console.error('Error fetching mock servers:', err);
                        });
                },

                selectMockServer(server) {
                    if (!server.expanded) {
                        // Fetch full details with endpoints
                        axios.get(`/api/workspaces/${this.workspaceId}/mock-servers/${server.id}`)
                            .then(res => {
                                const fullServer = res.data;
                                Object.assign(server, {
                                    ...fullServer,
                                    expanded: true,
                                    endpoints: fullServer.endpoints || []
                                });
                                this.currentMockServer = server;
                                this.activeMainView = 'mock-server';
                            });
                    } else {
                        server.expanded = false;
                        if (this.currentMockServer?.id === server.id) {
                            this.currentMockServer = null;
                            this.currentMockEndpoint = null;
                            this.activeMainView = 'request';
                        }
                    }
                },

                selectMockEndpoint(server, endpoint) {
                    axios.get(`/api/mock-servers/${server.id}/endpoints/${endpoint.id}`)
                        .then(res => {
                            this.currentMockEndpoint = res.data;
                            this.currentMockServer = server;
                            this.activeMainView = 'mock-server';
                        });
                },

                canEditMockServer(server) {
                    return server.user_id === this.currentUserId || 
                           (server.permissions && server.permissions.some(p => p.permission === 'edit' && p.user_id === this.currentUserId));
                },

                openMockServerModal(server = null) {
                    this.editingMockServer = server;
                    if (server) {
                        this.newMockServerName = server.name;
                        this.newMockServerDescription = server.description || '';
                        this.newMockServerIsPublic = server.is_public || false;
                    } else {
                        this.newMockServerName = '';
                        this.newMockServerDescription = '';
                        this.newMockServerIsPublic = false;
                    }
                    this.showMockServerModal = true;
                },

                submitMockServer() {
                    if (!this.newMockServerName) return;
                    
                    const payload = {
                        name: this.newMockServerName,
                        description: this.newMockServerDescription,
                        is_public: this.newMockServerIsPublic
                    };

                    const promise = this.editingMockServer
                        ? axios.put(`/api/workspaces/${this.workspaceId}/mock-servers/${this.editingMockServer.id}`, payload)
                        : axios.post(`/api/workspaces/${this.workspaceId}/mock-servers`, payload);

                    promise.then(() => {
                        this.fetchMockServers();
                        this.showMockServerModal = false;
                        this.editingMockServer = null;
                        toastr.success(this.editingMockServer ? 'Mock server updated' : 'Mock server created');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error saving mock server');
                    });
                },

                startRenamingMockServer(server) {
                    server.isRenaming = true;
                    server.newName = server.name;
                    this.$nextTick(() => {
                        const el = document.getElementById(`rename-mock-server-${server.id}`);
                        if (el) el.focus();
                    });
                },

                saveRenamedMockServer(server) {
                    if (!server.newName || server.newName === server.name) {
                        server.isRenaming = false;
                        return;
                    }

                    axios.put(`/api/workspaces/${this.workspaceId}/mock-servers/${server.id}`, { name: server.newName })
                        .then(() => {
                            server.name = server.newName;
                            server.isRenaming = false;
                            if (this.currentMockServer?.id === server.id) {
                                this.currentMockServer.name = server.newName;
                            }
                            toastr.success('Mock server renamed');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error renaming mock server');
                        });
                },

                deleteMockServer(server) {
                    if (!confirm('Delete mock server? This will delete all endpoints and responses.')) return;
                    
                    axios.delete(`/api/workspaces/${this.workspaceId}/mock-servers/${server.id}`)
                        .then(() => {
                            this.mockServers = this.mockServers.filter(s => s.id !== server.id);
                            if (this.currentMockServer?.id === server.id) {
                                this.currentMockServer = null;
                                this.currentMockEndpoint = null;
                                this.activeMainView = 'request';
                            }
                            toastr.success('Mock server deleted');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error deleting mock server');
                        });
                },

                openMockEndpointModal(server, endpoint = null) {
                    if (!server) {
                        toastr.error('Server not found');
                        return;
                    }
                    this.editingMockEndpoint = endpoint || null;
                    this.editingMockServer = server;
                    if (endpoint) {
                        this.newMockEndpointMethod = endpoint.method;
                        this.newMockEndpointPath = endpoint.path;
                        this.newMockEndpointName = endpoint.name;
                        this.newMockEndpointDescription = endpoint.description || '';
                    } else {
                        this.newMockEndpointMethod = 'GET';
                        this.newMockEndpointPath = '';
                        this.newMockEndpointName = '';
                        this.newMockEndpointDescription = '';
                    }
                    this.showMockEndpointModal = true;
                },

                submitMockEndpoint() {
                    if (!this.newMockEndpointPath || !this.newMockEndpointName) {
                        toastr.error('Path and name are required');
                        return;
                    }

                    if (!this.editingMockServer || !this.editingMockServer.id) {
                        toastr.error('Mock server not selected');
                        return;
                    }

                    const payload = {
                        method: this.newMockEndpointMethod,
                        path: this.newMockEndpointPath.startsWith('/') ? this.newMockEndpointPath : '/' + this.newMockEndpointPath,
                        name: this.newMockEndpointName,
                        description: this.newMockEndpointDescription
                    };

                    const isEditing = !!this.editingMockEndpoint;
                    const serverId = this.editingMockServer.id;

                    const promise = isEditing
                        ? axios.put(`/api/mock-servers/${serverId}/endpoints/${this.editingMockEndpoint.id}`, payload)
                        : axios.post(`/api/mock-servers/${serverId}/endpoints`, payload);

                    promise.then(() => {
                        this.fetchMockServers();
                        if (this.currentMockServer?.id === serverId) {
                            this.selectMockServer(this.currentMockServer);
                        }
                        this.showMockEndpointModal = false;
                        this.editingMockEndpoint = null;
                        this.editingMockServer = null;
                        toastr.success(isEditing ? 'Endpoint updated' : 'Endpoint created');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error saving endpoint');
                    });
                },

                deleteMockEndpoint(server, endpoint) {
                    if (!confirm('Delete endpoint? This will delete all responses.')) return;
                    
                    axios.delete(`/api/mock-servers/${server.id}/endpoints/${endpoint.id}`)
                        .then(() => {
                            if (server.endpoints) {
                                server.endpoints = server.endpoints.filter(e => e.id !== endpoint.id);
                            }
                            if (this.currentMockEndpoint?.id === endpoint.id) {
                                this.currentMockEndpoint = null;
                            }
                            toastr.success('Endpoint deleted');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error deleting endpoint');
                        });
                },

                openMockResponseModal(server, endpoint, response = null) {
                    if (!server || !endpoint) {
                        toastr.error('Server or endpoint not found');
                        return;
                    }
                    this.editingMockResponse = response || null;
                    this.editingMockServer = server;
                    this.editingMockEndpoint = endpoint;
                    if (response) {
                        this.newMockResponseName = response.name;
                        this.newMockResponseStatusCode = response.status_code;
                        this.newMockResponseHeaders = response.headers || {};
                        const headersList = this.objToKeyValueList(response.headers || {});
                        this.newMockResponseHeadersList = headersList.length > 0 ? headersList : [{ key: '', value: '' }];
                        this.newMockResponseBody = response.body || '';
                        this.newMockResponseIsDefault = response.is_default || false;
                        this.newMockResponseConditions = response.conditions || [];
                        this.newMockResponseDelay = response.delay || 0;
                        this.newMockResponseOrder = response.order || 0;
                    } else {
                        this.newMockResponseName = '';
                        this.newMockResponseStatusCode = 200;
                        this.newMockResponseHeaders = {};
                        this.newMockResponseHeadersList = [{ key: 'Content-Type', value: 'application/json' }];
                        this.newMockResponseBody = '';
                        this.newMockResponseIsDefault = false;
                        this.newMockResponseConditions = [];
                        this.newMockResponseDelay = 0;
                        this.newMockResponseOrder = 0;
                    }
                    this.showMockResponseModal = true;
                },

                submitMockResponse() {
                    if (!this.newMockResponseName) {
                        toastr.error('Response name is required');
                        return;
                    }

                    if (!this.editingMockServer || !this.editingMockServer.id || !this.editingMockEndpoint || !this.editingMockEndpoint.id) {
                        toastr.error('Server or endpoint not selected');
                        return;
                    }

                    // Convert headers list to object (filter out empty keys)
                    const headersObj = {};
                    this.newMockResponseHeadersList.forEach(header => {
                        const key = header.key ? header.key.trim() : '';
                        if (key) {
                            headersObj[key] = header.value || '';
                        }
                    });

                    const payload = {
                        name: this.newMockResponseName,
                        status_code: this.newMockResponseStatusCode,
                        headers: headersObj,
                        body: this.newMockResponseBody,
                        is_default: this.newMockResponseIsDefault,
                        conditions: this.newMockResponseConditions,
                        delay: this.newMockResponseDelay,
                        order: this.newMockResponseOrder
                    };

                    const isEditing = !!this.editingMockResponse;
                    const serverId = this.editingMockServer.id;
                    const endpointId = this.editingMockEndpoint.id;

                    const promise = isEditing
                        ? axios.put(`/api/mock-servers/${serverId}/endpoints/${endpointId}/responses/${this.editingMockResponse.id}`, payload)
                        : axios.post(`/api/mock-servers/${serverId}/endpoints/${endpointId}/responses`, payload);

                    promise.then(() => {
                        if (this.currentMockEndpoint && this.currentMockEndpoint.id === endpointId) {
                            axios.get(`/api/mock-servers/${serverId}/endpoints/${endpointId}`)
                                .then(res => {
                                    this.currentMockEndpoint = res.data;
                                });
                        }
                        this.showMockResponseModal = false;
                        this.editingMockResponse = null;
                        this.editingMockEndpoint = null;
                        this.editingMockServer = null;
                        toastr.success(isEditing ? 'Response updated' : 'Response created');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error saving response');
                    });
                },

                deleteMockResponse(server, endpoint, response) {
                    if (!confirm('Delete response?')) return;
                    
                    axios.delete(`/api/mock-servers/${server.id}/endpoints/${endpoint.id}/responses/${response.id}`)
                        .then(() => {
                            if (endpoint.responses) {
                                endpoint.responses = endpoint.responses.filter(r => r.id !== response.id);
                            }
                            if (this.currentMockEndpoint?.id === endpoint.id) {
                                axios.get(`/api/mock-servers/${server.id}/endpoints/${endpoint.id}`)
                                    .then(res => {
                                        this.currentMockEndpoint = res.data;
                                    });
                            }
                            toastr.success('Response deleted');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error deleting response');
                        });
                },

                addMockResponseHeader() {
                    this.newMockResponseHeadersList.push({ key: '', value: '' });
                },

                removeMockResponseHeader(index) {
                    this.newMockResponseHeadersList.splice(index, 1);
                },

                formatMockResponseBody(textarea) {
                    try {
                        const parsed = JSON.parse(textarea.value);
                        const formatted = JSON.stringify(parsed, null, 2);
                        textarea.value = formatted;
                        this.newMockResponseBody = formatted;
                    } catch(e) {
                        // Invalid JSON, keep as is
                    }
                },

                addMockResponseCondition() {
                    this.newMockResponseConditions.push({
                        target: 'query',
                        key: '',
                        operator: '=',
                        value: ''
                    });
                },

                removeMockResponseCondition(index) {
                    this.newMockResponseConditions.splice(index, 1);
                },

                openMockServerShareModal(server) {
                    this.sharingMockServer = server;
                    this.shareEmail = '';
                    this.sharePermission = 'view';
                    axios.get(`/api/mock-servers/${server.id}/permissions`)
                        .then(res => {
                            this.mockServerPermissions = res.data;
                        })
                        .catch(err => {
                            console.error('Error fetching permissions:', err);
                            this.mockServerPermissions = [];
                        });
                    this.showMockServerShareModal = true;
                },

                shareMockServer() {
                    if (!this.shareEmail) {
                        toastr.error('Email is required');
                        return;
                    }

                    axios.post(`/api/mock-servers/${this.sharingMockServer.id}/permissions`, {
                        email: this.shareEmail,
                        permission: this.sharePermission
                    })
                    .then(() => {
                        this.openMockServerShareModal(this.sharingMockServer);
                        toastr.success('Mock server shared');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error sharing mock server');
                    });
                },

                revokeMockServerPermission(permission) {
                    axios.delete(`/api/mock-servers/${this.sharingMockServer.id}/permissions/${permission.id}`)
                        .then(() => {
                            this.openMockServerShareModal(this.sharingMockServer);
                            toastr.success('Permission revoked');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error revoking permission');
                        });
                },

                getMockServerUrl(server) {
                    return `${this.appUrl}/api/mock/${server.uuid}`;
                },

                fetchEnvironments() {
                    return axios.get(`/api/environments`)
                        .then(res => {
                            this.environments = res.data;
                            
                            // Load Local Environments
                            try {
                                const localEnvs = JSON.parse(localStorage.getItem('postman_local_environments') || '[]');
                                if (Array.isArray(localEnvs)) {
                                    this.environments = [...this.environments, ...localEnvs];
                                }
                            } catch (e) {
                                console.error('Error loading local environments', e);
                            }
                        });
                },

                createEnvironment() {
                    this.newEnvironmentName = '';
                    this.newEnvironmentIsLocal = false;
                    this.editingEnvironment = null; // Ensure we are in create mode
                    this.showEnvironmentModal = true;
                },

                editEnvironment(env) {
                    this.newEnvironmentName = env.name;
                    this.newEnvironmentIsLocal = !!env.is_local;
                    this.editingEnvironment = env;
                    this.showEnvironmentModal = true;
                },

                submitEnvironment() {
                    if (!this.newEnvironmentName) {
                         toastr.error('Name is required');
                         return;
                    }

                    if (this.editingEnvironment) {
                        // Update Existing
                        if (this.editingEnvironment.is_local) {
                            // Local Update
                            this.editingEnvironment.name = this.newEnvironmentName;
                            // Note: We don't allow changing is_local status after creation to avoid complexity
                            this.saveLocalEnvironments();
                            toastr.success('Local Environment updated');
                        } else {
                            // Server Update
                            axios.put(`/api/environments/${this.editingEnvironment.id}`, { name: this.newEnvironmentName })
                                .then(res => {
                                    this.editingEnvironment.name = res.data.name;
                                    toastr.success('Environment updated');
                                })
                                .catch(err => toastr.error('Error updating environment'));
                        }
                        this.showEnvironmentModal = false;
                        this.editingEnvironment = null;
                        return;
                    }

                    if (this.newEnvironmentIsLocal) {
                        // Create Local
                        const newEnv = {
                            id: 'local_' + Date.now(),
                            name: this.newEnvironmentName,
                            is_local: true,
                            variables: []
                        };
                        this.environments.push(newEnv);
                        this.saveLocalEnvironments();
                        this.selectEnvironmentForEdit(newEnv);
                        toastr.success('Local Environment created');
                        this.showEnvironmentModal = false;
                    } else {
                        // Create Server
                        axios.post(`/api/environments`, { name: this.newEnvironmentName })
                            .then(res => {
                                this.environments.push({...res.data, variables: []});
                                this.selectEnvironmentForEdit(this.environments[this.environments.length - 1]);
                                toastr.success('Environment created');
                                this.showEnvironmentModal = false;
                            })
                            .catch(err => toastr.error('Error creating environment'));
                    }
                },
                
                saveLocalEnvironments() {
                    const localEnvs = this.environments.filter(e => e.is_local);
                    localStorage.setItem('postman_local_environments', JSON.stringify(localEnvs));
                },

                exportEnvironment(env) {
                    if (env.is_local) return; // Disabled for local

                    const exportData = {
                        id: env.id,
                        name: env.name,
                        values: env.variables.map(v => ({
                            key: v.key,
                            value: v.value,
                            type: "default",
                            enabled: true
                        })),
                        _postman_variable_scope: "environment",
                        _postman_exported_at: new Date().toISOString(),
                        _postman_exported_using: "PostmanClone"
                    };

                    const blob = new Blob([JSON.stringify(exportData, null, 4)], { type: 'application/json' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `${env.name}.postman_environment.json`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                },

                importEnvironment() {
                    if (!this.importEnvironmentFile) return;
                    this.importingEnvironment = true;

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        try {
                            const json = JSON.parse(e.target.result);
                            const name = json.name || 'Imported Environment';
                            const variables = (json.values || []).map(v => ({
                                key: v.key,
                                value: v.value,
                                is_secret: false
                            }));

                            // Create on Server
                            axios.post(`/api/environments`, { name })
                                .then(res => {
                                    const newEnv = res.data;
                                    // Update with variables
                                    axios.put(`/api/environments/${newEnv.id}`, {
                                        name: newEnv.name,
                                        variables: variables
                                    })
                                    .then(res2 => {
                                        this.environments.push({...res2.data, variables: res2.data.variables || []});
                                        toastr.success('Environment imported successfully');
                                        this.showImportEnvironmentModal = false;
                                        this.importEnvironmentFile = null;
                                        this.importingEnvironment = false;
                                    });
                                })
                                .catch(err => {
                                    toastr.error('Error importing environment');
                                    this.importingEnvironment = false;
                                });

                        } catch (err) {
                            toastr.error('Invalid JSON file');
                            this.importingEnvironment = false;
                        }
                    };
                    reader.readAsText(this.importEnvironmentFile);
                },

                cloneEnvironment(env) {
                    if (env.is_local) return; // Disabled for local
                    
                    if (!confirm(`Clone environment "${env.name}"?`)) return;

                    const newName = `${env.name} Copy`;
                    const variables = (env.variables || []).map(v => ({
                        key: v.key,
                        value: v.value,
                        is_secret: v.is_secret
                    }));

                    axios.post(`/api/environments`, { name: newName })
                        .then(res => {
                            const newEnv = res.data;
                            axios.put(`/api/environments/${newEnv.id}`, {
                                name: newName,
                                variables: variables
                            })
                            .then(res2 => {
                                this.environments.push({...res2.data, variables: res2.data.variables});
                                toastr.success('Environment cloned');
                            });
                        })
                        .catch(err => toastr.error('Error cloning environment'));
                },

                selectEnvironmentForEdit(env) {
                    this.editingEnvironment = env;
                    this.activeMainView = 'environment_settings';
                },

                updateEnvironment(env) { // Called when saving variables or renaming from settings (if applicable)
                     if (env.is_local) {
                         this.saveLocalEnvironments();
                         toastr.success('Local Environment saved');
                         return;
                     }

                    axios.put(`/api/environments/${env.id}`, { 
                        name: env.name,
                        variables: env.variables
                    })
                    .then(res => {
                        // Update local variables with response (to get new IDs)
                        if (res.data.variables) {
                            env.variables = res.data.variables;
                        }
                        toastr.success('Environment updated');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error updating environment');
                    });
                },

                deleteEnvironment(env) {
                    if (confirm('Delete environment?')) {
                        if (env.is_local) {
                            this.environments = this.environments.filter(e => e.id !== env.id);
                            this.saveLocalEnvironments();
                            if (this.editingEnvironment?.id === env.id) {
                                this.editingEnvironment = null;
                                this.activeMainView = 'request';
                            }
                            if (this.currentEnvironmentId == env.id) this.currentEnvironmentId = '';
                            toastr.success('Local Environment deleted');
                            return;
                        }

                        axios.delete(`/api/environments/${env.id}`)
                            .then(() => {
                                this.environments = this.environments.filter(e => e.id !== env.id);
                                if (this.editingEnvironment?.id === env.id) {
                                    this.editingEnvironment = null;
                                    this.activeMainView = 'request';
                                }
                                if (this.currentEnvironmentId == env.id) this.currentEnvironmentId = '';
                            });
                    }
                },

                deleteCollection(collection) {
                    if (!confirm('Delete collection? This will delete all folders and requests inside it.')) return;
                    
                    axios.delete(`/api/workspaces/${this.workspaceId}/collections/${collection.id}`)
                        .then(() => {
                            // Remove from collections array recursively
                            const removeFromArray = (items, id) => {
                                for (let i = items.length - 1; i >= 0; i--) {
                                    if (items[i].id === id) {
                                        items.splice(i, 1);
                                        return true;
                                    }
                                    if (items[i].all_children && removeFromArray(items[i].all_children, id)) {
                                        return true;
                                    }
                                }
                                return false;
                            };
                            removeFromArray(this.collections, collection.id);
                            
                            // Clear current request if it was in this collection
                            if (this.currentRequest && this.currentRequest.collection_id === collection.id) {
                                this.currentRequest = null;
                            }
                            toastr.success('Collection deleted');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error deleting collection');
                        });
                },

                deleteRequest(request) {
                    if (!confirm('Delete request?')) return;
                    
                    axios.delete(`/api/collections/${request.collection_id}/requests/${request.id}`)
                        .then(() => {
                            // Remove from the collection's requests array
                            const findAndRemove = (items) => {
                                for (let item of items) {
                                    if (item.requests) {
                                        const index = item.requests.findIndex(r => r.id === request.id);
                                        if (index !== -1) {
                                            item.requests.splice(index, 1);
                                            return true;
                                        }
                                    }
                                    if (item.all_children && findAndRemove(item.all_children)) {
                                        return true;
                                    }
                                }
                                return false;
                            };
                            findAndRemove(this.collections);
                            
                            // Clear current request if it was deleted
                            if (this.currentRequest?.id === request.id) {
                                this.currentRequest = null;
                            }
                            toastr.success('Request deleted');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error deleting request');
                        });
                },

                addVariable(env) {
                    if (!env.variables) env.variables = [];
                    const newVar = { tempId: Date.now(), key: '', value: '', is_secret: false, environment_id: env.id };
                    env.variables.push(newVar);
                    
                    if (env.is_local) {
                        this.saveLocalEnvironments();
                    }
                },

                saveVariable(env, variable) {
                    if (env.is_local) {
                        this.saveLocalEnvironments();
                        // mimicking API response behavior
                        if (!variable.id) variable.id = 'local_var_' + Date.now();
                        toastr.success('Variable saved locally');
                        return;
                    }

                    const payload = { ...variable, environment_id: env.id };
                    if (variable.id) {
                        axios.put(`/api/variables/${variable.id}`, payload);
                    } else {
                        axios.post(`/api/variables`, payload)
                            .then(res => {
                                Object.assign(variable, res.data);
                                delete variable.tempId;
                            });
                    }
                },

                deleteVariable(env, variable) {
                    if (variable.id) {
                        axios.delete(`/api/variables/${variable.id}`)
                            .then(() => {
                                env.variables = env.variables.filter(v => v !== variable);
                            });
                    } else {
                        env.variables = env.variables.filter(v => v !== variable);
                    }
                },

                // History Methods
                fetchHistory() {
                    axios.get('/api/history', {
                        params: {
                            workspace_id: this.workspaceId
                        }
                    })
                    .then(res => {
                        this.history = res.data;
                    })
                    .catch(err => {
                        console.error('Error fetching history:', err);
                        toastr.error('Failed to load history');
                    });
                },

                loadHistoryItem(log) {
                    let bodyData = log.request_body || '';
                    
                    // Determine if we should default to form-data or json view
                    let defaultBodyType = 'form-data'; // Default to form-data view
                    const contentType = Object.entries(log.request_headers || {}).find(([key]) => 
                        key.toLowerCase() === 'content-type'
                    );
                    
                    // If no body data, set to none
                    if (!bodyData) {
                        defaultBodyType = 'none';
                    }
                    
                    // Create a new request tab from history
                    const historyRequest = {
                        id: `history_${log.id}`,
                        name: `${log.method} ${new URL(log.url).pathname}`,
                        method: log.method,
                        url: log.url,
                        headers: log.request_headers || {},
                        body: bodyData, // Keep JSON data for switching views
                        body_type: defaultBodyType,
                        params: [],
                        path_variables: {},
                        auth_type: 'none',
                        auth_data: {},
                        saved_responses: [],
                        collection_id: null,
                        isHistoryItem: true
                    };

                    // Convert headers to list format
                    historyRequest.headers_list = Object.entries(log.request_headers || {}).map(([key, value]) => ({
                        enabled: true,
                        key,
                        value
                    }));
                    historyRequest.headers_list.push({ enabled: true, key: '', value: '' });

                    // Set params_list
                    historyRequest.params_list = [{ enabled: true, key: '', value: '' }];
                    
                    // Parse body data to form-data fields
                    if (bodyData) {
                        try {
                            // Try to parse as JSON first
                            const parsedData = JSON.parse(bodyData);
                            
                            if (Array.isArray(parsedData)) {
                                // Array format: [{key: "name", value: "John"}]
                                historyRequest.body_form_data_list = parsedData.map(item => ({
                                    enabled: true,
                                    key: item.key || item.name || '',
                                    value: item.value || '',
                                    type: item.type || 'text'
                                }));
                            } else if (typeof parsedData === 'object' && parsedData !== null) {
                                // Object format: {name: "John", email: "test@example.com"}
                                historyRequest.body_form_data_list = Object.entries(parsedData).map(([key, value]) => ({
                                    enabled: true,
                                    key,
                                    value: typeof value === 'object' ? JSON.stringify(value) : String(value),
                                    type: typeof value === 'object' ? 'json' : 'text'
                                }));
                            } else {
                                historyRequest.body_form_data_list = [{ enabled: true, key: '', value: '', type: 'text' }];
                            }
                        } catch (e) {
                            // If not JSON, try URL-encoded format
                            if (bodyData.includes('=') && bodyData.includes('&')) {
                                const params = new URLSearchParams(bodyData);
                                historyRequest.body_form_data_list = Array.from(params.entries()).map(([key, value]) => ({
                                    enabled: true,
                                    key,
                                    value,
                                    type: 'text'
                                }));
                            } else {
                                // Plain text, leave empty form-data
                                historyRequest.body_form_data_list = [{ enabled: true, key: '', value: '', type: 'text' }];
                            }
                        }
                        historyRequest.body_form_data_list.push({ enabled: true, key: '', value: '', type: 'text' });
                    } else {
                        historyRequest.body_form_data_list = [{ enabled: true, key: '', value: '', type: 'text' }];
                    }

                    // Load request (stay on history tab)
                    this.selectRequest(historyRequest);

                    // Load the response if available
                    if (log.response_body) {
                        this.response = {
                            status_code: log.status_code,
                            duration_ms: log.duration_ms,
                            size_bytes: log.size_bytes,
                            response_headers: log.response_headers || {},
                            response_body: log.response_body,
                            error_message: log.error_message
                        };
                        this.activeResponseTab = 'body';
                    }
                },

                clearHistory() {
                    if (!confirm('Are you sure you want to clear all history?')) {
                        return;
                    }

                    axios.delete('/api/history/clear', {
                        params: {
                            workspace_id: this.workspaceId
                        }
                    })
                    .then(() => {
                        this.history = [];
                        toastr.success('History cleared');
                    })
                    .catch(err => {
                        console.error('Error clearing history:', err);
                        toastr.error('Failed to clear history');
                    });
                },

                formatHistoryTime(timestamp) {
                    const date = new Date(timestamp);
                    const now = new Date();
                    const diff = now - date;
                    
                    const seconds = Math.floor(diff / 1000);
                    const minutes = Math.floor(seconds / 60);
                    const hours = Math.floor(minutes / 60);
                    const days = Math.floor(hours / 24);
                    
                    if (seconds < 60) return 'Just now';
                    if (minutes < 60) return `${minutes}m ago`;
                    if (hours < 24) return `${hours}h ago`;
                    if (days < 7) return `${days}d ago`;
                    
                    return date.toLocaleDateString();
                },

                statusBorderColor(status) {
                    if (!status) return 'border-gray-600';
                    if (status >= 200 && status < 300) return 'border-green-500';
                    if (status >= 300 && status < 400) return 'border-blue-500';
                    if (status >= 400 && status < 500) return 'border-yellow-500';
                    return 'border-red-500';
                },

                selectRequest(req) {
                    let bodyObj = req.body;
                    if (req.body_type === 'form-data' && typeof req.body === 'string') {
                        try {
                            bodyObj = JSON.parse(req.body);
                        } catch(e) {
                            bodyObj = [];
                        }
                    }

                    // Check if already open
                    const existing = this.openRequests.find(r => r.id === req.id);
                    if (existing) {
                        this.activeRequestId = req.id;
                        this.currentRequest = existing;
                    } else {
                        const newReq = {
                            ...req,
                            body: (req.body_type === 'form-data') ? '' : req.body,
                            params_list: this.objToKeyValueList(req.params),
                            headers_list: this.objToKeyValueList(req.headers),
                            body_form_data_list: (req.body_type === 'form-data') 
                                ? this.objToKeyValueList(bodyObj) 
                                : [{ key: '', value: '', enabled: true, type: 'text' }]
                        };
                        
                        // Ensure at least one empty row at the end
                        const ensureEmpty = (list, type = 'text') => {
                            if (!list.length || list[list.length - 1].key !== '' || list[list.length - 1].value !== '') {
                                list.push({ key: '', value: '', enabled: true, type });
                            }
                        };

                        ensureEmpty(newReq.params_list);
                        ensureEmpty(newReq.headers_list);
                        ensureEmpty(newReq.body_form_data_list);

                        this.openRequests.push(newReq);
                        this.activeRequestId = req.id;
                        this.currentRequest = newReq;
                    }

                    this.response = null;
                    this.activeMainView = 'request';
                },

                closeRequestTab(reqId) {
                    const index = this.openRequests.findIndex(r => r.id === reqId);
                    if (index === -1) return;

                    this.openRequests.splice(index, 1);

                    if (this.activeRequestId === reqId) {
                        if (this.openRequests.length > 0) {
                            // Switch to the last opened request or the one before the closed one
                            const newActive = this.openRequests[Math.max(0, index - 1)];
                            this.activeRequestId = newActive.id;
                            this.currentRequest = newActive;
                        } else {
                            this.activeRequestId = null;
                            this.currentRequest = null;
                        }
                    }
                },

                handleTabContextMenu(e, reqId) {
                    e.preventDefault();
                    this.tabContextMenu.show = true;
                    this.tabContextMenu.x = e.clientX;
                    this.tabContextMenu.y = e.clientY;
                    this.tabContextMenu.reqId = reqId;
                },

                closeAllRightTabs(reqId) {
                    const index = this.openRequests.findIndex(r => r.id === reqId);
                    if (index === -1) return;
                    
                    const toRemove = this.openRequests.slice(index + 1);
                    toRemove.forEach(req => this.closeRequestTab(req.id));
                    this.tabContextMenu.show = false;
                },

                closeAllLeftTabs(reqId) {
                    const index = this.openRequests.findIndex(r => r.id === reqId);
                    if (index === -1) return;
                    
                    const toRemove = this.openRequests.slice(0, index);
                    toRemove.forEach(req => this.closeRequestTab(req.id));
                    this.tabContextMenu.show = false;
                },

                closeOtherTabs(reqId) {
                    const toRemove = this.openRequests.filter(r => r.id !== reqId);
                    toRemove.forEach(req => this.closeRequestTab(req.id));
                    this.tabContextMenu.show = false;
                },

                closeAllTabs() {
                    this.openRequests = [];
                    this.activeRequestId = null;
                    this.currentRequest = null;
                    this.tabContextMenu.show = false;
                },

                switchRequestTab(reqId) {
                    const req = this.openRequests.find(r => r.id === reqId);
                    if (req) {
                        this.activeRequestId = reqId;
                        this.currentRequest = req;
                        this.activeMainView = 'request';
                    }
                },

                expandTreeToRequest(reqId, select = false) {
                    const expandToRequest = (items, id) => {
                        for (const item of items) {
                            // Check if request is in this collection
                            if (item.requests && item.requests.some(r => r.id == id)) {
                                item.expanded = true;
                                return item.requests.find(r => r.id == id);
                            }
                            
                            // Check children
                            if (item.all_children && item.all_children.length > 0) {
                                const found = expandToRequest(item.all_children, id);
                                if (found) {
                                    item.expanded = true;
                                    return found;
                                }
                            }
                        }
                        return null;
                    };

                    const foundRequest = expandToRequest(this.collections, reqId);
                    
                    if (foundRequest && select) {
                        this.selectRequest(foundRequest);
                    }
                },

                saveRequest() {
                    if (!this.currentRequest) return;
                    
                    const payload = {
                        ...this.currentRequest,
                        params: this.keyValueListToObj(this.currentRequest.params_list, true),
                        headers: this.keyValueListToObj(this.currentRequest.headers_list, true),
                        body: this.currentRequest.body_type === 'form-data' 
                            ? this.keyValueListToObj(this.currentRequest.body_form_data_list, true)
                            : this.currentRequest.body
                    };

                    axios.put(`/api/collections/${this.currentRequest.collection_id}/requests/${this.currentRequest.id}`, payload)
                        .then(res => {
                            toastr.success('Request saved');
                            // Helper to save current expansion states before refresh if needed, 
                            // but user specifically asked for "opened request related collection focused"
                            // so we will just enforce expansion path to the current request.
                            const currentReqId = this.currentRequest.id;
                            
                            this.fetchCollections().then(() => {
                                this.expandTreeToRequest(currentReqId);
                            });
                        });
                },

                            // 2. Execute the request (client-side)
                            this.executeClientSideRequest();
                        })
                        .catch(err => {
                            toastr.error('Failed to log request: ' + (err.response?.data?.message || err.message));
                            this.isLoading = false;
                        });
                },

                executeRequest() {
                    this.isLoading = true;
                    this.response = null;
                    
                    // For history items, skip server call and execute directly
                    if (this.currentRequest.isHistoryItem) {
                        this.executeClientSideRequest();
                        return;
                    }

                    // Check if current environment is Local (Production)
                    const currentEnv = this.environments.find(e => e.id == this.currentEnvironmentId);
                    const isLocalEnv = currentEnv && currentEnv.is_local;
                    
                    if (isLocalEnv) {
                        // Skip server logging for Local/Production environments
                        this.executeClientSideRequest();
                        return;
                    }
                    
                    let payload;
                    let headers = {
                        'Content-Type': 'application/json'
                    };

                    if (this.currentRequest.body_type === 'form-data') {
                        payload = new FormData();
                        payload.append('name', this.currentRequest.name);
                        payload.append('method', this.currentRequest.method);
                        payload.append('url', this.currentRequest.url);
                        payload.append('body_type', 'form-data');
                        payload.append('environment_id', this.currentEnvironmentId);
                        
                        // Add params and headers as JSON strings
                        payload.append('params', JSON.stringify(this.keyValueListToObj(this.currentRequest.params_list)));
                        payload.append('headers', JSON.stringify(this.keyValueListToObj(this.currentRequest.headers_list)));
                        
                        // Add form-data fields
                        this.currentRequest.body_form_data_list.forEach((field, index) => {
                            if (field.enabled && field.key) {
                                if (field.type === 'file' && field.file) {
                                    payload.append(`body_files[${field.key}]`, field.file);
                                } else {
                                    payload.append(`body[${field.key}]`, field.value);
                                }
                            }
                        });
                        headers = { 'Content-Type': 'multipart/form-data' };
                    } else {
                        payload = {
                            ...this.currentRequest,
                            params: this.keyValueListToObj(this.currentRequest.params_list),
                            headers: this.keyValueListToObj(this.currentRequest.headers_list),
                            body: this.currentRequest.body,
                            environment_id: this.currentEnvironmentId
                        };
                    }

                    // 1. Log the request first (server-side)
                    if (payload instanceof FormData) {
                        payload.append('log_only', 'true');
                    } else {
                        payload.log_only = true;
                    }

                    axios.post(`/api/execute/${this.currentRequest.id}`, payload, { headers })
                        .then(logRes => {
                            // 2. Execute the request (client-side)
                            this.executeClientSideRequest();
                        })
                        .catch(err => {
                            toastr.error('Failed to log request: ' + (err.response?.data?.message || err.message));
                            this.isLoading = false;
                        });
                },

                resolveString(str) {
                    if (!str) return '';
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (!env || !env.variables) return str;

                    return str.replace(/\{\{(.+?)\}\}/g, (match, key) => {
                        const variable = env.variables.find(v => v.key === key.trim());
                        return variable ? variable.value : ''; // Replace with empty string if not found
                    });
                },

                executeClientSideRequest() {
                    this.performRequest(this.currentRequest)
                        .then(response => {
                            this.response = response;
                            this.$nextTick(() => {
                                Prism.highlightAll();
                            });
                        })
                        .finally(() => {
                            this.isLoading = false;
                        });
                },

                performRequest(req) {
                    return new Promise((resolve, reject) => {
                        const method = req.method;
                        let url = this.resolveString(req.url);
                        
                        // Append query params
                        // Use provided params object or convert list
                        const params = req.params || this.keyValueListToObj(req.params_list);
                        
                        const queryString = new URLSearchParams();
                        Object.entries(params).forEach(([key, value]) => {
                            queryString.append(this.resolveString(key), this.resolveString(value));
                        });
                        if (queryString.toString()) {
                            url += (url.includes('?') ? '&' : '?') + queryString.toString();
                        }

                        // Prepare Headers
                        const headers = {};
                        const headerObj = req.headers || this.keyValueListToObj(req.headers_list);
                        Object.entries(headerObj).forEach(([key, value]) => {
                            headers[this.resolveString(key)] = this.resolveString(value);
                        });

                        // Prepare Body
                        let data = null;
                        if (method !== 'GET' && method !== 'HEAD') {
                            if (req.body_type === 'json') {
                                try {
                                    const resolvedBody = this.resolveString(req.body);
                                    data = JSON.parse(resolvedBody);
                                    // Ensure JSON content type if not set
                                    if (!Object.keys(headers).some(k => k.toLowerCase() === 'content-type')) {
                                        headers['Content-Type'] = 'application/json';
                                    }
                                } catch (e) {
                                    data = this.resolveString(req.body);
                                }
                            } else if (req.body_type === 'form-data') {
                                data = new FormData();
                                const formDataList = req.body_form_data_list || []; 
                                formDataList.forEach(field => {
                                    if (field.enabled && field.key) {
                                        const key = this.resolveString(field.key);
                                        if (field.type === 'file' && field.file) {
                                            data.append(key, field.file);
                                        } else {
                                            data.append(key, this.resolveString(field.value));
                                        }
                                    }
                                });
                                
                                // IMPORTANT: Remove Content-Type header if present to let browser set it with boundary
                                const contentTypeKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-type');
                                if (contentTypeKey) {
                                    delete headers[contentTypeKey];
                                }
                            }
                        }

                        const startTime = Date.now();

                        // Create a fresh axios instance to avoid base URL conflicts if any
                        const client = axios.create();

                        client({
                            method: method,
                            url: url,
                            headers: headers,
                            data: data,
                            responseType: 'arraybuffer', // Request raw bytes to prevent corruption
                            validateStatus: () => true // Resolve promise for all status codes
                        })
                        .then(res => {
                            const duration = Date.now() - startTime;
                            
                            // Decode for display (best effort)
                            const decoder = new TextDecoder('utf-8');
                            const textBody = decoder.decode(res.data);
                            
                            const response = {
                                status_code: res.status,
                                duration_ms: duration,
                                size_bytes: res.data.byteLength,
                                response_body: textBody, // For display
                                raw_body: res.data,      // For saving (ArrayBuffer)
                                response_headers: res.headers
                            };
                            resolve(response);
                        })
                        .catch(err => {
                            const response = {
                                status_code: 0,
                                response_body: 'Error: ' + err.message
                            };
                            resolve(response); // Resolve even on error to return the error state
                        });
                    });
                },

                // AI Test Feature
                startAiTest() {
                    const variants = this.generateTestVariants(this.currentRequest);
                    const count = variants.length;
                    
                    if (!confirm(`AI Test will run ${count} variants of this request (Happy Path, Missing Params, etc.) locally.\n\nDo you want to proceed?`)) {
                        return;
                    }

                    this.isLoading = true;
                    this.runAiTest(variants)
                        .finally(() => {
                            this.isLoading = false;
                        });
                },

                generateTestVariants(baseReq) {
                    const variants = [];
                    
                    // 1. Happy Path
                    variants.push({ ...baseReq, name: 'Happy Path', test_type: 'happy_path' });

                    // Helper to clone
                    const clone = (obj) => JSON.parse(JSON.stringify(obj));

                    // Fuzz Payloads
                    const payloads = {
                        invalidChars: "âœ¨_!@#$%^&*()_+{}|:\"<>?~`-=[]\\;',./_âœ¨",
                        longString: "A".repeat(1000),
                        nullByte: "null\0",
                        bool: "true",
                        numeric: "1234567890",
                        text: "invalid_text_input"
                    };

                    // 2. Params Fuzzing & Security
                    baseReq.params_list.forEach(p => {
                        if (!p.enabled) return;
                        
                        // Missing Param
                        const missing = clone(baseReq);
                        missing.params_list = missing.params_list.filter(item => item.key !== p.key);
                        missing.name = `Missing Param: ${p.key}`;
                        missing.test_type = 'missing_param';
                        variants.push(missing);

                        // Empty Param
                        const empty = clone(baseReq);
                        const target = empty.params_list.find(item => item.key === p.key);
                        if (target) target.value = '';
                        empty.name = `Empty Param: ${p.key}`;
                        empty.test_type = 'empty_param';
                        variants.push(empty);

                        // Type & Invalid Char Fuzzing
                        Object.entries(payloads).forEach(([pType, pVal]) => {
                             const fuzz = clone(baseReq);
                             const fTarget = fuzz.params_list.find(item => item.key === p.key);
                             if (fTarget) {
                                 // Smart swap for Type Fuzzing if it's the numeric check
                                 if (pType === 'numeric' && !isNaN(fTarget.value)) return; // skip if already numeric
                                 if (pType === 'text' && isNaN(fTarget.value)) return; // skip if already text
                                 
                                 fTarget.value = pVal;
                                 fuzz.name = `Fuzz (${pType}) Param: ${p.key}`;
                                 fuzz.test_type = `fuzz_${pType}`;
                                 variants.push(fuzz);
                             }
                        });
                        
                        // Security: SQL Injection
                        const sqli = clone(baseReq);
                        const sqliTarget = sqli.params_list.find(item => item.key === p.key);
                        if (sqliTarget) sqliTarget.value = "' OR '1'='1";
                        sqli.name = `SQLi Param: ${p.key}`;
                        sqli.test_type = 'security_sqli';
                        variants.push(sqli);

                        // Security: XSS
                        const xss = clone(baseReq);
                        const xssTarget = xss.params_list.find(item => item.key === p.key);
                        if (xssTarget) xssTarget.value = "<scr" + "ipt>alert(1)<\\/scr" + "ipt>";
                        xss.name = `XSS Param: ${p.key}`;
                        xss.test_type = 'security_xss';
                        variants.push(xss);
                    });

                    // 3. Header Fuzzing
                    baseReq.headers_list.forEach(h => {
                        if (!h.enabled) return;
                        
                        // Missing Header
                        const missing = clone(baseReq);
                        missing.headers_list = missing.headers_list.filter(item => item.key !== h.key);
                        missing.name = `Missing Header: ${h.key}`;
                        missing.test_type = 'missing_header';
                        variants.push(missing);

                        // Empty Header
                        const empty = clone(baseReq);
                        const target = empty.headers_list.find(item => item.key === h.key);
                        if (target) target.value = '';
                        empty.name = `Empty Header: ${h.key}`;
                        empty.test_type = 'empty_header';
                        variants.push(empty);

                        // Invalid Chars
                        const invalid = clone(baseReq);
                        const invTarget = invalid.headers_list.find(item => item.key === h.key);
                        if (invTarget) invTarget.value = payloads.invalidChars;
                        invalid.name = `Invalid Chars Header: ${h.key}`;
                        invalid.test_type = 'invalid_header';
                        variants.push(invalid);
                    });

                    // 4. Body Fuzzing (JSON)
                    if (baseReq.body_type === 'json') {
                         try {
                             const bodyObj = JSON.parse(baseReq.body);
                             
                             // Iterate top level keys
                             Object.keys(bodyObj).forEach(key => {
                                 // Missing Key
                                 const missing = clone(baseReq);
                                 const mBody = JSON.parse(missing.body);
                                 delete mBody[key];
                                 missing.body = JSON.stringify(mBody, null, 2);
                                 missing.name = `Body Missing: ${key}`;
                                 missing.test_type = 'body_missing';
                                 variants.push(missing);
                                 
                                 // Empty Value
                                 const empty = clone(baseReq);
                                 const eBody = JSON.parse(empty.body);
                                 eBody[key] = "";
                                 empty.body = JSON.stringify(eBody, null, 2);
                                 empty.name = `Body Empty: ${key}`;
                                 empty.test_type = 'body_empty';
                                 variants.push(empty);

                                 // Fuzz Payloads for JSON
                                 Object.entries(payloads).forEach(([pType, pVal]) => {
                                     const fuzz = clone(baseReq);
                                     const fBody = JSON.parse(fuzz.body);
                                     fBody[key] = pVal;
                                     fuzz.body = JSON.stringify(fBody, null, 2);
                                     fuzz.name = `Body Fuzz (${pType}): ${key}`;
                                     fuzz.test_type = `body_fuzz_${pType}`;
                                     variants.push(fuzz);
                                 });
                                 
                                 // Security: SQLi
                                 const sqli = clone(baseReq);
                                 const sBody = JSON.parse(sqli.body);
                                 sBody[key] = "' OR '1'='1";
                                 sqli.body = JSON.stringify(sBody, null, 2);
                                 sqli.name = `Body SQLi: ${key}`;
                                 sqli.test_type = 'security_sqli';
                                 variants.push(sqli);
                                 
                                 // Security: XSS
                                 const xss = clone(baseReq);
                                 const xBody = JSON.parse(xss.body);
                                 xBody[key] = "<scr" + "ipt>alert(1)<\\/scr" + "ipt>";
                                 xss.body = JSON.stringify(xBody, null, 2);
                                 xss.name = `Body XSS: ${key}`;
                                 xss.test_type = 'security_xss';
                                 variants.push(xss);
                             });
                         } catch(e) {}
                    }
                    
                    // 5. Body Fuzzing (Form Data)
                    if (baseReq.body_type === 'form-data') {
                        baseReq.body_form_data_list.forEach(p => {
                            if (!p.enabled || !p.key) return;

                            // Missing
                            const missing = clone(baseReq);
                            missing.body_form_data_list = missing.body_form_data_list.filter(item => item.key !== p.key);
                            missing.name = `Form Missing: ${p.key}`;
                            missing.test_type = 'form_missing';
                            variants.push(missing);

                            // Empty
                            const empty = clone(baseReq);
                            const item = empty.body_form_data_list.find(i => i.key === p.key);
                            if (item) item.value = '';
                            empty.name = `Form Empty: ${p.key}`;
                            empty.test_type = 'form_empty';
                            variants.push(empty);

                            // Payload Fuzzing
                            Object.entries(payloads).forEach(([pType, pVal]) => {
                                const fuzz = clone(baseReq);
                                const tfItem = fuzz.body_form_data_list.find(i => i.key === p.key);
                                if (tfItem) {
                                    tfItem.value = pVal;
                                    fuzz.name = `Form Fuzz (${pType}): ${p.key}`;
                                    fuzz.test_type = `form_fuzz_${pType}`;
                                    variants.push(fuzz);
                                }
                            });
                            
                             // Security: SQLi
                            const sqli = clone(baseReq);
                            const sqliItem = sqli.body_form_data_list.find(i => i.key === p.key);
                            if (sqliItem) sqliItem.value = "' OR '1'='1";
                            sqli.name = `Form SQLi: ${p.key}`;
                            sqli.test_type = 'security_sqli';
                            variants.push(sqli);

                            // Security: XSS
                            const xss = clone(baseReq);
                            const xssItem = xss.body_form_data_list.find(i => i.key === p.key);
                            if (xssItem) xssItem.value = "<scr" + "ipt>alert(1)<\\/scr" + "ipt>";
                            xss.name = `Form XSS: ${p.key}`;
                            xss.test_type = 'security_xss';
                            variants.push(xss);
                        });
                    }

                    return variants;
                },

                async runAiTest(variants) {
                    toastr.info('Starting AI Test...');
                    const results = [];
                    
                    for (const variant of variants) {
                        try {
                            const res = await this.performRequest(variant);
                            
                            // Custom Validation Logic
                            let passed = false;
                            let failureReason = '';
                            
                            if (res.status_code === 200) {
                                passed = true;
                                try {
                                    if (res.response_body) {
                                        const json = JSON.parse(res.response_body);
                                        if (json && typeof json.code !== 'undefined') {
                                            if (parseInt(json.code) !== 200) {
                                                passed = false;
                                                failureReason = `Data Code: ${json.code}`;
                                            }
                                        }
                                        if (json && json.error) {
                                            passed = false;
                                            failureReason = typeof json.error === 'string' ? json.error : 'API Error';
                                        }
                                    }
                                } catch (e) {}
                            } else {
                                failureReason = `HTTP ${res.status_code}`;
                            }

                            // Capture exact request details for logging
                            const reqHeaders = variant.headers || this.keyValueListToObj(variant.headers_list);
                            const reqBody = variant.body_type === 'form-data' 
                                ? JSON.stringify(this.keyValueListToObj(variant.body_form_data_list))
                                : variant.body;
                            
                            results.push({
                                variant: variant.name,
                                type: variant.test_type,
                                status: res.status_code,
                                is_passed: passed ? 'PASS' : 'FAIL',
                                failure_reason: failureReason,
                                duration: res.duration_ms,
                                size: res.size_bytes,
                                req_headers: JSON.stringify(reqHeaders),
                                req_body: reqBody,
                                response_snippet: res.response_body ? res.response_body.substring(0, 500).replace(/\n/g, ' ') : '', 
                                error: null
                            });
                        } catch (e) {
                             results.push({
                                variant: variant.name,
                                type: variant.test_type,
                                status: 0,
                                is_passed: 'FAIL',
                                failure_reason: 'Client Error',
                                duration: 0,
                                size: 0,
                                req_headers: '',
                                req_body: '',
                                response_snippet: '',
                                error: e.message
                            });
                        }
                        
                        await new Promise(r => setTimeout(r, 50));
                    }

                    this.downloadAiTestReport(results);
                    toastr.success('AI Test Completed. Report downloaded.');
                },

                downloadAiTestReport(results) {
                    const headers = ['Variant', 'Test Type', 'Status', 'Result', 'Reason', 'Duration (ms)', 'Size (bytes)', 'Req Headers', 'Req Body', 'Response Snippet', 'Error'];
                    
                    const csvRows = [];
                    csvRows.push(headers.join(','));
                    
                    results.forEach(row => {
                         const values = [
                             `"${row.variant}"`,
                             row.type,
                             row.status,
                             row.is_passed,
                             `"${row.failure_reason}"`,
                             row.duration,
                             row.size,
                             `"${(row.req_headers || '').replace(/"/g, '""')}"`,
                             `"${(row.req_body || '').replace(/"/g, '""')}"`,
                             `"${(row.response_snippet || '').replace(/"/g, '""')}"`,
                             `"${row.error || ''}"`
                         ];
                         csvRows.push(values.join(','));
                    });
                    
                    const csvContent = csvRows.join("\r\n");
                    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    
                    const link = document.createElement("a");
                    link.setAttribute("href", url);
                    link.setAttribute("download", `ai_test_report_${Date.now()}.csv`);
                    document.body.appendChild(link);
                    link.click();
                    
                    // Cleanup
                    setTimeout(() => {
                        document.body.removeChild(link);
                        URL.revokeObjectURL(url);
                    }, 100);
                },

                saveCurrentResponse() {
                    if (!this.response) return;
                    
                    const name = prompt('Enter a name for this example:', 'Example Response');
                    if (!name) return;

                    const payload = {
                        name: name,
                        status_code: this.response.status_code,
                        duration_ms: this.response.duration_ms,
                        size_bytes: typeof this.response.size_bytes === 'number' ? this.response.size_bytes : 0,
                        response_body: this.response.response_body,
                        response_headers: this.response.response_headers
                    };

                    axios.post(`/api/collections/${this.currentRequest.collection_id}/requests/${this.currentRequest.id}/responses`, payload)
                        .then(res => {
                            if (!this.currentRequest.saved_responses) {
                                this.currentRequest.saved_responses = [];
                            }
                            this.currentRequest.saved_responses.push(res.data);
                            toastr.success('Response saved as example');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error saving response');
                        });
                },

                deleteSavedResponse(responseId) {
                    if (!confirm('Delete this example?')) return;

                    axios.delete(`/api/collections/${this.currentRequest.collection_id}/requests/${this.currentRequest.id}/responses/${responseId}`)
                        .then(() => {
                            this.currentRequest.saved_responses = this.currentRequest.saved_responses.filter(r => r.id !== responseId);
                            toastr.success('Example deleted');
                        })
                        .catch(err => {
                            toastr.error('Error deleting example');
                        });
                },

                viewSavedResponse(savedRes) {
                    this.response = {
                        status_code: savedRes.status_code,
                        duration_ms: savedRes.duration_ms,
                        size_bytes: savedRes.size_bytes,
                        response_body: savedRes.response_body,
                        response_headers: savedRes.response_headers
                    };
                    this.activeResponseTab = 'body';
                    this.$nextTick(() => {
                        Prism.highlightAll();
                    });
                },

                clearResponse() {
                    this.response = null;
                },

                copyResponse() {
                    if (!this.response || !this.response.response_body) return;
                    
                    let content = this.response.response_body;
                    if (typeof content === 'object') {
                        content = JSON.stringify(content, null, 2);
                    }
                    
                    navigator.clipboard.writeText(content).then(() => {
                        toastr.success('Response copied to clipboard');
                    });
                },

                // Helpers for Key-Value List
                objToKeyValueList(obj) {
                    if (!obj) return [];
                    if (Array.isArray(obj)) return obj.map(item => ({ 
                        key: item.key, 
                        value: item.value, 
                        enabled: item.enabled !== undefined ? item.enabled : true, 
                        type: item.type || 'text' 
                    }));
                    return Object.entries(obj).map(([k, v]) => ({ 
                        key: k, 
                        value: (v && typeof v === 'object') ? v.value : v, 
                        enabled: true, 
                        type: (v && typeof v === 'object' && v.type) ? v.type : 'text' 
                    }));
                },

                keyValueListToObj(list, includeDisabled = false) {
                    if (includeDisabled) {
                        // Return array of objects to preserve order and disabled state
                        return list.filter(item => item.key && item.key.trim() !== '').map(item => ({
                            key: item.key,
                            value: item.value,
                            enabled: item.enabled,
                            type: item.type
                        }));
                    }

                    const obj = {};
                    list.forEach(item => {
                        if (item.enabled && item.key) {
                            if (item.type === 'file') {
                                obj[item.key] = { type: 'file', value: item.value };
                            } else {
                                obj[item.key] = item.value;
                            }
                        }
                    });
                    return obj;
                },

                addKeyValueRow(list) {
                    list.push({ key: '', value: '', enabled: true, type: 'text' });
                },

                handleAutoRow(list, index, el) {
                    if (index === list.length - 1 && el.value) {
                        this.addKeyValueRow(list);
                    }
                },

                removeKeyValueRow(list, index) {
                    list.splice(index, 1);
                    if (list.length === 0) {
                        list.push({ key: '', value: '', enabled: true });
                    }
                },

                updateUrlFromParams() {
                    if (!this.currentRequest) return;
                    
                    let url = this.currentRequest.url || '';
                    // Remove existing query string
                    const questionMarkIndex = url.indexOf('?');
                    let baseUrl = questionMarkIndex !== -1 ? url.substring(0, questionMarkIndex) : url;
                    
                    const params = this.currentRequest.params_list
                        .filter(p => p.enabled && p.key)
                        .map(p => `${encodeURIComponent(p.key)}=${encodeURIComponent(p.value)}`)
                        .join('&');
                        
                    if (params) {
                        this.currentRequest.url = `${baseUrl}?${params}`;
                    } else {
                        this.currentRequest.url = baseUrl;
                    }
                },

                // Renaming
                startRenamingCollection(collection) {
                    collection.isRenaming = true;
                    collection.newName = collection.name;
                    this.$nextTick(() => {
                        const el = document.getElementById(`rename-collection-${collection.id}`);
                        if (el) el.focus();
                    });
                },

                saveRenamedCollection(collection) {
                    if (!collection.newName || collection.newName === collection.name) {
                        collection.isRenaming = false;
                        return;
                    }
                    
                    axios.put(`/api/workspaces/${this.workspaceId}/collections/${collection.id}`, { name: collection.newName })
                        .then(res => {
                            collection.name = collection.newName;
                            collection.isRenaming = false;
                            toastr.success('Collection renamed');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error renaming collection');
                        });
                },

                startRenamingRequest(req) {
                    req.isRenaming = true;
                    req.newName = req.name;
                    this.$nextTick(() => {
                        const el = document.getElementById(`rename-request-${req.id}`);
                        if (el) el.focus();
                    });
                },

                saveRenamedRequest(req) {
                    if (!req.newName || req.newName === req.name) {
                        req.isRenaming = false;
                        return;
                    }

                    axios.put(`/api/collections/${req.collection_id}/requests/${req.id}`, { name: req.newName })
                        .then(res => {
                            req.name = req.newName;
                            req.isRenaming = false;
                            if (this.currentRequest && this.currentRequest.id === req.id) {
                                this.currentRequest.name = req.newName;
                            }
                            toastr.success('Request renamed');
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error renaming request');
                        });
                },

                // Tooltip / Variable Resolution
                resolveVariable(content) {
                    if (!content || !content.includes('{' + '{')) return content;
                    let resolved = content;
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (env && env.variables) {
                        env.variables.forEach(v => {
                            resolved = resolved.replace(new RegExp('\\{\\{' + v.key + '\\}\\}', 'g'), v.value);
                        });
                    }
                    return resolved;
                },

                // ... existing modal methods ...
                openCollectionModal() {
                    this.targetCollectionId = null;
                    this.newCollectionName = '';
                    this.showCollectionModal = true;
                },

                submitCollection() {
                    if (!this.newCollectionName) return;
                    axios.post(`/api/workspaces/${this.workspaceId}/collections`, { 
                        name: this.newCollectionName,
                        parent_id: this.targetCollectionId // Use targetCollectionId for sub-collections
                    })
                        .then(() => {
                            this.fetchCollections();
                            this.showCollectionModal = false;
                            this.targetCollectionId = null;
                            toastr.success('Collection created');
                        });
                },

                openSubCollectionModal(collection) {
                    this.targetCollectionId = collection.id;
                    this.newCollectionName = '';
                    this.showCollectionModal = true;
                },

                openRequestModal(collection) {
                    this.targetCollectionId = collection.id;
                    this.newRequestName = '';
                    this.newRequestMethod = 'GET';
                    this.showRequestModal = true;
                },

                openImportModal() {
                    this.importFile = null;
                    this.showImportModal = true;
                },

                importCollection() {
                    if (!this.importFile) return;
                    this.importing = true;
                    
                    const formData = new FormData();
                    formData.append('file', this.importFile);

                    axios.post(`/api/workspaces/${this.workspaceId}/import-collection`, formData, {
                        headers: { 'Content-Type': 'multipart/form-data' }
                    })
                    .then(res => {
                        toastr.success('Collection imported successfully');
                        this.fetchCollections();
                        this.showImportModal = false;
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Import failed');
                    })
                    .finally(() => {
                        this.importing = false;
                    });
                },

                submitRequest() {
                    if (!this.newRequestName) return;
                    axios.post(`/api/collections/${this.targetCollectionId}/requests`, { 
                        name: this.newRequestName, 
                        method: this.newRequestMethod 
                    }).then(() => {
                        this.fetchCollections();
                        this.showRequestModal = false;
                        toastr.success('Request created');
                    });
                },

                toggleCollection(collection) {
                    collection.expanded = !collection.expanded;
                },

                handleRequestDragStart(event, request) {
                    event.dataTransfer.setData('requestId', request.id);
                    event.dataTransfer.setData('sourceCollectionId', request.collection_id);
                    event.dataTransfer.effectAllowed = 'move';
                },

                handleRequestDrop(event, targetCollection) {
                    const requestId = event.dataTransfer.getData('requestId');
                    const sourceCollectionId = event.dataTransfer.getData('sourceCollectionId');
                    
                    if (!requestId || targetCollection.id == sourceCollectionId) return;

                    axios.put(`/api/collections/${sourceCollectionId}/requests/${requestId}`, {
                        collection_id: targetCollection.id
                    })
                    .then(() => {
                        this.fetchCollections();
                        toastr.success('Request moved');
                    })
                    .catch(err => {
                        toastr.error('Error moving request');
                    });
                },

                openShareModal(collection) {
                    this.sharingCollection = collection;
                    this.shareEmail = '';
                    this.sharePermission = 'view';
                    this.showShareModal = true;
                    this.fetchCollectionPermissions();
                },

                fetchCollectionPermissions() {
                    if (!this.sharingCollection) return;
                    axios.get(`/api/collections/${this.sharingCollection.id}/permissions`)
                        .then(res => {
                            this.collectionPermissions = res.data;
                        });
                },

                addCollectionPermission() {
                    if (!this.shareEmail) return;
                    axios.post(`/api/collections/${this.sharingCollection.id}/permissions`, {
                        email: this.shareEmail,
                        permission: this.sharePermission
                    })
                    .then(res => {
                        this.collectionPermissions.push(res.data);
                        this.shareEmail = '';
                        toastr.success('Permission added');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error adding permission');
                    });
                },

                removeCollectionPermission(perm) {
                    if (!confirm('Remove this user\'s access?')) return;
                    axios.delete(`/api/collections/${this.sharingCollection.id}/permissions/${perm.id}`)
                        .then(() => {
                            this.collectionPermissions = this.collectionPermissions.filter(p => p.id !== perm.id);
                            toastr.success('Permission removed');
                        });
                },

                methodColor(method) {
                    const colors = {
                        'GET': 'text-green-400',
                        'POST': 'text-yellow-400',
                        'PUT': 'text-blue-400',
                        'DELETE': 'text-red-400',
                        'PATCH': 'text-purple-400'
                    };
                    return colors[method] || 'text-gray-400';
                },

                generateCodeSnippet() {
                    if (!this.currentRequest) return '';
                    
                    switch(this.selectedCodeLanguage) {
                        case 'curl':
                            return this.generateCurlSnippet();
                        case 'php':
                            return this.generatePhpSnippet();
                        case 'javascript':
                            return this.generateJavaScriptSnippet();
                        case 'python':
                            return this.generatePythonSnippet();
                        default:
                            return this.generateCurlSnippet();
                    }
                },

                generateCurlSnippet() {
                    const method = this.currentRequest.method;
                    let url = this.resolveString(this.currentRequest.url);
                    
                    // Add query params to URL
                    const params = this.keyValueListToObj(this.currentRequest.params_list);
                    const queryString = new URLSearchParams();
                    Object.entries(params).forEach(([key, value]) => {
                        queryString.append(this.resolveString(key), this.resolveString(value));
                    });
                    if (queryString.toString()) {
                        url += (url.includes('?') ? '&' : '?') + queryString.toString();
                    }

                    let curlCommand = `curl --location '${url}'`;
                    
                    // Add method if not GET
                    if (method !== 'GET') {
                        curlCommand += ` \\\n  --request ${method}`;
                    }
                    
                    // Add headers
                    const headers = this.keyValueListToObj(this.currentRequest.headers_list);
                    Object.entries(headers).forEach(([key, value]) => {
                        const resolvedKey = this.resolveString(key);
                        const resolvedValue = this.resolveString(value);
                        curlCommand += ` \\\n  --header '${resolvedKey}: ${resolvedValue}'`;
                    });
                    
                    // Add body
                    if (method !== 'GET' && method !== 'HEAD') {
                        if (this.currentRequest.body_type === 'json' && this.currentRequest.body) {
                            const resolvedBody = this.resolveString(this.currentRequest.body);
                            curlCommand += ` \\\n  --data '${resolvedBody.replace(/'/g, "'\\''")}'`;
                        } else if (this.currentRequest.body_type === 'form-data') {
                            this.currentRequest.body_form_data_list.forEach(field => {
                                if (field.enabled && field.key) {
                                    const key = this.resolveString(field.key);
                                    const value = this.resolveString(field.value);
                                    if (field.type === 'file') {
                                        curlCommand += ` \\\n  --form '${key}=@/path/to/file'`;
                                    } else {
                                        curlCommand += ` \\\n  --form '${key}=${value}'`;
                                    }
                                }
                            });
                        }
                    }
                    
                    return curlCommand;
                },

                generatePhpSnippet() {
                    const method = this.currentRequest.method;
                    let url = this.resolveString(this.currentRequest.url);
                    
                    const params = this.keyValueListToObj(this.currentRequest.params_list);
                    const queryString = new URLSearchParams();
                    Object.entries(params).forEach(([key, value]) => {
                        queryString.append(this.resolveString(key), this.resolveString(value));
                    });
                    if (queryString.toString()) {
                        url += (url.includes('?') ? '&' : '?') + queryString.toString();
                    }

                    let phpCode = '<' + '?php\\n\\n$curl = curl_init();\\n\\ncurl_setopt_array($curl, [\\n  CURLOPT_URL => \'' + url + '\',\\n  CURLOPT_RETURNTRANSFER => true,\\n  CURLOPT_ENCODING => \'\',\\n  CURLOPT_MAXREDIRS => 10,\\n  CURLOPT_TIMEOUT => 0,\\n  CURLOPT_FOLLOWLOCATION => true,\\n  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,\\n  CURLOPT_CUSTOMREQUEST => \'' + method + '\',';
                    
                    const headers = this.keyValueListToObj(this.currentRequest.headers_list);
                    const headerArray = Object.entries(headers).map(([key, value]) => {
                        return `'${this.resolveString(key)}: ${this.resolveString(value)}'`;
                    });
                    
                    if (headerArray.length > 0) {
                        phpCode += `\n  CURLOPT_HTTPHEADER => [\n    ${headerArray.join(',\n    ')}\n  ],`;
                    }
                    
                    if (method !== 'GET' && method !== 'HEAD' && this.currentRequest.body_type === 'json' && this.currentRequest.body) {
                        const resolvedBody = this.resolveString(this.currentRequest.body);
                        phpCode += `\n  CURLOPT_POSTFIELDS => '${resolvedBody.replace(/'/g, "\\'")}',`;
                    }
                    
                    phpCode += `\n]);\n\n$response = curl_exec($curl);\n\ncurl_close($curl);\necho $response;`;
                    
                    return phpCode;
                },

                generateJavaScriptSnippet() {
                    const method = this.currentRequest.method;
                    let url = this.resolveString(this.currentRequest.url);
                    
                    const params = this.keyValueListToObj(this.currentRequest.params_list);
                    const queryString = new URLSearchParams();
                    Object.entries(params).forEach(([key, value]) => {
                        queryString.append(this.resolveString(key), this.resolveString(value));
                    });
                    if (queryString.toString()) {
                        url += (url.includes('?') ? '&' : '?') + queryString.toString();
                    }

                    const headers = this.keyValueListToObj(this.currentRequest.headers_list);
                    const headersObj = {};
                    Object.entries(headers).forEach(([key, value]) => {
                        headersObj[this.resolveString(key)] = this.resolveString(value);
                    });
                    
                    let jsCode = `fetch('${url}', {\n  method: '${method}',\n  headers: ${JSON.stringify(headersObj, null, 2)}`;
                    
                    if (method !== 'GET' && method !== 'HEAD' && this.currentRequest.body_type === 'json' && this.currentRequest.body) {
                        const resolvedBody = this.resolveString(this.currentRequest.body);
                        jsCode += `,\n  body: JSON.stringify(${resolvedBody})`;
                    }
                    
                    jsCode += `\n})\n.then(response => response.json())\n.then(data => console.log(data))\n.catch(error => console.error('Error:', error));`;
                    
                    return jsCode;
                },

                generatePythonSnippet() {
                    const method = this.currentRequest.method.toLowerCase();
                    let url = this.resolveString(this.currentRequest.url);
                    
                    const params = this.keyValueListToObj(this.currentRequest.params_list);
                    const queryString = new URLSearchParams();
                    Object.entries(params).forEach(([key, value]) => {
                        queryString.append(this.resolveString(key), this.resolveString(value));
                    });
                    if (queryString.toString()) {
                        url += (url.includes('?') ? '&' : '?') + queryString.toString();
                    }

                    let pythonCode = `import requests\n\nurl = "${url}"\n\n`;
                    
                    const headers = this.keyValueListToObj(this.currentRequest.headers_list);
                    if (Object.keys(headers).length > 0) {
                        pythonCode += `headers = {\n`;
                        Object.entries(headers).forEach(([key, value], index, array) => {
                            const comma = index < array.length - 1 ? ',' : '';
                            pythonCode += `  "${this.resolveString(key)}": "${this.resolveString(value)}"${comma}\n`;
                        });
                        pythonCode += `}\n\n`;
                    }
                    
                    if (method !== 'get' && method !== 'head' && this.currentRequest.body_type === 'json' && this.currentRequest.body) {
                        const resolvedBody = this.resolveString(this.currentRequest.body);
                        pythonCode += `payload = ${resolvedBody}\n\n`;
                    }
                    
                    pythonCode += `response = requests.${method}(url`;
                    if (Object.keys(headers).length > 0) {
                        pythonCode += `, headers=headers`;
                    }
                    if (method !== 'get' && method !== 'head' && this.currentRequest.body_type === 'json' && this.currentRequest.body) {
                        pythonCode += `, json=payload`;
                    }
                    pythonCode += `)\n\nprint(response.text)`;
                    
                    return pythonCode;
                },

                copyCodeSnippet() {
                    const code = this.generateCodeSnippet();
                    navigator.clipboard.writeText(code).then(() => {
                        toastr.success('Code copied to clipboard!');
                    }).catch(err => {
                        toastr.error('Failed to copy code');
                    });
                },
                
                statusColor(status) {
                    if (!status) return 'text-gray-400 bg-gray-500/10';
                    if (status >= 200 && status < 300) return 'text-green-500 bg-green-500/10';
                    if (status >= 300 && status < 400) return 'text-yellow-500 bg-yellow-500/10';
                    if (status >= 400 && status < 500) return 'text-red-500 bg-red-500/10';
                    return 'text-red-500 bg-red-500/10';
                },
                
                statusText(status) {
                    return status === 200 ? 'OK' : '';
                },
                // Sidebar Resizing
                startResizing(e) {
                    this.isResizingSidebar = true;
                    document.body.style.cursor = 'ew-resize';
                    document.body.style.userSelect = 'none';
                    
                    const moveHandler = (event) => {
                        if (!this.isResizingSidebar) return;
                        this.sidebarWidth = Math.max(150, Math.min(600, event.clientX - 48)); // 48 is activity bar width
                    };
                    
                    const upHandler = () => {
                        this.isResizingSidebar = false;
                        document.body.style.cursor = '';
                        document.body.style.userSelect = '';
                        window.removeEventListener('mousemove', moveHandler);
                        window.removeEventListener('mouseup', upHandler);
                    };
                    
                    window.addEventListener('mousemove', moveHandler);
                    window.addEventListener('mouseup', upHandler);
                },

                // Search Filter
                get filteredMockServers() {
                    if (!this.mockServerSearchQuery) {
                        return this.mockServers;
                    }
                    const query = this.mockServerSearchQuery.toLowerCase();
                    return this.mockServers.filter(server => 
                        server.name.toLowerCase().includes(query) ||
                        (server.description && server.description.toLowerCase().includes(query))
                    );
                },

                get filteredCollections() {
                    if (!this.searchQuery) return this.collections;
                    
                    const query = this.searchQuery.toLowerCase();
                    
                    const filterItem = (item) => {
                        const nameMatch = item.name.toLowerCase().includes(query);
                        
                        // Check children (folders)
                        const matchingChildren = (item.all_children || []).map(filterItem).filter(Boolean);
                        
                        // Check requests
                        const matchingRequests = (item.requests || []).filter(req => req.name.toLowerCase().includes(query));
                        
                        if (nameMatch || matchingChildren.length > 0 || matchingRequests.length > 0) {
                            return {
                                ...item,
                                expanded: true, // Expand if matches found
                                all_children: matchingChildren,
                                requests: nameMatch ? item.requests : matchingRequests // If folder matches, show all requests? Or just matching? Let's show matching requests only unless folder matches. Actually user usually wants to see contents if folder matches. Let's keep it simple: if folder matches, show all.
                            };
                        }
                        return null;
                    };
                    
                    return this.collections.map(filterItem).filter(Boolean);
                },

            }
        }
