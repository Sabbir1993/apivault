flows: [],
flowsLoaded: false,
currentFlow: null,
flowSearchQuery: '',
isFlowRunning: false,
drawflow: null,
selectedNodeId: null,
selectedNodeData: null,
flowExecutionLogs: [],
showFlowReportModal: false,
flowReportSummary: { status: 'pending', duration: 0, totalNodes: 0 },
showCreateFlowModal: false,
newFlowName: '',
newFlowCollectionId: '',
newFlowEnvironmentId: '',
showScriptHelpModal: false,
maxIndex: 0,

// Environment & Variables
environments: [],
selectedEnvironmentId: '',
currentEnvironment: null, // Loaded object

get allRequests() {
    try {
        let reqs = [];
        const flat = (items) => {
            if (!items || !Array.isArray(items)) return;
            items.forEach(item => {
                if (item && item.requests && Array.isArray(item.requests)) {
                    reqs = [...reqs, ...item.requests];
                }
                const kids = item?.all_children || item?.children;
                if (kids) flat(kids);
            });
        };
        if (this.collections) flat(this.collections);
        return reqs;
    } catch (e) {
        console.error("allRequests error:", e);
        return [];
    }
},

get scopedRequests() {
    try {
        if (!this.currentFlow || !this.currentFlow.collection_id) return this.allRequests || [];
        
        let targetId = this.currentFlow.collection_id;
        let rootNode = null;
        
        const find = (items) => {
            if (!items || !Array.isArray(items)) return false;
            for (const item of items) {
                if (item && item.id == targetId) { rootNode = item; return true; }
                const kids = item?.all_children || item?.children;
                if (kids && find(kids)) return true;
            }
            return false;
        };
        
        if (this.collections) find(this.collections);
        if (!rootNode) return this.allRequests || [];
        
        let reqs = [];
        const fill = (item) => {
            if (item && item.requests && Array.isArray(item.requests)) {
                reqs = [...reqs, ...item.requests];
            }
            const kids = item?.all_children || item?.children;
            if (kids && Array.isArray(kids)) kids.forEach(fill);
        };
        fill(rootNode);
        return reqs;
    } catch (e) {
        console.error("scopedRequests error:", e);
        return this.allRequests || [];
    }
},

get scopedRequestsTree() {
    try {
        if (!this.currentFlow || !this.currentFlow.collection_id) return [];
        
        let targetId = this.currentFlow.collection_id;
        let rootNode = null;
        
        const find = (items) => {
            if (!items || !Array.isArray(items)) return false;
            for (const item of items) {
                if (item && item.id == targetId) { rootNode = item; return true; }
                const kids = item?.all_children || item?.children;
                if (kids && find(kids)) return true;
            }
            return false;
        };
        
        if (this.collections) find(this.collections);
        
        if (!rootNode) {
            return (this.allRequests || []).map(req => ({
                id: String(req.id),
                name: req.name,
                method: req.method,
                displayName: "[" + req.method + "] " + req.name,
                uid: 'fallback-req-' + req.id
            }));
        }

        let tree = [];
        const build = (item, depth = 0, pathPrefix = '') => {
            if (!item) return;
            
            const currentPath = pathPrefix ? pathPrefix + ' / ' + item.name : item.name;

            if (item.requests && Array.isArray(item.requests)) {
                item.requests.forEach(req => {
                    // Use immediate parent name if available, or just path
                    // User asked for "directory name before"
                    // Let's use the full path except the root collection name if it's too long?
                    // Or just use the immediate parent? "directory name" implies parent folder.
                    // Let's use the pathPrefix (which includes parent folders).
                    // Actually passing pathPrefix is better.
                    // If depth is 0 (root), pathPrefix is empty.
                    
                    const dirName = pathPrefix ? pathPrefix : 'Root';
                    const displayPath = pathPrefix ? `(${pathPrefix}) ` : '';
                    
                    tree.push({ 
                        id: String(req.id), 
                        name: req.name, 
                        method: req.method, 
                        // Indented logic for tree, but we append path for clarity?
                        // Or we just change the name directly?
                        // "directory name before to identify properly if same named request exist"
                        // So: [POST] ParentFolder / RequestName
                        displayName: "\u00A0\u00A0".repeat(Math.max(0, depth)) + "↳ [" + req.method + "] " + (pathPrefix ? pathPrefix + " / " : "") + req.name,
                        tooltip: "[" + req.method + "] " + (pathPrefix ? pathPrefix + " / " : "") + req.name,
                        uid: 'req-' + req.id
                    });
                });
            }
            
            const kids = item.all_children || item.children;
            if (kids && Array.isArray(kids)) {
                kids.forEach(child => {
                    if (!child) return;
                    tree.push({ 
                        id: null, 
                        name: child.name, 
                        isFolder: true, 
                        displayName: "\u00A0\u00A0".repeat(Math.max(0, depth)) + "📁 " + child.name,
                        uid: 'folder-' + (child.id || Math.random().toString(36).substr(2, 9))
                    });
                    // Recursive call with updated path
                    // We only want to add "Folder" to the path prefix for its children
                    // If top level, pathPrefix is empty.
                    // For children of this folder, pathPrefix should be child.name (if empty) or prefix + / + child.name
                    const childPath = pathPrefix ? pathPrefix + ' / ' + child.name : child.name;
                    build(child, depth + 1, childPath);
                });
            }
        };
        
        build(rootNode);
        return tree;
    } catch (e) {
        console.error("scopedRequestsTree error:", e);
        return [];
    }
},

get filteredFlows() {
    if (!this.flowSearchQuery) return this.flows;
    const q = this.flowSearchQuery.toLowerCase();
    return this.flows.filter(f => f.name.toLowerCase().includes(q));
},

async initFlows() {
    try {
        const flowsRes = await axios.get(`${this.appUrl}/api/workspaces/${this.workspaceId}/flows`);
        this.flows = Array.isArray(flowsRes.data) ? flowsRes.data : (flowsRes.data.data || []);
        this.flowsLoaded = true;
        // Environments are loaded lazily or elsewhere if needed, user requested removal from here.
    } catch (e) {
        console.error('Failed to load flows', e);
    }
},

initDrawflow() {
    const id = document.getElementById('drawflow');
    if (!id) return;
    
    // If we already have an instance, check if it's still healthy
    if (this.drawflow) {
        // If the container is still the same, don't re-init
        if (this.drawflow.container === id) return;
        // Otherwise, the DOM was recreated, we need a new instance
    }
    
    this.drawflow = new Drawflow(id);
    this.drawflow.reroute = false; 
    this.drawflow.reroute_fix_curvature = false;
    this.drawflow.curvature = 0.5;
    this.drawflow.force_first_input = false;
    this.drawflow.editor_mode = 'edit';
    
    // Override updateConnectionNodes to add fan-out for multiple connections
    const originalUpdateConnectionNodes = this.drawflow.updateConnectionNodes.bind(this.drawflow);
    this.drawflow.updateConnectionNodes = (nodeId) => {
        originalUpdateConnectionNodes(nodeId);
        // Apply fan-out after Drawflow updates connections
        requestAnimationFrame(() => {
            setTimeout(() => {
                this.fanOutMultipleConnections();
            }, 20);
        });
    };
    
    this.drawflow.start();
    
    // Node Select/Delete Events
    this.drawflow.on('nodeSelected', (id) => {
        this.selectedNodeId = id;
        this.selectedNodeData = JSON.parse(JSON.stringify(this.drawflow.getNodeFromId(id).data));
    });
    
    this.drawflow.on('nodeUnselected', () => {
        this.selectedNodeId = null;
        this.selectedNodeData = null;
    });
    
    // Hook into connection events to fix alignment
    this.drawflow.on('connectionCreated', () => {
        requestAnimationFrame(() => {
            setTimeout(() => {
                this.fanOutMultipleConnections();
            }, 50);
        });
    });
    
    this.drawflow.on('connectionRemoved', () => {
        requestAnimationFrame(() => {
            setTimeout(() => {
                this.fanOutMultipleConnections();
            }, 50);
        });
    });
    
    // Use MutationObserver to watch for path changes and fix them
    this.setupConnectionWatcher();

    // Global Click Listener for Delete Nodes (Delegation)
    if (this.drawflow.container) {
        this.drawflow.container.addEventListener('click', (e) => {
             if (e.target.classList.contains('node-delete-x')) {
                 const nodeEl = e.target.closest('.drawflow-node');
                 if (nodeEl) {
                     const nodeId = nodeEl.id.replace('node-', '');
                     this.removeNode(nodeId);
                 }
             }
        });
    }

    if (this.currentFlow && this.currentFlow.flow_data) {
        const cleanData = this.sanitizeFlowData(this.currentFlow.flow_data);
        this.drawflow.import(cleanData);
        this.refreshAllNodes();
        
        // Critical: Refresh all connection positions after DOM is fully rendered
        // This fixes the Drawflow issue where connections become misaligned after import
        this.scheduleConnectionRefresh();
    }
},

// Schedule connection refresh with proper timing to ensure DOM is ready
scheduleConnectionRefresh() {
    if (!this.drawflow) return;
    
    // Use requestAnimationFrame to sync with browser render cycle,
    // then setTimeout to ensure CSS is applied
    requestAnimationFrame(() => {
        setTimeout(() => {
            this.updateAllConnections();
        }, 100);
    });
},

// Update all connection line positions
updateAllConnections() {
    if (!this.drawflow || !this.drawflow.drawflow) return;
    const nodes = this.drawflow.drawflow.Home?.data || {};
    Object.keys(nodes).forEach(id => {
        this.drawflow.updateConnectionNodes('node-' + id);
    });
    // Fix multiple connections from same port alignment
    // Use multiple attempts with delays to catch all path updates
    requestAnimationFrame(() => {
        setTimeout(() => {
            this.fanOutMultipleConnections();
        }, 20);
        setTimeout(() => {
            this.fanOutMultipleConnections();
        }, 100);
        setTimeout(() => {
            this.fanOutMultipleConnections();
        }, 300);
    });
},

// Setup MutationObserver to watch for connection path changes
setupConnectionWatcher() {
    if (!this.drawflow) return;
    
    const svgContainer = document.querySelector('.drawflow svg');
    if (!svgContainer) return;
    
    // Debounce function to avoid too many calls
    let timeout;
    const debouncedFix = () => {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            this.fanOutMultipleConnections();
        }, 50);
    };
    
    // Watch for changes to path elements
    const observer = new MutationObserver((mutations) => {
        let shouldFix = false;
        mutations.forEach((mutation) => {
            if (mutation.type === 'attributes' && mutation.attributeName === 'd') {
                shouldFix = true;
            }
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1 && (node.classList?.contains('connection') || node.querySelector?.('.main-path'))) {
                        shouldFix = true;
                    }
                });
            }
        });
        if (shouldFix) {
            debouncedFix();
        }
    });
    
    observer.observe(svgContainer, {
        attributes: true,
        attributeFilter: ['d'],
        childList: true,
        subtree: true
    });
    
    // Store observer for cleanup if needed
    this.connectionWatcher = observer;
},

// Fix alignment issue when multiple wires connect from the same output port
fanOutMultipleConnections() {
    if (!this.drawflow || !this.drawflow.drawflow) return;
    
    try {
        const nodes = this.drawflow.drawflow.Home?.data || {};
        const offsetSpacing = 8; // pixels between each connection
        const svgContainer = document.querySelector('.drawflow svg');
        if (!svgContainer) return;
        
    // Build a map of connections by their source node and output port
    const connectionMap = new Map();
    
    Object.keys(nodes).forEach(nodeId => {
        const node = nodes[nodeId];
        if (!node || !node.outputs) return;
        
        Object.keys(node.outputs).forEach(outputKey => {
            const output = node.outputs[outputKey];
            if (!output || !output.connections || output.connections.length <= 1) return;
            
            const key = `${nodeId}-${outputKey}`;
            connectionMap.set(key, {
                nodeId,
                outputKey,
                connections: output.connections
            });
        });
    });
    
    // Process each group of multiple connections
    connectionMap.forEach((group, key) => {
        const { nodeId, outputKey, connections } = group;
        const totalConnections = connections.length;
        const totalOffset = (totalConnections - 1) * offsetSpacing;
        const startOffset = -totalOffset / 2; // Center the fan-out
        
        // Get the output element position
        const outputEl = document.querySelector(`#node-${nodeId} .output[data-id="${outputKey}"]`);
        if (!outputEl) return;
        
        const outputRect = outputEl.getBoundingClientRect();
        const svgRect = svgContainer.getBoundingClientRect();
        const baseOutputY = outputRect.top + outputRect.height / 2 - svgRect.top;
        
        connections.forEach((conn, index) => {
            // Get the input element to verify connection
            const inputEl = document.querySelector(`#node-${conn.node} .input[data-id="${conn.input}"]`);
            if (!inputEl) return;
            
            const inputRect = inputEl.getBoundingClientRect();
            const baseInputY = inputRect.top + inputRect.height / 2 - svgRect.top;
            const inputX = inputRect.left + inputRect.width / 2 - svgRect.left;
            
            // Calculate expected positions
            const outputX = outputRect.left + outputRect.width / 2 - svgRect.left;
            const tolerance = 10; // Increased tolerance
            
            // Find the connection path - try multiple methods
            let targetPath = null;
            
            // Method 1: Try to find by data attributes (if Drawflow sets them)
            const connectionEl = Array.from(svgContainer.querySelectorAll('.connection')).find(el => {
                const node1 = el.getAttribute('data-node1') || el.getAttribute('data-node_in');
                const node2 = el.getAttribute('data-node2') || el.getAttribute('data-node_out');
                const output = el.getAttribute('data-output') || el.getAttribute('data-output_class');
                const input = el.getAttribute('data-input') || el.getAttribute('data-input_class');
                
                return node1 === nodeId && node2 === conn.node && output === outputKey && input === conn.input;
            });
            
            if (connectionEl) {
                targetPath = connectionEl.querySelector('.main-path');
            }
            
            // Method 2: Find by matching coordinates
            if (!targetPath) {
                const allPaths = svgContainer.querySelectorAll('.connection .main-path');
                
                for (const path of allPaths) {
                    const pathData = path.getAttribute('d');
                    if (!pathData) continue;
                    
                    // Parse path start point
                    const startMatch = pathData.match(/^M\s*([\d.]+)\s*,?\s*([\d.]+)/);
                    if (!startMatch) continue;
                    
                    const startX = parseFloat(startMatch[1]);
                    const startY = parseFloat(startMatch[2]);
                    
                    // Check if start point matches output
                    if (Math.abs(startX - outputX) > tolerance) continue;
                    if (Math.abs(startY - baseOutputY) > tolerance) continue;
                    
                    // Check if end point matches input
                    // Parse all coordinates from path
                    const allCoords = pathData.match(/[\d.]+/g);
                    if (!allCoords || allCoords.length < 2) continue;
                    
                    // Get last two coordinates (end point)
                    const endX = parseFloat(allCoords[allCoords.length - 2]);
                    const endY = parseFloat(allCoords[allCoords.length - 1]);
                    
                    if (Math.abs(endX - inputX) > tolerance) continue;
                    if (Math.abs(endY - baseInputY) > tolerance) continue;
                    
                    // Found matching path
                    targetPath = path;
                    break;
                }
            }
            
            if (!targetPath) return;
            
            // Check if we've already processed this path (avoid infinite loops)
            const pathId = `${nodeId}-${outputKey}-${conn.node}-${conn.input}`;
            if (targetPath.dataset.fanoutProcessed === pathId) {
                // Already processed, but verify offset is still correct
                const currentPath = targetPath.getAttribute('d');
                const startMatch = currentPath.match(/^M\s*([\d.]+)\s*,?\s*([\d.]+)/);
                if (startMatch) {
                    const expectedY = baseOutputY + startOffset + (index * offsetSpacing);
                    const currentY = parseFloat(startMatch[2]);
                    // If offset is close enough, skip
                    if (Math.abs(currentY - expectedY) < 2) return;
                }
            }
            
            // Apply offset to the found path
            const pathData = targetPath.getAttribute('d');
            if (!pathData) return;
            
            const startMatch = pathData.match(/^M\s*([\d.]+)\s*,?\s*([\d.]+)/);
            if (!startMatch) return;
            
            const startX = parseFloat(startMatch[1]);
            const startY = parseFloat(startMatch[2]);
            const offsetY = startOffset + (index * offsetSpacing);
            const newStartY = startY + offsetY;
            
            // Update the start point (M command)
            let newPath = pathData.replace(/^M\s*[\d.]+\s*,?\s*[\d.]+/, `M ${startX},${newStartY}`);
            
            // Adjust Bezier curve control points if present
            // Drawflow typically uses: M x,y C x1,y1 x2,y2 x3,y3 (or multiple C commands)
            const bezierPattern = /^M\s*[\d.]+\s*,?\s*[\d.]+\s+C\s*([\d.]+)\s*,?\s*([\d.]+)\s+([\d.]+)\s*,?\s*([\d.]+)\s+([\d.]+)\s*,?\s*([\d.]+)/;
            const bezierMatch = newPath.match(bezierPattern);
            
            if (bezierMatch) {
                // Adjust first control point Y to follow the offset
                const firstControlY = parseFloat(bezierMatch[2]);
                const newFirstControlY = firstControlY + offsetY * 0.4;
                newPath = newPath.replace(
                    /^M\s*[\d.]+\s*,?\s*[\d.]+\s+C\s*[\d.]+\s*,?\s*[\d.]+/,
                    `M ${startX},${newStartY} C ${bezierMatch[1]},${newFirstControlY}`
                );
            }
            
            // Mark as processed and apply the new path
            targetPath.dataset.fanoutProcessed = pathId;
            targetPath.dataset.fanoutOffset = offsetY.toString();
            targetPath.setAttribute('d', newPath);
        });
    });
    } catch (e) {
        console.warn('Error in fanOutMultipleConnections:', e);
    }
},

sanitizeFlowData(data) {
    if (!data || !data.drawflow || !data.drawflow.Home || !data.drawflow.Home.data) return data;
    
    let nodes = data.drawflow.Home.data;
    
    // CRITICAL FIX: Ensure 'data' is an Object (map), not an Array.
    // PHP or JSON.parse might convert sequential integer keys to an Array.
    // Drawflow expects strict Object { "1": {...}, "2": {...} }.
    if (Array.isArray(nodes)) {
        const nodeObj = {};
        nodes.forEach(node => {
            if (node && (node.id !== undefined)) {
                nodeObj[String(node.id)] = node;
            }
        });
        nodes = nodeObj;
        data.drawflow.Home.data = nodes;
    }
    
    const validNodeIds = new Set(Object.keys(nodes));
    
    Object.keys(nodes).forEach(nodeId => {
        const node = nodes[nodeId];
        if (!node || typeof node !== 'object') {
            delete nodes[nodeId]; // Remove invalid node entirely
            validNodeIds.delete(nodeId);
            return;
        }
        
        // Clean Outputs
        if (node.outputs) {
            Object.keys(node.outputs).forEach(outKey => {
                const output = node.outputs[outKey];
                if (output && output.connections) { // Check output exists
                    output.connections = output.connections.filter(conn => {
                        return validNodeIds.has(String(conn.node)); // Ensure target exists
                    });
                }
            });
        }
        
        // Clean Inputs
        if (node.inputs) {
             Object.keys(node.inputs).forEach(inKey => {
                const input = node.inputs[inKey];
                if (input && input.connections) {
                    input.connections = input.connections.filter(conn => {
                        return validNodeIds.has(String(conn.node)); // Ensure source exists
                    });
                }
            });
        }
    });
    
    return data;
},

openCreateFlowModal() {
    this.newFlowName = '';
    this.newFlowCollectionId = '';
    this.newFlowEnvironmentId = '';
    this.showCreateFlowModal = true;
},

async submitCreateFlow() {
    if (!this.newFlowName) return toastr.error('Flow name is required');
    
    try {
        const res = await axios.post(`${this.appUrl}/api/workspaces/${this.workspaceId}/flows`, {
            workspace_id: this.workspaceId,
            collection_id: this.newFlowCollectionId || null,
            environment_id: this.newFlowEnvironmentId || null,
            name: this.newFlowName,
            flow_data: { drawflow: { Home: { data: {} } } }
        });
        this.flows.push(res.data);
        this.selectFlow(res.data);
        this.showCreateFlowModal = false;
        toastr.success('Flow created');
    } catch (e) {
        toastr.error('Failed to create flow');
    }
},

async selectFlow(flow) {
    this.currentFlow = flow;
    this.selectedEnvironmentId = flow.environment_id || '';
    this.activeMainView = 'flow-editor';
    this.activeActivity = 'flows';
    
    this.$nextTick(() => {
        if (this.drawflow) {
            this.drawflow.clear();
            if (flow.flow_data) {
                const cleanData = this.sanitizeFlowData(flow.flow_data);
                this.drawflow.import(cleanData);
                
                // Post-import fix for start nodes (ensure they don't have inputs visually if enabled)
                // Actually drawflow import should respect what was saved, but let's double check node config?
                // For now rely on saved data being correct.
                
                this.refreshAllNodes();
                
                // Refresh connection positions after DOM is ready
                this.scheduleConnectionRefresh();

                // OPTIMIZATION: Prefetch all requests used in this flow
                this.prefetchFlowRequests(cleanData);
            }
        }
    });
},

async prefetchFlowRequests(flowData) {
    if (!flowData || !flowData.drawflow || !flowData.drawflow.Home || !flowData.drawflow.Home.data) return;
    const nodes = flowData.drawflow.Home.data;
    const requestIds = new Set();
    
    Object.values(nodes).forEach(node => {
        if (node.name === 'api' && node.data.request_id) {
            requestIds.add(node.data.request_id);
        }
    });
    
    if (requestIds.size === 0) return;

    // We can run these in parallel
    const promises = [];
    requestIds.forEach(id => {
        const req = this.allRequests.find(r => r.id == id);
        // Only fetch if missing 'url' (approximate check for full data)
        if (req && (!req.hasOwnProperty('url') || req.url === undefined)) {
            promises.push(
                axios.get(`${this.appUrl}/api/collections/${req.collection_id}/requests/${id}`)
                    .then(res => {
                        // Mutate the original object to update UI/Cache
                        Object.assign(req, res.data);
                    })
                    .catch(e => console.error(`Failed to prefetch request ${id}`, e))
            );
        }
    });
    
    if (promises.length > 0) {
        toastr.info(`Loading ${promises.length} requests for this flow...`);
        await Promise.allSettled(promises);
    }
},

async saveFlow() {
    if (!this.currentFlow || !this.drawflow) return;
    
    // 1. BACKUP: Deep clone the current state immediately
    let localExport = null;
    try {
        localExport = JSON.parse(JSON.stringify(this.drawflow.export()));
    } catch(e) {
        console.error('Export failed', e);
        return; 
    }
    
    try {
        const res = await axios.put(`${this.appUrl}/api/workspaces/${this.workspaceId}/flows/${this.currentFlow.id}`, {
            flow_data: localExport
        });
        
        const updatedFlow = res.data; 
        
        let serverData = updatedFlow.flow_data;
        if (typeof serverData === 'string') {
            try { serverData = JSON.parse(serverData); } catch(e) { console.error('JSON Parse Error', e); }
        }

        if (!serverData || !serverData.drawflow) {
            throw new Error('Server returned invalid data');
        }
        
        this.currentFlow = updatedFlow;
        this.currentFlow.flow_data = serverData;
        
        // REDRAW ATTEMPT (Soft)
        const cleanData = this.sanitizeFlowData(JSON.parse(JSON.stringify(serverData)));
        
        this.drawflow.clear();
        this.drawflow.import(cleanData);
        this.refreshAllNodes();
        this.scheduleConnectionRefresh();
        
        toastr.success('Flow saved');

    } catch (e) {
        console.error('Save/Redraw Failed:', e);
        
        // RECOVERY: HARD RESET
        toastr.warning('Restoring editor validation...');
        
        try {
            // Restore flow_data reference to backup immediately
            // This ensures if we re-init, we have the right data structure available
            if (this.currentFlow && localExport) {
                this.currentFlow.flow_data = localExport;
            }

            // 1. Destroy
            this.drawflow = null;
            const container = document.getElementById('drawflow');
            if (container) container.innerHTML = '';
            
            // 2. PREVENT AUTO-IMPORT during init
            // We want to control the import explicitly to ensure we use the RAW localExport
            // and bypass sanitizeFlowData if it was the cause of the crash.
            const tempFlowData = this.currentFlow ? this.currentFlow.flow_data : null;
            if (this.currentFlow) this.currentFlow.flow_data = null;
            
            // 3. Re-initialize (empty)
            this.initDrawflow();
            
            // Restore the data property
            if (this.currentFlow) this.currentFlow.flow_data = tempFlowData;
            
            // 4. Import the original backup RAW (Bypass Sanitize)
            // UPDATE: We MUST sanitize the backup too because if the issue is Array vs Object, sanitization fixes it!
            if (localExport && this.drawflow) {
                // Apply strict sanitization/normalization to backup data
                const normalizedBackup = this.sanitizeFlowData(JSON.parse(JSON.stringify(localExport)));
                this.drawflow.import(normalizedBackup);
                this.refreshAllNodes();
                this.scheduleConnectionRefresh();
                toastr.info('Data restored successfully.');
            }
        } catch (fatalError) {
            console.error('Fatal Recovery Error:', fatalError);
            toastr.error('Critical: Please refresh the page immediately.');
        }
    }
},

async deleteFlow(flow) {
    if (!confirm('Are you sure you want to delete this flow?')) return;
    
    try {
        await axios.delete(`${this.appUrl}/api/workspaces/${this.workspaceId}/flows/${flow.id}`);
        this.flows = this.flows.filter(f => f.id !== flow.id);
        if (this.currentFlow?.id === flow.id) {
            this.currentFlow = null;
            if (this.drawflow) this.drawflow.clear();
        }
        toastr.success('Flow deleted');
    } catch (e) {
        toastr.error('Failed to delete flow');
    }
},

addApiNode() {
    if (!this.drawflow) return;
    const pos_x = (Math.random() * 200) + 50;
    const pos_y = (Math.random() * 200) + 50;
    
    // Auto-Name: Find highest existing node number and add 1
    
    if (this.drawflow.drawflow && this.drawflow.drawflow.Home && this.drawflow.drawflow.Home.data) {
        const nodes = Object.values(this.drawflow.drawflow.Home.data);
        nodes.forEach(node => {
            // Check if this node has a name like "Node X"
            const match = node.data?.name?.match(/^Node (\d+)$/);
            if (match) {
                const num = parseInt(match[1], 10);
                if (num > this.maxIndex) this.maxIndex = num;
            }
        });
    }
    const nodeName = `Node ${++this.maxIndex}`;
    const data = { 
        type: 'api', 
        request_id: null, 
        name: nodeName,
        is_start: false,
        pre_script: '', 
        mappings: [],
        conditions: [
            { logic: 'res.status === 200', port: 1 },
            { logic: 'res.status === 500', port: 2 },
            { logic: 'res.status !== 200 && res.status !== 500', port: 3 }
        ]
    };
    
    // Use consistent HTML generation
    const html = this.getNodeHtml(data);
    this.drawflow.addNode('api', 1, 3, pos_x, pos_y, 'api', data, html);
    
    // If it was somehow created as start, we'd need to fix inputs, but default is is_start=false
},

// Helper to generate Node HTML
getNodeHtml(nodeData) {
    if (nodeData.type !== 'api') return '';
    
    const req = this.allRequests.find(r => r.id == nodeData.request_id);
    // Determine name: user custom name > request name > fallback
    let displayName = nodeData.name;
    if (!displayName && req) displayName = req.name;
    if (!displayName) displayName = 'API Node';

    return `
        <div class="node-delete-x" title="Delete Node" style="position: absolute; top: -14px; right: -14px; width: 28px; height: 28px; background: #000; border: 2px solid #fff; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; cursor: pointer; z-index: 9999; box-shadow: 0 2px 4px rgba(0,0,0,0.5);">x</div>
        <div class="title-box" style="height: 24px; line-height: 16px; cursor: move; font-size: 10px; padding: 6px 10px; font-weight: bold; background: transparent;">
            ${displayName}
        </div>
        <div class="content-box" style="min-height: 80px; padding: 12px 10px; position: relative; background: transparent;">
            <div class="mb-2 pr-2">
               ${req 
                   ? `<div class="flex items-center space-x-1 text-[9px]">
                        <span class="text-indigo-300 font-bold pt-1" title="${req.name}">[${req.method}] ${req.name}</span>
                      </div>`
                   : `<div class="text-[9px] text-gray-400 italic pt-1">No Request</div>`
               }
            </div>
            <!-- Labels section - Absolute rendering to match port positions -->
            <div class="flex flex-col text-right space-y-[6px] absolute right-2" style="top: 16px;">
                <div class="text-[10px] font-bold text-green-500 h-[14px] flex items-center justify-end">200 OK</div>
                <div class="text-[10px] font-bold text-red-500 h-[14px] flex items-center justify-end">500 ERR</div>
                <div class="text-[10px] font-bold text-yellow-500 h-[14px] flex items-center justify-end">ELSE</div>
            </div>
             <div id="status-${nodeData.id}" class="node-status"></div>
        </div>
    `;
},

updateNodeDataFromConfig() {
    if (!this.selectedNodeId || !this.selectedNodeData) return;
    
    // Update Drawflow Data
    this.drawflow.updateNodeDataFromId(this.selectedNodeId, this.selectedNodeData);
    
    // Handle Start Node Logic (Input Port)
    const nodeInfo = this.drawflow.getNodeFromId(this.selectedNodeId);
    const currentInputs = Object.keys(nodeInfo.inputs).length;
    
    if (this.selectedNodeData.is_start) {
        // Should have 0 inputs
        if (currentInputs > 0) {
            this.drawflow.removeNodeInput(this.selectedNodeId, 'input_1');
        }
    } else {
        // Should have 1 input
        if (currentInputs === 0) {
            this.drawflow.addNodeInput(this.selectedNodeId);
        }
    }

    // Update Visuals
    const html = this.getNodeHtml(this.selectedNodeData);
    const nodeEl = document.querySelector(`#node-${this.selectedNodeId} .drawflow_content_node`);
    if (nodeEl) nodeEl.innerHTML = html;
    
    // Also re-apply status if exists (optional, simply clearing it is fine)
    this.drawflow.updateConnectionNodes('node-' + this.selectedNodeId);
    
    // Fix connection alignment
    requestAnimationFrame(() => {
        setTimeout(() => {
            this.fanOutMultipleConnections();
        }, 50);
    });
},

refreshAllNodes() {
    if (!this.drawflow) return;
    const exportData = this.drawflow.export();
    const nodes = exportData.drawflow.Home.data; // accessing internal structure
    
    Object.keys(nodes).forEach(id => {
        const node = nodes[id];
        if (node.name === 'api') {
            const html = this.getNodeHtml(node.data);
            const nodeEl = document.querySelector(`#node-${id} .drawflow_content_node`);
            if (nodeEl) nodeEl.innerHTML = html;
            this.drawflow.updateConnectionNodes('node-' + id);
        }
    });
    
    // Fix connection alignment after refresh
    requestAnimationFrame(() => {
        setTimeout(() => {
            this.fanOutMultipleConnections();
        }, 100);
    });
},

addOutputPort() {
    if (!this.selectedNodeId || !this.selectedNodeData) return;
    if (!this.selectedNodeData.conditions) this.selectedNodeData.conditions = [];
    
    this.selectedNodeData.conditions.push({ 
        logic: 'res.status === 200', 
        port: this.selectedNodeData.conditions.length + 1 
    });
    this.drawflow.addNodeOutput(this.selectedNodeId);
},

removeOutputPort(index) {
    if (!this.selectedNodeId || !this.selectedNodeData) return;
    
    // 1. Update Data Model (Conditions)
    this.selectedNodeData.conditions.splice(index, 1);
    this.selectedNodeData.conditions.forEach((c, i) => c.port = i + 1);

    // 2. Manipulate Drawflow Internal Data (Shift Outputs)
    if (!this.drawflow || !this.drawflow.drawflow || !this.drawflow.drawflow.Home || !this.drawflow.drawflow.Home.data) {
        console.error("Drawflow data structure missing");
        return;
    }

    const nodeId = this.selectedNodeId;
    const node = this.drawflow.drawflow.Home.data[nodeId];
    if (!node) {
         console.error("Node not found in Drawflow data");
         return;
    }
    
    // Safe Removal Strategy:
    // 1. Remove all connections from the deleted port using Drawflow API.
    // 2. Shift subsequent port connections.
    
    // Step 1: Clear connections on the deleted port
    const deletedPortKey = `output_${index + 1}`;
    if (node.outputs[deletedPortKey] && node.outputs[deletedPortKey].connections) {
        const connsToDelete = [...node.outputs[deletedPortKey].connections];
        connsToDelete.forEach(conn => {
            try {
                this.drawflow.removeSingleConnection(nodeId, conn.node, deletedPortKey, conn.input);
            } catch(e) { console.warn("Cleanup error", e); }
        });
    }

    // Step 2: Shift subsequent ports data and connections
    const totalNowCount = Object.keys(node.outputs).length;
    for (let i = index + 1; i < totalNowCount; i++) {
        const sourceKey = `output_${i + 1}`;
        const targetKey = `output_${i}`;
        
        if (node.outputs[sourceKey] && node.outputs[sourceKey].connections) {
            const connsToMove = [...node.outputs[sourceKey].connections];
            connsToMove.forEach(conn => {
                try {
                    this.drawflow.removeSingleConnection(nodeId, conn.node, sourceKey, conn.input);
                    this.drawflow.addConnection(nodeId, conn.node, targetKey, conn.input);
                } catch(e) { console.warn("Shift error", e); }
            });
        }
    }
    
    // Step 3: Native Port Removal (Cleans DOM and SVG)
    this.drawflow.removeNodeOutput(nodeId, `output_${totalNowCount}`);
    
    // Step 4: Sync Data Model
    delete node.outputs[`output_${totalNowCount}`];
    
    this.updateNodeDataFromConfig();
},

removeNode(id) {
    this.drawflow.removeNodeId(`node-${id}`);
    this.selectedNodeId = null;
    this.selectedNodeData = null;
},

// Execution Engine
async runFlow() {
    if (!this.drawflow) return;
    this.isFlowRunning = true;
    this.flowExecutionLogs = [];
    const startTime = Date.now();
    
    // Find starting nodes: either marked 'is_start' OR nodes with 0 inputs
    const exportData = this.drawflow.export();
    const nodes = exportData.drawflow.Home.data;
    // Fix: Add null check for node content
    let startNodes = Object.keys(nodes).filter(id => nodes[id] && nodes[id].data && nodes[id].data.is_start);
    
    if (startNodes.length === 0) {
        startNodes = Object.keys(nodes).filter(id => nodes[id] && nodes[id].inputs && nodes[id].inputs.input_1 && nodes[id].inputs.input_1.connections.length === 0);
    }
    
    if (startNodes.length === 0 && Object.keys(nodes).length > 0) {
        toastr.warning('Add at least one starting node or connect your nodes');
        this.isFlowRunning = false;
        return;
    }

    // Reset status indicators
    document.querySelectorAll('.node-status').forEach(el => el.className = 'node-status');

    try {
        // Load Environment details first if selected
        // Load Environment details from local state
        let initialVariables = {};
        // Use selected flow environment or fallback to global workspace environment
        const envId = this.selectedEnvironmentId || this.currentEnvironmentId;
        
        if (envId) {
             const env = this.environments.find(e => e.id == envId);
             if (env && env.variables) {
                 env.variables.forEach(v => {
                     // Check if variable is explicitly disabled (false or 'false')
                     if (v.enabled !== false && v.enabled !== 'false') {
                         initialVariables[v.key] = v.value;
                     }
                 });
             }
        }

        const context = { variables: initialVariables, results: {}, finished: new Set(), nodeVisits: {} };
        // Execute start nodes in parallel
        await Promise.all(startNodes.map(id => this.executeNode(id, nodes, context)));
        
        const duration = Date.now() - startTime;
        const status = this.flowExecutionLogs.some(log => log.status === 'fail') ? 'fail' : 'success';
        
        this.flowReportSummary = {
            status: status,
            duration: duration,
            totalNodes: this.flowExecutionLogs.length
        };

        // Finalize and save logs
        await axios.post(`${this.appUrl}/api/flows/${this.currentFlow.id}/logs`, {
            duration: duration,
            status: status,
            detail_logs: this.flowExecutionLogs
        });
        
        this.showFlowReportModal = true;
        toastr.success('Flow executed successfully');
    } catch (e) {
        console.error('Flow execution failed', e);
        toastr.error('Flow execution encountered an error');
    } finally {
        this.isFlowRunning = false;
    }
},

async executeNode(nodeId, allNodes, context) {
    const node = allNodes[nodeId];
    if (!node) return;

    // WAIT FOR ALL INPUTS LOGIC
    if (node.data.wait_for_all) {
        if (!context.nodeVisits[nodeId]) context.nodeVisits[nodeId] = 0;
        context.nodeVisits[nodeId]++;
        
        const totalInputs = node.inputs.input_1.connections.length;
        // If we haven't received signals from all inputs yet, wait.
        if (context.nodeVisits[nodeId] < totalInputs) {
            this.updateNodeStatus(nodeId, 'waiting'); // Optional status
            return; 
        }
    }

    this.updateNodeStatus(nodeId, 'running');
    const startTime = Date.now();
    let result = { nodeId: nodeId, type: node.name, status: 'success', data: null, error: null };

    try {
        if (node.name === 'api') {
            // Fix: Resolve requestModel from ID
            let requestModel = this.allRequests.find(r => r.id == node.data.request_id);

            // If requestModel is found but missing 'url' (lightweight object), fetch full details
            if (requestModel && (!requestModel.hasOwnProperty('url') || requestModel.url === undefined)) {
                try {
                     const res = await axios.get(`${this.appUrl}/api/collections/${requestModel.collection_id}/requests/${requestModel.id}`);
                     requestModel = res.data;
                     // Optional: Update the cache in allRequests to prevent re-fetching? 
                     // For now, let's just use the fresh data for execution safety.
                } catch (e) {
                     console.error('Flow: Failed to fetch full request details', e);
                     throw new Error('Failed to load request details. Check connection.');
                }
            }

            // Initialize requestData early so script can modify it
            let requestData = requestModel ? JSON.parse(JSON.stringify(requestModel)) : null;

            // PRE-REQUEST SCRIPT EXECUTION
            if (node.data.pre_script) {
                try {
                     // Pass 'request' object to script
                     // Prepare files object
                     // Prepare files object (Array with Backward Compatibility)
                     const rawFiles = node.data.test_files || [];
                     
                     // If migrating from single file to multiple, we might need to handle old data?
                     // But UI completely changed. Let's support the new array structure.
                     // Mapping: files[0] = {name, data (base64)}
                     // Note: We need just the data string for the user script usually? 
                     // Or object? User wants params request.body = { file: files[0] }
                     // Our logic expects files[0] to be the DataURL string.
                     
                     // Simple array of DataURLs
                     const files = rawFiles.map(f => f.data);
                     
                     // Backward Compatibility: files.uploaded = files[0]
                     if (files.length > 0) {
                         files.uploaded = files[0];
                     } else if (node.data.test_file_data) {
                         // Fallback for old single file data if user hasn't touched UI yet
                         files.push(node.data.test_file_data);
                         files.uploaded = node.data.test_file_data;
                     }

                     // Use string concatenation to avoid template literal issues if script contains backticks
                     const funcBody = "try { " + node.data.pre_script + " } catch(e) { throw e; }";
                     const scriptFunc = new Function('request', 'variables', 'context', 'utils', 'files', funcBody);

                    const utils = {
                        randomString: (len=10) => Math.random().toString(36).substring(2, 2+len),
                        timestamp: () => Date.now(),
                        uuid: () => 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
                            const r = Math.random() * 16 | 0;
                            return (c == 'x' ? r : (r & 0x3 | 0x8)).toString(16);
                        }),
                        base64Encode: (str) => btoa(str),
                        base64Decode: (str) => atob(str),
                        now: () => new Date().toISOString(),
                        randomInt: (min, max) => Math.floor(Math.random() * (max - min + 1)) + min
                    };
                    // Pass requestData (mutable)
                    scriptFunc(requestData, context.variables, context, utils, files);
                } catch(e) {
                     const keys = Object.keys(context.results || {}).join(', ');
                     result.error = "Script Error: " + e.message + ". Available Nodes: [" + keys + "]";
                     throw new Error(result.error);
                }
            }

            if (!requestModel) {
                 if (node.data.pre_script) {
                     // ... existing script-only logic ...
                     result.status = 'success';
                     result.data = { message: 'Script Only Executed', modifiedRequest: requestData };
                     this.updateNodeStatus(nodeId, 'success');
                     this.flowExecutionLogs.push({ 
                        ...result, 
                        logId: Date.now() + Math.random().toString(36),
                        duration: Date.now() - startTime, 
                        nodeName: node.data.name 
                     });
                     
                     // Branching for script-only
                     const dummyRes = { status: 200, body: result.data };
                     const conditions = node.data.conditions || [];
                     for (let i = 0; i < conditions.length; i++) {
                        const cond = conditions[i];
                        try {
                            const isMatch = new Function('res', `try { return ${cond.logic}; } catch(e) { return false; }`)(dummyRes);
                            if (isMatch) {
                                const portName = `output_${i + 1}`;
                                const connections = node.outputs[portName]?.connections || [];
                                await Promise.all(connections.map(conn => this.executeNode(conn.node, allNodes, context)));
                            }
                        } catch(e) {}
                     }
                     return;
                 }
                 throw new Error('Request not configured');
            }

            // Parameter Mapping Logic
            if (node.data.mappings && node.data.mappings.length > 0) {
                node.data.mappings.forEach(map => {
                    if (map.target_param && map.source_path) {
                        try {
                            let value = undefined;
                            // Smart Resolution: Try to find a matching node name in context.results
                            // Check keys of context.results to see if source_path starts with one of them
                            const resultKeys = Object.keys(context.results || {});
                            let matchedKey = resultKeys.find(key => map.source_path.startsWith(key + '.'));
                            
                            if (matchedKey) {
                                // Found "Login API.body.id", matchedKey="Login API"
                                const propPath = map.source_path.substring(matchedKey.length + 1); // "body.id"
                                const nodeResult = context.results[matchedKey];
                                value = propPath.split('.').reduce((obj, k) => (obj && obj[k] !== undefined) ? obj[k] : undefined, nodeResult);
                            } else {
                                // Fallback: try standard split (for single word names or direct var access if supported)
                                value = map.source_path.split('.').reduce((obj, key) => (obj && obj[key] !== undefined) ? obj[key] : undefined, context.results || {});
                            }

                            if (value !== undefined) {
                                const placeholder = '{' + '{' + map.target_param + '}' + '}';
                                requestData.url = requestData.url.split(placeholder).join(value);
                                if (requestData.body) {
                                    if (typeof requestData.body === 'string') {
                                        requestData.body = requestData.body.split(placeholder).join(value);
                                    } else if (typeof requestData.body === 'object') {
                                         // If body is object (from script override), we should stringify/parse to replace? 
                                         // Or traverse? Simple string replace on stringified body is risky if value contains quotes.
                                         // For now, let's assume body is string template or handle object traversal if needed.
                                         // Safest: Stringify, replace, Parse (if valid JSON)
                                         let strBody = JSON.stringify(requestData.body);
                                         strBody = strBody.split(placeholder).join(value);
                                         try { requestData.body = JSON.parse(strBody); } catch(e) { requestData.body = strBody; }
                                    }
                                }
                            }
                        } catch(e) {}
                    }
                });
            }

            // Execute Call with Context
            const res = await this.executeFlowApiCall(requestData, context);
            result.data = res.data;
            result.status = (res.status >= 200 && res.status < 300) ? 'success' : 'fail';
            if (result.status === 'fail') result.error = `HTTP ${res.status}`;
            
            this.updateNodeStatus(nodeId, result.status);
            
            // Save to context for mapping
            if (!context.results) context.results = {};
            const safeName = node.data.name ? node.data.name.trim() : nodeId;
            context.results[safeName] = { body: res.data, status: res.status, headers: res.headers };
            context.results[nodeId] = { body: res.data, status: res.status, headers: res.headers };
            
            const contextSnapshot = JSON.parse(JSON.stringify(context.variables));
            this.flowExecutionLogs.push({ 
                ...result, 
                logId: Date.now() + Math.random().toString(36), // Unique ID for Alpine key
                duration: Date.now() - startTime, 
                requestBody: requestData.body, // Log actual used body
                contextSnapshot: contextSnapshot,
                nodeName: node.data.name,
                requestName: requestModel ? `${requestModel.method} ${requestModel.name}` : node.data.name
            });

            // Branching Logic
            const conditions = node.data.conditions || [];
            for (let i = 0; i < conditions.length; i++) {
                const cond = conditions[i];
                try {
                    const isMatch = new Function('res', `try { return ${cond.logic}; } catch(e) { return false; }`)({ status: res.status, body: res.data });
                    if (isMatch) {
                        const portName = `output_${i + 1}`;
                        const connections = node.outputs[portName]?.connections || [];
                        await Promise.all(connections.map(conn => this.executeNode(conn.node, allNodes, context)));
                    }
                } catch(e) {}
            }

            }
        // ...
    } catch (e) {
        result.status = 'fail';
        result.error = e.message;
        this.updateNodeStatus(nodeId, 'fail');
        this.flowExecutionLogs.push({ 
            ...result, 
            logId: Date.now() + Math.random().toString(36),
            duration: Date.now() - startTime,
            nodeName: node.data.name,
            requestName: node.data.name // Fallback for error/non-api
        });
    }
},

updateNodeStatus(nodeId, status) {
    const el = document.getElementById(`status-${nodeId}`);
    if (el) {
        el.className = `node-status node-status-${status}`;
    }
},

async executeFlowApiCall(req, context) {
    // Decode URL first to handle %7B%7Bbase_url%7D%7D cases
    let url = decodeURI(req.url); // Use decodeURI or decodeURIComponent? decodeURI is safer for full URLs
    // But if variable braces are encoded, decodeURI might not be enough if they user typed them and browser encoded?
    // Let's try decodeURIComponent on the parts? No, the variable is likely just in the string.
    try { url = decodeURI(url); } catch(e) {}



    let variables = { ...context.variables };
    let headers = req.headers || {};
    
    // Header variable substitution
    // If headers is array [{key, value}] -> convert to object for axios, but keep variable keys
    let finalHeaders = {};
    if (Array.isArray(headers)) {
        headers.forEach(h => { 
            // Only include enabled headers, or headers where enabled is undefined (legacy)
            if (h.key && (h.enabled === undefined || h.enabled === true || h.enabled === 'true')) {
                finalHeaders[h.key] = h.value; 
            }
        });
    } else {
        finalHeaders = { ...headers };
    }
    
    // Helper for Substitution
    const sub = (str) => {
        if (typeof str !== 'string') return str;
        return str.replace(new RegExp('{' + '{' + '(.+?)' + '}' + '}', 'g'), (match, key) => {
            return variables[key.trim()] !== undefined ? variables[key.trim()] : match;
        });
    };

    url = sub(url);

    // FINAL VALIDATION (Post-Substitution)
    if (!url || url.trim() === '' || url === 'undefined') {
        toastr.error(`Invalid URL in node "${req.name}". Check environment variables.`);
        throw new Error('Invalid URL. Check environment variables.');
    }

    if (url.includes('{' + '{')) {
         toastr.error(`Unresolved variables in URL for node "${req.name}". Check environment.`);
         throw new Error('Unresolved variables. Check environment.');
    }

    // Check for "null" string which might happen if a variable was null
    if (url.includes('null')) {
         toastr.error(`URL contains "null" in node "${req.name}". Check environment variables.`);
         throw new Error('URL contains "null". Check environment variables.');
    }

    // Strict Protocol Check
    if (!url.match(/^https?:\/\//i)) {
         toastr.error(`Invalid URL Protocol in node "${req.name}". Must start with http:// or https://`);
         throw new Error('Invalid URL Protocol. Must start with http:// or https://');
    }
    
    // Substitute Headers
    const substitutedHeaders = {};
    Object.keys(finalHeaders).forEach(k => {
        const val = finalHeaders[k];
        substitutedHeaders[sub(k)] = sub(val);
    });
    finalHeaders = substitutedHeaders;

    // Special Auth Handling: If variable "token" exists, try to inject Authorization if not present?
    // User requested "Authorization: Bearer ... token will be set from login response"
    // So if context.variables.token is set, and user didn't explicit set Auth?
    // Actually, user likely sets "Authorization: Bearer @{{token}}" in the request. 
    // This substitution handles it.

    // Body Handling (JSON vs Form-Data)
    let body = req.body;
    if (req.body_type === 'form-data') {
         // Form Data handling with Substitution
         // body should be array of {key, value, type} or object
         const formData = new FormData();
         let rawFormData = [];
         
         if (typeof body === 'string') {
             try { rawFormData = JSON.parse(body); } catch(e) {}
         } else if (Array.isArray(body)) {
             rawFormData = body;
         } else if (typeof body === 'object' && body !== null) {
             rawFormData = body;
         }
         
         if (Array.isArray(rawFormData)) {
             rawFormData.forEach(field => {
                 if (field.key) {
                     formData.append(sub(field.key), sub(field.value));
                 }
             });
         } else if (typeof rawFormData === 'object' && rawFormData !== null) {
             // Handle Object (Key-Value) body from Script
             Object.keys(rawFormData).forEach(key => {
                 let val = rawFormData[key];
                 const finalKey = sub(key);
                 
                 // Detect Data URL (File Upload)
                 if (typeof val === 'string' && val.startsWith('data:') && val.indexOf(';base64,') !== -1) {
                     try {
                         // Convert DataURL to Blob
                         const arr = val.split(',');
                         const mime = arr[0].match(/:(.*?);/)[1];
                         const bstr = atob(arr[1]);
                         let n = bstr.length;
                         const u8arr = new Uint8Array(n);
                         while(n--){ u8arr[n] = bstr.charCodeAt(n); }
                         const blob = new Blob([u8arr], {type:mime});
                         // Append as File with original name if available in script body (if they passed an object {file:..., name:...}) 
                         // or fallback to 'file_upload' + extension from mime?
                         // Better: Use the name from our files object if available, OR generic.
                         // But here we are iterating user body. 
                         // If the user script did: request.body = { file: files.uploaded }
                         // Then 'val' is the DataURL. We don't have the original filename here directly unless we stored it?
                         
                         // Fix: Try to extract extension from MIME
                         const ext = mime.split('/')[1] || 'bin';
                         const filename = `upload_${Date.now()}.${ext}`;
                         
                         formData.append(finalKey, blob, filename); 
                     } catch(e) {
                         // Fallback to string if conversion fails
                         formData.append(finalKey, sub(val));
                     }
                 } else {
                     // Standard Text handling
                     let strVal = val;
                     if (typeof val === 'object' && val !== null) {
                         strVal = JSON.stringify(val);
                     } else {
                         strVal = String(val);
                     }
                     // Remove outer quotes if it was a simple string that got stringified
                     if (typeof val === 'string') {
                         // Keep as is, sub() will handle it
                     } else {
                         // JSON.stringify might add quotes to strings inside objects? 
                         // No, simplified:
                         strVal = strVal.replace(/^"|"$/g, '');
                     }
                     formData.append(finalKey, sub(strVal));
                 }
             });
         }
         
         body = formData;
         // Axios handles Content-Type for FormData
         delete finalHeaders['Content-Type']; 
    } else {
         // Raw Body Substitution
         if (typeof body === 'string') {
             body = sub(body);
         }
    }
    
    // Simple fetch-based execution
    return await axios({
        method: req.method,
        url: url,
        data: body, 
        headers: finalHeaders,
        validateStatus: () => true
    });
},

downloadFlowReport() {
    if (this.flowExecutionLogs.length === 0) return;
    
    let csv = "Node ID,Request Name,Type,Status,Duration (ms),Error/Branch\n";
    this.flowExecutionLogs.forEach(log => {
        // Sanitize comma in name for CSV
        const safeName = (log.requestName || log.nodeName || '').replace(/,/g, ' ');
        csv += `${log.nodeId},${safeName},${log.type},${log.status},${log.duration},${log.error || log.branch || ''}\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `flow-report-${this.currentFlow.name}-${Date.now()}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}
