                canEditMockServer(server) {
                    return this.isWorkspaceOwner ||
                           server.user_id === this.currentUserId || 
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
                    this.userSearchQuery = '';
                    this.userSearchOpen = false;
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

                uploadingCerts: false,

                saveProxySettings(env) {
                    axios.put(`/api/environments/${env.id}`, {
                        name: env.name,
                        proxy_url: env.proxy_url || null,
                        proxy_type: env.proxy_type || 'http',
                        proxy_username: env.proxy_username || null,
                        proxy_password: env.proxy_password || null,
                        proxy_bypass: env.proxy_bypass || [],
                    })
                    .then(res => {
                        Object.assign(env, {
                            proxy_url: res.data.proxy_url,
                            proxy_type: res.data.proxy_type,
                            proxy_username: res.data.proxy_username,
                            proxy_password: res.data.proxy_password,
                            proxy_bypass: res.data.proxy_bypass,
                        });
                        toastr.success('Proxy settings saved');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error saving proxy settings');
                    });
                },
                
                uploadEnvironmentCertificates(env) {
                    if (env.is_local) return;
                    
                    this.uploadingCerts = true;
                    
                    const formData = new FormData();
                    formData.append('tls_verify', env.tls_verify ? '1' : '0');
                    if (env.tls_passphrase) formData.append('tls_passphrase', env.tls_passphrase);
                    
                    const certFile = this.$refs.tlsCertFile.files[0];
                    if (certFile) formData.append('tls_cert', certFile);
                    
                    const keyFile = this.$refs.tlsKeyFile.files[0];
                    if (keyFile) formData.append('tls_key', keyFile);
                    
                    const caFile = this.$refs.tlsCaFile.files[0];
                    if (caFile) formData.append('tls_ca_bundle', caFile);

                    // Note: If no files selected and just toggling verify, this is fine
                    
                    axios.post(`/api/environments/${env.id}/certificates`, formData, {
                        headers: {
                            'Content-Type': 'multipart/form-data'
                        }
                    })
                    .then(res => {
                        // Update local env state with returned data
                        Object.assign(env, {
                            tls_verify: res.data.tls_verify,
                            tls_cert_path: res.data.tls_cert_path,
                            tls_key_path: res.data.tls_key_path,
                            tls_ca_bundle_path: res.data.tls_ca_bundle_path,
                            tls_passphrase: res.data.tls_passphrase
                        });
                        
                        // Clear file inputs
                        this.$refs.tlsCertFile.value = '';
                        this.$refs.tlsKeyFile.value = '';
                        this.$refs.tlsCaFile.value = '';
                        
                        toastr.success('Certificates saved successfully');
                    })
                    .catch(err => {
                        toastr.error(err.response?.data?.message || 'Error saving certificates');
                    })
                    .finally(() => {
                        this.uploadingCerts = false;
                    });
                },

                deleteEnvironment(env) {
                    if (confirm('Delete environment?')) {
                        if (env.is_local) {
                            this.environments = this.environments.filter(e => e.id !== env.id);
                            this.saveLocalEnvironments();
                            if (this.editingEnvironment?.id === env.id) {
                                this.editingEnvironment = null;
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
                            
                            // Mark current request as deleted if it matches
                            if (this.currentRequest?.id === request.id) {
                                this.currentRequest.is_deleted = true;
                                this.currentRequest.name = this.currentRequest.name; // Trigger reactivity
                                
                                // Also update in openRequests tab if exists
                                const openReq = this.openRequests.find(r => r.id === request.id);
                                if (openReq) {
                                    openReq.is_deleted = true;
                                    openReq.name = openReq.name; // Trigger reactivity
                                }
                            } else {
                                // If not current, removing is fine, but maybe we should check openRequests too
                                const openReq = this.openRequests.find(r => r.id === request.id);
                                if (openReq) {
                                    openReq.is_deleted = true;
                                }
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
                    
                    // Safe path extraction for the tab name
                    let pathName = log.url;
                    try {
                        const urlObj = new URL(log.url.includes('://') ? log.url : 'http://' + log.url);
                        pathName = urlObj.pathname;
                    } catch (e) {
                        // Fallback: Use the URL as is if it can't be parsed
                    }

                    // Create a new request tab from history
                    const historyRequest = {
                        id: `history_${log.id}`,
                        name: `${log.method} ${pathName}`,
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
                    const rawHeaders = log.request_headers || {};
                    if (Array.isArray(rawHeaders)) {
                        historyRequest.headers_list = [...rawHeaders];
                    } else {
                        historyRequest.headers_list = Object.entries(rawHeaders).map(([key, value]) => ({
                            enabled: true,
                            key,
                            value
                        }));
                    }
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
