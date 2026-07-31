                toggleBulkUrlEncoded() {
                    this.bulkModeUrlEncoded = !this.bulkModeUrlEncoded;
                    if (this.bulkModeUrlEncoded) {
                         const list = this.currentRequest.body_urlencoded_list || [];
                         this.bulkUrlEncodedText = list.filter(i => i.key).map(i => `${i.key}:${i.value}`).join('\n');
                    }
                },

                saveBulkUrlEncoded() {
                    const lines = this.bulkUrlEncodedText.split('\n');
                    const newList = [];
                    lines.forEach(line => {
                        const parts = line.split(':');
                        if (parts.length >= 1) {
                            const key = parts[0].trim();
                            const value = parts.slice(1).join(':').trim();
                            if (key) {
                                newList.push({ key, value, enabled: true, description: '' });
                            }
                        }
                    });
                    
                    // Add empty row
                    newList.push({ key: '', value: '', enabled: true, description: '' });
                    
                    this.currentRequest.body_urlencoded_list = newList;
                    this.bulkModeUrlEncoded = false;
                    this.updateUrlFromParams(); // Trigger save/update if needed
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
                    // Lazy Load Protocol: Check if this is a "light" request (missing heavy fields)
                    // We assume if headers_list is missing, it's not fully loaded, or check a specific property
                    // Since "light" request only has id, name, method, collection_id, order.
                    // "Full" request has params, headers, body, etc.
                    
                    if (req.is_history_item || req.headers_list || (req.headers && Object.keys(req.headers).length > 0) || req.body || req.params) {
                        // Already loaded or history item
                        this._activateRequest(req);
                    } else {
                        // Need to fetch details
                        this.isLoading = true;
                        axios.get(`/api/collections/${req.collection_id}/requests/${req.id}`)
                             .then(res => {
                                 const fullReq = res.data;
                                 
                                 // Update the local request object in place so the tree retains the data
                                 // Use Object.assign to keep the same reference
                                 Object.assign(req, fullReq);
                                 
                                 this._activateRequest(req);
                             })
                             .catch(err => {
                                 toastr.error('Failed to load request details');
                                 console.error(err);
                             })
                             .finally(() => {
                                 this.isLoading = false;
                             });
                    }
                },

                _activateRequest(req) {
                    // ── Body pre-processing ─────────────────────────────────────
                    // The backend casts `body` as array, so it may arrive as an
                    // object even for json type. Normalise before setting state.
                    let bodyObj = req.body;

                    // form-data: parse string → array if needed
                    if (req.body_type === 'form-data' && typeof req.body === 'string') {
                        try {
                            bodyObj = JSON.parse(req.body);
                        } catch(e) {
                            bodyObj = [];
                        }
                    }

                    // json: object → pretty-printed string so textarea shows correctly
                    let jsonBodyString = req.body;
                    if (req.body_type === 'json') {
                        if (typeof req.body === 'object' && req.body !== null) {
                            try {
                                jsonBodyString = JSON.stringify(req.body, null, 2);
                            } catch(e) {
                                jsonBodyString = '';
                            }
                        } else if (req.body === null || req.body === undefined) {
                            jsonBodyString = '';
                        }
                        // already a string – keep as-is
                    }

                    // Check if already open AND fully initialized
                    const existingIdx = this.openRequests.findIndex(r => r.id === req.id);
                    const existing = existingIdx !== -1 ? this.openRequests[existingIdx] : null;

                    if (existing && existing.headers_list) {
                        this.activeRequestId = req.id;
                        this.currentRequest = existing;
                        // Also fix body on already-open tab if it is an object
                        if (existing.body_type === 'json' && typeof existing.body === 'object' && existing.body !== null) {
                            try { existing.body = JSON.stringify(existing.body, null, 2); } catch(e) { existing.body = ''; }
                        }
                        this.response = existing.response || null;
                    } else {
                        // Initialize GraphQL fields from saved body if body_type is graphql
                        let graphqlQuery = req.graphql_query || '';
                        let graphqlVariables = req.graphql_variables || '{}';
                        if (req.body_type === 'graphql' && req.body && !req.graphql_query) {
                            try {
                                const parsed = typeof req.body === 'string' ? JSON.parse(req.body) : req.body;
                                graphqlQuery = parsed.query || '';
                                graphqlVariables = parsed.variables ? JSON.stringify(parsed.variables, null, 2) : '{}';
                            } catch(e) {
                                graphqlQuery = typeof req.body === 'string' ? req.body : '';
                            }
                        }

                        const newReq = {
                            ...req,
                            pinned: req.pinned !== undefined ? req.pinned : false, // preserve pinned state if provided
                            // json → use normalised string; form-data/urlencoded → handled via list
                            body: (req.body_type === 'form-data' || req.body_type === 'x-www-form-urlencoded')
                                ? ''
                                : (req.body_type === 'json' ? jsonBodyString : req.body),
                            // Ensure params/headers are arrays (backend might return null)
                            params_list: req.params_list || (req.params ? this.objToKeyValueList(req.params) : []),
                            headers_list: req.headers_list || (req.headers ? this.objToKeyValueList(req.headers) : []),
                            body_form_data_list: (req.body_type === 'form-data') 
                                ? (req.body_form_data_list || this.objToKeyValueList(bodyObj))
                                : [{ key: '', value: '', enabled: true, type: 'text' }],
                            body_urlencoded_list: (req.body_type === 'x-www-form-urlencoded')
                                ? (req.body_urlencoded_list || this.objToKeyValueList(bodyObj))
                                : [{ key: '', value: '', enabled: true, type: 'text' }],
                            // GraphQL fields
                            graphql_query: graphqlQuery,
                            graphql_variables: graphqlVariables
                        };
                        
                        // Ensure at least one empty row at the end
                        const ensureEmpty = (list, type = 'text') => {
                            if (!list.length || list[list.length - 1].key !== '' || list[list.length - 1].value !== '') {
                                list.push({ key: '', value: '', description: '', enabled: true, type });
                            }
                        };

                        ensureEmpty(newReq.params_list);
                        ensureEmpty(newReq.params_list);
                        ensureEmpty(newReq.headers_list);
                        ensureEmpty(newReq.body_form_data_list);
                        ensureEmpty(newReq.body_urlencoded_list);

                        if (existing) {
                            // Upgrade the light placeholder tab with the fully initialized tab at the exact same index
                            this.openRequests.splice(existingIdx, 1, newReq);
                        } else {
                            // ── Preview tab: replace the single unpinned tab if one exists ──
                            const unpinnedIdx = this.openRequests.findIndex(r => !r.pinned);
                            if (unpinnedIdx !== -1) {
                                // Remove the snapshot of the old unpinned tab
                                if (this.saveSnapshots) delete this.saveSnapshots[this.openRequests[unpinnedIdx].id];
                                this.openRequests.splice(unpinnedIdx, 1, newReq);
                            } else {
                                this.openRequests.push(newReq);
                            }
                        }
                        this.activeRequestId = req.id;
                        this.activeFolderId = req.collection_id;
                        this.currentRequest = newReq;
                        this.response = null;

                        // ── Record initial snapshot so hasUnsavedChanges() has a
                        // baseline. Without this every close would prompt the user.
                        try {
                            const initialSnap = JSON.stringify({
                                body:      newReq.body,
                                body_type: newReq.body_type,
                                url:       newReq.url,
                                method:    newReq.method,
                                name:      newReq.name
                            });
                            if (!this.saveSnapshots) this.saveSnapshots = {};
                            this.saveSnapshots[newReq.id] = initialSnap;
                        } catch(e) { /* non-fatal */ }
                    }
                    this.activeRequestId = req.id;
                    this.activeFolderId = req.collection_id;
                    this.requestError = null;
                    this.activeMainView = 'request';
                },

                // Pin a tab (make it permanent — no longer a preview tab)
                pinRequest(reqId) {
                    const req = this.openRequests.find(r => r.id === reqId);
                    if (req) req.pinned = true;
                },

                closeRequestTab(reqId) {
                    const index = this.openRequests.findIndex(r => r.id === reqId);
                    if (index === -1) return;

                    // ── Unsaved-changes / conflict guard ───────────────────────
                    const reqToClose = this.openRequests[index];
                    const hasConflict  = !!(this.remoteConflicts  && this.remoteConflicts[reqId]);
                    const hasUnsaved   = this.hasUnsavedChanges(reqToClose);

                    if (hasConflict || hasUnsaved) {
                        const msg = hasConflict
                            ? 'This request has a remote conflict with unsaved changes.\nClose without saving?'
                            : 'This request has unsaved changes.\nClose without saving?';
                        if (!confirm(msg)) return;
                    }

                    // Clean up conflict / snapshot tracking for this tab
                    if (this.remoteConflicts && this.remoteConflicts[reqId]) {
                        delete this.remoteConflicts[reqId];
                        this.remoteConflicts = { ...this.remoteConflicts };
                    }
                    if (this.saveSnapshots && this.saveSnapshots[reqId]) {
                        delete this.saveSnapshots[reqId];
                    }

                    this.openRequests.splice(index, 1);

                    if (this.activeRequestId === reqId) {
                        if (this.openRequests.length > 0) {
                            // Switch to the last opened request or the one before the closed one
                            const newActive = this.openRequests[Math.max(0, index - 1)];
                            this.activeRequestId = newActive.id;
                            this.currentRequest = newActive;
                            this.response = newActive.response || null;
                        } else {
                            this.activeRequestId = null;
                            this.currentRequest = null;
                            this.response = null;
                        }
                    }
                },

                // \u2500\u2500 Unsaved-changes helpers \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500

                /**
                 * Returns true ONLY when the user has changed something since the
                 * tab was opened or last saved.
                 *
                 * - Initial snapshot is written by _activateRequest() the moment a
                 *   tab is first opened, giving us a clean baseline.
                 * - saveRequest() overwrites the snapshot on every successful PUT.
                 * - No snapshot → treat as clean (no prompt).
                 */
                hasUnsavedChanges(req) {
                    if (!req || !this.saveSnapshots) return false;

                    const snap = this.saveSnapshots[req.id];
                    // No baseline recorded → treat as clean, never prompt.
                    if (!snap) return false;

                    try {
                        let currentBody = req.body;
                        if (req.body_type === 'json' && typeof currentBody === 'object' && currentBody !== null) {
                            currentBody = JSON.stringify(currentBody, null, 2);
                        }
                        const current = JSON.stringify({
                            body:      currentBody,
                            body_type: req.body_type,
                            url:       req.url,
                            method:    req.method,
                            name:      req.name
                        });
                        return current !== snap;
                    } catch(e) {
                        return false;
                    }
                },

                /**
                 * Accept the remote version: replace the open tab with the incoming data
                 * and clear the conflict flag so the banner disappears.
                 */
                acceptRemoteChanges(reqId) {
                    const conflict = this.remoteConflicts && this.remoteConflicts[reqId];
                    if (!conflict) return;

                    // Re-activate with remote data (updates body, lists, etc.)
                    this._activateRequest(conflict.remoteData);

                    // Clear conflict & snapshot so the banner hides
                    delete this.remoteConflicts[reqId];
                    this.remoteConflicts = { ...this.remoteConflicts };
                    delete this.saveSnapshots[reqId]; // force re-snap on next save
                    toastr.info('Remote changes applied.');
                },

                /**
                 * Keep local state — just dismiss the conflict banner without applying remote.
                 */
                dismissConflict(reqId) {
                    if (!this.remoteConflicts) return;
                    delete this.remoteConflicts[reqId];
                    this.remoteConflicts = { ...this.remoteConflicts };
                    toastr.warning('Remote changes dismissed. Remember to save your work.');
                },

                viewSavedResponse(res) {
                    this.response = {
                        status_code: res.status_code,
                        duration_ms: res.duration_ms,
                        size_bytes: res.size_bytes,
                        response_body: res.response_body,
                        response_headers: res.response_headers || {}, // Ensure headers exist
                        status_text: res.status_text // If saved
                    };
                    this.responseBodyView = 'pretty';
                    // Ensure response pane is visible if previously collapsed
                    if (this.responseHeight < 50) {
                        this.responseHeight = 300;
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
                    this.response = null;
                    this.tabContextMenu.show = false;
                },

                switchRequestTab(reqId) {
                    const req = this.openRequests.find(r => r.id === reqId);
                    if (req) {
                        this.selectRequest(req);

                        if (this.activeTab === 'comments') {
                            this.fetchComments(reqId);
                        }
                    }
                },

                findRequestInTree(reqId) {
                    const search = (items) => {
                        for (const item of items) {
                            if (item.requests) {
                                const found = item.requests.find(r => r.id == reqId);
                                if (found) return found;
                            }
                            if (item.all_children && item.all_children.length > 0) {
                                const found = search(item.all_children);
                                if (found) return found;
                            }
                        }
                        return null;
                    };
                    return search(this.collections);
                },

                expandTreeToRequest(reqId, select = false) {
                    const expandToRequest = (items, id) => {
                        for (const item of items) {
                            // Check if request is in this collection
                            if (item.requests && item.requests.some(r => r.id == id)) {
                                item.expanded = true;
                                this.expandedCollectionIds.add(String(item.id));
                                return item.requests.find(r => r.id == id);
                            }
                            
                            // Check children
                            if (item.all_children && item.all_children.length > 0) {
                                const found = expandToRequest(item.all_children, id);
                                if (found) {
                                    item.expanded = true;
                                    this.expandedCollectionIds.add(String(item.id));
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
                    
                    // Persist newly expanded items
                    localStorage.setItem('expanded_collections', JSON.stringify(Array.from(this.expandedCollectionIds)));
                },

                expandTreeToFolder(folderId) {
                    const expandToFolder = (items, id) => {
                        for (const item of items) {
                            if (item.id == id) {
                                item.expanded = true;
                                this.expandedCollectionIds.add(String(item.id));
                                return true;
                            }
                            
                            if (item.all_children && item.all_children.length > 0) {
                                const found = expandToFolder(item.all_children, id);
                                if (found) {
                                    item.expanded = true;
                                    this.expandedCollectionIds.add(String(item.id));
                                    return true;
                                }
                            }
                        }
                        return false;
                    };

                    expandToFolder(this.collections, folderId);
                    localStorage.setItem('expanded_collections', JSON.stringify(Array.from(this.expandedCollectionIds)));
                },

                saveRequest() {
                    if (!this.currentRequest) return;
                    
                    // Build body based on body_type
                    let saveBody;
                    if (this.currentRequest.body_type === 'graphql') {
                        // Serialize GraphQL query + variables as JSON body
                        let variables = {};
                        try {
                            variables = JSON.parse(this.currentRequest.graphql_variables || '{}');
                        } catch(e) { /* keep empty */ }
                        saveBody = JSON.stringify({
                            query: this.currentRequest.graphql_query || '',
                            variables: variables
                        });
                    } else if (this.currentRequest.body_type === 'form-data') {
                        saveBody = (this.currentRequest.body_form_data_list || []).filter(item => item.key && item.key.trim() !== '');
                    } else if (this.currentRequest.body_type === 'x-www-form-urlencoded') {
                        saveBody = (this.currentRequest.body_urlencoded_list || []).filter(item => item.key && item.key.trim() !== '');
                    } else {
                        // json / raw: ensure we always send a string, never an object
                        const rawBody = this.currentRequest.body;
                        if (this.currentRequest.body_type === 'json' && typeof rawBody === 'object' && rawBody !== null) {
                            try { saveBody = JSON.stringify(rawBody, null, 2); } catch(e) { saveBody = ''; }
                        } else {
                            saveBody = rawBody;
                        }
                    }

                    const payload = {
                        ...this.currentRequest,
                        params: (this.currentRequest.params_list || []).filter(item => item.key && item.key.trim() !== ''),
                        headers: (this.currentRequest.headers_list || []).filter(item => item.key && item.key.trim() !== ''),
                        body: saveBody
                    };

                    // Record snapshot for unsaved-changes detection (conflict system)
                    const reqIdForSnapshot = this.currentRequest.id;

                    axios.put(`/api/collections/${this.currentRequest.collection_id}/requests/${this.currentRequest.id}`, payload)
                        .then(res => {
                            toastr.success('Request saved');

                            // ── Snapshot: mark this request as clean after a successful save
                            try {
                                const snap = JSON.stringify({ body: payload.body, body_type: payload.body_type, url: payload.url, method: payload.method, name: payload.name });
                                this.saveSnapshots[reqIdForSnapshot] = snap;
                            } catch(e) { /* ignore */ }

                            // ── Clear any remote-conflict flag now we have saved
                            if (this.remoteConflicts[reqIdForSnapshot]) {
                                delete this.remoteConflicts[reqIdForSnapshot];
                                this.remoteConflicts = { ...this.remoteConflicts };
                            }

                            const currentReqId = this.currentRequest.id;
                            this.fetchCollections().then(() => {
                                this.expandTreeToRequest(currentReqId);
                            });
                        })
                        .catch(err => {
                            toastr.error(err.response?.data?.message || 'Failed to save request');
                        });
                },



                executeRequest() {
                    this.requestError = null;
                    const url = this.currentRequest.url || '';
                    
                    // 1. Check for missing or empty environment variables
                    const urlVars = this.getMissingVariables(url);
                    if (urlVars.length > 0) {
                        this.requestError = `Missing or empty environment variables: ${urlVars.join(', ')}`;
                        this.activeResponseTab = 'body';
                        if (this.responseHeight < 300) this.responseHeight = 300;
                        return;
                    }

                    // 2. Resolve URL and check if absolute
                    const resolvedUrl = this.resolveString(url);
                    if (!resolvedUrl.startsWith('http://') && !resolvedUrl.startsWith('https://')) {
                        this.requestError = `Error: Invalid URI "${url}"`;
                        this.activeResponseTab = 'body';
                        if (this.responseHeight < 300) this.responseHeight = 300;
                        return;
                    }

                    // 3. Execute pre-request script
                    if (!this.executePreScript()) {
                        return; // Script failed, abort request
                    }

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
                        const filteredParams = (this.currentRequest.params_list || []).filter(item => item.key && item.key.trim() !== '');
                        const filteredHeaders = (this.currentRequest.headers_list || []).filter(item => item.key && item.key.trim() !== '');
                        payload.append('params', JSON.stringify(filteredParams));
                        payload.append('headers', JSON.stringify(filteredHeaders));
                        
                        // Add form-data fields (Definition)
                        const filteredBody = (this.currentRequest.body_form_data_list || []).filter(item => item.key && item.key.trim() !== '');
                        payload.append('body', JSON.stringify(filteredBody));

                        // Append actual files for processing if needed
                        filteredBody.forEach((field) => {
                            if (field.enabled && field.type === 'file' && field.file) {
                                payload.append(`body_files[${field.key}]`, field.file);
                            }
                        });
                        
                        headers = { 'Content-Type': 'multipart/form-data' };
                    } else if (this.currentRequest.body_type === 'x-www-form-urlencoded') {
                         // Prepare for server-side logging or execution that might expect body array
                         payload = new FormData(); // Only used for logging endpoint or native bridge setup structure

                         // For actual execution logic below, we handle it separately
                         headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
                    }
                    // 1. Prepare Log Payload (Filtered & Parsed)
                    // The user wants: "only pass the only enable true on header / body with parsed data"
                    // So we must manually build the payload here to match what executeClientSideRequest uses.

                    let logBody = this.currentRequest.body;
                    // Filter Body (if form-data or array)
                    if (this.currentRequest.body_type === 'graphql') {
                        // GraphQL: serialize query + variables for logging
                        let variables = {};
                        try {
                            variables = JSON.parse(this.currentRequest.graphql_variables || '{}');
                        } catch(e) { /* keep empty */ }
                        logBody = JSON.stringify({
                            query: this.sub(this.currentRequest.graphql_query || ''),
                            variables: variables
                        });
                    } else if (this.currentRequest.body_type === 'form-data') {
                        // FIX: Use body_form_data_list for form-data, as .body might be null
                        logBody = this.currentRequest.body_form_data_list || [];
                        if (Array.isArray(logBody)) {
                            logBody = logBody.filter(item => item.key && (item.enabled === undefined || item.enabled === true || item.enabled === 'true'))
                                             .map(item => ({ ...item, key: this.sub(item.key), value: this.sub(item.value) }));
                        }
                    } else if (typeof logBody === 'string') {
                        // Raw string body -> substitute
                        // Raw string body -> substitute
                        logBody = this.sub(logBody);
                    } else if (this.currentRequest.body_type === 'x-www-form-urlencoded') {
                        logBody = this.currentRequest.body_urlencoded_list || [];
                        if (Array.isArray(logBody)) {
                            logBody = logBody.filter(item => item.key && (item.enabled === undefined || item.enabled === true || item.enabled === 'true'))
                                             .map(item => ({ ...item, key: this.sub(item.key), value: this.sub(item.value) }));
                        }
                    }

                    // Filter & Parse Headers
                    let logHeaders = {};
                    if (Array.isArray(this.currentRequest.headers_list)) {
                        this.currentRequest.headers_list.forEach(h => {
                             if (h.key && (h.enabled === undefined || h.enabled === true || h.enabled === 'true')) {
                                 logHeaders[this.sub(h.key)] = this.sub(h.value);
                             }
                        });
                    }
                    // Prepare Payload
                    payload = {
                        id: this.currentRequest.id, // ID is required
                        method: this.currentRequest.method,
                        url: this.sub(this.currentRequest.url), // Parsed URL
                        headers: logHeaders, // Parsed & Filtered Headers
                        body: logBody, // Parsed & Filtered Body
                        environment_id: this.currentEnvironmentId,
                    };

                    this.executeClientSideRequest();

                    axios.post(`/api/logs/store`, payload, { headers })
                        .catch(err => {
                            toastr.error('Failed to log request: ' + (err.response?.data?.message || err.message));
                            this.isLoading = false;
                        });
                },

                sub(str) {
                    if (typeof str !== 'string') return str;
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (!env || !env.variables) return str;

                    return str.replace(/\{\{\s*(.+?)\s*\}\}/g, (match, key) => {
                        const v = env.variables.find(v => v.key === key.trim());
                        return v ? v.value : match;
                    });
                },

                getMissingVariables(str) {
                    if (str === null || str === undefined) return [];
                    const safeStr = String(str);
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    const missing = [];
                    const matches = safeStr.matchAll(/\{\{(.+?)\}\}/g);
                    
                    for (const match of matches) {
                        const key = match[1].trim();
                        const variable = env && env.variables ? env.variables.find(v => v.key === key) : null;
                        
                        // Check if variable exists AND has a non-empty value
                        if (!variable || variable.value === null || variable.value === undefined || String(variable.value).trim() === '') {
                            missing.push(key);
                        }
                    }
                    return missing;
                },

                resolveString(str) {
                    if (str === null || str === undefined) return '';
                    const safeStr = String(str);
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    if (!env || !env.variables) return safeStr;

                    return safeStr.replace(/\{\{(.+?)\}\}/g, (match, key) => {
                        const variable = env.variables.find(v => v.key === key.trim());
                        return variable ? variable.value : ''; // Replace with empty string if not found
                    });
                },

                // Script Execution Engine
                createPmObject(responseData = null) {
                    const self = this;
                    const env = this.environments.find(e => e.id == this.currentEnvironmentId);
                    
                    const pm = {
                        environment: {
                            get: (key) => {
                                if (!env || !env.variables) return undefined;
                                const variable = env.variables.find(v => v.key === key);
                                return variable ? variable.value : undefined;
                            },
                            set: (key, value) => {
                                if (!env) {
                                    console.warn('[pm.environment.set] No environment selected');
                                    return;
                                }
                                if (!env.variables) env.variables = [];
                                const existing = env.variables.find(v => v.key === key);
                                if (existing) {
                                    existing.value = String(value);
                                } else {
                                    env.variables.push({
                                        tempId: 'temp-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9),
                                        key: key,
                                        value: String(value),
                                        enabled: true
                                    });
                                }
                                // Auto-save the environment variable
                                self.saveEnvironmentVariable(env, { key, value: String(value) });
                            }
                        },
                        request: {
                            url: this.currentRequest?.url || '',
                            method: this.currentRequest?.method || 'GET',
                            headers: this.currentRequest?.headers_list?.filter(h => h.enabled && h.key).reduce((acc, h) => { acc[h.key] = h.value; return acc; }, {}) || {},
                            body: this.currentRequest?.body || ''
                        }
                    };

                    // Add response object only for post-response scripts
                    if (responseData) {
                        pm.response = {
                            json: () => {
                                try {
                                    return JSON.parse(responseData.response_body || '{}');
                                } catch (e) {
                                    console.error('[pm.response.json] Failed to parse response:', e);
                                    return null;
                                }
                            },
                            text: () => responseData.response_body || '',
                            code: responseData.status_code || 0,
                            status: responseData.status_code || 0,
                            responseTime: responseData.duration_ms || 0,
                            headers: {
                                get: (name) => {
                                    const headers = responseData.response_headers || {};
                                    const key = Object.keys(headers).find(k => k.toLowerCase() === name.toLowerCase());
                                    return key ? headers[key] : null;
                                },
                                all: () => responseData.response_headers || {}
                            }
                        };
                    }
                    
                    // Visualizer
                    pm.visualizer = {
                        set: (template, data) => {
                            if (self.response) {
                                // 1. Update the property directly on the object
                                self.response.visualizer = { template, data: data || {} };
                                
                                // 2. Trigger reactivity by shallow copy assignment
                                self.response = { ...self.response }; 
                                
                                // 3. Ensure persistence to the current request object if it matches
                                if (self.currentRequest && self.currentRequest.response) {
                                    self.currentRequest.response.visualizer = self.response.visualizer;
                                }
                            }
                        }
                    };

                    return pm;
                },

                saveEnvironmentVariable(env, variable) {
                    // Debounced save to avoid too many API calls
                    if (this._saveEnvTimeout) clearTimeout(this._saveEnvTimeout);
                    this._saveEnvTimeout = setTimeout(() => {
                        // Find the variable in env.variables to get its ID
                        const existingVar = env.variables.find(v => v.key === variable.key);
                        
                        if (existingVar && existingVar.id) {
                            // Update existing variable
                            axios.put(`/api/variables/${existingVar.id}`, {
                                value: variable.value
                            }).catch(err => {
                                console.error('Failed to update environment variable:', err);
                            });
                        } else {
                            // Create new variable
                            axios.post('/api/variables', {
                                key: variable.key,
                                value: variable.value,
                                environment_id: env.id
                            }).then(res => {
                                // Update local variable with returned ID
                                const localVar = env.variables.find(v => v.key === variable.key);
                                if (localVar) localVar.id = res.data.id;
                            }).catch(err => {
                                console.error('Failed to create environment variable:', err);
                            });
                        }
                    }, 500);
                },

                executePreScript() {
                    const script = this.currentRequest?.pre_script;
                    if (!script || !script.trim()) return true;

                    try {
                        const pm = this.createPmObject();
                        const scriptFunction = new Function('pm', 'console', script);
                        scriptFunction(pm, console);
                        return true;
                    } catch (err) {
                        console.error('[Pre-request Script Error]', err);
                        toastr.error('Pre-request script error: ' + err.message);
                        return false;
                    }
                },

                executePostScript(responseData) {
                    const script = this.currentRequest?.post_script;
                    if (!script || !script.trim()) return;

                    try {
                        const pm = this.createPmObject(responseData);
                        const scriptFunction = new Function('pm', 'console', script);
                        scriptFunction(pm, console);
                    } catch (err) {
                        console.error('[Post-response Script Error]', err);
                        toastr.error('Post-response script error: ' + err.message);
                    }
                },

                executeClientSideRequest() {
                    this.performRequest(this.currentRequest)
                        .then(response => {
                            this.response = response;
                            this.currentRequest.response = response; // Persist response

                            // Auto-restore response panel if minimized
                            if (this.responseMinimized) {
                                this.responseMinimized = false;
                                const target = Math.round(window.innerHeight * 0.30);
                                this.responseHeight = Math.max(target, this.prevResponseHeight || 300);
                            }

                            // Execute post-response script
                            this.executePostScript(response);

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
                        const paramsList = req.params_list || [];
                        const queryString = new URLSearchParams();
                        
                        paramsList.forEach(p => {
                            if (p.enabled && p.key) {
                                queryString.append(this.resolveString(p.key), this.resolveString(p.value));
                            }
                        });

                        if (queryString.toString()) {
                            url += (url.includes('?') ? '&' : '?') + queryString.toString();
                        }

                        // Prepare Headers
                        const headers = {};
                        const headerObj = this.keyValueListToObj(req.headers_list);
                        Object.entries(headerObj).forEach(([key, value]) => {
                            const cleanKey = this.resolveString(key).trim();
                            const cleanValue = this.resolveString(value).trim();
                            if (cleanKey) {
                                headers[cleanKey] = cleanValue;
                            }
                        });

                        // Prepare Body
                        let data = null;
                        if (method !== 'GET' && method !== 'HEAD') {
                            if (req.body_type === 'graphql') {
                                // GraphQL: Send as JSON with query and variables
                                let variables = {};
                                try {
                                    variables = JSON.parse(this.resolveString(req.graphql_variables || '{}'));
                                } catch(e) { /* keep empty */ }
                                data = {
                                    query: this.resolveString(req.graphql_query || ''),
                                    variables: variables
                                };
                                if (!Object.keys(headers).some(k => k.toLowerCase() === 'content-type')) {
                                    headers['Content-Type'] = 'application/json';
                                }
                            } else if (req.body_type === 'json') {
                                try {
                                    const resolvedBody = this.resolveString(req.body);
                                    data = JSON.parse(resolvedBody);
                                    if (!Object.keys(headers).some(k => k.toLowerCase() === 'content-type')) {
                                        headers['Content-Type'] = 'application/json';
                                    }
                                } catch (e) {
                                    data = this.resolveString(req.body);
                                }
                            } else if (req.body_type === 'form-data') {
                                if (window.IS_NATIVE || window.apiVaultNative?.sendRequest) {
                                    // For Native: Serialize as array of objects
                                    // The Main Process will reconstruct FormData
                                    data = [];
                                    const formDataList = req.body_form_data_list || [];
                                    formDataList.forEach(field => {
                                        if (field.enabled && field.key) {
                                            const item = {
                                                key: this.resolveString(field.key),
                                                type: field.type || 'text'
                                            };
                                            
                                            if (field.type === 'file' && field.file) {
                                                // For files, we need the path
                                                // In Electron renderer with contextIsolation: false or specific setup, 
                                                // File object might emit path. If not, we rely on what's available.
                                                // Usually field.file.path is available in Electron if not stripped by security.
                                                item.value = field.file.path || field.file.name; 
                                                item.isFile = true;
                                            } else {
                                                item.value = this.resolveString(field.value);
                                            }
                                            data.push(item);
                                        }
                                    });
                                    
                                    // Content-Type header will be set by the Main process utilizing form-data lib
                                    // But we should ensure we don't send individual Content-Type here checking for conflicts
                                    const contentTypeKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-type');
                                    if (contentTypeKey) {
                                        delete headers[contentTypeKey];
                                    }
                                } else {
                                    // Standard Web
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
                                    
                                    const contentTypeKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-type');
                                    if (contentTypeKey) {
                                        delete headers[contentTypeKey];
                                    }
                                }
                            } else if (req.body_type === 'x-www-form-urlencoded') {
                                if (window.IS_NATIVE || window.apiVaultNative?.sendRequest) {
                                     // For native, similar to form-data, we send array for reconstruction
                                     data = [];
                                     const urlEncodedList = req.body_urlencoded_list || [];
                                     urlEncodedList.forEach(field => {
                                         if (field.enabled && field.key) {
                                             data.push({
                                                 key: this.resolveString(field.key),
                                                 value: this.resolveString(field.value)
                                             });
                                         }
                                     });
                                     // Native bridge will handle encoding if header is set or we might need to pre-encode string?
                                     // Usually native libraries take body map. Let's assume array of kvp is fine for our bridge if updated, 
                                     // OR standard is to send string.
                                     // SAFEST: Send pre-encoded string for native too? 
                                     // If we send string, `data` should be string.
                                     const params = new URLSearchParams();
                                     urlEncodedList.forEach(field => {
                                         if (field.enabled && field.key) {
                                             params.append(this.resolveString(field.key), this.resolveString(field.value));
                                         }
                                     });
                                     data = params.toString(); 

                                } else {
                                    // Web Standard
                                    data = new URLSearchParams();
                                    const urlEncodedList = req.body_urlencoded_list || [];
                                    urlEncodedList.forEach(field => {
                                        if (field.enabled && field.key) {
                                            data.append(this.resolveString(field.key), this.resolveString(field.value));
                                        }
                                    });
                                }
                                
                                const contentTypeKey = Object.keys(headers).find(k => k.toLowerCase() === 'content-type');
                                if (!contentTypeKey) {
                                    headers['Content-Type'] = 'application/x-www-form-urlencoded';
                                }
                            }
                        }

                        const startTime = Date.now();

                        // Native Bridge (Electron)
                        if (window.IS_NATIVE || window.apiVaultNative?.sendRequest) {
                            
                            if (!window.apiVaultNative?.sendRequest) {
                                console.error('[NativeBridge] FATAL: IS_NATIVE is true but bridge is missing!');
                            }

                            // Auto-inject Auth Token if available and not already set
                            const authToken = localStorage.getItem('auth_token');
                            if (authToken && !Object.keys(headers).some(k => k.toLowerCase() === 'authorization')) {
                                headers['Authorization'] = `Bearer ${authToken}`;
                            }

                            // Build TLS/mTLS options for native bridge
                            const nativeOpts = {
                                method: method,
                                url: url,
                                headers: headers,
                                data: data,
                                timeout: 600000, // 10 minutes
                                responseType: 'arraybuffer'
                            };

                            // Inject mTLS cert/key/ca when request-level tls_verify is enabled
                            if (req.tls_verify === true) {
                                const tlsEnv = this.environments.find(e => e.id == this.currentEnvironmentId);
                                if (tlsEnv) {
                                    if (tlsEnv.tls_cert_full_path) nativeOpts.certPath = tlsEnv.tls_cert_full_path;
                                    if (tlsEnv.tls_key_full_path) nativeOpts.keyPath = tlsEnv.tls_key_full_path;
                                    if (tlsEnv.tls_ca_bundle_full_path) nativeOpts.caPath = tlsEnv.tls_ca_bundle_full_path;
                                    if (tlsEnv.tls_passphrase) nativeOpts.passphrase = tlsEnv.tls_passphrase;
                                    nativeOpts.rejectUnauthorized = true;
                                }
                            }

                            // Inject proxy settings when per-request use_proxy is enabled
                            if (req.use_proxy === true) {
                                const proxyEnv = this.environments.find(e => e.id == this.currentEnvironmentId);
                                if (proxyEnv && proxyEnv.proxy_url) {
                                    nativeOpts.proxyUrl = proxyEnv.proxy_url;
                                    nativeOpts.proxyType = proxyEnv.proxy_type || 'http';
                                    if (proxyEnv.proxy_username) {
                                        nativeOpts.proxyUsername = proxyEnv.proxy_username;
                                        nativeOpts.proxyPassword = proxyEnv.proxy_password || '';
                                    }
                                }
                            }

                            window.apiVaultNative.sendRequest(nativeOpts).then(nativeRes => {
                                const duration = Date.now() - startTime;
                                
                                if (nativeRes.error) {
                                    resolve({
                                        status_code: 0,
                                        response_body: 'Error: ' + nativeRes.message
                                    });
                                    return;
                                }

                                // Handle response data — native may return arraybuffer or plain object
                                const decoder = new TextDecoder('utf-8');
                                let textBody = '';
                                let byteLength = 0;

                                if (nativeRes.data instanceof ArrayBuffer || ArrayBuffer.isView(nativeRes.data)) {
                                    byteLength = nativeRes.data.byteLength || nativeRes.data.length || 0;
                                    if (byteLength > 1024 * 300) {
                                        const partial = new Uint8Array(nativeRes.data.slice(0, 1024 * 50)); 
                                        textBody = decoder.decode(partial) + '\n\n... Response too large for full display (truncated) ...';
                                    } else if (nativeRes.data) {
                                        textBody = decoder.decode(nativeRes.data);
                                    }
                                } else if (typeof nativeRes.data === 'string') {
                                    textBody = nativeRes.data;
                                    byteLength = new TextEncoder().encode(textBody).length;
                                } else if (nativeRes.data !== null && nativeRes.data !== undefined) {
                                    textBody = JSON.stringify(nativeRes.data, null, 2);
                                    byteLength = new TextEncoder().encode(textBody).length;
                                }


                                const response = {
                                    status_code: nativeRes.status,
                                    duration_ms: duration,
                                    size_bytes: byteLength,
                                    response_body: textBody,
                                    raw_body: nativeRes.data,
                                    response_headers: nativeRes.headers,
                                    actual_request: {
                                        url: url,
                                        method: method,
                                        headers: headers,
                                        body: Array.isArray(data) ? data.reduce((acc, item) => { acc[item.key] = item.value; return acc; }, {}) : data
                                    }
                                };
                                resolve(response);
                            }).catch(err => {
                                resolve({
                                    status_code: 0,
                                    response_body: 'Bridge Error: ' + err.message
                                });
                            });
                            return;
                        }

                        // Standard Web Request (Axios)
                        const client = axios.create();
                        client({
                            method: method,
                            url: url,
                            headers: headers,
                            data: data,
                            timeout: 600000, // 10 minutes
                            responseType: 'arraybuffer',
                            validateStatus: () => true
                        })
                        .then(res => {
                            const duration = Date.now() - startTime;
                            const decoder = new TextDecoder('utf-8');
                            let textBody = '';
                            
                            if (res.data.byteLength > 1024 * 300) {
                                const partial = new Uint8Array(res.data.slice(0, 1024 * 50)); 
                                textBody = decoder.decode(partial) + '\n\n... Response too large for full display (truncated) ...';
                            } else {
                                textBody = decoder.decode(res.data);
                            }
                            
                            // Convert FormData to object for logging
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
                                response_body: textBody,
                                raw_body: res.data,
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
                            resolve(response);
                        });
                    });
                },

                // AI Test Feature (Uses AiTestModule from ai-test.js)
                startAiTest() {
                    if (!window.AiTestModule) {
                        toastr.error('AI Test Module not loaded');
                        return;
                    }

                    const url = this.currentRequest.url || '';
                    const resolvedUrl = this.resolveString(url).trim();

                    if (!resolvedUrl) {
                        toastr.error('URL is required for AI test');
                        return;
                    }

                    // Validate protocol
                    if (!resolvedUrl.startsWith('http://') && !resolvedUrl.startsWith('https://')) {
                        toastr.error('Invalid URL: Missing http:// or https://');
                        return;
                    }

                    // Validate domain/hostname (must have a dot or be localhost)
                    try {
                        const parsedUrl = new URL(resolvedUrl);
                        const hostname = parsedUrl.hostname;
                        if (!hostname.includes('.') && hostname !== 'localhost') {
                            toastr.error('Invalid Domain: A valid domain/IP with a dot or localhost is required');
                            return;
                        }
                    } catch (e) {
                        toastr.error('Invalid URL format');
                        return;
                    }
                    
                    const variants = window.AiTestModule.generateTestVariants(this.currentRequest, this.resolveString.bind(this));
                    this.aiTestVariantCount = variants.length;
                    
                    // Ask for Custom Success Condition (Consolidated)
                    this.pendingAiTestVariants = variants;
                    this.userConditionValue = '';
                    this.showUserConditionModal = true;
                    
                    window.focus();
                    setTimeout(() => {
                        const el = document.getElementById('user-condition-value');
                        if (el) el.focus();
                    }, 100);
                },

                confirmAiTest() {
                    const variants = this.pendingAiTestVariants;
                    const userCondition = this.userConditionValue;
                    
                    this.showUserConditionModal = false;
                    this.isLoading = true;
                    const self = this;
                    window.AiTestModule.runAiTest(variants, this.performRequest.bind(this), { 
                        resolveString: this.resolveString.bind(this),
                        userCondition: userCondition ? userCondition.trim() : null,
                        // Context data for saving results
                        workspaceId: {{ $workspace->id ?? 'null' }}, 
                        collectionId: this.currentRequest.collection_id,
                        requestId: this.currentRequest.id,
                        targetUrl: this.resolveString(this.currentRequest.url),
                        method: this.currentRequest.method
                    })
                    .finally(() => {
                        self.isLoading = false;
                    });
                },


                // Old generateTestVariants, runAiTest, and downloadAiTestReport methods removed
                // These are now handled by window.AiTestModule in /js/ai-test.js



                // runAiTest and downloadAiTestReport are now in /js/ai-test.js


                // Response Viewer Features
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
