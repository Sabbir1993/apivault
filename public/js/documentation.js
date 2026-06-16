window.getDocumentationState = function () {
    return {
        // Documentation State
        showDocumentationModal: false,
        isPublishingDocs: false,
        documentationCollection: null,
        documentationPublishedUrl: null,
        documentationForm: {
            uuid: null,
            title: '',
            description: '',
            selectedRequestIds: [],
            blocks: [] // { type: 'text'|'image'|'request'|'flow', content: '', id: null, ... }
        },

        // Documentation List State
        showDocumentationListModal: false,
        documentationList: [],
        documentationListLoading: false,

        // Request Search State (per-block)
        requestSearchQuery: {},
        requestSearchOpen: {},

        getFilteredRequests(blockId) {
            const query = (this.requestSearchQuery[blockId] || '').toLowerCase().trim();
            const allRequests = this.getFlattenedRequests();
            if (!query) return allRequests;
            return allRequests.filter(req => req.name.toLowerCase().includes(query));
        },

        selectRequestForBlock(block, req) {
            block.requestId = req.id;
            this.requestSearchQuery[block.id] = req.name;
            this.requestSearchOpen[block.id] = false;
        },

        clearRequestSelection(block) {
            block.requestId = '';
            this.requestSearchQuery[block.id] = '';
        },

        getSelectedRequestName(block) {
            if (!block.requestId) return '';
            const req = this.getFlattenedRequests().find(r => r.id === block.requestId);
            return req ? req.name : '';
        },

        getFlattenedRequests() {
            if (!this.documentationCollection) return [];

            const results = [];

            // 1. Root requests
            const rootReqs = this.documentationCollection.requests || this.documentationCollection.light_requests || [];
            rootReqs.forEach(req => {
                results.push({
                    id: String(req.id),
                    name: req.name
                });
            });

            // 2. Transversal for nested folders
            const traverse = (item, prefix = '') => {
                const currentPrefix = prefix ? `${prefix} / ${item.name}` : item.name;

                // Get requests from this item
                const reqs = item.requests || item.light_requests || [];
                reqs.forEach(req => {
                    results.push({
                        id: String(req.id),
                        name: `${currentPrefix} / ${req.name}`
                    });
                });

                // Traverse children
                const children = item.all_children || item.all_light_children || [];
                children.forEach(child => traverse(child, currentPrefix));
            };

            const folders = this.documentationCollection.all_children || this.documentationCollection.all_light_children || [];
            folders.forEach(folder => traverse(folder));

            return results;
        },

        // Block Management
        addBlock(type) {
            let block = { type: type, id: Date.now() };
            if (type === 'text') {
                block.content = '';
            } else if (type === 'image') {
                block.url = '';
                block.caption = '';
                block.uploadMode = 'url'; // 'url' or 'file'
                block.file = null;
                block.fileName = '';
                block.previewUrl = '';
            } else if (type === 'request') {
                block.requestId = '';
            } else if (type === 'flow') {
                block.flowId = '';
            }
            this.documentationForm.blocks.push(block);
        },

        removeBlock(index) {
            this.documentationForm.blocks.splice(index, 1);
        },

        moveBlockUp(index) {
            if (index > 0) {
                const blocks = this.documentationForm.blocks;
                [blocks[index - 1], blocks[index]] = [blocks[index], blocks[index - 1]];
            }
        },

        moveBlockDown(index) {
            if (index < this.documentationForm.blocks.length - 1) {
                const blocks = this.documentationForm.blocks;
                [blocks[index + 1], blocks[index]] = [blocks[index], blocks[index + 1]];
            }
        },

        handleImageUpload(event, block) {
            const file = event.target.files[0];
            if (!file) return;

            // Store the file object
            block.file = file;
            block.fileName = file.name;

            // Create preview URL
            const reader = new FileReader();
            reader.onload = (e) => {
                block.previewUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        clearImageUpload(block) {
            block.file = null;
            block.fileName = '';
            block.previewUrl = '';
            block.url = '';
            // Reset the file input
            const fileInput = document.getElementById('image-upload-' + block.id);
            if (fileInput) {
                fileInput.value = '';
            }
        },

        openDocumentationList(collection) {
            this.documentationCollection = collection;
            this.showDocumentationListModal = true;
            this.fetchDocumentationList(collection);
        },

        fetchDocumentationList(collection) {
            this.documentationListLoading = true;
            axios.get(`/workspaces/${this.workspaceId}/collections/${collection.id}/documentation`)
                .then(res => {
                    this.documentationList = res.data;
                    this.documentationListLoading = false;
                })
                .catch(err => {
                    console.error('Error fetching documentation list', err);
                    this.documentationListLoading = false;
                    toastr.error('Failed to load documentation list');
                });
        },

        openDocumentationModal(collection, doc = null) {
            this.documentationCollection = collection;

            if (doc) {
                // Edit Mode
                this.documentationForm.uuid = doc.uuid;
                this.documentationForm.title = doc.title;
                this.documentationForm.description = doc.description || '';
                this.documentationForm.selectedRequestIds = doc.request_ids ? [...doc.request_ids] : [];

                // Load blocks if content exists, otherwise valid fallback
                if (doc.content && Array.isArray(doc.content) && doc.content.length > 0) {
                    // Deep clone and normalize field names
                    this.documentationForm.blocks = doc.content.map(block => {
                        const normalized = JSON.parse(JSON.stringify(block));

                        // Normalize request blocks: ensure requestId field exists
                        if (normalized.type === 'request') {
                            // Support both requestId and request_id
                            if (normalized.request_id && !normalized.requestId) {
                                normalized.requestId = normalized.request_id;
                            }
                            // Convert to STRING to match strict HTML option values
                            if (normalized.requestId !== undefined && normalized.requestId !== null) {
                                normalized.requestId = String(normalized.requestId);
                            }
                        }

                        // Normalize flow blocks: ensure flowId field exists
                        if (normalized.type === 'flow') {
                            // Support both flowId and flow_id
                            if (normalized.flow_id && !normalized.flowId) {
                                normalized.flowId = normalized.flow_id;
                            }
                            // Convert to STRING to match strict HTML option values
                            if (normalized.flowId) {
                                normalized.flowId = String(normalized.flowId);
                            }
                        }

                        // Ensure image blocks have uploadMode set
                        if (normalized.type === 'image') {
                            if (!normalized.uploadMode) {
                                // If there's a URL, default to URL mode
                                normalized.uploadMode = 'url';
                            }
                            normalized.file = null;
                            normalized.fileName = '';
                            normalized.previewUrl = '';
                        }

                        return normalized;
                    });
                } else {
                    // Backward compatibility: Convert existing selectedRequestIds to blocks
                    this.documentationForm.blocks = [];
                    // We need to fetch requests to know which ones match IDs... 
                    // OR we just rely on the user to rebuild. 
                    // Better: Try to map IDs to request blocks if we can find them in the collection tree.
                    // For now, let's start empty or simple.
                    if (this.documentationForm.selectedRequestIds.length > 0) {
                        this.documentationForm.selectedRequestIds.forEach(id => {
                            this.documentationForm.blocks.push({
                                type: 'request',
                                requestId: String(id),
                                id: Date.now() + Math.random()
                            });
                        });
                    }
                }
            } else {
                // Create Mode
                this.documentationForm.uuid = null;
                this.documentationForm.title = collection.name + ' Documentation';
                this.documentationForm.description = collection.description || '';
                this.documentationForm.selectedRequestIds = [];
                this.documentationForm.blocks = [];

                // Optional: Pre-fill with a text block
                this.addBlock('text');
                this.documentationForm.blocks[0].content = '## Introduction\nWelcome to the documentation.';
            }

            this.documentationPublishedUrl = null;
            this.showDocumentationModal = true;
        },

        editDocumentation(doc) {
            this.showDocumentationListModal = false;
            this.openDocumentationModal(this.documentationCollection, doc);
        },

        duplicateDocumentation(doc) {
            if (!confirm('Duplicate this documentation?')) return;

            axios.post(`/workspaces/${this.workspaceId}/collections/${this.documentationCollection.id}/documentation/${doc.uuid}/duplicate`)
                .then(res => {
                    toastr.success('Documentation duplicated');
                    this.fetchDocumentationList(this.documentationCollection);
                })
                .catch(err => {
                    toastr.error('Failed to duplicate documentation');
                });
        },

        deleteDocumentation(doc) {
            if (!confirm('Are you sure you want to delete this documentation?')) return;

            axios.delete(`/workspaces/${this.workspaceId}/collections/${this.documentationCollection.id}/documentation/${doc.uuid}`)
                .then(() => {
                    toastr.success('Documentation deleted');
                    this.fetchDocumentationList(this.documentationCollection);
                })
                .catch(err => {
                    toastr.error('Failed to delete documentation');
                });
        },

        copyDocumentationLink(doc) {
            if (!doc.url) {
                toastr.error('Link not available');
                return;
            }
            navigator.clipboard.writeText(doc.url).then(() => {
                toastr.success('Link copied to clipboard');
            }).catch(err => {
                console.error('Failed to copy link: ', err);
                toastr.error('Failed to copy link');
            });
        },

        publishDocumentation() {
            if (!this.documentationForm.title) {
                toastr.error('Title is required');
                return;
            }
            if (this.documentationForm.blocks.length === 0) {
                toastr.error('Please add at least one block');
                return;
            }

            this.isPublishingDocs = true;

            // Extract request IDs from blocks to keep the legacy column in sync
            const requestIds = this.documentationForm.blocks
                .filter(b => b.type === 'request' && b.requestId)
                .map(b => parseInt(b.requestId)); // Ensure numeric values

            // Check if we have any image files to upload
            const hasFiles = this.documentationForm.blocks.some(
                b => b.type === 'image' && b.uploadMode === 'file' && b.file
            );

            let promise;
            let payload;

            // Prepare content blocks (exclude file objects)
            const contentForSubmission = this.documentationForm.blocks.map(block => {
                const { file, previewUrl, fileName, ...blockData } = block;
                return blockData;
            });

            if (hasFiles) {
                // Use FormData for file uploads
                const formData = new FormData();
                formData.append('title', this.documentationForm.title);
                formData.append('description', this.documentationForm.description || '');

                // Append each request ID individually for proper array handling
                requestIds.forEach(id => {
                    formData.append('request_ids[]', id);
                });

                formData.append('content', JSON.stringify(contentForSubmission));

                // Append image files
                this.documentationForm.blocks.forEach(block => {
                    if (block.type === 'image' && block.uploadMode === 'file' && block.file) {
                        formData.append(`image_files[${block.id}]`, block.file);
                    }
                });

                payload = formData;
            } else {
                // Use JSON payload (backward compatibility)
                payload = {
                    title: this.documentationForm.title,
                    description: this.documentationForm.description,
                    request_ids: requestIds,
                    content: contentForSubmission
                };
            }

            if (this.documentationForm.uuid) {
                // Update
                promise = axios.post(
                    `/workspaces/${this.workspaceId}/collections/${this.documentationCollection.id}/documentation/${this.documentationForm.uuid}?_method=PUT`,
                    payload,
                    hasFiles ? { headers: { 'Content-Type': 'multipart/form-data' } } : {}
                );
            } else {
                // Create
                promise = axios.post(
                    `/workspaces/${this.workspaceId}/collections/${this.documentationCollection.id}/documentation`,
                    payload,
                    hasFiles ? { headers: { 'Content-Type': 'multipart/form-data' } } : {}
                );
            }

            promise
                .then(res => {
                    this.isPublishingDocs = false;
                    this.documentationPublishedUrl = res.data.url;
                    toastr.success(res.data.message);

                    // Update blocks with server-returned content (includes uploaded image URLs)
                    if (res.data.content && Array.isArray(res.data.content)) {
                        // Merge server URLs into our blocks
                        res.data.content.forEach((serverBlock, index) => {
                            if (this.documentationForm.blocks[index] && serverBlock.url) {
                                this.documentationForm.blocks[index].url = serverBlock.url;
                            }
                        });
                    }

                    // If we were editing, maybe close and go back to list?
                    // For now, let's just show the success state in the modal.
                })
                .catch(err => {
                    this.isPublishingDocs = false;
                    toastr.error(err.response?.data?.message || 'Error publishing documentation');
                });
        },

        toggleDocFolder(folder) {
            folder.docExpanded = !folder.docExpanded;
        },

        selectAllRequests() {
            const ids = [];
            const collectIds = (items) => {
                items.forEach(item => {
                    if (item.requests) {
                        item.requests.forEach(r => ids.push(r.id));
                    }
                    if (item.all_children) {
                        collectIds(item.all_children);
                    }
                });
            };

            if (this.documentationCollection.requests) {
                this.documentationCollection.requests.forEach(r => ids.push(r.id));
            }
            if (this.documentationCollection.all_children) {
                collectIds(this.documentationCollection.all_children);
            }
            this.documentationForm.selectedRequestIds = ids;
        },

        deselectAllRequests() {
            this.documentationForm.selectedRequestIds = [];
        }
    };
};
