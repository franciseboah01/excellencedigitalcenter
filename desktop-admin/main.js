const { app, BrowserWindow, Menu, shell, dialog, session, ipcMain } = require('electron');
const fs = require('fs');
const path = require('path');

const DEFAULT_ORIGIN = 'https://excellencedc.alwaysdata.net';
const ENV_ADMIN_URL = (process.env.EDC_ADMIN_URL || '').trim();

let mainWindow = null;

function configFilePath() {
  return path.join(app.getPath('userData'), 'admin-config.json');
}

function sanitizePathSegment(raw) {
  let cleaned = String(raw || '').trim();
  if (!cleaned) return '';

  // Accept full URL on the official EDC host as well as just the secret slug
  if (/^https?:\/\//i.test(cleaned)) {
    try {
      const parsed = new URL(cleaned);
      if (parsed.origin.toLowerCase() !== DEFAULT_ORIGIN.toLowerCase()) {
        return '';
      }
      cleaned = parsed.pathname;
    } catch (_) {
      return '';
    }
  }

  cleaned = cleaned.replace(/^\/+|\/+$/g, '');
  cleaned = cleaned.replace(/\/login$/i, '');
  cleaned = cleaned.replace(/[^a-zA-Z0-9\-_\/]/g, '');
  return cleaned.replace(/^\/+|\/+$/g, '');
}

function readBundledAdminPath() {
  try {
    const file = path.join(__dirname, 'build-config.json');
    if (!fs.existsSync(file)) return '';
    const parsed = JSON.parse(fs.readFileSync(file, 'utf8'));
    return sanitizePathSegment(parsed && parsed.defaultAdminPath ? parsed.defaultAdminPath : '');
  } catch (_) {
    return '';
  }
}

function readStoredAdminPath() {
  try {
    const file = configFilePath();
    if (!fs.existsSync(file)) return '';
    const parsed = JSON.parse(fs.readFileSync(file, 'utf8'));
    return sanitizePathSegment(parsed && parsed.adminPath ? parsed.adminPath : '');
  } catch (_) {
    return '';
  }
}

function writeStoredAdminPath(adminPath) {
  const file = configFilePath();
  fs.mkdirSync(path.dirname(file), { recursive: true });
  fs.writeFileSync(file, JSON.stringify({ adminPath }, null, 2), { encoding: 'utf8', mode: 0o600 });
}

function resolveAdminUrl() {
  if (ENV_ADMIN_URL) {
    return ENV_ADMIN_URL;
  }
  const activePath = readStoredAdminPath() || readBundledAdminPath();
  if (!activePath) {
    return null;
  }
  return `${DEFAULT_ORIGIN}/${activePath}/login`;
}

function resolveAllowedOrigin() {
  try {
    const url = resolveAdminUrl();
    return url ? new URL(url).origin : DEFAULT_ORIGIN;
  } catch (_) {
    return DEFAULT_ORIGIN;
  }
}

function openSetupScreen(reason = '') {
  if (!mainWindow || mainWindow.isDestroyed()) return;
  const query = reason ? { reason } : {};
  mainWindow.loadFile(path.join(__dirname, 'setup.html'), { query });
}

function loadAdminHome() {
  if (!mainWindow || mainWindow.isDestroyed()) return;
  const targetUrl = resolveAdminUrl();
  if (!targetUrl) {
    openSetupScreen();
    return;
  }
  mainWindow.loadURL(targetUrl);
}

function createWindow() {
  const adminSession = session.fromPartition('persist:edc-admin');

  adminSession.on('will-download', (_event, item) => {
    const fileName = item.getFilename();
    const downloadsDir = app.getPath('downloads');
    const savePath = path.join(downloadsDir, fileName);
    item.setSavePath(savePath);

    item.once('done', (_e, state) => {
      if (state === 'completed' && mainWindow && !mainWindow.isDestroyed()) {
        dialog.showMessageBox(mainWindow, {
          type: 'info',
          title: 'Téléchargement terminé',
          message: `Fichier enregistré : ${fileName}`,
          detail: savePath,
          buttons: ['Ouvrir le dossier', 'OK'],
          defaultId: 1,
        }).then(({ response }) => {
          if (response === 0) {
            shell.showItemInFolder(savePath);
          }
        });
      }
    });
  });

  // Auto-detect HTTP 404 on main admin URL to let the admin update their secret path easily
  adminSession.webRequest.onCompleted({ urls: [`${DEFAULT_ORIGIN}/*`] }, (details) => {
    if (details.resourceType === 'mainFrame' && details.statusCode === 404) {
      const currentTarget = resolveAdminUrl();
      if (currentTarget && details.url.startsWith(currentTarget.replace(/\/login$/i, ''))) {
        openSetupScreen('404');
      }
    }
  });

  mainWindow = new BrowserWindow({
    title: 'EDC Administration',
    width: 1320,
    height: 840,
    minWidth: 960,
    minHeight: 620,
    backgroundColor: '#0f0f1a',
    icon: path.join(__dirname, 'assets', 'icon.ico'),
    autoHideMenuBar: true,
    show: false,
    webPreferences: {
      partition: 'persist:edc-admin',
      preload: path.join(__dirname, 'preload.js'),
      nodeIntegration: false,
      contextIsolation: true,
      sandbox: true,
    },
  });

  mainWindow.once('ready-to-show', () => {
    mainWindow.maximize();
    mainWindow.show();
  });

  // Open external links (Google Meet, Zoom, WhatsApp, etc.) in default system browser
  mainWindow.webContents.setWindowOpenHandler(({ url }) => {
    try {
      const targetOrigin = new URL(url).origin;
      if (targetOrigin === resolveAllowedOrigin()) {
        return {
          action: 'allow',
          overrideBrowserWindowOptions: {
            width: 1100,
            height: 760,
            autoHideMenuBar: true,
            icon: path.join(__dirname, 'assets', 'icon.ico'),
          },
        };
      }
    } catch (_) {
      // Fallback to external browser
    }
    shell.openExternal(url);
    return { action: 'deny' };
  });

  mainWindow.webContents.on('did-fail-load', (_event, errorCode, _desc, validatedURL) => {
    if (errorCode === -3) return; // Aborted navigation (normal redirect)
    if (validatedURL && validatedURL.startsWith('file://')) return;
    mainWindow.loadFile(path.join(__dirname, 'offline.html'));
  });

  const menuTemplate = [
    {
      label: 'EDC Admin',
      submenu: [
        { label: 'Tableau de bord', accelerator: 'CmdOrCtrl+H', click: () => loadAdminHome() },
        { label: 'Actualiser', accelerator: 'F5', click: () => mainWindow.webContents.reload() },
        { label: 'Recharger (sans cache)', accelerator: 'CmdOrCtrl+Shift+R', click: () => mainWindow.webContents.reloadIgnoringCache() },
        { type: 'separator' },
        { label: 'Configurer le lien Admin', accelerator: 'CmdOrCtrl+,', click: () => openSetupScreen() },
        { type: 'separator' },
        { label: 'Page précédente', accelerator: 'Alt+Left', click: () => { if (mainWindow.webContents.canGoBack()) mainWindow.webContents.goBack(); } },
        { label: 'Page suivante', accelerator: 'Alt+Right', click: () => { if (mainWindow.webContents.canGoForward()) mainWindow.webContents.goForward(); } },
        { type: 'separator' },
        { label: 'Quitter', accelerator: 'Alt+F4', role: 'quit' },
      ],
    },
  ];
  Menu.setApplicationMenu(Menu.buildFromTemplate(menuTemplate));

  loadAdminHome();

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

ipcMain.handle('edc-admin:get-config', () => ({
  origin: DEFAULT_ORIGIN,
  adminPath: readStoredAdminPath() || readBundledAdminPath(),
}));

ipcMain.handle('edc-admin:save-path', (_event, rawInput) => {
  const sanitized = sanitizePathSegment(rawInput);
  if (!sanitized) {
    return {
      ok: false,
      error: 'Saisissez un chemin valide (lettres, chiffres, tirets) ou l’URL complète sur excellencedc.alwaysdata.net.',
    };
  }
  writeStoredAdminPath(sanitized);
  loadAdminHome();
  return { ok: true, adminPath: sanitized };
});

ipcMain.handle('edc-admin:open-setup', () => {
  openSetupScreen();
  return { ok: true };
});

ipcMain.handle('edc-admin:retry-load', () => {
  loadAdminHome();
  return { ok: true };
});

const gotSingleInstanceLock = app.requestSingleInstanceLock();
if (!gotSingleInstanceLock) {
  app.quit();
} else {
  app.on('second-instance', () => {
    if (mainWindow) {
      if (mainWindow.isMinimized()) mainWindow.restore();
      mainWindow.focus();
    }
  });

  app.whenReady().then(createWindow);

  app.on('window-all-closed', () => {
    if (process.platform !== 'darwin') {
      app.quit();
    }
  });
}
