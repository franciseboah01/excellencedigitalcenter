const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('edcAdmin', {
  getConfig: () => ipcRenderer.invoke('edc-admin:get-config'),
  saveAdminPath: (rawInput) => ipcRenderer.invoke('edc-admin:save-path', rawInput),
  openSetup: () => ipcRenderer.invoke('edc-admin:open-setup'),
  retryLoad: () => ipcRenderer.invoke('edc-admin:retry-load'),
});
