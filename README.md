# Excellence Digital Center (EDC) — Plateforme Complète

## Consigne préalable pour tout agent

**Avant de commencer toute tâche sur ce projet, chaque agent doit lire [`docs/projet/precedent.md`](./docs/projet/precedent.md) et [`docs/projet/suivant.md`](./docs/projet/suivant.md).** Ces fichiers indiquent le niveau de version actuel, le travail déjà réalisé et les prochaines étapes. Ne pas élargir le périmètre sans la demande explicite de l'utilisateur. Après chaque livraison, mettre à jour ces fichiers.

---

## Vue d'ensemble (v1.1.9+28)

Le dépôt regroupe les 4 briques de la plateforme **Excellence Digital Center**, déployée en production sur **`https://excellencedc.alwaysdata.net`** :

- **`backend/`** : API REST Laravel 13.17 (PHP 8.5) + Laravel Sanctum, site vitrine public 100 % responsive (menu hamburger mobile), espace d'administration `/admin` (**T B Admin** & **T B Formateur** avec tiroir mobile), éditeur de cours façon Word, vidéos YouTube/Vimeo (`youtube-nocookie.com` + CSP stricte), **lecture obligatoire séquentielle des cours avec minuterie serveur**, multi-quiz par formation (correction vert/rouge, verrouillage après réussite, cooldown, score pondéré), **paiements en ligne Chariow** (Checkout API + Prix libre + Webhook Pulse HMAC-SHA256 + **seuil minimum configurable avec bascule auto Wave** + alerte trop-perçu + **émission auto du certificat après solde Chariow**) en complément de **Wave** + reçus PDF officiels, **annulation client/admin des inscriptions & demandes non payées** + **expiration automatique configurable (`3` jours par défaut)**, **certificats A4 paysage** (police `Alex Brush` auto-hébergée, modèle vierge personnalisable et aperçu temps réel), visioconférences, bannières/promos, endpoint légal `GET /api/v1/legal`, OTP e-mail admin (en réserve) et sécurité durcie (Phases 0, 1 et 2).
- **`mobile/`** : application mobile Flutter client (`EDC-App.apk` **v1.1.9+28**, Android/iOS) avec liens inline **CGU & Politique de confidentialité** à l'inscription, **téléchargement & installation intégrés des mises à jour APK dans l'application** (progression temps réel + `FileProvider` natif Android), lecteur de cours natif avec défilement/minuterie, lecteur de fichiers intégré (avec secours navigateur), lecteur YouTube (`youtube_player_iframe`), multi-quiz corrigé avec confirmation de sortie, paiement hybride **Chariow in-app (onglet intégré avec vérification auto au retour) / Wave** (avec choix montant en tête, bascule auto sous le seuil, annulation de tentative Wave sans preuve), annulation client des inscriptions/demandes non payées et affichage du délai d'expiration 3 jours, messagerie temps réel (100 derniers messages, ouverture en bas), notifications cliquables avec *Tout marquer comme lu*, historique paiements détaillé, partage du lien de certificat, notifications push Firebase FCM, et mode hors-ligne unifié avec mini-jeu **EDC Runner**.
- **`mobile-admin/`** : application Android dédiée (`EDC-Admin.apk`) pour les administrateurs et formateurs (plein écran sur `/admin`, upload de fichiers natif, gestion du bouton Retour et écran hors-ligne EDC).
- **`desktop-admin/`** : logiciel Windows installable (`EDC-Admin-Setup.exe`, Electron + NSIS) donnant accès plein écran à `/admin`.

---

## Documentation organisée (`docs/`)

### Projet & Spécifications (`docs/projet/`)
- **[Guide_de_gestion_du_projet_EDC.md](./docs/projet/Guide_de_gestion_du_projet_EDC.md)** : règles de gestion Git et workflow du projet.
- **[precedent.md](./docs/projet/precedent.md)** & **[suivant.md](./docs/projet/suivant.md)** : suivi de version et prochaines étapes.
- **[INTEGRATION_CHARIOW.md](./docs/projet/INTEGRATION_CHARIOW.md)** : étude et architecture d'intégration des paiements automatisés Chariow (Checkout API + Pulses/Webhooks HMAC-SHA256).
- **[CONFORMITE_CGU_INSCRIPTION.md](./docs/projet/CONFORMITE_CGU_INSCRIPTION.md)** : spécification de lecture obligatoire des CGU et de la Politique de confidentialité à l'inscription.

### Déploiement & Opérations (`docs/deploiement/`)
- **[commande.md](./docs/deploiement/commande.md)** : toutes les commandes utiles dans l'ordre (tests, Git, déploiement Alwaysdata, publication `EDC-App.apk`, sauvegardes, urgences).
- **[Guide_deploiement_Alwaysdata_EDC.md](./docs/deploiement/Guide_deploiement_Alwaysdata_EDC.md)** : guide de déploiement et configuration Alwaysdata en production.
- **[BUILD_ANDROID.md](./docs/deploiement/BUILD_ANDROID.md)** : procédure de signature keystore et build release Android (`EDC-App.apk` et `.aab`).
- **[RESTORE.md](./docs/deploiement/RESTORE.md)** : sauvegarde chiffrée (`scripts/backup.sh`) et restauration de la base de données.

### Sécurité & Audits (`docs/securite/`)
- **[SECURITY_REPORT.md](./docs/securite/SECURITY_REPORT.md)** : rapport complet de durcissement sécurité (Phases 0, 1 et 2).
- **[SECURITY_DECISIONS.md](./docs/securite/SECURITY_DECISIONS.md)** : décisions et arbitrages sécurité.
- **[SECRETS_ROTATION.md](./docs/securite/SECRETS_ROTATION.md)** & **[INCIDENT_RESPONSE.md](./docs/securite/INCIDENT_RESPONSE.md)** : rotation des secrets et réponse à incident.
- **[AUDIT_NPM.md](./docs/securite/AUDIT_NPM.md)** : audit des dépendances npm (`desktop-admin`).

### Cahiers des charges (`docs/cahier_de_charges/`)
- Historique complet des versions du cahier des charges (`CDC_Excellence_Digital_Center_V2.md` à `V6.md`).

---

## Démarrage local rapide

### Backend (`backend/`)
```powershell
cd c:\Projets\edc\backend
composer install
php artisan migrate
php artisan serve
```

### Mobile client (`mobile/`)
```powershell
cd c:\Projets\edc\mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```
*(En mode `--release`, `API_BASE_URL` en `https://` et `mobile/android/key.properties` sont strictement obligatoires.)*

### Mobile Admin (`mobile-admin/`)
```powershell
cd c:\Projets\edc\mobile-admin
flutter pub get
flutter build apk --release
```

---

## Vérifications automatisées

```powershell
# Backend (111 tests, 1 066 assertions + Pint)
cd c:\Projets\edc\backend
.\vendor\bin\pint --dirty --test
php artisan test

# Mobile client (39 tests + analyze)
cd c:\Projets\edc\mobile
flutter analyze
flutter test

# Mobile Admin (1 test + analyze)
cd c:\Projets\edc\mobile-admin
flutter analyze
flutter test
```
