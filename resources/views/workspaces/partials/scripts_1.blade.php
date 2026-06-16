                workspaceId: workspaceId,
                currentUserId: {{ Auth::id() }},
                isWorkspaceOwner: {{ Auth::user()->teams()->where('teams.id', $workspace->team_id)->exists() ? 'true' : 'false' }},
                appUrl: appUrl || window.location.origin,
                activeActivity: 'collections', // 'collections', 'environments', 'history', 'mock-servers'
                activeMainView: 'request', // 'request', 'environment_settings', 'mock-server'
                
                collections: [],
                environments: [],
                history: [], // Request history logs
                mockServers: [],
mockServersLoaded: false,
                currentMockServer: null,
                currentMockEndpoint: null,
                mockServerSearchQuery: '',
                openMenuId: null, // Track which context menu is open (only one at a time)
                
                // Code Snippet State
                showCodeSnippet: false,
                selectedCodeLanguage: 'curl',
                
                // Sharing State
                showShareModal: false,
                sharingCollection: null,
                shareEmail: '',
                sharePermission: 'view',
                collectionPermissions: [],
                
                // User Search State
                allUsers: [],
                userSearchQuery: '',
                userSearchOpen: false,
                
                get filteredUsers() {
                    if (!this.userSearchQuery) return [];
                    const q = this.userSearchQuery.toLowerCase();
                    return this.allUsers.filter(u => 
                        u.name.toLowerCase().includes(q) || 
                        u.email.toLowerCase().includes(q)
                    );
                },

                get currentEnvironmentObj() {
                    return this.environments.find(e => e.id == this.currentEnvironmentId);
                },
                
                currentRequest: null,
                openRequests: [],
                activeRequestId: null,
                activeFolderId: null, // Track currently selected folder (for visual selection & persistence)
                currentEnvironmentId: '', // Selected for execution
                
                // Sidebar Resizing
                sidebarWidth: 320,
                isResizingSidebar: false,
                sidebarCollapsed: false,
                expandedCollectionIds: new Set(),
                expandedMockServerIds: new Set(),
                
                // Context Menu State
                selectionMenu: {
                    show: false,
                    x: 0,
                    y: 0,
                    text: ''
                },

                startResizing(event) {
                    this.isResizingSidebar = true;
                    // Prevent text selection during drag
                    document.body.style.userSelect = 'none';
                    document.body.style.cursor = 'ew-resize';
                },

                toggleSidebar() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed ? '1' : '0');
                },

                // ── Env Quick-Edit Panel ──────────────────────────────────────
                envEditPanelOpen: false,
                envEditVars: [],
                envEditSaving: false,

                openEnvEditPanel() {
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (!env) return;
                    this.envEditVars = (env.variables || []).map(v => ({ ...v }));
                    this.envEditVars.push({ id: null, key: '', value: '', is_secret: false });
                    this.envEditPanelOpen = true;
                },

                addEnvEditRow() {
                    this.envEditVars.push({ id: null, key: '', value: '', is_secret: false });
                },

                removeEnvEditRow(index) {
                    this.envEditVars.splice(index, 1);
                },

                async saveEnvEditPanel() {
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (!env) return;
                    this.envEditSaving = true;
                    const vars = this.envEditVars.filter(v => v.key && v.key.trim());
                    try {
                        const res = await axios.put(`/api/environments/${env.id}`, {
                            name: env.name,
                            variables: vars
                        });
                        const idx = this.environments.findIndex(e => e.id == env.id);
                        if (idx !== -1) this.$set ? this.$set(this.environments, idx, res.data) : (this.environments[idx] = res.data);
                        toastr.success('Environment saved.');
                        this.envEditPanelOpen = false;
                    } catch (e) {
                        toastr.error('Failed to save environment.');
                    } finally {
                        this.envEditSaving = false;
                    }
                },

                handleGlobalKeydown(e) {
                    // Check if Ctrl or Meta (Cmd on Mac) is pressed
                    if (!e.ctrlKey && !e.metaKey) return;

                    // Ctrl+Enter: Send Request
                    if (e.key === 'Enter') {
                        if (this.currentRequest && (this.currentRequest.method !== 'WS' && this.currentRequest.method !== 'SSE')) {
                            e.preventDefault();
                            this.executeRequest();
                        }
                    }
                    // Ctrl+S: Save Request
                    else if (e.key.toLowerCase() === 's') {
                        e.preventDefault();
                        if (this.currentRequest) {
                            this.saveRequest();
                        }
                    }
                    // Ctrl+E: Switch Environment Focus
                    else if (e.key.toLowerCase() === 'e') {
                        e.preventDefault();
                        const envSelect = document.querySelector('[x-model="currentEnvironmentId"]');
                        if (envSelect) {
                            envSelect.focus();
                        }
                    }
                    // Ctrl+L: Focus URL bar
                    else if (e.key.toLowerCase() === 'l') {
                        e.preventDefault();
                        const urlInput = document.querySelector('[x-model="currentRequest.url"]');
                        if (urlInput) {
                            urlInput.focus();
                            setTimeout(() => urlInput.select(), 10);
                        }
                    }
                    // Ctrl+/ : Toggle Shortcut Modal
                    else if (e.key === '/') {
                        e.preventDefault();
                        this.showShortcutModal = !this.showShortcutModal;
                    }
                },
                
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
                showShortcutModal: false,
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

                // Save Response Modal State
                showSaveResponseModal: false,
                newResponseExampleName: 'Example Response',

                // Create Variable Modal State
                showVariableModal: false,
                newVariableName: '',
                targetVarEnv: null,

                // User Condition Modal State
                showUserConditionModal: false,
                userConditionValue: '',
                pendingAiTestVariants: null,
                aiTestVariantCount: 0,
                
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
                currentUserId: {{ auth()->id() }},

                activeTab: 'params',
                scriptType: 'pre',
                showSnippets: false,
                preSnippets: [
                    { name: 'Set Environment Variable', code: 'pm.environment.set("key", "value");' },
                    { name: 'Get Environment Variable', code: 'let val = pm.environment.get("key");\nconsole.log(val);' },
                    { name: 'Generate Random Number', code: 'pm.environment.set("random", Math.floor(Math.random() * 10000));' },
                    { name: 'Generate UUID', code: 'pm.environment.set("uuid", crypto.randomUUID());' },
                    { name: 'Get Timestamp', code: 'pm.environment.set("timestamp", Date.now());' },
                    { name: 'Get ISO Date', code: 'pm.environment.set("date", new Date().toISOString());' },
                    { name: 'Log to Console', code: 'console.log("Pre-request script running...");' },
                    { name: 'Set Auth Header', code: 'let token = pm.environment.get("token");\npm.request.headers["Authorization"] = "Bearer " + token;' }
                ],
                postSnippets: [
                    { name: 'Set Variable from Response', code: 'let jsonData = pm.response.json();\npm.environment.set("token", jsonData.token);' },
                    { name: 'Check Status Code 200', code: 'if (pm.response.code === 200) {\n    console.log("Request successful!");\n} else {\n    console.error("Request failed with status: " + pm.response.code);\n}' },
                    { name: 'Parse JSON Response', code: 'let data = pm.response.json();\nconsole.log("Response:", data);' },
                    { name: 'Get Response Time', code: 'console.log("Response time: " + pm.response.responseTime + "ms");' },
                    { name: 'Store Response Header', code: 'let headerValue = pm.response.headers.get("Content-Type");\npm.environment.set("contentType", headerValue);' },
                    { name: 'Extract & Store ID', code: 'let jsonData = pm.response.json();\nif (jsonData.id) {\n    pm.environment.set("lastId", jsonData.id);\n}' },
                    { name: 'Log Response Body', code: 'console.log("Response Body:", pm.response.text());' },
                    { name: 'Validate Response Structure', code: 'let data = pm.response.json();\nif (data.success && data.data) {\n    console.log("Valid response structure");\n} else {\n    console.error("Invalid response structure");\n}' },
                    { name: 'Visualize Response', code: 'var template = `\n    <div style="padding: 20px; background: #f0f0f0;">\n        <h1 style="color: purple;">Hello, @{{name}}!</h1>\n        <p>This is a custom visualization.</p>\n        <ul>\n            @{{#each items}}\n                <li>@{{this}}</li>\n            @{{/each}}\n        </ul>\n    </div>\n`;\n\npm.visualizer.set(template, {\n    name: "Developer",\n    items: ["Feature A", "Feature B", "Feature C"]\n});' }
                ],
                isLoading: false,
                response: null,
                requestError: null,

                // GraphQL Support State
                graphqlSchema: null,
                graphqlParsedSchema: null,
                graphqlIntrospecting: false,
                showGraphqlSchema: false,
                graphqlSchemaSection: 'queries',

                // GraphQL Helper Methods
                async graphqlIntrospect() {
                    const url = this.currentRequest?.url;
                    if (!url) {
                        toastr.error('Enter a GraphQL endpoint URL first');
                        return;
                    }
                    const resolvedUrl = this.resolveString(url);
                    if (!resolvedUrl.startsWith('http://') && !resolvedUrl.startsWith('https://')) {
                        toastr.error('Invalid URL. Must start with http:// or https://');
                        return;
                    }

                    this.graphqlIntrospecting = true;
                    try {
                        // Build headers from current request headers
                        const headers = {};
                        if (this.currentRequest.headers_list) {
                            this.currentRequest.headers_list.forEach(h => {
                                if (h.enabled && h.key) {
                                    headers[this.resolveString(h.key)] = this.resolveString(h.value);
                                }
                            });
                        }
                        this.graphqlSchema = await GraphQLHelper.introspectSchema(resolvedUrl, headers);
                        this.graphqlParsedSchema = GraphQLHelper.parseSchemaForDocs(this.graphqlSchema);
                        this.showGraphqlSchema = true;
                        toastr.success(`Schema loaded: ${this.graphqlParsedSchema.queries.length} queries, ${this.graphqlParsedSchema.mutations.length} mutations, ${this.graphqlParsedSchema.types.length} types`);
                    } catch (err) {
                        console.error('GraphQL introspection error:', err);
                        toastr.error('Schema introspection failed: ' + err.message);
                    } finally {
                        this.graphqlIntrospecting = false;
                    }
                },

                graphqlBeautify() {
                    if (this.currentRequest?.graphql_query) {
                        this.currentRequest.graphql_query = GraphQLHelper.formatQuery(this.currentRequest.graphql_query);
                    }
                },

                graphqlBeautifyVariables() {
                    if (this.currentRequest?.graphql_variables) {
                        try {
                            const parsed = JSON.parse(this.currentRequest.graphql_variables);
                            this.currentRequest.graphql_variables = JSON.stringify(parsed, null, 2);
                        } catch (e) {
                            toastr.error('Invalid JSON in variables');
                        }
                    }
                },

                graphqlHighlightUpdate() {
                    // Placeholder for future live syntax highlighting overlay
                },

                graphqlInsertField(fieldName) {
                    const query = this.currentRequest.graphql_query || '';
                    if (!query.trim()) {
                        this.currentRequest.graphql_query = `{\n  ${fieldName} {\n    \n  }\n}`;
                    } else {
                        // Append field name to clipboard for manual insertion
                        if (navigator.clipboard) {
                            navigator.clipboard.writeText(fieldName);
                            toastr.info(`"${fieldName}" copied to clipboard`);
                        }
                    }
                },

                // ─── WebSocket & SSE Support ─────────────────────────
                wsConnection: null,
                sseConnection: null,
                wsConnected: false,
                wsConnecting: false,
                wsMessages: [],
                wsMessageInput: '',
                wsMessageType: 'text', // 'text' or 'json'
                wsAutoScroll: true,

                get isRealtimeMethod() {
                    return this.currentRequest && (this.currentRequest.method === 'WS' || this.currentRequest.method === 'SSE');
                },

                wsConnect() {
                    if (!this.currentRequest?.url) {
                        toastr.error('Enter a URL first');
                        return;
                    }

                    const url = this.resolveString(this.currentRequest.url);
                    this.wsConnecting = true;
                    this.wsMessages = [];

                    this.wsAddSystemMessage('Connecting to ' + url + '...');

                    if (this.currentRequest.method === 'WS') {
                        this.wsConnection = RealtimeHelper.connectWebSocket(url, {
                            onOpen: (event) => {
                                this.wsConnected = true;
                                this.wsConnecting = false;
                                this.wsAddSystemMessage('Connected successfully');
                                toastr.success('WebSocket connected');
                            },
                            onMessage: (event) => {
                                const msg = RealtimeHelper.formatMessage(event.data);
                                this.wsMessages.push({
                                    type: 'received',
                                    data: msg.formatted,
                                    raw: event.data,
                                    isJson: msg.isJson,
                                    size: RealtimeHelper.formatSize(event.data),
                                    timestamp: RealtimeHelper.formatTimestamp(new Date())
                                });
                                this.wsScrollToBottom();
                            },
                            onClose: (event) => {
                                this.wsConnected = false;
                                this.wsConnecting = false;
                                const reason = RealtimeHelper.closeCodeDescription(event.code);
                                this.wsAddSystemMessage(`Disconnected: ${reason} (${event.code})`);
                                this.wsConnection = null;
                            },
                            onError: (event) => {
                                this.wsConnecting = false;
                                this.wsAddSystemMessage('Connection error occurred');
                                toastr.error('WebSocket connection error');
                            }
                        });
                    } else if (this.currentRequest.method === 'SSE') {
                        try {
                            this.sseConnection = RealtimeHelper.connectSSE(url, {
                                onOpen: (event) => {
                                    this.wsConnected = true;
                                    this.wsConnecting = false;
                                    this.wsAddSystemMessage('SSE stream connected');
                                    toastr.success('SSE connected');
                                },
                                onMessage: (event) => {
                                    const msg = RealtimeHelper.formatMessage(event.data);
                                    this.wsMessages.push({
                                        type: 'event',
                                        data: msg.formatted,
                                        raw: event.data,
                                        isJson: msg.isJson,
                                        eventId: event.lastEventId || null,
                                        size: RealtimeHelper.formatSize(event.data),
                                        timestamp: RealtimeHelper.formatTimestamp(new Date())
                                    });
                                    this.wsScrollToBottom();
                                },
                                onError: (event) => {
                                    if (this.sseConnection && this.sseConnection.readyState === EventSource.CLOSED) {
                                        this.wsConnected = false;
                                        this.wsConnecting = false;
                                        this.wsAddSystemMessage('SSE stream ended');
                                        this.sseConnection = null;
                                    } else {
                                        this.wsAddSystemMessage('SSE reconnecting...');
                                    }
                                }
                            });
                        } catch (err) {
                            this.wsConnecting = false;
                            this.wsAddSystemMessage('Failed to connect: ' + err.message);
                            toastr.error('SSE connection failed');
                        }
                    }
                },

                wsDisconnect() {
                    if (this.currentRequest?.method === 'WS' && this.wsConnection) {
                        RealtimeHelper.disconnectWebSocket(this.wsConnection);
                    } else if (this.currentRequest?.method === 'SSE' && this.sseConnection) {
                        RealtimeHelper.disconnectSSE(this.sseConnection);
                        this.wsConnected = false;
                        this.wsConnecting = false;
                        this.wsAddSystemMessage('SSE stream disconnected');
                        this.sseConnection = null;
                    }
                },

                wsSendMessage() {
                    if (!this.wsMessageInput.trim()) return;

                    const data = this.wsMessageInput;
                    const success = RealtimeHelper.sendMessage(this.wsConnection, data);

                    if (success) {
                        const msg = RealtimeHelper.formatMessage(data);
                        this.wsMessages.push({
                            type: 'sent',
                            data: msg.formatted,
                            raw: data,
                            isJson: msg.isJson,
                            size: RealtimeHelper.formatSize(data),
                            timestamp: RealtimeHelper.formatTimestamp(new Date())
                        });
                        this.wsMessageInput = '';
                        this.wsScrollToBottom();
                    } else {
                        toastr.error('Failed to send — not connected');
                    }
                },

                wsAddSystemMessage(text) {
                    this.wsMessages.push({
                        type: 'system',
                        data: text,
                        timestamp: RealtimeHelper.formatTimestamp(new Date())
                    });
                    this.wsScrollToBottom();
                },

                wsClearMessages() {
                    this.wsMessages = [];
                },

                wsScrollToBottom() {
                    if (!this.wsAutoScroll) return;
                    this.$nextTick(() => {
                        const el = document.getElementById('ws-message-log');
                        if (el) el.scrollTop = el.scrollHeight;
                    });
                },

                // ─── API Monitoring ────────────────────────────────
                monitors: [],
                monitorLoading: false,
                monitorDashboard: {},
                selectedMonitor: null,
                monitorChecks: [],
                monitorCheckStats: {},
                monitorChecksLoading: false,
                chartHours: 24,
                showMonitorModal: false,
                monitorFormMode: 'create',
                monitorForm: { name: '', url: '', method: 'GET', headers: [], body: '', expected_status: 200, interval_minutes: 5, is_active: true, alert_email: '', alert_webhook: '', alert_slack: '' },
                monitorSaving: false,
                monitorRunning: null,
                editingMonitorId: null,

                async fetchMonitors() {
                    this.monitorLoading = true;
                    try {
                        const res = await axios.get(`${this.appUrl}/api/monitors`);
                        this.monitors = res.data;
                    } catch (e) {
                        toastr.error('Failed to fetch monitors');
                    } finally {
                        this.monitorLoading = false;
                    }
                },

                async fetchMonitorDashboard() {
                    try {
                        const res = await axios.get(`${this.appUrl}/api/monitors/dashboard/stats`);
                        this.monitorDashboard = res.data;
                    } catch (e) {}
                },

                async fetchMonitorChecks(monitorId, hours = null) {
                    const h = hours || this.chartHours;
                    this.monitorChecksLoading = true;
                    try {
                        const res = await axios.get(`${this.appUrl}/api/monitors/${monitorId}/checks?hours=${h}`);
                        this.monitorChecks = res.data.checks || [];
                        this.monitorCheckStats = res.data.stats || {};
                    } catch (e) {
                        toastr.error('Failed to fetch check history');
                    } finally {
                        this.monitorChecksLoading = false;
                    }
                },

                async saveMonitor() {
                    this.monitorSaving = true;
                    try {
                        let parsedHeaders = [];
                        if (this.monitorForm.headers_text && this.monitorForm.headers_text.trim() !== '') {
                            try {
                                parsedHeaders = JSON.parse(this.monitorForm.headers_text);
                            } catch (e) {
                                toastr.error('Invalid JSON format in Headers');
                                this.monitorSaving = false;
                                return;
                            }
                        }
                        this.monitorForm.headers = parsedHeaders;
                        
                        const isCreate = this.monitorFormMode === 'create';
                        const url = isCreate
                            ? `${this.appUrl}/api/monitors`
                            : `${this.appUrl}/api/monitors/${this.editingMonitorId}`;

                        if (isCreate) {
                            await axios.post(url, this.monitorForm);
                        } else {
                            await axios.put(url, this.monitorForm);
                        }

                        toastr.success(isCreate ? 'Monitor created' : 'Monitor updated');
                        this.showMonitorModal = false;
                        this.fetchMonitors();
                        this.fetchMonitorDashboard();
                    } catch (e) {
                        const msg = e.response?.data?.message || e.message || 'Failed to save monitor';
                        toastr.error(msg);
                    } finally {
                        this.monitorSaving = false;
                    }
                },

                editMonitor(mon) {
                    this.monitorFormMode = 'edit';
                    this.editingMonitorId = mon.id;
                    this.monitorForm = {
                        name: mon.name,
                        url: mon.url,
                        method: mon.method,
                        headers: mon.headers || [],
                        headers_text: (mon.headers && Object.keys(mon.headers).length) ? JSON.stringify(mon.headers, null, 2) : '',
                        body: mon.body || '',
                        expected_status: mon.expected_status,
                        interval_minutes: mon.interval_minutes,
                        is_active: mon.is_active,
                        alert_email: mon.alert_email || '',
                        alert_webhook: mon.alert_webhook || '',
                        alert_slack: mon.alert_slack || ''
                    };
                    this.showMonitorModal = true;
                },

                async deleteMonitor(id) {
                    if (!confirm('Delete this monitor and all its check history?')) return;
                    try {
                        await axios.delete(`${this.appUrl}/api/monitors/${id}`);
                        toastr.success('Monitor deleted');
                        if (this.selectedMonitor?.id === id) { this.selectedMonitor = null; this.monitorChecks = []; }
                        this.fetchMonitors();
                        this.fetchMonitorDashboard();
                    } catch (e) {
                        toastr.error('Failed to delete monitor');
                    }
                },

                async runMonitorNow(id) {
                    this.monitorRunning = id;
                    try {
                        const res = await axios.post(`${this.appUrl}/api/monitors/${id}/run`);
                        const data = res.data;
                        if (data.check.is_success) {
                            toastr.success(`✓ ${data.check.status_code} — ${Math.round(data.check.response_time_ms)}ms`);
                        } else {
                            toastr.error(`✗ ${data.check.error_message || 'Failed'}`);
                        }
                        this.fetchMonitors();
                        this.fetchMonitorDashboard();
                        if (this.selectedMonitor?.id === id) {
                            this.fetchMonitorChecks(id);
                        }
                    } catch (e) {
                        toastr.error('Failed to run check');
                    } finally {
                        this.monitorRunning = null;
                    }
                },

                insertSnippet(code) {
                    if (this.scriptType === 'pre') {
                        this.currentRequest.pre_script = (this.currentRequest.pre_script || '') + (this.currentRequest.pre_script ? '\n' : '') + code;
                    } else {
                        this.currentRequest.post_script = (this.currentRequest.post_script || '') + (this.currentRequest.post_script ? '\n' : '') + code;
                    }
                },

                beautifyScript() {
                    if (this.scriptType === 'pre') {
                        this.currentRequest.pre_script = this.formatJs(this.currentRequest.pre_script || '');
                    } else {
                        this.currentRequest.post_script = this.formatJs(this.currentRequest.post_script || '');
                    }
                },

                formatJs(code) {
                    if (!code) return '';
                    let result = '';
                    let indent = 0;
                    let lines = code.split('\n');
                    for (let line of lines) {
                        let trimmed = line.trim();
                        if (trimmed.endsWith('}') || trimmed.startsWith('}')) {
                            indent = Math.max(0, indent - 1);
                        }
                        result += '  '.repeat(indent) + trimmed + '\n';
                        if (trimmed.endsWith('{')) {
                            indent++;
                        }
                    }
                    return result.trim();
                },

                switchActivity(activity) {
                    this.activeActivity = activity;
                    
                    // Lazy Load Modules
                    if (activity === 'mock-servers' && !this.mockServersLoaded) {
                        this.fetchMockServers();
                    }
                    if (activity === 'flows' && !this.flowsLoaded) {
                        this.initFlows();
                    }
                    if (activity === 'users' && !this.systemUsersLoaded && typeof this.fetchSystemUsers === 'function') {
                         this.fetchSystemUsers();
                    }                    

                    // Clear selection when switching tabs
                    this.clearSelection();
                    
                    // Automatically switch main view based on activity
                    if (activity === 'collections') {
                        this.activeMainView = 'request';
                    } else if (activity === 'environments') {
                        this.activeMainView = 'environment_settings'; // Default to settings if no env selected
                    } else if (activity === 'mock-servers') {
                        this.activeMainView = 'mock-server';
                    } else if (activity === 'flows') {
                        this.activeMainView = 'flow-editor';
                    } else if (activity === 'history') {
                        this.activeMainView = 'request'; // History items load into request view
                    }
                    
                    // Reset single items to trigger empty state if not "pinned"
                    // Commented out to prevent losing current work unless explicitly desired
                    // this.currentRequest = null;
                    // this.currentMockServer = null;
                    // this.editingEnvironment = null;
                },
                
                // Response Pane
                activeResponseTab: 'body',
                responseBodyView: 'pretty', // 'pretty', 'raw', 'preview'
                responseHeight: 300,
                isResizing: false,
                responseMinimized: false,
                prevResponseHeight: 300,

                toggleResponseMinimize() {
                    if (this.responseMinimized) {
                        // Restore to 30% of window height
                        const target = Math.round(window.innerHeight * 0.30);
                        this.responseHeight = Math.max(target, this.prevResponseHeight || 300);
                        this.responseMinimized = false;
                    } else {
                        this.prevResponseHeight = this.responseHeight;
                        this.responseHeight = 40; // just the header bar height
                        this.responseMinimized = true;
                    }
                },
                
                systemUsers: [],
systemUsersLoaded: false,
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
                bulkModeUrlEncoded: false,
                bulkUrlEncodedText: '',

                // ── Conflict / Unsaved-changes tracking ────────────────────────
                // remoteConflicts: { [requestId]: { updatedBy: string, updatedAt: string, remoteData: object } }
                remoteConflicts: {},
                // saveSnapshots: { [requestId]: serialized_string } — set after every successful save
                saveSnapshots: {},

                toggleBulkParams() {
                    this.bulkModeParams = true;
                    this.bulkParamsText = this.currentRequest.params_list
                        .filter(p => p.key !== '')
                        .map(p => {
                            // Format: key:value # description  (description optional)
                            let line = `${p.key}:${p.value}`;
                            if (p.description && p.description.trim() !== '') {
                                line += ` # ${p.description}`;
                            }
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkParams() {
                    const text = this.bulkParamsText.trim();
                    const oldList = this.currentRequest.params_list || [];
                    let newList = [];

                    // Helper: look up existing description by key
                    const existingDesc = (key) => {
                        const found = oldList.find(p => p.key === key);
                        return found ? (found.description || '') : '';
                    };

                    // 1. Try pure JSON Parsing
                    if (text.startsWith('{') && text.endsWith('}')) {
                        try {
                            const json = JSON.parse(text);
                            if (typeof json === 'object' && json !== null) {
                                Object.entries(json).forEach(([key, value]) => {
                                    newList.push({ 
                                        key, 
                                        value: (typeof value === 'object') ? JSON.stringify(value) : String(value), 
                                        description: existingDesc(key), 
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

                    // 2. Smart Line Parsing  (key:value # optional description)
                    // Supports  //key:value  for disabled rows
                    const lines = this.bulkParamsText.split('\n');
                    let currentKey = null;
                    let currentValue = '';
                    let currentDesc = '';
                    let currentEnabled = true;

                    const pushCurrent = () => {
                        if (currentKey === null) return;
                        newList.push({
                            key: currentKey,
                            value: currentValue.trim(),
                            description: currentDesc || existingDesc(currentKey),
                            enabled: currentEnabled
                        });
                    };

                    lines.forEach(line => {
                        // Match: [//]key:value[# description]
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.\[\]@*]+)\s*:([^#]*?)(?:#\s*(.*))?$/);

                        if (keyMatch) {
                            pushCurrent();
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey    = keyMatch[2].trim();
                            currentValue  = keyMatch[3] || '';
                            currentDesc   = (keyMatch[4] || '').trim();
                        } else {
                            // Continuation line (multi-line value)
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            }
                        }
                    });
                    pushCurrent();

                    this.currentRequest.params_list = newList;
                    this.updateUrlFromParams();
                    this.bulkModeParams = false;
                },

                toggleBulkHeaders() {
                    this.bulkModeHeaders = true;
                    this.bulkHeadersText = this.currentRequest.headers_list
                        .filter(p => p.key !== '')
                        .map(p => {
                            let line = `${p.key}:${p.value}`;
                            if (p.description && p.description.trim() !== '') {
                                line += ` # ${p.description}`;
                            }
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkHeaders() {
                    const text = this.bulkHeadersText.trim();
                    const oldList = this.currentRequest.headers_list || [];
                    let newList = [];

                    const existingDesc = (key) => {
                        const found = oldList.find(h => h.key === key);
                        return found ? (found.description || '') : '';
                    };

                    // 1. Try JSON Parsing
                    if (text.startsWith('{') && text.endsWith('}')) {
                        try {
                            const json = JSON.parse(text);
                            if (typeof json === 'object' && json !== null) {
                                Object.entries(json).forEach(([key, value]) => {
                                    newList.push({ 
                                        key, 
                                        value: (typeof value === 'object') ? JSON.stringify(value) : String(value), 
                                        description: existingDesc(key), 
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
                    let currentDesc = '';
                    let currentEnabled = true;

                    const pushCurrent = () => {
                        if (currentKey === null) return;
                        newList.push({
                            key: currentKey,
                            value: currentValue.trim(),
                            description: currentDesc || existingDesc(currentKey),
                            enabled: currentEnabled
                        });
                    };

                    lines.forEach(line => {
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.\[\]@*]+)\s*:([^#]*?)(?:#\s*(.*))?$/);

                        if (keyMatch) {
                            pushCurrent();
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey    = keyMatch[2].trim();
                            currentValue  = keyMatch[3] || '';
                            currentDesc   = (keyMatch[4] || '').trim();
                        } else {
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            }
                        }
                    });
                    pushCurrent();

                    this.currentRequest.headers_list = newList;
                    this.bulkModeHeaders = false;
                },

                toggleBulkBody() {
                    this.bulkModeBody = true;
                    this.bulkBodyText = this.currentRequest.body_form_data_list
                        .filter(p => p.key !== '')
                        .map(p => {
                            const val = p.type === 'file' && p.file ? (p.file.name || '') : p.value;
                            let line = `${p.key}:${val}`;
                            if (p.description && p.description.trim() !== '') {
                                line += ` # ${p.description}`;
                            }
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkBody() {
                    const text = this.bulkBodyText.trim();
                    const oldList = this.currentRequest.body_form_data_list || [];
                    let newList = [];

                    const existingItem = (key) => oldList.find(f => f.key === key);

                    // 1. Try JSON Parsing
                    if (text.startsWith('{') && text.endsWith('}')) {
                        try {
                            const json = JSON.parse(text);
                            if (typeof json === 'object' && json !== null) {
                                Object.entries(json).forEach(([key, value]) => {
                                    const old = existingItem(key);
                                    newList.push({ 
                                        key, 
                                        value: (typeof value === 'object') ? JSON.stringify(value) : String(value), 
                                        type: old?.type || 'text',
                                        description: old?.description || '', 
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
                    let currentDesc = '';
                    let currentEnabled = true;

                    const pushCurrent = () => {
                        if (currentKey === null) return;
                        const old = existingItem(currentKey);
                        newList.push({
                            key: currentKey,
                            value: currentValue.trim(),
                            type: old?.type || 'text',
                            description: currentDesc || old?.description || '',
                            enabled: currentEnabled,
                            file: old?.type === 'text' ? null : (old?.file || null)
                        });
                    };

                    lines.forEach(line => {
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.\[\]@*]+)\s*:([^#]*?)(?:#\s*(.*))?$/);

                        if (keyMatch) {
                            pushCurrent();
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey    = keyMatch[2].trim();
                            currentValue  = keyMatch[3] || '';
                            currentDesc   = (keyMatch[4] || '').trim();
                        } else {
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            }
                        }
                    });
                    pushCurrent();

                    this.currentRequest.body_form_data_list = newList;
                    this.bulkModeBody = false;
                },

                // ── x-www-form-urlencoded Bulk Edit ──────────────────────────────
                toggleBulkUrlEncoded() {
                    this.bulkModeUrlEncoded = true;
                    this.bulkUrlEncodedText = this.currentRequest.body_urlencoded_list
                        .filter(p => p.key !== '')
                        .map(p => {
                            let line = `${p.key}:${p.value}`;
                            if (p.description && p.description.trim() !== '') {
                                line += ` # ${p.description}`;
                            }
                            return p.enabled ? line : `//${line}`;
                        })
                        .join('\n');
                },

                saveBulkUrlEncoded() {
                    const text = this.bulkUrlEncodedText.trim();
                    const oldList = this.currentRequest.body_urlencoded_list || [];
                    let newList = [];

                    const existingDesc = (key) => {
                        const found = oldList.find(f => f.key === key);
                        return found ? (found.description || '') : '';
                    };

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
                                        description: existingDesc(key),
                                        enabled: true
                                    });
                                });
                                this.currentRequest.body_urlencoded_list = newList;
                                this.bulkModeUrlEncoded = false;
                                return;
                            }
                        } catch (e) { }
                    }

                    // 2. Smart Line Parsing
                    const lines = this.bulkUrlEncodedText.split('\n');
                    let currentKey = null;
                    let currentValue = '';
                    let currentDesc = '';
                    let currentEnabled = true;

                    const pushCurrent = () => {
                        if (currentKey === null) return;
                        newList.push({
                            key: currentKey,
                            value: currentValue.trim(),
                            type: 'text',
                            description: currentDesc || existingDesc(currentKey),
                            enabled: currentEnabled
                        });
                    };

                    lines.forEach(line => {
                        const keyMatch = line.match(/^(\/\/)?\s*([a-zA-Z0-9_\-\.\[\]@*]+)\s*:([^#]*?)(?:#\s*(.*))?$/);

                        if (keyMatch) {
                            pushCurrent();
                            const isComment = !!keyMatch[1];
                            currentEnabled = !isComment;
                            currentKey    = keyMatch[2].trim();
                            currentValue  = keyMatch[3] || '';
                            currentDesc   = (keyMatch[4] || '').trim();
                        } else {
                            if (currentKey !== null) {
                                currentValue += '\n' + line;
                            }
                        }
                    });
                    pushCurrent();

                    this.currentRequest.body_urlencoded_list = newList;
                    this.bulkModeUrlEncoded = false;
                },

                // Collection Icon Actions
                toggleCollection(item) {
                     item.expanded = !item.expanded;
                     const id = String(item.id);
                     if (item.expanded) {
                         this.expandedCollectionIds.add(id);
                     } else {
                         this.expandedCollectionIds.delete(id);
                         this.expandedCollectionIds.delete(Number(item.id)); // Cleanup
                     }
                     // Persist to localStorage
                     localStorage.setItem('expanded_collections', JSON.stringify(Array.from(this.expandedCollectionIds)));
                },

                startRenamingCollection(collection) {
                    collection.isRenaming = true;
                    collection.newName = collection.name;
                    this.$nextTick(() => {
                        const el = document.getElementById('rename-collection-' + collection.id);
                        if (el) el.focus();
                    });
                },

                saveRenamedCollection(collection) {
                    if (!collection.newName || collection.newName === collection.name) {
                        collection.isRenaming = false;
                        return;
                    }
                    axios.put(`/api/workspaces/${this.workspaceId}/collections/${collection.id}`, { name: collection.newName })
                        .then(() => {
                            collection.name = collection.newName;
                            collection.isRenaming = false;
                            toastr.success('Collection renamed');
                        })
                        .catch(err => {
                             toastr.error('Failed to rename collection');
                        });
                },

                startRenamingRequest(req) {
                    req.isRenaming = true;
                    req.newName = req.name;
                    this.$nextTick(() => {
                        const el = document.getElementById('rename-request-' + req.id);
                        if (el) el.focus();
                    });
                },

                saveRenamedRequest(req) {
                     if (!req.newName || req.newName === req.name) {
                        req.isRenaming = false;
                        return;
                    }
                    axios.put(`/api/collections/${req.collection_id}/requests/${req.id}`, { name: req.newName })
                        .then(() => {
                            req.name = req.newName;
                            req.isRenaming = false;
                            if (this.currentRequest && this.currentRequest.id === req.id) {
                                this.currentRequest.name = req.newName;
                            }
                            toastr.success('Request renamed');
                        })
                        .catch(err => {
                             toastr.error('Failed to rename request');
                        });
                },

                openSubCollectionModal(parent) {
                    this.targetCollectionId = parent.id;
                    this.newCollectionName = '';
                    this.showCollectionModal = true;
                },

                openRequestModal(item) {
                     this.targetCollectionId = item.id;
                     this.newRequestName = '';
                     this.newRequestMethod = 'GET';
                     this.showRequestModal = true;
                },

                submitCollection() {
                    if (!this.newCollectionName) return;
                    
                    const payload = {
                        name: this.newCollectionName,
                        workspace_id: this.workspaceId
                    };

                    if (this.targetCollectionId) {
                        // Sub-collection (Folder)
                        axios.post(`/api/collections/${this.targetCollectionId}/folders`, { name: this.newCollectionName })
                            .then(res => {
                                // Find parent and append
                                const findAndAppend = (items) => {
                                    for (let item of items) {
                                        if (item.id === this.targetCollectionId) {
                                            if (!item.all_children) item.all_children = [];
                                            item.all_children.push(res.data);
                                            item.expanded = true;
                                            return true;
                                        }
                                        if (item.all_children && findAndAppend(item.all_children)) return true;
                                    }
                                    return false;
                                };
                                findAndAppend(this.collections);
                                // Force reactivity update for Alpine.js
                                this.collections = [...this.collections];
                                this.showCollectionModal = false;
                                this.newCollectionName = '';
                                toastr.success('Folder created');
                            })
                            .catch(err => {
                                toastr.error(err.response?.data?.message || 'Error creating folder');
                            });
                    } else {
                        // Root Collection
                        axios.post(`/api/workspaces/${this.workspaceId}/collections`, payload)
                            .then(res => {
                                this.collections.push(res.data);
                                this.showCollectionModal = false;
                                this.newCollectionName = '';
                                toastr.success('Collection created');
                            })
                            .catch(err => {
                                toastr.error(err.response?.data?.message || 'Error creating collection');
                            });
                    }
                },

                duplicateRequest(req) {
                    axios.post(`/api/collections/${req.collection_id}/requests/${req.id}/duplicate`)
                        .then(res => {
                             const newReq = res.data;
                             const findAndAppend = (items) => {
                                for (let item of items) {
                                    if (item.id === req.collection_id) {
                                        if (!item.requests) item.requests = [];
                                        item.requests.push(newReq);
                                        item.expanded = true;
                                        return true;
                                    }
                                    if (item.all_children && findAndAppend(item.all_children)) return true;
                                }
                                return false;
                            };
                            findAndAppend(this.collections);
                            this.collections = [...this.collections]; // Force reactivity
                            toastr.success('Request duplicated');
                        })
                        .catch(err => {
                            toastr.error('Failed to duplicate request');
                        });
                },

                submitRequest() {
                    if (!this.newRequestName) {
                        toastr.error('Request name is required');
                        return;
                    }

                    if (!this.targetCollectionId) {
                         toastr.error('No collection selected');
                         return;
                    }

                    axios.post(`/api/collections/${this.targetCollectionId}/requests`, {
                        name: this.newRequestName,
                        method: this.newRequestMethod,
                        collection_id: this.targetCollectionId
                    })
                    .then(res => {
                        const newReq = res.data;
                        // Find collection and append request
                        const findAndAppend = (items) => {
                            for (let item of items) {
                                if (item.id === this.targetCollectionId) {
                                    if (!item.requests) {
                                        item.requests = [];
                                    }
                                    item.requests.push(newReq);
                                    item.expanded = true;
                                    return true;
                                }
                                if (item.all_children && findAndAppend(item.all_children)) return true;
                            }
                            return false;
                        };
                        findAndAppend(this.collections);
                        
                        this.showRequestModal = false;
                        this.newRequestName = '';
                        this.selectRequest(newReq);
                        toastr.success('Request created');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error creating request');
                    });
                },

                openCollectionModal() {
                    this.targetCollectionId = null;
                    this.newCollectionName = '';
                    this.showCollectionModal = true;
                },

                openImportModal() {
                    this.importFile = null;
                    this.showImportModal = true;
                },

        importCollection() {
            if (!this.importFile) return;

            this.importing = true;
            const file = this.importFile;
            
            // 2MB chunks (adjust based on max_post_size, e.g. 2 * 1024 * 1024)
            const chunkSize = 2 * 1024 * 1024; 
            const totalChunks = Math.ceil(file.size / chunkSize);
            const uploadUuid = crypto.randomUUID();

            let currentChunk = 0;

            const uploadNextChunk = () => {
                const start = currentChunk * chunkSize;
                const end = Math.min(file.size, start + chunkSize);
                const chunk = file.slice(start, end);

                const formData = new FormData();
                formData.append('file', chunk);
                formData.append('workspace_id', this.workspaceId);
                formData.append('upload_uuid', uploadUuid);
                formData.append('chunk_index', currentChunk);
                formData.append('total_chunks', totalChunks);
                formData.append('original_filename', file.name);

                // Assuming you created a new route for chunked import
                axios.post('/api/workspaces/' + this.workspaceId + '/import/chunk', formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                })
                .then(response => {
                    currentChunk++;
                    if (currentChunk < totalChunks) {
                        // Recursively upload next chunk
                        uploadNextChunk();
                    } else {
                        // All chunks finished
                        this.showImportModal = false;
                        this.importFile = null;
                        this.importing = false;
                        this.fetchCollections();
                        toastr.success('Collection imported successfully');
                    }
                })
                .catch(error => {
                    this.importing = false;
                    console.error('Import error:', error);
                    toastr.error(error.response?.data?.message || 'Failed to import collection');
                });
            };

            // Start uploading the first chunk
            uploadNextChunk();
        },

                openShareModal(collection) {
                    this.sharingCollection = collection;
                    this.shareEmail = '';
                    this.userSearchQuery = '';
                    this.userSearchOpen = false;
                    this.sharePermission = 'view';
                    this.showShareModal = true;
                    this.fetchCollectionPermissions(collection);
                },

                fetchUsers() {
                    axios.get('/api/users').then(res => {
                        this.allUsers = res.data;
                    });
                },

                selectUser(user) {
                    this.shareEmail = user.email;
                    this.userSearchQuery = user.name;
                    this.userSearchOpen = false;
                },

                clearSelection() {
                    this.shareEmail = '';
                    this.userSearchQuery = '';
                    this.userSearchOpen = false;
                },

                openDropdown() {
                    this.userSearchOpen = true;
                    if (this.allUsers.length === 0) {
                        this.fetchUsers();
                    }
                },

                fetchCollectionPermissions(collection) {
                     axios.get(`/api/collections/${collection.id}/permissions`)
                        .then(res => {
                            this.collectionPermissions = res.data;
                        })
                        .catch(err => {
                            console.error('Error fetching permissions', err);
                            this.collectionPermissions = [];
                        });
                },

                addCollectionPermission() {
                    if (!this.shareEmail || !this.sharingCollection) return;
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
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Error removing permission');
                        });
                },

                // Documentation State (Moved to public/js/documentation.js)


                init() {

                    // Restore expanded collections persistence
                    const savedExpanded = localStorage.getItem('expanded_collections');
                    if (savedExpanded) {
                        try {
                            const ids = JSON.parse(savedExpanded);
                            if (Array.isArray(ids)) {
                                this.expandedCollectionIds = new Set(ids);
                            }
                        } catch (e) {
                            console.error('Failed to load expanded collections', e);
                        }
                    }

                    // Restore sidebar collapsed state
                    this.sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === '1';

                    this.fetchCollections();
                    // this.fetchSystemUsers(); // Lazy loaded
                    // this.fetchMockServers(); // Lazy loaded
                    // this.initFlows();       // Lazy loaded
                    
                    // Check initial deep link
                    if (this.activeActivity === 'mock-servers') {
                        this.fetchMockServers();
                    } else if (this.activeActivity === 'flows') {
                        this.initFlows();
                    }
                    
                    this.fetchEnvironments().then(() => {
                        // Load from localStorage after environments are loaded
                        const savedEnvId = localStorage.getItem('postman_current_env_id');
                        const savedFolderId = localStorage.getItem('postman_active_folder_id');

                        if (savedEnvId) {
                            const num = parseInt(savedEnvId, 10);
                            // Check if the saved ID actually exists in the loaded environments
                            // This prevents selecting an ID that no longer exists
                            const exists = this.environments.some(e => e.id == savedEnvId);
                            if (exists) {
                                this.currentEnvironmentId = !isNaN(num) ? num : savedEnvId;
                            }
                        }

                        if (savedFolderId) {
                            this.activeFolderId = savedFolderId;
                            // Ensure the tree is expanded to this folder
                            this.$nextTick(() => {
                                this.expandTreeToFolder(savedFolderId);
                            });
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
                                // If a request is selected, folder selection might be secondary, 
                                // but we keep both for better UX
                            } else {
                                localStorage.removeItem('postman_active_request_id');
                            }
                        });

                        this.$watch('activeFolderId', (value) => {
                            if (value) {
                                localStorage.setItem('postman_active_folder_id', value);
                            } else {
                                localStorage.removeItem('postman_active_folder_id');
                            }
                        });

                        this.$watch('activeTab', (value) => {
                            if (value) {
                                localStorage.setItem('postman_active_tab', value);
                            }
                        });

                        // Watch open requests to persist tab state
                        this.$watch('openRequests', (value) => {
                            if (value && value.length > 0) {
                                // Save minimal required data for the tabs
                                const minReqs = value.map(r => ({ id: r.id, pinned: !!r.pinned }));
                                localStorage.setItem('postman_open_requests', JSON.stringify(minReqs));
                            } else {
                                localStorage.removeItem('postman_open_requests');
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
                        const savedOpenRequestsRaw = localStorage.getItem('postman_open_requests');
                        const savedReqId = localStorage.getItem('postman_active_request_id');
                        const savedTab = localStorage.getItem('postman_active_tab');
                        
                        if (savedTab) {
                            this.activeTab = savedTab;
                        }

                        // Restore open tabs as "light" requests first (avoids hitting network for all of them)
                        if (savedOpenRequestsRaw) {
                            try {
                                const savedOpenRequests = JSON.parse(savedOpenRequestsRaw);
                                let restoredTabs = [];
                                savedOpenRequests.forEach(r => {
                                    const reqNode = this.findRequestInTree(r.id);
                                    if (reqNode) {
                                        restoredTabs.push({
                                            ...reqNode,
                                            pinned: r.pinned !== undefined ? r.pinned : false
                                        });
                                    }
                                });
                                if (restoredTabs.length > 0) {
                                    this.openRequests = restoredTabs;
                                }
                            } catch(e) {
                                console.error('Failed to restore open tabs', e);
                            }
                        }

                        // Then trigger full network fetch for the active one
                        if (savedReqId) {
                            this.expandTreeToRequest(savedReqId, true);
                        }
                        });
                    

                    if (this.workspaceId && window.Echo) {
                        window.Echo.private(`workspace.${this.workspaceId}`)
                            .on('error', (error) => {
                                console.error('Echo connection error:', error);
                            })
                            .listen('.SharedItemUpdated', (e) => {
                                // 1. Notification (Targeted)
                                if (parseInt(e.notification.user_id) === parseInt(this.currentUserId)) {
                                    Alpine.store('notifications').add(e.notification);
                                }
                                
                                if (parseInt(e.notification.user_id) === parseInt(this.currentUserId)) {
                                    this.handleRealtimeUpdate(e.notification);
                                }
                            })
                            .listen('.request.updated', (e) => {
                                // \u2500\u2500 Conflict detection on remote save \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500
                                const remoteReq = e.request;
                                if (!remoteReq || !remoteReq.id) return;

                                // Ignore events from our own saves (same user)
                                if (remoteReq.updated_by && parseInt(remoteReq.updated_by) === parseInt(this.currentUserId)) {
                                    return;
                                }

                                const openTab = this.openRequests.find(r => r.id == remoteReq.id);

                                if (openTab) {
                                    // Request is currently open — DO NOT update in-place.
                                    // Instead, record a conflict so the banner appears.
                                    const updaterName = remoteReq.updater_name || remoteReq.updated_by || 'Another user';
                                    this.remoteConflicts = {
                                        ...this.remoteConflicts,
                                        [remoteReq.id]: {
                                            updatedBy:  updaterName,
                                            updatedAt:  new Date().toISOString(),
                                            remoteData: remoteReq
                                        }
                                    };
                                    // Show a non-blocking toastr hint
                                    toastr.warning(
                                        `"${remoteReq.name || 'Request'}" was updated by ${updaterName}. Review the conflict banner above.`,
                                        'Remote Update',
                                        { timeOut: 6000 }
                                    );
                                } else {
                                    // Request is not open — safe to refresh the tree silently
                                    this.fetchCollections();
                                }
                            })
                            .listen('.collection.updated', (e) => {
                                this.fetchCollections();
                            })
                            .listen('.comment.created', (e) => {
                                toastr.info('New comment received');
                                this.handleCommentCreated(e);
                            })
                            .listen('.comment.deleted', (e) => {
                                this.handleCommentDeleted(e);
                            });
                    }

                    // Handle Deep Linking from Notifications
                    const urlParams = new URLSearchParams(window.location.search);
                    const requestId = urlParams.get('request');
                    const collectionId = urlParams.get('collection');
                    const mockId = urlParams.get('mock');

                    if (requestId) {
                        // Wait for collections to load
                        const checkCollections = setInterval(() => {
                            if (this.collections.length > 0) {
                                clearInterval(checkCollections);
                                for (const col of this.collections) {
                                    const req = this.findRequest(col, requestId);
                                    if (req) {
                                        this.selectRequest(req);
                                        break;
                                    } else {
                                        // If not found, clear the param to avoid repeat attempts
                                        const newUrl = new URL(window.location.href);
                                        newUrl.searchParams.delete('request');
                                        window.history.replaceState({}, '', newUrl);
                                    }
                                }
                            }
                        }, 100);
                    } else if (collectionId) {
                        this.activeActivity = 'collections';
                    } else if (mockId) {
                        this.activeActivity = 'mock-servers';
                        const checkMocks = setInterval(() => {
                            if (this.mockServers.length > 0) {
                                clearInterval(checkMocks);
                                const mock = this.mockServers.find(m => m.id == mockId);
                                if (mock) this.selectMockServer(mock);
                            }
                        }, 100);
                    }
                },

                handleRealtimeUpdate(n) {
                    const type = n.type; // created, updated, deleted
                    const model = n.auditable_type; // App\Models\Request, etc

                    // Refresh Lists
                    if (model.includes('Collection') || model.includes('Request')) {
                        this.fetchCollections();
                    } else if (model.includes('MockServer')) {
                        this.fetchMockServers();
                    }

                    // Handle Deletion for Tabs
                    if (type === 'deleted') {
                         if (model.includes('Request')) {
                             // Use auditable_id which is the ID of the item
                             const req = this.openRequests.find(r => r.id == n.auditable_id);
                             if (req) {
                                 // Alpine reactivity requires triggering an update.
                                 // Since openRequests is an array of objects, simple assignment might work if property existed,
                                 // but best to force reactivity if needed.
                                 req.is_deleted = true;
                                 
                                 // Also update currentRequest if it's the one we are looking at
                                 if (this.currentRequest && this.currentRequest.id == n.auditable_id) {
                                     this.currentRequest.is_deleted = true;
                                 }
                             }
                         }
                    }
                },

                findRequest(item, id) {
                    if (item.requests) {
                        const req = item.requests.find(r => r.id == id);
                        if (req) return req;
                    }
                    if (item.all_children) {
                        for (const child of item.all_children) {
                            const req = this.findRequest(child, id);
                            if (req) return req;
                        }
                    }
                    return null;
                },

                handleContextMenu(e) {
                    const selection = window.getSelection();
                    const text = selection.toString().trim();
                    
                    // Only show if text is selected
                    if (text && text.length > 0) {
                        // Prevent default context menu only if we have a selection
                        e.preventDefault();
                        
                        // Calculate position to keep within viewport
                        const menuHeight = 300; 
                        const menuWidth = 220;
                        
                        let y = e.clientY;
                        if (y + menuHeight > window.innerHeight) {
                            y = Math.max(0, y - menuHeight);
                        }
                        
                        let x = e.clientX;
                        if (x + menuWidth > window.innerWidth) {
                            x = Math.max(0, x - menuWidth);
                        }
                        
                        this.selectionMenu.show = true;
                        this.selectionMenu.x = x;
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
                    if (!this.currentEnvironmentId) {
                        toastr.error('Please select an environment first');
                        return;
                    }
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    this.createVariableInEnvironment(env);
                },

                createVariableInEnvironment(env) {
                    if (!this.selectionMenu.text) return;
                    
                    if (!env) {
                        toastr.error('Invalid environment');
                        return;
                    }
                    
                    this.targetVarEnv = env;
                    this.newVariableName = '';
                    this.showVariableModal = true;
                    
                    window.focus();
                    setTimeout(() => {
                        const el = document.getElementById('new-variable-name');
                        if (el) el.focus();
                    }, 100);
                },

                confirmCreateVariable() {
                    const env = this.targetVarEnv;
                    const key = this.newVariableName;
                    if (!key) {
                        toastr.error('Please enter a variable name');
                        return;
                    }
                    
                    axios.post('/api/variables', {
                        environment_id: env.id,
                        key: key,
                        value: this.selectionMenu.text,
                        is_secret: false
                    }).then(res => {
                        this.showVariableModal = false;
                        if (!env.variables) env.variables = [];
                        env.variables.push(res.data);
                        toastr.success(`Created variable ${key} in ${env.name}`);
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
                    return !!(this.response && this.response.response_headers);
                },

                async saveResponseAsFile() {
                    if (!this.response) return;
                    
                    let filename = null;
                    const headers = this.response.response_headers || {};
                    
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
                    
                    // 3. Fallback: Default name
                    if (!filename) {
                         filename = 'response';
                    }

                    // 4. Determine Extensions strategies
                    let mimeExtension = null;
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
                        if (mimeMap[type]) mimeExtension = mimeMap[type];
                    }

                    let magicExtension = null;
                    let blobParts;
                    if (this.response.raw_body) {
                        blobParts = [this.response.raw_body];
                        const arr = new Uint8Array(this.response.raw_body.slice(0, 4));
                        // PDF: %PDF (25 50 44 46)
                        if (arr[0] === 0x25 && arr[1] === 0x50 && arr[2] === 0x44 && arr[3] === 0x46) {
                            magicExtension = '.pdf';
                        }
                        // ZIP: PK.. (50 4B 03 04) - Could be zip, xlsx, docx, apk, etc.
                        else if (arr[0] === 0x50 && arr[1] === 0x4B && arr[2] === 0x03 && arr[3] === 0x04) {
                            magicExtension = '.zip';
                        }
                        // PNG: .PNG (89 50 4E 47)
                        else if (arr[0] === 0x89 && arr[1] === 0x50 && arr[2] === 0x4E && arr[3] === 0x47) {
                            magicExtension = '.png';
                        }
                        // JPEG: FF D8 FF
                        else if (arr[0] === 0xFF && arr[1] === 0xD8 && arr[2] === 0xFF) {
                            magicExtension = '.jpg';
                        }
                    } else {
                        blobParts = [this.response.response_body];
                    }

                    // 5. Apply Extension Logic
                    
                    // First, if no extension, apply MIME type (weakest confidence if it conflicts with magic bytes, but standard)
                    if (!filename.includes('.') && mimeExtension) {
                        filename += mimeExtension;
                    }

                    // Second, allow Magic Bytes to OVERRIDE weak/generic extensions
                    if (magicExtension) {
                        if (magicExtension === '.pdf') {
                            // PDF is a strong signal. If we have .html, .txt, .bin, or nothing, switch to .pdf
                            if (!filename.includes('.')) filename += '.pdf';
                            else if (filename.endsWith('.html') || filename.endsWith('.txt') || filename.endsWith('.bin')) {
                                filename = filename.replace(/\.(html|txt|bin)$/, '.pdf');
                            }
                        } else if (magicExtension === '.zip') {
                            // ZIP is tricky because xlsx/docx are ZIPs.
                            // Only apply .zip if we DON'T already have a specific office extension
                            const officeExts = ['.xlsx', '.xls', '.docx', '.doc', '.pptx'];
                            const currentExt = filename.includes('.') ? '.' + filename.split('.').pop() : '';
                            
                            if (!officeExts.includes(currentExt)) {
                                if (!filename.includes('.')) filename += '.zip';
                                else if (filename.endsWith('.bin') || filename.endsWith('.html') || filename.endsWith('.txt')) {
                                    filename = filename.replace(/\.(bin|html|txt)$/, '.zip');
                                }
                            }
                        } else {
                            // Other strong types (png, jpg)
                            if (!filename.includes('.')) filename += magicExtension;
                            else if (filename.endsWith('.bin') || filename.endsWith('.txt') || filename.endsWith('.html')) {
                                filename = filename.replace(/\.(bin|txt|html)$/, magicExtension);
                            }
                        }
                    }
                    
                    // Final fallback
                    if (!filename.includes('.')) {
                        filename += '.txt';
                    }

                    const blob = new Blob(blobParts, { type: 'application/octet-stream' });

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
                    if (!data) return '<span class="text-text-dim italic">No Data</span>';
                    try {
                        if (typeof data === 'string') {
                            try {
                                data = JSON.parse(data);
                            } catch (e) {
                                return `<span class="text-accent">"${data}"</span>`;
                            }
                        }
                        return this.buildTree(data);
                    } catch (e) {
                        return '<span class="text-red-500">Error parsing JSON</span>';
                    }
                },

                buildTree(data) {
                    if (data === null) return '<span class="text-red-400 font-bold">null</span>';
                    if (typeof data === 'boolean') return `<span class="text-accent font-bold">${data}</span>`;
                    if (typeof data === 'number') return `<span class="text-yellow-500 font-bold">${data}</span>`;
                    if (typeof data === 'string') return `<span class="text-accent">"${data}"</span>`;

                    if (Array.isArray(data) || typeof data === 'object') {
                        const isArray = Array.isArray(data);
                        const isEmpty = isArray ? data.length === 0 : Object.keys(data).length === 0;
                        const openChar = isArray ? '[' : '{';
                        const closeChar = isArray ? ']' : '}';
                        
                        if (isEmpty) {
                            return `<span class="text-text-dim/50">${openChar}${closeChar}</span>`;
                        }

                        let html = `<div class="json-node inline-block align-top">`;
                        html += `<span class="cursor-pointer text-text-dim mr-1 hover:text-text-main select-none transition-colors" onclick="toggleJson(this)">▼</span>`;
                        html += `<span class="text-text-dim/70 font-bold">${openChar}</span>`;
                        
                        html += `<div class="json-content ml-4 border-l border-border-theme pl-2">`;
                        
                        const keys = Object.keys(data);
                        keys.forEach((key, index) => {
                            html += `<div class="json-row">`;
                            if (!isArray) {
                                html += `<span class="text-accent opacity-80 mr-1">"${key}":</span>`;
                            }
                            html += this.buildTree(data[key]);
                            if (index < keys.length - 1) {
                                html += `<span class="text-text-dim/70">,</span>`;
                            }
                            html += `</div>`;
                        });
                        
                        html += `</div>`;
                        html += `<span class="text-text-dim/70 font-bold json-close">${closeChar}</span>`;
                        html += `<span class="text-text-dim json-placeholder hidden">... ${closeChar} <span class="text-text-dim/40 text-[10px] ml-2 font-normal">// ${keys.length} items</span></span>`;
                        html += `</div>`;
                        return html;
                    }
                    return '';
                },

                highlightBody(content) {
                    if (!content) return '';
                    
                    // PERFORMANCE: Skip highlighting if content is too large (> 50KB)
                    if (content.length > 50 * 1024) {
                         return content.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
                    }

                    // Try JSON
                    try {
                        const json = JSON.parse(content);
                        const formatted = JSON.stringify(json, null, 2);
                        
                        // Check formatted length again
                        if (formatted.length > 50 * 1024) {
                            return formatted.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
                        }
                        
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

                prepareCollections(collections, parentCanEdit = false) {
                    return collections.map(c => {
                        // Inherit permission or use existing (root collections usually have it set)
                        // If I am workspace owner, I can edit everything.
                        const canEdit = this.isWorkspaceOwner || c.can_edit || parentCanEdit;
                        
                        return {
                            ...c, 
                            can_edit: canEdit,
                            // Robust check: Normalize to String for lookup
                            expanded: (()=>{
                                const idStr = String(c.id);
                                return this.expandedCollectionIds.has(idStr) || this.expandedCollectionIds.has(Number(c.id));
                            })(),
                            dragOver: false,
                            // Normalize API response: light_children -> all_children
                            all_children: c.all_light_children 
                                ? this.prepareCollections(c.all_light_children, canEdit) 
                                : (c.all_children ? this.prepareCollections(c.all_children, canEdit) : []),
                            // Normalize API response: light_requests -> requests
                            requests: (c.light_requests || c.requests || []).map(r => ({
                                ...r,
                                // Requests inherit collection permission, or if user is owner of request
                                can_edit: canEdit || r.user_id === this.currentUserId
                            }))
                        };
                    });
                },

                // Mock Server Methods
                fetchMockServers() {
                    return axios.get(`/api/workspaces/${this.workspaceId}/mock-servers`)
                        .then(res => {
                            this.mockServers = res.data.map(s => ({
                                ...s,
                                expanded: this.expandedMockServerIds.has(s.id),
                                isRenaming: false
                            }));
                            this.mockServersLoaded = true;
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
                                this.expandedMockServerIds.add(server.id);
                                this.currentMockServer = server;
                                this.activeMainView = 'mock-server';
                            });
                    } else {
                        // Collapse
                        server.expanded = false;
                        this.expandedMockServerIds.delete(server.id);
                        if (this.currentMockServer?.id === server.id) {
                            this.currentMockServer = null;
                            this.currentMockEndpoint = null;
                        }
                    }
                },

                toggleMockServer(server) {
                    server.expanded = !server.expanded;
                    if (server.expanded) {
                        this.expandedMockServerIds.add(server.id);
                    } else {
                        this.expandedMockServerIds.delete(server.id);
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

                handleRequestDragStart(event, req) {
                    event.dataTransfer.setData('requestId', req.id);
                    event.dataTransfer.setData('sourceCollectionId', req.collection_id);
                    event.dataTransfer.effectAllowed = 'move';
                    event.stopPropagation();
                },

                handleCollectionDragStart(event, collection) {
                    if (!collection.parent_id) {
                        event.preventDefault();
                        return;
                    }
                    event.dataTransfer.setData('collectionId', collection.id);
                    event.dataTransfer.setData('sourceCollectionId', collection.parent_id);
                    event.dataTransfer.effectAllowed = 'move';
                    event.stopPropagation();
                },

                handleItemDrop(event, targetCollection) {
                    event.stopPropagation();
                    
                    const requestId = event.dataTransfer.getData('requestId');
                    const collectionId = event.dataTransfer.getData('collectionId');
                    const sourceCollectionId = event.dataTransfer.getData('sourceCollectionId');
                    

                    // Handle Request Drop
                    if (requestId) {
                        if (targetCollection.id == sourceCollectionId) {
                            return;
                        }

                        axios.put(`/api/collections/${sourceCollectionId}/requests/${requestId}`, {
                            collection_id: targetCollection.id
                        })
                        .then(() => {
                            this.fetchCollections().then(() => {
                                // Restore tree expansion & selection
                                if (this.activeRequestId) {
                                    this.expandTreeToRequest(this.activeRequestId);
                                }
                                if (this.activeFolderId) {
                                    this.expandTreeToFolder(this.activeFolderId);
                                }
                            });
                            toastr.success('Request moved');
                        })
                        .catch(err => {
                            toastr.error('Error moving request');
                        });
                        return;
                    }

                    // Handle Collection Drop
                    if (collectionId) {
                        if (collectionId == targetCollection.id) {
                            return;
                        }

                        axios.put(`/api/workspaces/${this.workspaceId}/collections/${collectionId}`, {
                            parent_id: targetCollection.id
                        })
                        .then(() => {
                            this.fetchCollections().then(() => {
                                // Restore tree expansion & selection
                                if (this.activeRequestId) {
                                    this.expandTreeToRequest(this.activeRequestId);
                                }
                                if (this.activeFolderId) {
                                    this.expandTreeToFolder(this.activeFolderId);
                                }
                            });
                            toastr.success('Collection moved');
                        })
                        .catch(err => {
                            console.error('Move Collection Error:', err);
                            toastr.error('Error moving collection');
                        });
                    }
                },
