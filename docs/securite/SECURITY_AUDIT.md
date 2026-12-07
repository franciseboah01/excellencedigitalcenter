# Audit factuel de sécurité — Excellence Digital Center (EDC)

> **Date de l'audit** : 2026-12-03  
> **Périmètre** : `backend/` (Laravel 13.17 / PHP 8.3+), `mobile/` (Flutter / Dart 3.13+), `desktop-admin/` (Electron 35 / NSIS Windows), hébergement de production Alwaysdata (`https://excellencedc.alwaysdata.net`).  
> **Nature du document** : État factuel de l'existant uniquement (sans propositions de correctifs).

---

## 1. Stack et architecture

### Ce qui est implémenté
- **Backend** : PHP (`^8.3`, exécuté en PHP 8.5 localement) avec **Laravel 13.17**, **Laravel Sanctum 4.0**, Eloquent ORM (`backend/composer.json`).
- **Frontend Web** : Templates **Blade** rendus côté serveur pour le site vitrine (`backend/resources/views/site/*`) et l'administration (`backend/resources/views/admin/*`).
- **Mobile** : **Flutter** (`mobile/pubspec.yaml`, SDK `^3.13.7`) ciblant Android (`com.excellencedigital.edc`) et iOS, consommant l'API REST via `http` (`^1.6.0`), `firebase_core` (`5.2.0`), `firebase_messaging` (`17.1.0`), `file_picker` (`13.4.1`), `image_picker` (`1.1.2`), `shared_preferences` (`2.5.6`).
- **Client Desktop Admin** : **Electron 35** (`desktop-admin/main.js`, `desktop-admin/package.json`) encapsulant `https://excellencedc.alwaysdata.net/admin` dans un `BrowserWindow` avec session persistante (`persist:edc-admin`), packagé en installeur Windows NSIS (`EDC-Admin-Setup.exe`).
- **Base de données** : SQLite en développement/tests (`backend/phpunit.xml`, `backend/database/*.sqlite*` ignorés dans `.gitignore`) ; base relationnelle Alwaysdata en production (configurée via `.env` serveur).
- **Hébergement** : Hébergement mutualisé **Alwaysdata** (abonnement Free : 1 Go disque, 256 Mo RAM, 0.25 CPU ; déploiement par `git pull` SSH dans `~/www/edc/backend` + tâche planifiée cron chaque minute exécutant `php artisan queue:work --stop-when-empty --tries=3`).
- **Séparation des configurations** : Fichier `.env` local/serveur non versionné, modèle `backend/.env.example`, configuration mobile par `--dart-define=API_BASE_URL=...` (`mobile/lib/config/api_config.dart`).

### Ce qui ne l'est pas
- Aucun environnement de **staging / préproduction** distinct n'est configuré (passage direct du poste local à la production Alwaysdata).
- Aucune séparation réseau ou conteneurisation (Docker/Kubernetes) entre le serveur web, le worker de file d'attente et la base de données.
- `desktop-admin/main.js` pointe par défaut directement sur l'URL de production (`https://excellencedc.alwaysdata.net/admin`).

### Risque associé
- **Moyen** : Absence d'environnement de staging augmentant le risque d'introduire des régressions ou erreurs de configuration directement en production ; contraintes d'un hébergement mutualisé Free (ressources limitées, travailleurs web sans accès sortant direct).

---

## 2. Authentification

### Ce qui est implémenté
- **Modèle d'authentification** :
  - **API Mobile** : Jetons personnels **Laravel Sanctum** (Bearer Token) émis par `App\Http\Controllers\Api\V1\AuthController::login()` et `register()` (`backend/routes/api.php`).
  - **Administration Web** : Authentification par **session Laravel** (`web` guard) via `App\Http\Controllers\Admin\AdminSessionController` (`POST /admin/login`, `POST /admin/logout` dans `backend/routes/web.php`).
- **Hash des mots de passe** : Cast `'password' => 'hashed'` dans `backend/app/Models/User.php` utilisant le driver de hash par défaut Laravel (`bcrypt` / `Hash::make`).
- **Durée de vie des tokens** : `SANCTUM_EXPIRATION` configuré par défaut à **30 jours** (`60 * 24 * 30` minutes) dans `backend/config/sanctum.php:53`.
- **Vérification d'e-mail & Réinitialisation de mot de passe** :
  - Codes OTP à 6 chiffres générés via `random_int(0, 999999)` et stockés hachés (`Hash::make`) dans `auth_verification_codes` (`backend/app/Models/AuthVerificationCode.php`), valables **60 minutes**, limités à **5 tentatives** (`MAX_ATTEMPTS = 5`).
  - `POST /api/v1/auth/forgot-password` renvoie une réponse générique afin d'éviter l'énumération des comptes ; `POST /api/v1/auth/reset-password` révoque tous les tokens Sanctum existants (`$user->tokens()->delete()`).
  - Envoi par e-mail via Mailjet SMTP en file d'attente (`App\Services\VerificationEmailSender`).
  - Option admin dans `Configuration → Sécurité` permettant d'activer/désactiver l'exigence de code à l'inscription (`AppSetting::KEY_AUTH_REQUIRE_EMAIL_VERIFICATION`).
- **Rate limiting sur login / auth** :
  - `POST /api/v1/auth/login`, `register`, `forgot-password`, `reset-password` : `throttle:5,1` (`backend/routes/api.php:30`).
  - `POST /api/v1/auth/email/verify` : `throttle:10,1` ; `resend` : `throttle:3,1`.
  - `POST /admin/login` : `throttle:5,1` (`backend/routes/web.php:48`).
- **Politique de mot de passe** : Minimum **8 caractères** pour les clients (`AuthController::register`, `resetPassword`, `ProfileController::update`), minimum **12 caractères** pour les comptes administrateurs/formateurs (`Admin\UserController`, `Admin\AdminAccountController`).

### Ce qui ne l'est pas
- **Pas de MFA / 2FA** (ni TOTP, ni WebAuthn) pour les comptes `super_admin`, `admin` ou `formateur`.
- **Pas de rotation automatique** des tokens Sanctum ni de mécanisme refresh token / access token court (un token volé reste valable jusqu'à 30 jours).
- **Pas de verrouillage persistant de compte** après de multiples échecs de connexion (seul le rate limiting par IP/minute est actif).
- **Pas de règle de complexité** de mot de passe au-delà de la longueur minimale (pas d'exigence majuscule/chiffre/symbole ni de vérification contre les mots de passe compromis `uncompromised()`).
- **Pas de réinitialisation de mot de passe** dédiée pour les comptes admin sur `/admin/login`.
- Dans `AuthVerificationCode::issue()`, les codes précédents non expirés ne sont plus invalidés lors d'un renvoi (jusqu'à 5 codes récents restent acceptés pendant 60 minutes).

### Risque associé
- **Haut** : Absence de MFA sur les comptes `super_admin`/`admin`, durée de vie longue des tokens Sanctum (30 jours sans rotation), et absence de verrouillage progressif sur `/admin/login`.

---

## 3. Autorisation

### Ce qui est implémenté
- **Modèle RBAC + permissions par onglet + scoping par module** :
  - 4 rôles dans `users.role` (`backend/app/Models/User.php`) : `client`, `formateur`, `admin`, `super_admin`.
  - Permissions granulaires par onglet stockées en JSON dans `users.admin_permissions` et vérifiées côté serveur dans `App\Http\Middleware\EnsureAdmin` (`backend/app/Http/Middleware/EnsureAdmin.php`) via `User::canAccessAdminSection()`.
  - Middleware dédié `App\Http\Middleware\EnsureSuperAdmin` protégeant `/admin/audit` (`backend/routes/web.php`).
  - Protection des comptes `super_admin` dans `Admin\UserController` et `Admin\AdminAccountController` (un `admin` ne peut ni créer, ni modifier, ni suspendre, ni supprimer un `super_admin`).
  - **Cloisonnement Formateur** : table pivot `module_instructor`, résolution via `User::assignedFormationIds()`, vérifications `authorizeFormation()` dans `Admin\CourseResourceController`, `Admin\QuizController` et `Admin\VideoSessionController`.
- **Protection contre l'IDOR côté API client** :
  - Requêtes systématiquement filtrées par `user_id = $request->user()->id` dans `Api\V1\ServiceRequestController`, `Api\V1\FormationEnrollmentController`, `Api\V1\PaymentController`, `Api\V1\CourseContentController`, `Api\V1\QuizController`, `Api\V1\CertificateController`, `Api\V1\MessageController`, `Api\V1\NotificationController`, `Api\V1\VideoSessionController`.
  - Évaluation serveur de l'accès pédagogique (`FormationEnrollment::accessAssessment()`) : accès Cours/Quiz/Visio uniquement si inscription `validee` + 1er paiement confirmé ; Certificat uniquement si paiement intégral.

### Ce qui ne l'est pas
- **Compatibilité legacy** : un compte `role = 'admin'` ayant `admin_permissions = null` obtient un accès complet à tous les onglets admin (hors `audit`) (`User::canAccessAdminSection()`).
- **Pas de Laravel Policies dédiées** (`app/Policies/`) centralisant les règles d'autorisation par modèle ; les vérifications sont distribuées dans les contrôleurs et middlewares.
- Dans `Admin\UserController`, les routes `/admin/users/*` (création/modification/suppression) autorisent toujours un admin ayant accès à l'onglet `users` à manipuler un compte `admin` si l'ID est passé directement sur `PUT /admin/users/{user}` (seul `super_admin` est bloqué).
- **Pas d'isolation multi-tenant** (application mono-tenant EDC).

### Risque associé
- **Moyen** : Risque d'élévation ou de contournement latéral entre un `admin` ayant accès à `users` mais pas à `admins` via les endpoints historiques `admin.users.*`, et risque d'oubli lors d'ajouts futurs en l'absence de Policies centralisées.

---

## 4. Validation et injections

### Ce qui est implémenté
- **Validation des entrées** : Validation Laravel (`$request->validate(...)` avec `Rule::in`, `exists`, `unique`, types, longueurs `max`, `url:http,https`, `email:rfc`, `digits:6`) sur tous les contrôleurs API et Admin.
- **ORM et requêtes préparées** : Utilisation systématique d'Eloquent et du Query Builder avec paramètres liés ; aucune concaténation directe de variables utilisateur dans des requêtes SQL brutes.
- **Mass assignment** : Attribut `#[Fillable([...])]` défini sur les modèles (`User`, `Service`, `Formation`, `ServiceRequest`, `FormationEnrollment`, `FormationPayment`, `CourseResource`, `Quiz`, `VideoSession`, `BlogPost`, `FaqItem`, `AuditLog`, etc.). Les champs sensibles de `User` (`role`, `is_active`, `admin_permissions`, `email_verified_at`) sont exclus de `#[Fillable]`.
- **Validation des uploads** :
  - Preuves de paiement (`Api\V1\PaymentController::store`) : `image`, `mimes:jpg,jpeg,png,webp`, `max:6144` (6 Mo).
  - Pièces jointes demandes (`Api\V1\ServiceRequestController::store`) : `file`, `mimes:jpg,jpeg,png,webp,pdf`, `max:8192` (8 Mo).
  - Supports de cours (`Admin\CourseResourceController`) : `file`, `mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip`, `max:10240` (10 Mo).
- **Injection de commandes** : Aucun appel `exec()`, `shell_exec()`, `system()`, `passthru()` ou `proc_open()` dans le code applicatif `backend/app/`.
- **Injection de templates** : Templates Blade statiques uniquement ; aucune compilation dynamique de chaînes utilisateur via `Blade::render()`.

### Ce qui ne l'est pas
- **Wildcards LIKE non échappés** : Les recherches (`like "%{$search}%"` dans `UserController`, `AdminAccountController`, `AuditLogController`, `ServiceController`, `FormationController`, `CourseResourceController`, `QuizController`, `AnnouncementController`, `VideoSessionController`, `BlogPostController`, `FaqItemController`) n'échappent pas les caractères `%` et `_`.
- **Pas de limite globale explicite sur la taille des payloads JSON** au niveau middleware applicatif (dépend uniquement de `post_max_size` PHP et des règles `max:` par champ).
- **Injection de formules CSV (CSV Injection)** : `Admin\ExportController::download()` écrit directement les valeurs utilisateur (noms, descriptions de demandes) dans `fputcsv()` sans neutraliser les cellules commençant par `=`, `+`, `-`, `@`.
- Dans `Admin\AdminAccountController::index()`, usage d'un `orderByRaw("CASE role ...")` (chaîne constante sans entrée utilisateur).

### Risque associé
- **Moyen** : Risque d'**injection de formules Excel (CSV Injection)** lors de l'ouverture des exports `/admin/exports` dans Microsoft Excel par un administrateur (ex. description de demande de service saisie par un client malveillant).

---

## 5. XSS et en-têtes

### Ce qui est implémenté
- **Échappement des sorties** : Syntaxe Blade `{{ ... }}` (échappement HTML automatique) utilisée dans l'ensemble des vues `resources/views/admin/*`, `resources/views/site/*` et `resources/views/emails/*`. Aucune sortie brute `{!! $userInput !!}` n'a été introduite sur des données utilisateur.
- **Protection CSRF** : Middleware Laravel `ValidateCsrfToken` actif sur toutes les routes web (`backend/routes/web.php`) ; directive `@csrf` présente dans tous les formulaires Blade.
- **CORS** : Middleware Laravel `HandleCors` actif par défaut (sans fichier `backend/config/cors.php` personnalisé publié).

### Ce qui ne l'est pas
- **Aucun en-tête de sécurité HTTP personnalisé** configuré dans Laravel (`backend/bootstrap/app.php`) ni dans `backend/public/.htaccess` :
  - Pas de `Content-Security-Policy` (CSP).
  - Pas de `Strict-Transport-Security` (HSTS) applicatif.
  - Pas de `X-Content-Type-Options: nosniff`.
  - Pas de `X-Frame-Options` / `frame-ancestors` (risque de clickjacking sur `/admin`).
  - Pas de `Referrer-Policy` ni de `Permissions-Policy`.
- **Pas de fichier `backend/config/cors.php`** restreignant explicitement `allowed_origins` (les valeurs par défaut permissives de Laravel s'appliquent sur `/api/*`).
- Scripts `<script>` inline présents dans plusieurs vues Blade admin (`admin/layout.blade.php`, `admin/announcements/index.blade.php`, `admin/admins/form.blade.php`, etc.), incompatibles avec une CSP stricte sans nonce/refactoring.

### Risque associé
- **Haut** : Absence d'en-têtes de sécurité (`CSP`, `X-Frame-Options`, `nosniff`, `HSTS`, `Referrer-Policy`) exposant l'espace d'administration au clickjacking et réduisant la défense en profondeur contre le XSS.

---

## 6. Transport et chiffrement

### Ce qui est implémenté
- **HTTPS/TLS en production** : L'application et l'API sont servies en HTTPS via Alwaysdata (`https://excellencedc.alwaysdata.net`, `https://excellencedc.alwaysdata.net/api/v1`), certificat TLS géré automatiquement par Alwaysdata.
- **Mobile & Desktop** : L'APK de production est compilé avec `API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1` ; le client desktop Electron charge `https://excellencedc.alwaysdata.net/admin`.
- **Chiffrement des mots de passe et codes OTP** : Hachage irréversible (`bcrypt`) pour les mots de passe et `auth_verification_codes.code_hash`.

### Ce qui ne l'est pas
- **Pas de redirection HTTP → HTTPS forcée au niveau applicatif** (`backend/public/.htaccess` ne contient pas de règle `RewriteCond %{HTTPS} off` et aucun middleware `ForceHttps` n'est enregistré ; la redirection dépend uniquement de la configuration du panneau Alwaysdata).
- **Pas de chiffrement au repos applicatif** pour les colonnes sensibles en base (téléphones, messages, descriptions, preuves de paiement) ni pour les fichiers uploadés sur `storage/app/public`.
- **Sessions non chiffrées** par défaut : `'encrypt' => env('SESSION_ENCRYPT', false)` dans `backend/config/session.php:50`.
- **Versions TLS et suites cryptographiques** : non maîtrisées au niveau applicatif (dépendent entièrement de la configuration par défaut d'Alwaysdata).
- **Fallback HTTP en clair dans Flutter** : `mobile/lib/config/api_config.dart` retombe sur `http://10.0.2.2:8000/api/v1` si `API_BASE_URL` est omis à la compilation ; aucun blocage `usesCleartextTraffic="false"` explicite dans `AndroidManifest.xml`.

### Risque associé
- **Moyen** : Dépendance totale à la configuration hébergeur pour TLS/redirection HTTPS, absence de chiffrement des fichiers sensibles au repos (preuves de paiement, pièces jointes clients) et absence de `usesCleartextTraffic="false"` sur Android.

---

## 7. Secrets et configuration

### Ce qui est implémenté
- **Stockage des secrets** :
  - `APP_KEY`, identifiants BDD, clés API/Secrète Mailjet (`MAIL_USERNAME`, `MAIL_PASSWORD`) et `FIREBASE_CREDENTIALS_PATH` stockés dans `~/www/edc/backend/.env` sur Alwaysdata (hors Git).
  - Clé privée Firebase Admin stockée hors webroot dans `~/www/edc/backend/storage/app/firebase-admin.json` avec permissions `chmod 600`.
  - `.gitignore` racine (`c:\Projets\edc\.gitignore`) exclut `/backend/.env`, `/backend/.env.*`, `mobile/android/app/google-services*.json`, `backend/storage/app/firebase-*.json`, `*firebase-adminsdk*.json`.
- **Absence de secrets en dur dans le code** : Aucun mot de passe, clé Mailjet, clé Firebase ou token en dur dans `backend/app/`, `mobile/lib/` ou `desktop-admin/`.
- **Webroot isolé** : Sur Alwaysdata, la racine web pointe sur `backend/public/`, plaçant `.env` et `storage/` en dehors de la racine HTTP.
- **Durcissement JSON** : `backend/bootstrap/app.php:22` force les réponses JSON pour `/api/*`.

### Ce qui ne l'est pas
- **Aucune rotation planifiée** des secrets (`APP_KEY`, clés Mailjet, clé privée Firebase Admin, mot de passe BDD).
- **Pas de gestionnaire de secrets dédié** (Vault, AWS Secrets Manager, etc.).
- **Vérification de `APP_DEBUG=false` en production** : non garantie par le code (dépend uniquement de la valeur présente dans le `.env` serveur Alwaysdata).
- **Route `/up`** (`backend/bootstrap/app.php:14`) exposée publiquement sans authentification (healthcheck par défaut Laravel).
- **Clé Firebase Android** (`mobile/android/app/google-services.json` et `google-services-edc.json`) présente en local sur le poste de développement (bien qu'ignorée par Git).

### Risque associé
- **Moyen** : Absence de rotation des secrets et dépendance manuelle au `.env` serveur pour `APP_DEBUG=false`.

---

## 8. API

### Ce qui est implémenté
- **Type & Versioning** : API **REST JSON** versionnée sous le préfixe `/api/v1` (`backend/routes/api.php`).
- **Rate limiting** :
  - Endpoints publics (`/config`, `/actualites`, `/services`, `/formations`, `/certificats/verify/{code}`) : `throttle:60,1`.
  - Auth (`/register`, `/login`, `/forgot-password`, `/reset-password`) : `throttle:5,1`.
  - Lecture authentifiée : `throttle:60,1`.
  - Écriture authentifiée (`/paiements`, `/demandes`, `/inscriptions-formations`, `/messages`, `/quiz/{quiz}/submit`, etc.) : `throttle:30,1`.
- **Validation** : Validation Laravel par contrôleur avec messages d'erreur en français.
- **Gestion des erreurs** : Réponses JSON systématiques sur `/api/*` (`bootstrap/app.php:22`).

### Ce qui ne l'est pas
- **Pas d'idempotency keys** (ex. en-tête `Idempotency-Key`) sur les endpoints critiques (`POST /api/v1/paiements`, `POST /api/v1/demandes`, `POST /api/v1/inscriptions-formations`) : un double clic ou retry réseau peut créer des doublons de soumission de preuves de paiement ou de demandes.
- **Pas de quotas journaliers/mensuels** par utilisateur (uniquement du throttling par minute).
- **Pas de webhooks entrants** (le paiement repose sur un lien Wave + validation manuelle par capture ; aucune vérification de signature webhook n'existe).
- **Pas de protection anti-replay** (nonce/timestamp signé) sur les requêtes API.
- **Pas de documentation OpenAPI/Swagger** ni de validation par schéma JSON strict (OpenAPI validator).

### Risque associé
- **Moyen** : Absence d'idempotence sur `POST /api/v1/paiements` et `POST /api/v1/demandes` (risque de doublons) et absence de quotas par utilisateur.

---

## 9. Dépendances et supply chain

### Ce qui est implémenté
- **Lockfiles versionnés / présents** :
  - `backend/composer.lock` (présent).
  - `mobile/pubspec.lock` (présent).
  - `desktop-admin/package-lock.json` (présent).
- **Provenance** : Packages issus des registres officiels (Packagist, pub.dev, npmjs.org).

### Ce qui ne l'est pas
- **Aucun outil automatisé de mise à jour** (pas de Dependabot ni Renovate — dossier `.github/` inexistant).
- **Aucun scan SCA automatisé** (`composer audit`, `npm audit`, Snyk, Trivy) intégré au flux de développement.
- **Vulnérabilités connues dans `desktop-admin/`** : `npm install` dans `desktop-admin/` a signalé **18 vulnérabilités** (4 modérées, 13 hautes, 1 critique) dans l'arbre de dépendances de build (`electron-builder` / dépendances transitives).
- **Aucune vérification d'intégrité/signature** supplémentaire (SBOM, cosign, signature de code Authenticode sur `EDC-Admin-Setup.exe` : `signing is skipped`).

### Risque associé
- **Haut** : Présence de 18 vulnérabilités npm (dont 1 critique et 13 hautes) dans la chaîne de build `desktop-admin/`, absence de `composer audit` automatisé, et exécutable Windows `EDC-Admin-Setup.exe` non signé numériquement.

---

## 10. CI/CD et outillage sécurité

### Ce qui est implémenté
- **Tests automatisés locaux** :
  - 61 tests PHPUnit Laravel (`php artisan test`) + formatage PHP Pint (`./vendor/bin/pint --dirty --test`).
  - 15 tests widget Flutter (`flutter test`) + analyse statique Dart (`flutter analyze`).

### Ce qui ne l'est pas
- **Aucun pipeline CI/CD** (pas de `.github/workflows/`, pas de GitLab CI).
- **Aucun outil SAST/DAST/Secret Scanning** automatisé (pas de Semgrep, SonarQube, Trivy, Gitleaks, TruffleHog).
- **Aucun blocage automatique de merge/build** en cas de vulnérabilité critique ou d'échec de test.
- **Déploiement manuel** : `git push` depuis le poste local puis `git pull` SSH manuel sur Alwaysdata.

### Risque associé
- **Haut** : Absence de garde-fou automatisé (CI, secret scanning, SAST) permettant potentiellement un déploiement avec régression ou fuite accidentelle de secret.

---

## 11. Logging et monitoring

### Ce qui est implémenté
- **Journal d'activité applicatif (Audit)** : Table `audit_logs` (`backend/app/Models/AuditLog.php`, consultable sur `/admin/audit` par `super_admin` uniquement) enregistrant acteur, rôle, action, catégorie, sujet, description, métadonnées, adresse IP et horodatage pour : validations/refus de paiements, CRUD utilisateurs/admins/formateurs, changements de configuration, mises à jour de statuts/devis, création/suppression de séances visio, blog, FAQ, et exports CSV.
- **Logs techniques Laravel** : `backend/storage/logs/laravel.log` (erreurs applicatives, exceptions Mailjet/FCM via `report()` / `Log::warning()`).

### Ce qui ne l'est pas
- **Événements d'authentification non journalisés dans `audit_logs`** : les connexions réussies/échouées (`/admin/login`, `/api/v1/auth/login`), les échecs `403`, les demandes de `forgot-password` / `reset-password` et les changements de mot de passe ne sont pas tracés dans `audit_logs`.
- **Aucun alerting temps réel** (Sentry, Bugsnag, e-mail/Slack/Telegram en cas d'erreurs 500, d'échecs de queue `failed_jobs` ou de pics de tentatives de login).
- **Aucune politique de rétention / rotation** configurée pour `audit_logs` ou `laravel.log` (fichier unique par défaut `single` si `LOG_CHANNEL=single` dans `.env`).
- **Aucun plan de sauvegarde (backup) automatisé ni test de restauration documenté** côté projet (repose uniquement sur les sauvegardes standard Alwaysdata non vérifiées/testées).
- **Absence d'audit de non-fuite de PII dans `laravel.log`** : les stack traces Laravel peuvent inclure des e-mails ou identifiants utilisateur dans le contexte d'exception.

### Risque associé
- **Haut** : Absence de journalisation des connexions/échecs d'authentification, absence d'alerting sur les incidents ou jobs en échec, et absence de stratégie de backup/restauration testée.

---

## 12. Données et conformité

### Ce qui est implémenté
- **Données traitées** :
  - **PII** : nom complet, adresse e-mail, numéro de téléphone, adresse IP (dans `audit_logs` et `sessions`), jetons d'appareil FCM (`device_tokens`).
  - **Données financières / paiement** : montants, frais, références de transaction Wave, captures d'écran de preuve de paiement (`paiements.proof_path`). Aucune donnée de carte bancaire (PAN/CVV) n'est collectée ni stockée.
  - **Données pédagogiques & échanges** : inscriptions, progression, scores quiz, certificats (vérifiables publiquement via `/certificats/{code}` et `/api/v1/certificats/verify/{code}` affichant le nom de l'apprenant), demandes de services + pièces jointes, messages client↔admin.
- **Pages légales publiées** : `/mentions-legales`, `/cgu`, `/confidentialite` (`backend/resources/views/site/legal.blade.php`) mentionnant les données collectées, l'usage et la possibilité de demander la suppression par e-mail.
- **Audit trail** : Table `audit_logs` pour les actions d'administration sensibles.

### Ce qui ne l'est pas
- **Pas de mécanisme automatisé de droit à l'effacement / export RGPD** (ni bouton de suppression de compte dans l'app mobile — exigé par Google Play Store pour toute app avec création de compte — ni anonymisation automatisée). Note : dans `Admin\UserController::destroy`, un compte ayant des demandes ou inscriptions ne peut pas être supprimé.
- **Pas de consentement explicite horodaté** (case à cocher d'acceptation des CGU / Politique de confidentialité à l'inscription mobile non enregistrée en base).
- **Pas de politique de rétention / purge automatique** des données inactives, captures de paiement, pièces jointes, notifications expirées ou messages.
- **Transferts hors UE / sous-traitants** : utilisation de Firebase/Google (FCM) et Mailjet sans registre de traitements ni DPA formalisé dans le dépôt.
- **Exposition publique du nom complet sur les certificats** : `GET /certificats/{code}` et `GET /api/v1/certificats/verify/{code}` sont publics (protégés uniquement par la non-prédictibilité du code certificat).

### Risque associé
- **Haut** : Absence de fonctionnalité de suppression de compte utilisateur (exigence réglementaire RGPD/loi ivoirienne sur les données personnelles et exigence bloquante Google Play Store), absence de recueil horodaté du consentement et absence de purge des preuves de paiement / pièces jointes.

---

## 13. Points sensibles et dette sécurité

### Ce qui est implémenté
- **Tests de sécurité existants** : Tests fonctionnels PHPUnit couvrant le contrôle d'accès admin/super_admin/formateur (`AdminAccessTest.php`), le cloisonnement des formations par module, la révocation des tokens à la suspension et au reset password, les transitions de statut, le blocage des paiements excédant le tarif (`SecurityAndAttachmentsTest.php`, `PaymentWorkflowTest` / `QuizAndCertificateTest`).

### Ce qui ne l'est pas (zones exposées et dette identifiée)
- **Stockage public des fichiers sensibles** : Les preuves de paiement (`payment-proofs/`), pièces jointes de demandes (`service-request-attachments/`) et supports de cours payants (`course-resources/`) sont tous stockés sur le disque `public` (`storage/app/public`, exposé via `public/storage` sans contrôle d'authentification HTTP). Toute personne disposant de l'URL directe peut télécharger un support de cours payant, une capture de paiement ou une pièce jointe client.
- **Validation des paiements manuelle** : Risque de fraude par capture falsifiée (mitigé uniquement par la vérification humaine de l'admin).
- **Exports CSV** : Exposition à la CSV Injection et téléchargement de masse de PII sans chiffrement du fichier exporté.
- **Signature Android de développement** : `mobile/android/app/build.gradle.kts:36` utilise encore `signingConfig = signingConfigs.getByName("debug")` pour les builds `release`.
- **Absence de tests DAST / pentest** (OWASP ZAP, Burp Suite, audit externe).

### Risque associé
- **Critique** : Accès direct sans authentification aux fichiers stockés dans `storage/app/public` (preuves de paiement, pièces jointes clients, cours payants) si l'URL est connue ou devinée ; builds Android release signés avec la clé debug.

---

## 14. Contexte de production

### Ce qui est implémenté / constaté
- **Exposition Internet** : Backend, site vitrine, API `/api/v1/*` et panneau `/admin` entièrement exposés publiquement sur Internet (`https://excellencedc.alwaysdata.net`).
- **Consommateurs de l'API** : Application mobile Flutter officielle EDC (clients) ; aucun consommateur tiers ou M2M externe documenté.
- **Équipe** : Projet maintenu par le propriétaire / administrateur principal (équipe réduite, 1 Super Admin principal + futurs admins/formateurs).

### Ce qui ne l'est pas
- **Estimation de trafic et dimensionnement** non formalisés (hébergement actuel sur offre Alwaysdata Free : 256 Mo RAM, 0.25 CPU, 1 Go disque).
- **Aucune procédure d'astreinte, d'escalade ou de continuité d'activité** formalisée.
- **Pas de WAF / CDN** (ex. Cloudflare) devant le serveur Alwaysdata pour absorber les attaques DDoS ou bots.

### Risque associé
- **Moyen** : Exposition directe de `/admin` sur Internet sans WAF ni filtrage IP, sur un hébergement aux ressources très limitées (sensible aux pics de charge ou abus).

---

## 15. Sécurité mobile (Flutter)

### Ce qui est implémenté
- **Stockage des tokens** : `mobile/lib/services/token_storage.dart` stocke le token Sanctum sous la clé `auth_token` dans **`SharedPreferences`** (fichier XML en clair dans le répertoire privé de l'application sur Android, `NSUserDefaults` sur iOS).
- **Configuration API** : URL injectée à la compilation via `--dart-define=API_BASE_URL=...` (`mobile/lib/config/api_config.dart`).
- **Liens externes** : Ouverts via `url_launcher` en mode `LaunchMode.externalApplication` (navigateur système, pas de WebView embarquée dans l'app Flutter).
- **Permissions Android** (`mobile/android/app/src/main/AndroidManifest.xml`) : Uniquement `INTERNET` et `POST_NOTIFICATIONS`.

### Ce qui ne l'est pas
- **Pas de stockage sécurisé chiffré (Keystore / Keychain)** : `flutter_secure_storage` n'est pas utilisé ; le token Sanctum (valable 30 jours) est stocké en clair dans `SharedPreferences`.
- **Pas de Certificate Pinning (SSL Pinning)** dans les clients HTTP Flutter.
- **Pas d'obfuscation Dart / R8** configurée explicitement dans les commandes de build (`--obfuscate --split-debug-info` non utilisés ; `minifyEnabled` non activé dans `build.gradle.kts`).
- **Pas de détection root / jailbreak / émulateur**.
- **Pas de mécanisme de mise à jour forcée** (version minimale contrôlée par `/api/v1/config`).
- **Pas de `android:allowBackup="false"`** explicite dans `AndroidManifest.xml` (risque d'extraction de `SharedPreferences` via sauvegarde Android).
- **Signature de release** : toujours configurée sur `debug` dans `mobile/android/app/build.gradle.kts:36`.
- **Client Desktop Electron (`desktop-admin/main.js`)** : `nodeIntegration: false`, `contextIsolation: true`, `sandbox: true` sont bien activés, et les liens hors origine ouvrent le navigateur système ; en revanche, aucun CSP dédié côté Electron ni vérification de signature de l'exécutable.

### Risque associé
- **Haut** : Token d'authentification (30 jours) stocké en clair dans `SharedPreferences` sans `allowBackup="false"`, absence de signature de production Android, et absence d'obfuscation / SSL pinning.

---

## 16. Sécurité des sessions web

### Ce qui est implémenté
- **Driver & Sérialisation** : Sessions stockées en base de données (`SESSION_DRIVER=database`, table `sessions`), sérialisation `json` (évite les attaques de désérialisation d'objets PHP) (`backend/config/session.php:21,231`).
- **Attributs de cookies** (`backend/config/session.php:185,202`) :
  - `http_only` : `true` par défaut.
  - `same_site` : `'lax'` par défaut.
- **Protection CSRF** : Active sur toutes les routes web.
- **Fixation de session** : `$request->session()->regenerate()` appelé dans `AdminSessionController::store()` (`backend/app/Http/Controllers/Admin/AdminSessionController.php:73`).
- **Invalidation à la déconnexion** : `Auth::logout()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()` dans `AdminSessionController::destroy()`.
- **Timeout d'inactivité** : `SESSION_LIFETIME` par défaut à **120 minutes** (`backend/config/session.php:35`).

### Ce qui ne l'est pas
- **`secure` cookie non forcé par défaut** : `'secure' => env('SESSION_SECURE_COOKIE')` (`backend/config/session.php:172`) vaut `null` par défaut si non défini dans le `.env` de production.
- **Chiffrement de session désactivé** : `'encrypt' => env('SESSION_ENCRYPT', false)`.
- **Invalidation des autres sessions web au changement de mot de passe** : lors d'une modification de mot de passe d'un admin/utilisateur dans `Admin\UserController::update` ou `Admin\AdminAccountController::update`, les sessions web actives dans la table `sessions` ne sont pas purgées (seuls les tokens API Sanctum sont révoqués à la suspension).
- **`expire_on_close`** : `false` par défaut.

### Risque associé
- **Moyen** : Cookie de session potentiellement transmis sans flag `Secure` si `SESSION_SECURE_COOKIE=true` n'est pas défini dans `.env`, et maintien des sessions web existantes après changement de mot de passe ou suspension d'un admin (le middleware `EnsureAdmin` bloque néanmoins dès que `is_active = false`).

---

## 17. Sécurité des fichiers et uploads

### Ce qui est implémenté
- **Validation des types et tailles** :
  - Preuves de paiement : `image`, `mimes:jpg,jpeg,png,webp`, max 6 Mo (`Api\V1\PaymentController`).
  - Pièces jointes demandes : `file`, `mimes:jpg,jpeg,png,webp,pdf`, max 8 Mo (`Api\V1\ServiceRequestController`).
  - Ressources de cours : `file`, `mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip`, max 10 Mo (`Admin\CourseResourceController`).
  - Laravel vérifie le type MIME réel via Symfony MimeTypes (`finfo`) avec la règle `mimes:`.
- **Nommage sécurisé & Protection path traversal** : Utilisation systématique de `$file->store('<dossier>', 'public')` qui génère un nom aléatoire (hash de 40 caractères), empêchant l'écrasement de fichiers et le path traversal. Le nom original (`attachment_name`) n'est jamais utilisé dans le chemin disque.

### Ce qui ne l'est pas
- **Stockage hors webroot / accès contrôlé** : Tous les fichiers uploadés (preuves de paiement, pièces jointes clients, supports de cours payants) sont enregistrés sur le disque **`public`** (`storage/app/public` accessible directement par URL publique `/storage/...` sans vérification d'authentification ni d'autorisation).
- **Aucun scan antivirus** (ClamAV ou équivalent) sur les fichiers uploadés (notamment PDF, Office, ZIP).
- **Aucune suppression automatique** des fichiers orphelins lors de la suppression d'une demande de service ou d'un paiement.
- **Pas de ré-encodage côté serveur** des images uploadées (la compression est effectuée uniquement côté client Flutter sur `payment_screen.dart`).

### Risque associé
- **Critique** : Exposition publique directe via `/storage/...` de fichiers confidentiels (preuves de paiement, pièces jointes de demandes clients) et de contenus payants (supports de cours PDF/ZIP) sans contrôle d'accès serveur ; absence de scan antivirus sur les PDF/Office/ZIP.

---

## 18. Sécurité de la base de données

### Ce qui est implémenté
- **Séparation des environnements** : SQLite local vs base Alwaysdata en production configurée via `.env`.
- **Requêtes paramétrées** : Accès exclusif via Eloquent / Query Builder.
- **Accès réseau** : Sur Alwaysdata, la base de données est hébergée sur le réseau interne Alwaysdata (`mysql-excellencedc.alwaysdata.net` / PostgreSQL interne).

### Ce qui ne l'est pas
- **Privilèges minimaux SQL** : Un seul utilisateur BDD dans `.env` effectue à la fois les migrations DDL (`CREATE/ALTER/DROP`) et les requêtes applicatives courantes.
- **Chiffrement des backups et restauration testée** : Aucun script de backup chiffré ni test de restauration documenté dans le projet.
- **Audit des accès directs BDD** et **rotation des credentials BDD** non configurés.

### Risque associé
- **Moyen** : Compte BDD applicatif disposant des droits DDL complets et absence de procédure de sauvegarde/restauration vérifiée.

---

## 19. Sécurité de l'infrastructure

### Ce qui est implémenté
- **Hébergement managé Alwaysdata** : Le serveur web, l'OS, les versions PHP, le pare-feu réseau et l'isolation des comptes Linux (utilisateur non-root `excellencedc`) sont gérés par l'hébergeur Alwaysdata.
- **Restriction sortante constatée** : Les workers web Alwaysdata Free bloquent les connexions sortantes directes (contourné légitimement par la tâche planifiée CLI `queue:work`).
- **Permissions de fichiers** : Clé privée Firebase Admin restreinte en `chmod 600`.
- **Disable directory listing** : `Options -MultiViews -Indexes` présent dans `backend/public/.htaccess:3`.

### Ce qui ne l'est pas
- **Durcissement SSH côté compte** : Connexion SSH/SCP par mot de passe ou clé selon la configuration manuelle du panneau Alwaysdata (non vérifiable depuis le dépôt ; pas de `fail2ban` géré par l'équipe).
- **Durcissement du serveur web (en-têtes HTTP, limites de requêtes, masquage `X-Powered-By`)** : Non configuré dans `.htaccess` ni dans un fichier serveur dédié.
- **Pas de séparation d'infrastructure** entre site public, API mobile et panneau d'administration (tous servis sur le même domaine et le même processus PHP).

### Risque associé
- **Moyen** : Absence de durcissement `.htaccess`/serveur web et cohabitation sur un même domaine/processus du site public, de l'API et de `/admin`.

---

## 20. Réponse à incident

### Ce qui est implémenté
- **Traçabilité partielle** : Table `audit_logs` (actions admin sensibles) et `storage/logs/laravel.log` (erreurs applicatives).
- **Révocation d'urgence disponible** : Suspension d'un compte dans `/admin/users` ou `/admin/admins` révoquant immédiatement ses jetons API Sanctum (`$user->tokens()->delete()`).

### Ce qui ne l'est pas
- **Aucune procédure de réponse à incident documentée** (runbook, matrice d'escalade, contacts d'urgence, étapes de confinement).
- **Aucune procédure de notification de violation de données (72 h)** ni modèle de communication aux utilisateurs.
- **Aucune journalisation forensique dédiée / immuable** (un compromis serveur ou Super Admin pourrait altérer `audit_logs` ou `laravel.log`).
- **Aucun test de reprise après sinistre (PRA) ou de restauration de base de données** n'a été effectué ni documenté.

### Risque associé
- **Haut** : En cas de compromission de compte, fuite de données ou panne majeure, absence de procédure formalisée de confinement, de reprise vérifiée et de gestion de crise.

---

## Synthèse des niveaux de risque constatés

| Niveau | Sections concernées |
| :--- | :--- |
| **Critique** | 13. Points sensibles & dette sécurité ; 17. Sécurité des fichiers et uploads (fichiers sensibles & cours payants sur le disque `public` sans contrôle d'accès ; APK release signé en debug) |
| **Haut** | 2. Authentification ; 5. XSS et en-têtes ; 9. Dépendances et supply chain ; 10. CI/CD et outillage sécurité ; 11. Logging et monitoring ; 12. Données et conformité ; 15. Sécurité mobile ; 20. Réponse à incident |
| **Moyen** | 1. Stack et architecture ; 3. Autorisation ; 4. Validation et injections ; 6. Transport et chiffrement ; 7. Secrets et configuration ; 8. API ; 14. Contexte de production ; 16. Sécurité des sessions web ; 18. Sécurité BDD ; 19. Sécurité infrastructure |
| **Bas** | *(Aucune section sans point d'attention majeur)* |
