# Guide des commandes utiles — Excellence Digital Center (EDC)

Ce guide regroupe **toutes les commandes essentielles** pour tester, sauvegarder sur GitHub, déployer sur Alwaysdata, publier une mise à jour de l'application mobile (`EDC-App.apk`), sauvegarder la base de données et gérer les urgences — **dans l'ordre exact d'exécution**.

---

## 1. Vérifier que tout fonctionne sur votre PC (avant de sauvegarder)

Exécutez ces commandes dans **PowerShell** avant de pousser votre code pour éviter d'envoyer un bug en production.

```powershell
# --- Backend Laravel ---
cd c:\Projets\edc\backend

# Vérifie le formatage du code PHP (style propre)
.\vendor\bin\pint --dirty --test

# Lance tous les tests automatisés (sécurité, API, admin, paiements...)
php artisan test

# --- Application mobile Flutter ---
cd c:\Projets\edc\mobile

# Analyse le code Dart pour détecter erreurs ou avertissements
flutter analyze

# Lance tous les tests de l'application mobile
flutter test
```

---

## 2. Sauvegarder et pousser le projet sur GitHub (Git)

> **Règle de sécurité :** Ne committez **jamais** `.env`, `key.properties`, `*.jks`, ni les clés Firebase JSON (ils sont déjà bloqués dans `.gitignore`).

### A. Sauvegarde courante sur `main`
```powershell
cd c:\Projets\edc

# 1. Voir quels fichiers ont été modifiés ou ajoutés
git status

# 2. Ajouter tous les fichiers suivis et nouveaux (hors .gitignore)
git add .

# 3. Revérifier qu'aucun fichier secret (.env, .jks, key.properties) n'est dans la liste
git status

# 4. Enregistrer la sauvegarde locale avec un message clair
git commit -m "feat: description claire de vos modifications"

# 5. Envoyer la sauvegarde sur GitHub
git push origin main
```

### B. Travailler sur une branche séparée (recommandé pour les gros changements)
```powershell
cd c:\Projets\edc

# Créer et basculer sur une nouvelle branche
git checkout -b feat/nom-de-la-fonctionnalite

# ... faire vos git add et git commit ...

# Envoyer la branche sur GitHub
git push -u origin feat/nom-de-la-fonctionnalite

# Une fois validé : fusionner dans main puis pousser main
git checkout main
git merge --no-ff feat/nom-de-la-fonctionnalite -m "Merge feat/nom-de-la-fonctionnalite"
git push origin main
```

---

## 3. Déployer le site et l'API sur Alwaysdata (SSH)

Connectez-vous d'abord en SSH au serveur Alwaysdata :
```powershell
ssh excellencedc@ssh-excellencedc.alwaysdata.net
```

Puis exécutez dans cet ordre exact :
```bash
# 1. Aller dans le dossier du projet et récupérer la dernière version depuis GitHub
cd ~/www/edc
git pull origin main

# 2. Aller dans le backend Laravel
cd ~/www/edc/backend

# 3. Mettre à jour les dépendances PHP de production (sans outils de dev)
composer install --no-dev --optimize-autoloader

# 4. Appliquer les nouvelles migrations de base de données (sans perdre de données)
php artisan migrate --force

# 5. Vider puis reconstruire les caches pour des performances maximales
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Contrôles obligatoires post-déploiement (tout doit être OK)
php artisan security:check
php artisan audit:verify-chain
php artisan monitor:health
```

---

## 4. Compiler et publier une mise à jour de l'application mobile (`EDC-App.apk`)

### A. Publication 1-clic (recommandée) — Build + Upload + Notification auto
Cette commande unique met à jour le numéro de version, compile `EDC-App.apk` signé & obfusqué, l'envoie sur `https://excellencedc.alwaysdata.net/downloads/EDC-App.apk` et **active automatiquement la notification de mise à jour** chez tous les utilisateurs :

```powershell
cd c:\Projets\edc

# Mise à jour facultative (popup "Mettre à jour / Plus tard" + notification push)
# Pensez à augmenter -Version et -BuildNumber à chaque nouvelle version !
powershell -ExecutionPolicy Bypass -File .\scripts\release-mobile.ps1 `
  -Version "1.0.0" `
  -BuildNumber 9 `
  -Notes "Nouvelles fonctionnalités et améliorations EDC."

# Mise à jour OBLIGATOIRE (écran bloquant jusqu'à mise à jour + notification push)
powershell -ExecutionPolicy Bypass -File .\scripts\release-mobile.ps1 `
  -Version "1.0.1" `
  -BuildNumber 10 `
  -Notes "Correctif de sécurité important." `
  -Force
```

### B. Envoi manuel de `EDC-App.apk` + publication (si déjà compilé sur le PC)
```powershell
# 1. Envoyer l'APK vers Alwaysdata (chemin absolu requis sous Windows OpenSSH)
scp c:\Projets\edc\mobile\build\app\outputs\flutter-apk\EDC-App.apk excellencedc@ssh-excellencedc.alwaysdata.net:/home/excellencedc/www/edc/backend/public/downloads/EDC-App.apk
```
Puis sur **Alwaysdata SSH** :
```bash
cd ~/www/edc/backend
chmod 755 public/downloads
chmod 644 public/downloads/EDC-App.apk
php artisan app:publish-release 1.0.0 --notes="Nouvelle version EDC disponible."
```

### C. Générer le bundle Google Play Store (`.aab`)
```powershell
cd c:\Projets\edc\mobile

# Génère mobile/build/app/outputs/bundle/release/app-release.aab pour Google Play Console
flutter build appbundle --release `
  --obfuscate `
  --split-debug-info=build/symbols `
  --dart-define=API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1
```

---

## 5. Recompiler le logiciel Windows Admin (`EDC-Admin-Setup.exe`)

Uniquement si vous modifiez le dossier `desktop-admin/` (les changements sur le site `/admin` s'affichent automatiquement sans recompiler le `.exe`).

```powershell
cd c:\Projets\edc\desktop-admin

# Reconstruire l'installateur Windows
npm.cmd run build

# Calculer l'empreinte SHA-256 à publier avec l'installateur
Get-FileHash .\dist\EDC-Admin-Setup.exe -Algorithm SHA256
```

---

## 6. Sauvegarder la base de données (chiffrée + copie hors serveur)

### A. Lancer une sauvegarde manuelle sur Alwaysdata (SSH)
```bash
# Crée une archive .sql.gz.enc chiffrée dans ~/backups/edc/ (rotation automatique 14 jours)
~/www/edc/scripts/backup.sh
```

### B. Télécharger une copie de sécurité sur votre PC (chaque semaine — recommandé)
```powershell
# Crée le dossier local si nécessaire
mkdir C:\Sauvegardes\EDC -Force

# Rapatrie les sauvegardes chiffrées et leurs empreintes SHA-256 hors Alwaysdata
scp excellencedc@ssh-excellencedc.alwaysdata.net:~/backups/edc/edc_db_*.sql.gz.enc* C:\Sauvegardes\EDC\
```
*(Procédure complète de restauration dans [RESTORE.md](RESTORE.md).)*

---

## 7. Maintenance et commandes d'urgence sécurité (Alwaysdata SSH)

Toutes ces commandes s'exécutent dans `cd ~/www/edc/backend` :

```bash
# --- Maintenance courante ---

# Simuler la purge des données expirées (OTP, sessions, vieilles preuves > 24 mois) sans rien supprimer
php artisan data:purge --dry-run

# Exécuter la purge réelle
php artisan data:purge

# Lister les fichiers privés orphelins (non liés en base)
php artisan files:cleanup-orphans --dry-run

# Supprimer les fichiers privés orphelins
php artisan files:cleanup-orphans

# Traiter manuellement la file d'attente (e-mails / push) si besoin
php artisan queue:work --stop-when-empty --tries=3

# --- Urgence / Incident de sécurité ---

# Révoquer immédiatement TOUS les jetons mobiles ET toutes les sessions web
php artisan security:revoke-all-tokens --include-sessions

# Mettre temporairement le site en mode maintenance
php artisan down --retry=60

# Remettre le site en ligne
php artisan up
```
