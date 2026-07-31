// 1. SET THREADPOOL SIZE IMMEDIATELY (Before any other modules load)
process.env.UV_THREADPOOL_SIZE = 128;

const { app, BrowserWindow, protocol, shell, ipcMain, dialog } = require('electron');
const path = require('path');
const axios = require('axios');
const http = require('http');
const https = require('https');

// ─── Simple hostname-keyed cookie store ─────────────────────────────────────
// Stores cookies as a Map<hostname, Map<cookieName, cookieValue>>
// No RFC validation, no library needed — works with any enterprise server.
const cookieStore = new Map(); // hostname → Map<name, value>

function saveCookies(urlStr, setCookieHeaders) {
  if (!setCookieHeaders) return;
  try {
    const hostname = new URL(urlStr).hostname;
    if (!cookieStore.has(hostname)) cookieStore.set(hostname, new Map());
    const jar = cookieStore.get(hostname);
    const list = Array.isArray(setCookieHeaders) ? setCookieHeaders : [setCookieHeaders];
    for (const raw of list) {
      // Only take the first "name=value" pair, ignore attributes like Path, Domain, Expires
      const pair = raw.split(';')[0].trim();
      const eqIdx = pair.indexOf('=');
      if (eqIdx === -1) continue;
      const name  = pair.substring(0, eqIdx).trim();
      const value = pair.substring(eqIdx + 1).trim();
      jar.set(name, value);
    }
  } catch (e) { console.error('[CookieStore] saveCookies error:', e.message); }
}

function getCookieHeader(urlStr) {
  try {
    const hostname = new URL(urlStr).hostname;
    const jar = cookieStore.get(hostname);
    if (!jar || jar.size === 0) return null;
    return Array.from(jar.entries()).map(([k, v]) => `${k}=${v}`).join('; ');
  } catch (e) { return null; }
}

// 2. CREATE SHARED PERSISTENT AGENTS FOR CONNECTION POOLING
const sharedHttpAgent = new http.Agent({ keepAlive: true, maxSockets: 500 });
const sharedHttpsAgent = new https.Agent({ keepAlive: true, maxSockets: 500 });

const config = require('./config');
const { autoUpdater } = require('electron-updater');

let mainWindow;

function createWindow() {
  mainWindow = new BrowserWindow({
    width: 1200,
    height: 800,
    icon: path.join(__dirname, 'resources/icons/logo.png'),
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false
    }
  });

  // Select URL based on environment
  const baseAppUrl = app.isPackaged ? config.productionUrl : config.developmentUrl;
  const startUrl = `${baseAppUrl}?source=desktop`;
  mainWindow.loadURL(startUrl);

  // Hide the menu bar for a more native feel
  mainWindow.setMenuBarVisibility(false);

  // Open external links in default browser, but keep internal links in the app
  mainWindow.webContents.setWindowOpenHandler(({ url }) => {
    const isInternal = url.startsWith(baseAppUrl);
    if (url.startsWith('http') && !isInternal) {
      shell.openExternal(url);
    }
    return { action: 'deny' };
  });

  // Handle internal navigation (like redirects) to stay within Electron
  mainWindow.webContents.on('will-navigate', (event, url) => {
    const isInternal = url.startsWith(baseAppUrl) || url.startsWith('api-vault://');
    if (!isInternal && url.startsWith('http')) {
      event.preventDefault();
      shell.openExternal(url);
    }
  });

  mainWindow.on('closed', function () {
    mainWindow = null;
  });
}

// Handle Custom Protocol (api-vault://)
if (process.defaultApp) {
  if (process.argv.length >= 2) {
    app.setAsDefaultProtocolClient('api-vault', process.execPath, [path.resolve(process.argv[1])]);
  }
} else {
  app.setAsDefaultProtocolClient('api-vault');
}

const gotTheLock = app.requestSingleInstanceLock();

if (!gotTheLock) {
  app.quit();
} else {
  app.on('second-instance', (event, commandLine, workingDirectory) => {
    // Someone tried to run a second instance, we should focus our window.
    if (mainWindow) {
      if (mainWindow.isMinimized()) mainWindow.restore();
      mainWindow.focus();
    }

    // Handle the protocol URL from command line
    const url = commandLine.pop();
    if (url.startsWith('api-vault://')) {
      handleDeepLink(url);
    }
  });

  app.whenReady().then(() => {
    createWindow();

    // Auto-update (only in production builds)
    if (app.isPackaged) {
      setupAutoUpdater();
    }

    app.on('activate', function () {
      if (BrowserWindow.getAllWindows().length === 0) createWindow();
    });
  });
}

// ─── Auto-Updater ──────────────────────────────────────────────
function setupAutoUpdater() {
  autoUpdater.autoDownload = true;
  autoUpdater.autoInstallOnAppQuit = true;

  autoUpdater.on('checking-for-update', () => {
    console.log('[Updater] Checking for updates...');
  });

  autoUpdater.on('update-available', (info) => {
    console.log(`[Updater] Update available: v${info.version}`);
    // Notify the frontend
    if (mainWindow) {
      mainWindow.webContents.send('update-status', {
        status: 'downloading',
        version: info.version,
        message: `Downloading v${info.version}...`
      });
    }
  });

  autoUpdater.on('update-not-available', () => {
    console.log('[Updater] App is up to date.');
  });

  autoUpdater.on('download-progress', (progress) => {
    const pct = Math.round(progress.percent);
    if (mainWindow) {
      mainWindow.webContents.send('update-status', {
        status: 'downloading',
        percent: pct,
        message: `Downloading update: ${pct}%`
      });
    }
  });

  autoUpdater.on('update-downloaded', (info) => {
    console.log(`[Updater] Update downloaded: v${info.version}`);
    if (mainWindow) {
      mainWindow.webContents.send('update-status', {
        status: 'ready',
        version: info.version,
        message: `v${info.version} ready to install`
      });
    }
    // Show native dialog
    dialog.showMessageBox(mainWindow, {
      type: 'info',
      title: 'Update Ready',
      message: `ApiVault v${info.version} has been downloaded.`,
      detail: 'Restart now to apply the update?',
      buttons: ['Restart Now', 'Later'],
      defaultId: 0
    }).then(result => {
      if (result.response === 0) {
        autoUpdater.quitAndInstall(false, true);
      }
    });
  });

  autoUpdater.on('error', (err) => {
    console.error('[Updater] Error:', err.message);
  });

  // Check for updates after a short delay (let the app finish loading)
  setTimeout(() => {
    autoUpdater.checkForUpdates().catch(err => {
      console.error('[Updater] Check failed:', err.message);
    });
  }, 5000);
}

// IPC: Manual update check from frontend
ipcMain.handle('check-for-updates', async () => {
  try {
    const result = await autoUpdater.checkForUpdates();
    return { updateAvailable: !!result?.updateInfo, version: result?.updateInfo?.version };
  } catch (err) {
    return { updateAvailable: false, error: err.message };
  }
});

// IPC: Install downloaded update
ipcMain.on('install-update', () => {
  autoUpdater.quitAndInstall(false, true);
});

// IPC: Get current app version
ipcMain.handle('get-app-version', () => {
  return app.getVersion();
});

function handleDeepLink(url) {
  const urlObj = new URL(url);
  const token = urlObj.searchParams.get('token');

  if (token && mainWindow) {
    // Inject token into localStorage and reload
    mainWindow.webContents.executeJavaScript(`
      localStorage.setItem('auth_token', '${token}');
      window.location.href = '/dashboard';
    `);
  }
}

app.on('window-all-closed', function () {
  if (process.platform !== 'darwin') app.quit();
});

// For Windows deep linking
app.on('open-url', (event, url) => {
  event.preventDefault();
  if (url.startsWith('api-vault://')) {
    handleDeepLink(url);
  }
});

// IPC Handler for Native Requests (to bypass CORS and preload dependency issues)
ipcMain.handle('send-native-request', async (event, config) => {
  try {
    let data = config.data;
    let headers = config.headers || {};

    // ── Inject stored cookies for this hostname ──────────────────────────────
    const storedCookie = getCookieHeader(config.url);
    console.log(`[CookieStore] ${config.method} ${config.url}`);
    console.log(`[CookieStore] Stored cookies for host:`, storedCookie || '(none)');
    if (storedCookie) {
      headers['Cookie'] = headers['Cookie'] 
        ? headers['Cookie'] + '; ' + storedCookie 
        : storedCookie;
    }
    console.log(`[CookieStore] Final Cookie header being sent:`, headers['Cookie'] || '(none)');

    // Check if we need to reconstruct FormData
    if (Array.isArray(config.data) && config.data.some(item => item.type === 'text' || item.type === 'file')) {
      const FormData = require('form-data');
      const fs = require('fs');
      const form = new FormData();

      config.data.forEach(field => {
        if (field.isFile) {
          if (fs.existsSync(field.value)) {
            form.append(field.key, fs.createReadStream(field.value));
          } else {
            console.warn('File not found:', field.value);
          }
        } else {
          form.append(field.key, field.value);
        }
      });

      data = form;
      // Merge headers generated by form-data (like boundary)
      Object.assign(headers, form.getHeaders());
    }

    // Build mTLS httpsAgent if cert/key paths are provided
    const axiosConfig = {
      method: config.method || 'GET',
      url: config.url,
      data: data,
      headers: headers,
      timeout: config.timeout || 600000, // 10 minutes (600,000 ms)
      responseType: config.responseType || 'json',
      validateStatus: () => true,
      // Use shared agents for performance
      httpAgent: sharedHttpAgent,
      httpsAgent: sharedHttpsAgent
    };

    if (config.certPath || config.keyPath || config.caPath) {
      const https = require('https');
      const fs = require('fs');
      const agentOptions = {};

      if (config.certPath && fs.existsSync(config.certPath)) {
        agentOptions.cert = fs.readFileSync(config.certPath);
      }
      if (config.keyPath && fs.existsSync(config.keyPath)) {
        agentOptions.key = fs.readFileSync(config.keyPath);
      }
      if (config.caPath && fs.existsSync(config.caPath)) {
        agentOptions.ca = fs.readFileSync(config.caPath);
      }
      if (config.passphrase) {
        agentOptions.passphrase = config.passphrase;
      }
      agentOptions.rejectUnauthorized = config.rejectUnauthorized !== false;

      axiosConfig.httpsAgent = new https.Agent(agentOptions);
    }

    // Proxy configuration (native-only feature)
    if (config.proxyUrl) {
      if (config.proxyType === 'socks5') {
        // SOCKS5 proxy — requires socks-proxy-agent
        try {
          const { SocksProxyAgent } = require('socks-proxy-agent');
          let proxyUri = config.proxyUrl;
          // Ensure socks5:// scheme
          if (!proxyUri.startsWith('socks')) {
            proxyUri = 'socks5://' + proxyUri.replace(/^https?:\/\//, '');
          }
          // Add auth if provided
          if (config.proxyUsername) {
            const parsed = new URL(proxyUri);
            parsed.username = config.proxyUsername;
            parsed.password = config.proxyPassword || '';
            proxyUri = parsed.toString();
          }
          const socksAgent = new SocksProxyAgent(proxyUri);
          axiosConfig.httpAgent = socksAgent;
          axiosConfig.httpsAgent = socksAgent;
        } catch (err) {
          console.warn('socks-proxy-agent not installed. Run: npm install socks-proxy-agent');
        }
      } else {
        // HTTP / HTTPS proxy — use Axios native proxy
        const proxyUrl = new URL(config.proxyUrl);
        axiosConfig.proxy = {
          host: proxyUrl.hostname,
          port: parseInt(proxyUrl.port) || (proxyUrl.protocol === 'https:' ? 443 : 8080),
          protocol: proxyUrl.protocol?.replace(':', '') || 'http',
        };
        if (config.proxyUsername) {
          axiosConfig.proxy.auth = {
            username: config.proxyUsername,
            password: config.proxyPassword || '',
          };
        }
      }
    }

    const response = await axios(axiosConfig);

    // ── Use .toJSON() for reliable header extraction from AxiosHeaders ────────
    // AxiosHeaders (Axios v1.x) may not expose all headers via Object.entries().
    const rawHeaders = (typeof response.headers.toJSON === 'function')
      ? response.headers.toJSON()
      : Object.fromEntries(Object.entries(response.headers));

    // ── Save any Set-Cookie headers from this response ────────────────────────
    // set-cookie may be array (Node.js http) or a single string
    const setCookieHdr = rawHeaders['set-cookie'] || rawHeaders['Set-Cookie'];
    console.log(`[CookieStore] Response Set-Cookie:`, setCookieHdr || '(none)');
    saveCookies(config.url, setCookieHdr);
    const storeAfterSave = Object.fromEntries(
      Array.from(cookieStore.entries()).map(([h, jar]) => [h, Object.fromEntries(jar)])
    );
    console.log(`[CookieStore] Store after save:`, JSON.stringify(storeAfterSave));

    return {
      status: response.status,
      statusText: response.statusText,
      headers: rawHeaders,
      data: response.data,
      // Debug fields visible in the response "actual_request" tab
      _debug: {
        sentCookies: headers['Cookie'] || '(none)',
        receivedCookies: setCookieHdr || '(none)',
        cookieStore: storeAfterSave
      }
    };
  } catch (error) {
    return {
      error: true,
      message: error.message,
      status: error.response ? error.response.status : 500
    };
  }
});
