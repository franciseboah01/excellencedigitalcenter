# PROMPT À DONNER À L'AGENT IA — Durcissement de la sécurité d'EDC

> À copier-coller en entier dans ton agent IA (celui qui a livré le projet), à la racine du dépôt `edc/`.
> Le prompt travaille par phases : l'agent s'arrête après chaque phase et attend ton « GO ».

---

## 1. RÔLE ET CONTEXTE

Tu es un ingénieur sécurité senior (Laravel, Flutter, Electron). Tu dois corriger les failles listées dans l'audit de sécurité EDC du 2026-12-03 (état factuel de l'existant), sans casser l'application en production.

**Projet** : Excellence Digital Center (EDC), centre de formation et de services digitaux à Korhogo (Côte d'Ivoire).
- `backend/` : Laravel 13.17, PHP 8.3+, Sanctum 4.0, Blade (site vitrine + administration), SQLite en dev/tests, base Alwaysdata en production.
- `mobile/` : Flutter (Android `com.excellencedigital.edc` + iOS), API REST `/api/v1`.
- `desktop-admin/` : Electron 35 + NSIS (client Windows qui encapsule `/admin`).
- Production : `https://excellencedc.alwaysdata.net` (hébergement mutualisé Alwaysdata **Free** : 1 Go disque, 256 Mo RAM, 0,25 CPU). Déploiement manuel `git pull` en SSH. File d'attente par cron chaque minute : `php artisan queue:work --stop-when-empty --tries=3`.
- Rôles : `client`, `formateur`, `admin`, `super_admin`. Permissions par onglet dans `users.admin_permissions` (JSON). Paiements : lien Wave + capture d'écran validée à la main par l'admin (pas de webhook).

**Contraintes d'hébergement à respecter absolument**
- Les workers web Alwaysdata Free **n'ont pas d'accès sortant** : n'utilise rien qui appelle Internet depuis une requête web (pas de Sentry côté web, pas de `Password::uncompromised()` qui interroge un service externe, pas d'antivirus en ligne). Les tâches cron CLI peuvent, elles, sortir.
- Pas de Redis, pas de Docker, pas de service à installer. Reste sur ce qui tourne avec PHP + MySQL/SQLite + cron.
- Mémoire très limitée : pas de dépendance lourde sans raison.

## 2. RÈGLES DE TRAVAIL (obligatoires)

1. **Une branche par phase** (`security/phase-0`, `security/phase-1`, `security/phase-2`), **un commit par correctif**, message de commit clair en français.
2. **Après chaque correctif** : `php artisan test`, `./vendor/bin/pint --dirty --test`, et pour le mobile `flutter analyze` + `flutter test`. Rien ne passe à l'étape suivante si un test échoue.
3. **Chaque correctif a au moins un test** qui échouait avant et passe après (tests PHPUnit, tests widget Flutter).
4. **Ne casse pas les applications mobiles déjà installées** : tout changement d'API est additif ou rétrocompatible. Si un changement est incompatible, ajoute une période de transition et dis-le clairement.
5. **Jamais** : afficher, copier, committer ou logger le contenu de `.env`, des clés Firebase, des clés Mailjet, des keystores ou des mots de passe. Les tests utilisent de fausses valeurs.
6. **Opérations destructives** (déplacer/supprimer des fichiers, anonymiser des comptes, migrations qui modifient des données) : mode `--dry-run` d'abord, sauvegarde préalable, migration réversible, et attends mon accord avant de les lancer en production.
7. **Ne fais pas d'hypothèse silencieuse** : si une information manque (bibliothèque d'icônes, ressources externes chargées par les pages, nom d'un contrôleur), lis le code d'abord ; si ça ne suffit pas, pose-moi la question.
8. **Arrête-toi à la fin de chaque phase** : rédige un compte rendu (ce qui est corrigé, ce qui reste, commandes de déploiement dans l'ordre, actions manuelles pour moi) puis attends mon « GO Phase suivante ».
9. Messages visibles par les utilisateurs : en français.

---

## PHASE 0 — CRITIQUE (à faire en premier)

### 0.1 Fichiers confidentiels exposés publiquement (audit §13 et §17)

**Problème** : les preuves de paiement (`payment-proofs/`), les pièces jointes de demandes (`service-request-attachments/`) et les supports de cours payants (`course-resources/`) sont sur le disque `public` et accessibles par `/storage/...` sans authentification.

**À faire**
1. Stocker désormais ces trois types de fichiers sur un disque **privé** (disque `local`, hors de `public/`). Garde sur le disque `public` uniquement ce qui doit vraiment être public (images du blog, logos, etc.) : fais la liste explicite et justifie-la.
2. Créer des routes de téléchargement **authentifiées et autorisées** :
   - Preuve de paiement : le propriétaire (API) et les admins ayant l'onglet paiements (web).
   - Pièce jointe d'une demande : le propriétaire et les admins ayant l'onglet concerné.
   - Support de cours : un client seulement si `FormationEnrollment::accessAssessment()` l'autorise (inscription validée + paiement requis), un formateur seulement pour ses formations (`assignedFormationIds()`), un admin avec l'onglet concerné.
3. Pour le mobile (liens ouverts hors de l'app, sans en-tête Bearer) : un endpoint authentifié qui renvoie une **URL signée temporaire** (30 minutes) vers la route de téléchargement.
4. Réponses de téléchargement : `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`.
5. **Migration des fichiers existants** : commande artisan `files:migrate-to-private` avec `--dry-run` (liste ce qui serait déplacé), copie vers le disque privé, met à jour les chemins en base, vérifie l'intégrité, et ne supprime les originaux que si j'ajoute `--delete-originals`. Journalise chaque fichier traité.
6. Vérifier que le lien symbolique `public/storage` n'expose plus ces dossiers.

**Critères de réussite (tests)**
- Un GET anonyme sur l'ancienne URL `/storage/payment-proofs/...` renvoie 404.
- Le client A ne peut pas télécharger la preuve ou la pièce jointe du client B (403).
- Un admin sans l'onglet concerné reçoit 403.
- Un client avec accès payé télécharge le support de cours ; un client sans paiement reçoit 403 ; un formateur hors de son périmètre reçoit 403.
- Une URL signée expirée ou modifiée est refusée.

### 0.2 Signature et durcissement Android (audit §13, §15)

**Problème** : les builds `release` utilisent la clé `debug` (`mobile/android/app/build.gradle.kts:36`) ; pas d'obfuscation ; sauvegarde Android autorisée ; trafic HTTP en clair non bloqué.

**À faire**
1. `build.gradle.kts` : `signingConfig` de release lu depuis `mobile/android/key.properties` (ce fichier et le keystore sont dans `.gitignore`). Le build release **échoue clairement** si le keystore est absent (jamais de repli sur la clé debug).
2. Activer la minification et la réduction des ressources en release (`isMinifyEnabled`, `isShrinkResources`, fichier ProGuard/R8 avec les règles nécessaires à Flutter/Firebase).
3. `AndroidManifest.xml` : `android:allowBackup="false"`, `android:usesCleartextTraffic="false"`, et règles d'extraction de données (`dataExtractionRules` / `fullBackupContent`) excluant `SharedPreferences`.
4. `mobile/lib/config/api_config.dart` : en release, `API_BASE_URL` est obligatoire et doit commencer par `https://` (assertion). Le repli `http://10.0.2.2:8000` n'existe qu'en mode debug.
5. Documenter dans `docs/BUILD_ANDROID.md` la commande de build release : `flutter build appbundle --release --obfuscate --split-debug-info=build/symbols --dart-define=API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1`.
6. **Je génère moi-même le keystore** (ne le crée pas à ma place, ne le committe jamais). Donne-moi dans `docs/BUILD_ANDROID.md` les commandes `keytool` pas à pas, le modèle de `key.properties.example`, et la recommandation d'activer Play App Signing.

**STOP après la Phase 0** : compte rendu + commandes de déploiement + actions manuelles. Attends « GO Phase 1 ».

---

## PHASE 1 — HAUT

### 1.1 En-têtes HTTP et CORS (audit §5, §19)
1. Créer un middleware `SecurityHeaders` appliqué au web et à l'API :
   - `X-Frame-Options: DENY` et `frame-ancestors 'none'` (sauf besoin réel documenté),
   - `X-Content-Type-Options: nosniff`,
   - `Strict-Transport-Security: max-age=31536000` (sans `preload`),
   - `Referrer-Policy: strict-origin-when-cross-origin`,
   - `Permissions-Policy: camera=(), microphone=(), geolocation=()`.
2. **CSP** : inventorie d'abord toutes les ressources externes chargées par les vues (CDN, polices, scripts). Mets la CSP en mode `Content-Security-Policy-Report-Only` pour le site et l'admin. Remplace les `<script>` inline par un **nonce par requête** (`admin/layout.blade.php`, `admin/announcements/index.blade.php`, `admin/admins/form.blade.php`, etc.). Quand tout est propre, passe en mode bloquant et dis-moi comment vérifier. Pas de `unsafe-inline` pour les scripts.
3. Créer `backend/config/cors.php` : `paths: ['api/*']`, `allowed_origins` lu depuis `CORS_ALLOWED_ORIGINS` (vide par défaut : l'app mobile native n'a pas besoin de CORS), `supports_credentials: false`.
4. Dans `.htaccess` : masquer `X-Powered-By` si l'hébergeur le permet.

Tests : présence de chaque en-tête sur une réponse web et une réponse API ; `/admin` ne peut pas être chargé dans une iframe.

### 1.2 Authentification des comptes d'administration (audit §2)
1. **2FA TOTP obligatoire** pour `super_admin`, `admin` et `formateur` (package `pragmarx/google2fa` + QR, ou équivalent léger) :
   - secret chiffré en base (cast `encrypted`), date de confirmation,
   - activation forcée à la première connexion, page de défi après le mot de passe, limitée en débit,
   - 8 codes de secours à usage unique, stockés hachés,
   - réinitialisation du 2FA d'un compte uniquement par un `super_admin`, avec écriture dans `audit_logs`.
2. **Verrouillage progressif** sur `/admin/login` et `/api/v1/auth/login` : clé `email + IP`, 5 échecs → blocage 15 minutes, puis durées croissantes ; message générique (pas d'énumération de comptes) ; événement dans `audit_logs`.
3. **Mots de passe** :
   - admins/formateurs : minimum 12, majuscule, minuscule, chiffre, symbole ;
   - clients : minimum 8 plus une liste locale de mots de passe courants (fichier dans le dépôt, ~1000 entrées). **N'utilise pas `uncompromised()`** : il appelle un service externe, bloqué sur l'hébergement.
4. **Réinitialisation de mot de passe pour les admins** : lien par e-mail (broker de mots de passe Laravel) ou réinitialisation par un `super_admin` ; dans les deux cas, journalisée.
5. **Invalider les sessions web** (suppression des lignes de la table `sessions` du compte, sauf la session courante) lors d'un changement de mot de passe, d'une suspension ou d'un changement de rôle, dans `Admin\UserController::update` et `Admin\AdminAccountController::update`.

### 1.3 Jetons API et codes OTP (audit §2)
1. `SANCTUM_EXPIRATION` ramené à 7 jours. Ajouter `POST /api/v1/auth/refresh` (nouveau jeton, ancien révoqué) ; le mobile l'appelle au démarrage quand le jeton a plus d'un jour. Le 401 renvoie vers la connexion.
2. Un jeton par appareil (nom d'appareil), maximum 5 jetons actifs par utilisateur (le plus ancien est révoqué). Ajouter `POST /api/v1/auth/logout-all`.
3. `AuthVerificationCode::issue()` : invalider les codes précédents du même usage ; marquer un code comme consommé après usage ; comparaison à temps constant ; validité ramenée à 15 minutes.
4. Planifier `sanctum:prune-expired --hours=24` (cron/scheduler).

### 1.4 Sécurité de l'application mobile (audit §15)
1. Remplacer `SharedPreferences` par `flutter_secure_storage` pour le jeton (`mobile/lib/services/token_storage.dart`), avec **migration transparente** : au premier lancement, lire l'ancien jeton, l'écrire dans le stockage sécurisé, supprimer l'ancien.
2. **Mise à jour forcée** : `/api/v1/config` renvoie `min_app_version` et `update_url` (réglables dans `Configuration → Sécurité`) ; l'app affiche un écran bloquant si sa version est inférieure.
3. Ne pas mettre en place le SSL pinning dans cette phase (risque de blocage des utilisateurs à chaque renouvellement du certificat de l'hébergeur) : documente ce choix et les conditions pour le revoir.

### 1.5 Suppression de compte et consentement (audit §12) — exigé par Google Play et la protection des données
1. API `DELETE /api/v1/profile` (confirmation par mot de passe). Comportement : **anonymisation** (nom → « Utilisateur supprimé », e-mail et téléphone remplacés par des valeurs uniques non réversibles, jetons et `device_tokens` supprimés, messages et pièces jointes supprimés), en **conservant** les lignes financières et d'inscription nécessaires à la comptabilité, sans donnée personnelle.
2. Application mobile : écran « Supprimer mon compte » dans le profil (explication claire, confirmation par mot de passe).
3. Page web publique `/suppression-compte` (exigée par Google Play) expliquant comment demander la suppression, avec formulaire ou e-mail.
4. `Admin\UserController::destroy` : au lieu de refuser quand il existe des demandes ou des inscriptions, anonymiser selon la même logique.
5. **Consentement horodaté** : colonnes `terms_accepted_at`, `terms_version`, `privacy_accepted_at` ; l'inscription mobile exige une case à cocher (`accepted_terms`) ; l'API refuse sans elle ; le serveur enregistre la date et la version.
6. Export des données personnelles : `GET /api/v1/profile/export` (JSON du compte de l'utilisateur connecté, limité en débit).

### 1.6 Journalisation et alertes (audit §11)
1. Journaliser dans `audit_logs` (catégorie `auth`) : connexions réussies et échouées (web et API), verrouillages, demandes et exécutions de réinitialisation, changements de mot de passe, activation/désactivation du 2FA, refus 403 sur l'admin (avec limitation pour éviter l'inondation). Inclure IP et user-agent, jamais le mot de passe.
2. Canaux de logs : `daily` avec 14 jours de rétention pour `laravel.log`, et un canal `security` conservé 90 jours.
3. **Alertes par cron** (pas de Sentry côté web, voir contraintes) : commande `monitor:health` toutes les 5 minutes qui envoie un e-mail au `super_admin` (avec anti-doublon) si : jobs dans `failed_jobs`, file d'attente en retard, pic d'échecs de connexion, disque presque plein. Ajouter une surveillance externe gratuite sur `/up` (UptimeRobot) : documente la marche à suivre.
4. **Sauvegardes** : script `scripts/backup.sh` (dump de la base compressé et **chiffré** avec une phrase secrète lue dans un fichier en `chmod 600`, rotation 14 jours, stocké hors du webroot) plus `docs/RESTORE.md` (restauration pas à pas sur une base locale, à tester) et la consigne de télécharger une copie hors hébergement chaque semaine.

### 1.7 Dépendances et intégration continue (audit §9, §10)
1. `.github/workflows/ci.yml` : job backend (PHP 8.3, `composer install`, `pint --test`, `php artisan test`, `composer audit`), job mobile (`flutter pub get`, `flutter analyze`, `flutter test`), job `gitleaks` (détection de secrets), job desktop (`npm audit --audit-level=critical`).
2. `.github/dependabot.yml` : composer, pub, npm, github-actions, chaque semaine.
3. `desktop-admin/` : mettre à jour `electron` et `electron-builder` vers les versions corrigées, `npm audit fix`, et pour les alertes restantes en dépendances de build uniquement, les lister et les justifier dans `docs/AUDIT_NPM.md`. Publier le **SHA-256** de l'installateur à côté du lien de téléchargement. La signature Authenticode est un choix de budget (certificat payant) : documente-la comme option, ne l'implémente pas.
4. Je dois activer moi-même la protection de la branche principale sur GitHub : donne-moi les réglages à cocher.

**STOP après la Phase 1** : compte rendu + commandes de déploiement + actions manuelles. Attends « GO Phase 2 ».

---

## PHASE 2 — MOYEN

### 2.1 Autorisation (audit §3)
1. Migration de données : tout compte `admin` avec `admin_permissions = null` reçoit la liste explicite de ses permissions actuelles. Puis `User::canAccessAdminSection()` passe en **refus par défaut** quand la liste est vide (hors `super_admin`).
2. `Admin\UserController` : interdire à un admin de créer, modifier, suspendre ou supprimer un compte `admin` via les routes historiques `admin.users.*` (seul le `super_admin` le peut).
3. Introduire des **Policies** (`app/Policies/`) pour `User`, `Formation`, `Payment`, `CourseResource`, `Quiz`, `VideoSession`, et les utiliser avec `$this->authorize`. Tests sous forme de matrice rôle × action.

### 2.2 Injections (audit §4)
1. Helper `escapeLike()` appliqué à toutes les recherches `LIKE` (`UserController`, `AdminAccountController`, `AuditLogController`, `ServiceController`, `FormationController`, `CourseResourceController`, `QuizController`, `AnnouncementController`, `VideoSessionController`, `BlogPostController`, `FaqItemController`).
2. **CSV injection** dans `Admin\ExportController::download()` : toute cellule commençant par `=`, `+`, `-`, `@`, tabulation ou retour chariot est préfixée par une apostrophe. Tests avec des valeurs malveillantes.
3. Limiter la taille des exports et réserver l'export aux permissions adéquates.

### 2.3 Transport, sessions et configuration de production (audit §6, §7, §16)
1. Forcer HTTPS : redirection HTTP → HTTPS (en tenant compte de `X-Forwarded-Proto` derrière le proxy de l'hébergeur, sans boucle de redirection) et `URL::forceScheme('https')` en production ; configurer les proxys de confiance.
2. Valeurs de production dans `.env.example` documentées : `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=lax`, `APP_DEBUG=false`.
3. Commande `security:check` qui vérifie : `APP_DEBUG=false`, `APP_ENV=production`, cookie `Secure`, chiffrement de session, `APP_URL` en https, `APP_KEY` défini, permissions du fichier Firebase en `600`, absence de fichiers sensibles sous `public/`. Elle est lancée à chaque déploiement et échoue si un point est faux. Le démarrage de l'application en production refuse `APP_DEBUG=true`.
4. `/up` : ne renvoyer que le strict nécessaire.

### 2.4 API (audit §8)
1. Middleware `Idempotency-Key` sur `POST /api/v1/paiements`, `/demandes`, `/inscriptions-formations` : table `idempotency_keys` (utilisateur, clé, route, réponse, expiration 24 h) ; un rejeu renvoie la réponse enregistrée. Le mobile envoie un UUID par soumission.
2. Quotas journaliers par utilisateur (par exemple 10 soumissions de preuve de paiement et 10 demandes par jour) via des limiteurs nommés basés sur l'identifiant utilisateur.

### 2.5 Fichiers et uploads (audit §17)
1. Supprimer les fichiers associés quand une demande, un paiement ou un cours est supprimé (événements de modèle) plus une commande planifiée de nettoyage des fichiers orphelins.
2. Ré-encoder côté serveur les images envoyées (GD ou Intervention) : suppression des métadonnées EXIF, dimensions maximales.
3. Les clients ne peuvent envoyer que images et PDF ; les formats Office et ZIP restent réservés aux comptes de confiance (admin/formateur). Vérifier extension **et** type MIME.
4. Documenter que l'antivirus (ClamAV) n'est pas réalisable sur cet hébergement, et la mesure compensatoire choisie.

### 2.6 Données et rétention (audit §12)
Commande planifiée `data:purge` : codes OTP expirés, jetons expirés, notifications expirées, sessions anciennes, et **preuves de paiement après une durée de conservation configurable** (valeur par défaut : 24 mois, à confirmer avec moi). Durées dans `config/retention.php`.

### 2.7 Base de données, secrets, incident (audit §7, §18, §20)
1. Si l'hébergeur permet plusieurs utilisateurs de base : un pour les migrations, un pour l'application (droits restreints). Sinon, documente-le.
2. `docs/SECRETS_ROTATION.md` : procédure et calendrier (tous les 6 à 12 mois) pour `APP_KEY` (avec son impact sur les sessions et le contenu chiffré), clés Mailjet, clé Firebase Admin, mot de passe de base.
3. `docs/INCIDENT_RESPONSE.md` : détection, confinement (commande `security:revoke-all-tokens`, suspension de comptes, purge des sessions), restauration, communication, modèle de message de notification de violation (délai de 72 h comme référence ; à confirmer avec un conseil juridique pour la Côte d'Ivoire, autorité de protection des données : ARTCI).
4. Journal d'audit résistant à la falsification : chaîne de hachage sur `audit_logs` (chaque ligne contient l'empreinte de la précédente) et commande de vérification.
5. Documenter l'option d'un environnement de préproduction (second site Alwaysdata + base séparée) avec un `.env.staging.example`.

---

## LIVRABLE FINAL

Un fichier `docs/SECURITY_REPORT.md` qui, pour **chaque constat de l'audit** (sections 1 à 20), indique : corrigé / partiellement corrigé / non traité (avec la raison), le correctif (fichiers modifiés), les tests ajoutés, les commandes de déploiement **dans l'ordre**, et la liste des **actions manuelles pour le propriétaire** (keystore Android, valeurs `.env` de production, protection de branche GitHub, sauvegarde hors hébergement, surveillance externe).

## LIMITES ASSUMÉES (à ne pas « corriger » sans me demander)
- **SSL pinning** et détection root/jailbreak : écartés pour l'instant (risque opérationnel supérieur au gain).
- **Antivirus serveur, WAF/CDN, filtrage IP de `/admin`** : dépendent de l'hébergeur et de mon budget ; propose des options chiffrées si je le demande.
- **Signature Authenticode de l'installateur Windows** : option payante, hors périmètre.
- **Chiffrement des colonnes au repos** autres que celles citées : à discuter avant tout changement de schéma.