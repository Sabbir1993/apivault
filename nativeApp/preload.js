const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('apiVaultNative', {
    isNative: true,
    sendRequest: async (config) => {
        // Delegate the actual request to the Main Process (main.js)
        // This avoids "module not found: axios" errors in production builds
        return await ipcRenderer.invoke('send-native-request', config);
    },
    // Auto-update APIs
    checkForUpdates: () => ipcRenderer.invoke('check-for-updates'),
    installUpdate: () => ipcRenderer.send('install-update'),
    getAppVersion: () => ipcRenderer.invoke('get-app-version'),
    onUpdateStatus: (callback) => ipcRenderer.on('update-status', (_, data) => callback(data)),
});
