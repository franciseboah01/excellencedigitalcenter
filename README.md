# Excellence Digital Center (EDC) — Plateforme Complète

## Consigne préalable pour tout agent

**Avant de commencer toute tâche sur ce projet, chaque agent doit lire [`precedent.md`](./precedent.md) et [`suivant.md`](./suivant.md) à la racine.** Ces fichiers indiquent le niveau de version actuel, le travail déjà réalisé et les prochaines étapes. Ne pas élargir le périmètre sans la demande explicite de l'utilisateur. Après chaque livraison, mettre à jour ces fichiers.

---

## Vue d'ensemble (v1.1.0)

Le dépôt regroupe les 3 briques de la plateforme **Excellence Digital Center**, déployée en production sur **`https://excellencedc.alwaysdata.net`** :

- **`backend/`** : API REST Laravel 13.17 (PHP 8.5) + Laravel Sanctum, site vitrine public, espace d'administration `/admin`, gestion des paiements, cours, quiz, certificats, visioconférences, bannières/promos et sécurité durcie (Phases 0, 1 et 2).
- **`mobile/`** : application mobile Flutter (`EDC-App.apk`, Android/iOS) avec stockage sécurisé `flutter_secure_storage`, notifications push Firebase FCM, carrousel de bannières dynamiques & promotions, mise à jour automatique et signature release Android.
- **`desktop-admin/`** : logiciel Windows installable (`EDC-Admin-Setup.exe`, Electron + NSIS) donnant accès plein écran à `/admin`.

---

## Documentation utile

- **[docs/commande.md](./docs/commande.md)** : toutes les commandes utiles dans l'ordre (tests, Git, déploiement Alwaysdata, publication 1-clic `EDC-App.apk`, sauvegardes, urgences).
- **[Guide_deploiement_Alwaysdata_EDC.md](./Guide_deploiement_Alwaysdata_EDC.md)** : guide de déploiement et configuration Alwaysdata en production.
- **[Guide_de_gestion_du_projet_EDC.md](./Guide_de_gestion_du_projet_EDC.md)** : règles de gestion Git et workflow du projet.
- **[docs/SECURITY_REPORT.md](./docs/SECURITY_REPORT.md)** : rapport complet de durcissement sécurité (sections 1 à 20 de l'audit).
- **[docs/BUILD_ANDROID.md](./docs/BUILD_ANDROID.md)** : procédure de signature keystore et build release Android (`EDC-App.apk` et `.aab`).
- **[docs/RESTORE.md](./docs/RESTORE.md)** : sauvegarde chiffrée (`scripts/backup.sh`) et restauration de la base de données.
- **[docs/SECRETS_ROTATION.md](./docs/SECRETS_ROTATION.md)** & **[docs/INCIDENT_RESPONSE.md](./docs/INCIDENT_RESPONSE.md)** : rotation des secrets et réponse à incident.

---

## Démarrage local rapide

### Backend (`backend/`)
```powershell
cd c:\Projets\edc\backend
composer install
php artisan migrate
php artisan serve
```

### Mobile (`mobile/`)
```powershell
cd c:\Projets\edc\mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
*(En mode `--release`, `API_BASE_URL` en `https://` et `mobile/android/key.properties` sont strictement obligatoires.)*

---

## Vérifications automatisées

```powershell
# Backend (82 tests, 689 assertions + Pint)
cd c:\Projets\edc\backend
.\vendor\bin\pint --dirty --test
php artisan test

# Mobile (22 tests + analyze)
cd c:\Projets\edc\mobile
flutter analyze
flutter test
```
