# Déploiement EDC sur Alwaysdata (`https://excellencedc.alwaysdata.net`)

> Pour les commandes quotidiennes prêtes à copier-coller (Git, Alwaysdata, publication mobile 1-clic, sauvegardes), consultez aussi **[commande.md](./commande.md)**.

---

## 1. Architecture en production

- **Site & API** : `https://excellencedc.alwaysdata.net` (racine web : `~/www/edc/backend/public`)
- **Runtime** : PHP 8.5 (`^8.3` requis), MySQL/MariaDB Alwaysdata (`mysql-excellencedc.alwaysdata.net`)
- **Contraintes Alwaysdata Free prises en compte** :
  - Les workers web ne peuvent pas ouvrir de connexions sortantes → les e-mails (Mailjet SMTP) et push Firebase FCM passent par **`QUEUE_CONNECTION=database`** traitée par cron CLI.
  - Les fichiers confidentiels (preuves de paiement, pièces jointes, supports de cours) sont stockés hors webroot sur le disque privé `local` (`storage/app/private`) et servis via routes autorisées/signées.
  - Ne jamais exécuter `CatalogDemoSeeder` en production.

---

## 2. Variables `.env` obligatoires en production (`~/www/edc/backend/.env`)

```dotenv
APP_NAME="Excellence Digital Center"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://excellencedc.alwaysdata.net

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=mysql-excellencedc.alwaysdata.net
DB_PORT=3306
DB_DATABASE=<nom_base>
DB_USERNAME=<utilisateur_db>
DB_PASSWORD=<mot_de_passe_db>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
SANCTUM_EXPIRATION=10080
CORS_ALLOWED_ORIGINS=
CSP_REPORT_ONLY=false
ADMIN_2FA_ENABLED=false
ADMIN_LOGIN_OTP_ENABLED=false

# Chariow Payments (optionnel — activer aussi dans Admin -> Configuration -> Paiement)
CHARIOW_ENABLED=true
CHARIOW_API_KEY=sk_live_...
CHARIOW_WEBHOOK_SECRET=whsec_...
CHARIOW_BASE_URL=https://api.chariow.com/v1

# Mailjet SMTP & Firebase Admin (fichier en chmod 600 hors webroot)
MAIL_MAILER=smtp
MAIL_HOST=in-v3.mailjet.com
MAIL_PORT=587
FIREBASE_CREDENTIALS=/home/excellencedc/www/edc/backend/storage/app/firebase-admin.json
```

Permissions recommandées sur le serveur :
```bash
chmod 600 ~/www/edc/backend/.env
chmod 600 ~/www/edc/backend/storage/app/firebase-admin.json
```

---

## 3. Procédure de mise à jour du serveur (SSH)

```bash
cd ~/www/edc
git pull origin main
cd ~/www/edc/backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Contrôles de sécurité et santé post-déploiement
php artisan security:check
php artisan audit:verify-chain
php artisan monitor:health
```

---

## 4. Tâches planifiées (Crons Alwaysdata)

À configurer dans **Tâches planifiées (Scheduled tasks)** sur Alwaysdata :

1. **Traitement de la file d'attente (e-mails & push FCM) — chaque minute** :
   ```bash
   php ~/www/edc/backend/artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
   ```
2. **Laravel Scheduler (`monitor:health`, `sanctum:prune-expired`, `data:purge`, `files:cleanup-orphans`) — chaque minute** :
   ```bash
   php ~/www/edc/backend/artisan schedule:run >> /dev/null 2>&1
   ```
3. **Sauvegarde quotidienne chiffrée de la base — tous les jours à 02h30** *(après création de `~/.edc-backup-passphrase` en `chmod 600`, voir [RESTORE.md](./RESTORE.md))* :
   ```bash
   /bin/bash ~/www/edc/scripts/backup.sh >> ~/backups/edc/backup.log 2>&1
   ```

---

## 5. Publication de l'application Android (`EDC-App.apk`)

Une fois votre keystore créé sur votre PC (`mobile/android/key.properties`, voir [BUILD_ANDROID.md](./BUILD_ANDROID.md)), utilisez le script 1-clic depuis PowerShell :

```powershell
cd c:\Projets\edc
powershell -ExecutionPolicy Bypass -File .\scripts\release-mobile.ps1 `
  -Version "1.1.8" `
  -BuildNumber 27 `
  -Notes "Chariow in-app, annulation et expiration 3j des inscriptions non payees, et parcours client optimise."
```

Ce script compile `EDC-App.apk` (signé et obfusqué), l'envoie dans `~/www/edc/backend/public/downloads/EDC-App.apk` (activant immédiatement le téléchargement sur `https://excellencedc.alwaysdata.net/telecharger`) et lance `php artisan app:publish-release` pour notifier automatiquement les utilisateurs dans l'application.
