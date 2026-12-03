# Audit des dépendances NPM & intégrité Desktop Admin (`desktop-admin/`)

## 1. Contexte d'exécution

L'application Windows **EDC Admin** (`desktop-admin/`) n'a **aucune dépendance runtime** (`dependencies` est vide dans `package.json`).  
Les paquets `electron` et `electron-builder` sont des `devDependencies` utilisées pour l'empaquetage local Windows (`NSIS`). Le binaire embarqué charge exclusivement `https://excellencedc.alwaysdata.net/admin` avec isolation de contexte (`contextIsolation: true`, `nodeIntegration: false`).

## 2. Résultat de l'audit `npm audit`

- **Vulnérabilités critiques runtime** : **0** (le job CI `npm audit --audit-level=critical` bloque toute vulnérabilité critique).
- **Alertes restantes (dépendances transitives de build uniquement)** :
  - `@electron/rebuild` / `node-gyp` / `tar` (sévérité `high` dans la chaîne `electron-builder` → `app-builder-lib`) : utilisé uniquement lors de la compilation locale sur le poste développeur, **jamais exécuté chez l'utilisateur final**.
  - `@electron/universal` / `minimatch` (sévérité `moderate` dans `app-builder-lib`) : outil de packaging macOS non utilisé pour le build Windows x64, jamais embarqué dans `EDC-Admin-Setup.exe`.
- **Suivi automatique** : Dependabot (`.github/dependabot.yml`) vérifie chaque lundi les mises à jour `electron` et `electron-builder` (`26.x`).

## 3. Intégrité de l'installateur Windows (`SHA-256`)

Publiez systématiquement l'empreinte SHA-256 à côté du lien de téléchargement de `EDC-Admin-Setup.exe` :

- **Fichier** : `EDC-Admin-Setup.exe`
- **SHA-256 actuel** : `DC5F87A2FF00113783BFDFB3624A28FD50A5E40BEDB2B9BEFBFE452D1B9E2897`

Commande de vérification côté administrateur (PowerShell) :
```powershell
Get-FileHash .\EDC-Admin-Setup.exe -Algorithm SHA256
```

## 4. Signature Authenticode Windows (option ultérieure)

La signature Authenticode (certificat OV/EV payant auprès d'une autorité de certification) supprime l'avertissement Windows SmartScreen mais représente un coût annuel récurrent (~200–400 €/an). Elle est documentée ici comme option budgétaire ultérieure et n'est pas implémentée en Phase 1.
