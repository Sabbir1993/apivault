<template x-if="activeMainView === 'environment_settings' && editingEnvironment">
    <div class="flex flex-col h-full bg-app">
        <div class="p-4 border-b border-border-theme">
            <div class="flex justify-between items-center">
                <h2 class="text-lg font-bold text-text-main">Environment: <span x-text="editingEnvironment.name"></span></h2>
                <button @click="editingEnvironment = null" class="text-text-dim hover:text-text-main">&times; Close</button>
            </div>
        </div>
        <div class="p-4 flex-1 overflow-y-auto">
            <div class="mb-4">
                <label class="block text-sm font-medium text-text-dim mb-1">Environment Name</label>
                <div class="flex items-center space-x-2 max-w-md">
                    <input type="text" x-model="editingEnvironment.name" class="flex-1 bg-card border border-border-theme text-text-main rounded px-3 py-2  focus:ring-0">
                    <button @click="updateEnvironment(editingEnvironment)" class="px-4 py-2 bg-accent text-white rounded hover:bg-accent-hover text-sm font-medium">Save</button>
                </div>
            </div>
            
            <div class="border border-border-theme rounded overflow-hidden">
                <table class="min-w-full divide-y divide-border-theme">
                    <thead class="bg-card">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-text-dim uppercase tracking-wider w-1/3">Variable</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-text-dim uppercase tracking-wider w-1/3">Value</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-text-dim uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-app divide-y divide-border-theme">
                        <template x-for="variable in editingEnvironment.variables" :key="variable.id || variable.tempId">
                            <tr class="hover:bg-accent/5 transition-colors">
                                <td class="px-4 py-2">
                                    <input type="text" x-model="variable.key" class="w-full bg-transparent border border-transparent hover:border-accent/30 focus:border-accent text-text-main rounded px-2 py-1 text-sm font-mono" placeholder="Variable Name">
                                </td>
                                <td class="px-4 py-2 relative" x-data="{ show: false }">
                                    <div class="relative">
                                        <input :type="show || !['token', 'password', 'secret', 'key'].some(k => variable.key.toLowerCase().includes(k)) ? 'text' : 'password'" 
                                               x-model="variable.value" 
                                               class="w-full bg-transparent border border-transparent hover:border-accent/30 focus:border-accent text-text-main rounded px-2 py-1 text-sm pr-8 font-mono" 
                                               placeholder="Value">
                                        
                                        <button x-show="['token', 'password', 'secret', 'key'].some(k => variable.key.toLowerCase().includes(k))" 
                                                @click="show = !show" 
                                                class="absolute right-2 top-1/2 transform -translate-y-1/2 text-text-dim hover:text-text-main focus:outline-none">
                                            <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            <svg x-show="show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-2">
                                    <button @click="deleteVariable(editingEnvironment, variable)" class="text-text-dim hover:text-red-400 trasition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr>
                            <td colspan="3" class="px-4 py-2">
                                <button @click="addVariable(editingEnvironment)" class="text-sm text-text-dim hover:text-accent flex items-center transition-colors">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    Add new variable
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- mTLS & Proxy Configuration (Side by Side) -->
            <div class="mt-8 mb-4 border-t border-border-theme pt-6" x-show="!editingEnvironment.is_local">
                <div class="grid grid-cols-2 gap-6">

                    <!-- mTLS & Certificates -->
                    <div>
                        <div class="flex items-center space-x-2 mb-4">
                            <h3 class="text-md font-bold text-text-main">mTLS & Certificates</h3>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-blue-500/10 text-blue-400 border border-blue-500/20 font-medium uppercase">Native Only</span>
                        </div>
                        <div class="bg-card border border-border-theme rounded p-4 space-y-4">
                            <!-- Client Certificate -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Client Certificate (PEM, PFX, CRT)</label>
                                <div class="flex items-center space-x-2">
                                    <input type="file" x-ref="tlsCertFile" class="text-sm text-text-dim file:mr-4 file:py-1 file:px-3 file:rounded file:border-0 file:bg-accent/10 file:text-accent hover:file:bg-accent/20 cursor-pointer">
                                    <span x-show="editingEnvironment.tls_cert_path" class="text-xs text-green-500 flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Uploaded
                                    </span>
                                </div>
                            </div>
                            <!-- Private Key -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Private Key (KEY, PEM)</label>
                                <div class="flex items-center space-x-2">
                                    <input type="file" x-ref="tlsKeyFile" class="text-sm text-text-dim file:mr-4 file:py-1 file:px-3 file:rounded file:border-0 file:bg-accent/10 file:text-accent hover:file:bg-accent/20 cursor-pointer">
                                    <span x-show="editingEnvironment.tls_key_path" class="text-xs text-green-500 flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Uploaded
                                    </span>
                                </div>
                            </div>
                            <!-- CA Bundle -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">CA Bundle (Optional)</label>
                                <div class="flex items-center space-x-2">
                                    <input type="file" x-ref="tlsCaFile" class="text-sm text-text-dim file:mr-4 file:py-1 file:px-3 file:rounded file:border-0 file:bg-accent/10 file:text-accent hover:file:bg-accent/20 cursor-pointer">
                                    <span x-show="editingEnvironment.tls_ca_bundle_path" class="text-xs text-green-500 flex items-center">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Uploaded
                                    </span>
                                </div>
                            </div>
                            <!-- Passphrase -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Passphrase (Optional)</label>
                                <div class="flex items-center" x-data="{ showPassphrase: false }">
                                    <input :type="showPassphrase ? 'text' : 'password'" x-model="editingEnvironment.tls_passphrase" class="w-full bg-app border border-border-theme text-text-main rounded-l px-3 py-1.5 focus:border-accent focus:ring-0 text-sm" placeholder="Certificate Passphrase">
                                    <button @click="showPassphrase = !showPassphrase" class="bg-app border border-l-0 border-border-theme text-text-dim hover:text-text-main rounded-r px-3 py-1.5 focus:outline-none">
                                        <svg x-show="!showPassphrase" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <svg x-show="showPassphrase" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                                    </button>
                                </div>
                            </div>
                            <!-- Save -->
                            <div class="pt-4 flex items-center justify-end border-t border-border-theme/50">
                                <button @click="uploadEnvironmentCertificates(editingEnvironment)" class="px-4 py-2 bg-accent text-white rounded hover:bg-accent-hover text-sm font-medium flex items-center">
                                    <span x-show="!uploadingCerts">Save Certificates</span>
                                    <span x-show="uploadingCerts">Uploading...</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Proxy Configuration -->
                    <div>
                        <div class="flex items-center space-x-2 mb-4">
                            <h3 class="text-md font-bold text-text-main">Proxy Configuration</h3>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-blue-500/10 text-blue-400 border border-blue-500/20 font-medium uppercase">Native Only</span>
                        </div>
                        <div class="bg-card border border-border-theme rounded p-4 space-y-4">
                            <!-- Proxy URL + Type -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Proxy URL</label>
                                <input type="text" x-model="editingEnvironment.proxy_url" 
                                       class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 focus:border-accent focus:ring-0 text-sm font-mono" 
                                       placeholder="http://proxy.company.com:8080">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Type</label>
                                <select x-model="editingEnvironment.proxy_type" 
                                        class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 focus:border-accent focus:ring-0 text-sm">
                                    <option value="http">HTTP</option>
                                    <option value="https">HTTPS</option>
                                    <option value="socks5">SOCKS5</option>
                                </select>
                            </div>
                            <!-- Username -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Username <span class="text-text-dim font-normal">(Optional)</span></label>
                                <input type="text" x-model="editingEnvironment.proxy_username" 
                                       class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 focus:border-accent focus:ring-0 text-sm" 
                                       placeholder="proxy_user">
                            </div>
                            <!-- Password -->
                            <div x-data="{ showProxyPass: false }">
                                <label class="block text-sm font-medium text-text-main mb-1">Password <span class="text-text-dim font-normal">(Optional)</span></label>
                                <div class="flex items-center">
                                    <input :type="showProxyPass ? 'text' : 'password'" x-model="editingEnvironment.proxy_password" 
                                           class="w-full bg-app border border-border-theme text-text-main rounded-l px-3 py-1.5 focus:border-accent focus:ring-0 text-sm" 
                                           placeholder="••••••••">
                                    <button @click="showProxyPass = !showProxyPass" class="bg-app border border-l-0 border-border-theme text-text-dim hover:text-text-main rounded-r px-3 py-1.5 focus:outline-none">
                                        <svg x-show="!showProxyPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <svg x-show="showProxyPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                                    </button>
                                </div>
                            </div>
                            <!-- Bypass List -->
                            <div>
                                <label class="block text-sm font-medium text-text-main mb-1">Bypass List <span class="text-text-dim font-normal">(comma-separated)</span></label>
                                <input type="text" 
                                       :value="(editingEnvironment.proxy_bypass || []).join(', ')"
                                       @change="editingEnvironment.proxy_bypass = $event.target.value.split(',').map(s => s.trim()).filter(s => s)"
                                       class="w-full bg-app border border-border-theme text-text-main rounded px-3 py-1.5 focus:border-accent focus:ring-0 text-sm font-mono" 
                                       placeholder="*.internal.com, 10.0.0.*, localhost">
                            </div>
                            <!-- Save -->
                            <div class="pt-4 flex items-center justify-end border-t border-border-theme/50">
                                <button @click="saveProxySettings(editingEnvironment)" class="px-4 py-2 bg-accent text-white rounded hover:bg-accent-hover text-sm font-medium">
                                    Save Proxy Settings
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</template>
