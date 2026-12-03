const { app, BrowserWindow, Menu, shell, dialog, session } = require('electron');
const path = require('path');

const ADMIN_URL = process.env.EDC_ADMIN_URL || 'https://excellencedc.alwaysdata.net/admin';
const ALLOWED_ORIGIN = new URL(ADMIN_URL).origin;

let mainWindow = null;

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
      if (targetOrigin === ALLOWED_ORIGIN) {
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
        { label: 'Tableau de bord', accelerator: 'CmdOrCtrl+H', click: () => mainWindow.loadURL(ADMIN_URL) },
        { label: 'Actualiser', accelerator: 'F5', click: () => mainWindow.webContents.reload() },
        { label: 'Recharger (sans cache)', accelerator: 'CmdOrCtrl+Shift+R', click: () => mainWindow.webContents.reloadIgnoringCache() },
        { type: 'separator' },
        { label: 'Page précédente', accelerator: 'Alt+Left', click: () => { if (mainWindow.webContents.canGoBack()) mainWindow.webContents.goBack(); } },
        { label: 'Page suivante', accelerator: 'Alt+Right', click: () => { if (mainWindow.webContents.canGoForward()) mainWindow.webContents.goForward(); } },
        { type: 'separator' },
        { label: 'Quitter', accelerator: 'Alt+F4', role: 'quit' },
      ],
    },
  ];
  Menu.setApplicationMenu(Menu.buildFromTemplate(menuTemplate));

  mainWindow.loadURL(ADMIN_URL);

  mainWindow.on('closed', () => {
    mainWindow = null;
  });
}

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
