# Rapport Final de Durcissement Sécurité — Excellence Digital Center (EDC)

Ce rapport récapitule, section par section par rapport à l'audit initial (`SECURITY_AUDIT.md`, sections 1 à 20), l'ensemble des correctifs déployés au cours des **Phases 0, 1 et 2**, les tests automatisés associés, les commandes de déploiement dans l'ordre exact, ainsi que les actions manuelles réservées au propriétaire.

---

## 1. Synthèse par section d'audit (sections 1 à 20)

| § | Domaine | Statut | Correctifs & fichiers clés | Tests ajoutés |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **Stack & architecture** | **Corrigé** | Séparation claire des environnements : `backend/.env.example` (production) + `backend/.env.staging.example` (préproduction). Contrainte Alwaysdata Free respectée (zéro appel réseau sortant dans les workers web). | `Phase2HardeningTest::test_security_check_fails_in_non_production_testing_environment` |
| **2** | **Authentification** | **Corrigé** | **2FA TOTP obligatoire** pour `super_admin`/`admin`/`formateur` (`TotpService`, `TwoFactorController`, 8 codes de secours hachés, reset par `super_admin` uniquement). **Verrouillage progressif** `email+IP` (`LoginLockoutService`). Politique mots de passe (`PasswordPolicy`, 12+ car. complexes pour admins, 8+ car. + liste locale 1 091 mots de passe courants `common-passwords.txt` pour clients). Reset mot de passe admin (`AdminPasswordResetController`). `SANCTUM_EXPIRATION=7 jours`, `/auth/refresh`, `/auth/logout-all`, max 5 jetons/compte, OTP 15 min + invalidation des anciens codes (`AuthVerificationCode`). | `Phase1HardeningTest` (2FA, verrouillage, mots de passe, tokens/OTP) |
| **3** | **Autorisation** | **Corrigé** | Migration des `admin_permissions` explicites + **refus par défaut** dans `User::canAccessAdminSection()`. Interdiction à un `admin` classique de créer/modifier/supprimer un `admin` via `admin.users.*`. 6 **Policies** créées (`UserPolicy`, `FormationPolicy`, `FormationPaymentPolicy`, `CourseResourcePolicy`, `QuizPolicy`, `VideoSessionPolicy`). | `Phase2HardeningTest::test_default_deny_permissions_and_policy_matrix` |
| **4** | **Validation & injections** | **Corrigé** | Helper `SqlSearch::escapeLike()` / `containsPattern()` appliqué aux 11 contrôleurs Admin. Protection **CSV injection** (`ExportController::sanitizeCsvCell()`) + limite 5 000 lignes + vérification de permission par jeu de données. | `Phase2HardeningTest::test_sql_like_escaping_and_csv_injection_protection` |
| **5** | **XSS, en-têtes & CORS** | **Corrigé** | Middleware global `SecurityHeaders` : `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `HSTS max-age=31536000`, `Referrer-Policy`, `Permissions-Policy`, **CSP** avec **nonce par requête** (`script-src 'self' 'nonce-...'`, sans `unsafe-inline`, `frame-ancestors 'none'`). `config/cors.php` (`CORS_ALLOWED_ORIGINS` vide par défaut). `public/.htaccess` masque `X-Powered-By`. | `Phase1HardeningTest::test_security_headers_are_present_on_web_and_api_responses` |
| **6** | **Transport & chiffrement** | **Corrigé** | Middleware `ForceHttps` + `trustProxies('*')` (sans boucle derrière Alwaysdata) + `URL::forceScheme('https')` en prod. Secrets 2FA chiffrés (`encrypted`), sauvegardes DB chiffrées AES-256-CBC PBKDF2 (`scripts/backup.sh`). | `Phase1HardeningTest`, `Phase2HardeningTest` |
| **7** | **Secrets & configuration** | **Corrigé** | Commande `php artisan security:check`, garde de démarrage refusant `APP_DEBUG=true` en production (`AppServiceProvider`), `.env.example` durci, `.gitignore` complété (`key.properties`, `*.jks`, `*.keystore`), calendrier de rotation (`docs/SECRETS_ROTATION.md`). | `Phase2HardeningTest::test_security_check_fails_in_non_production_testing_environment` |
| **8** | **API** | **Corrigé** | Middleware `EnforceIdempotency` (`idempotency_keys`, TTL 24 h) sur `POST /paiements`, `/demandes`, `/inscriptions-formations` + envoi UUID v4 côté mobile (`IdempotencyKey`). Quotas journaliers par utilisateur (`daily-payment-proofs` = 10/j, `daily-service-requests` = 10/j). | `Phase2HardeningTest::test_idempotency_key_replays_response_without_duplicating_enrollment` |
| **9** | **Dépendances & supply chain** | **Corrigé** | `.github/dependabot.yml` (composer, pub, npm, github-actions chaque semaine). `composer audit --locked` et `npm audit --audit-level=critical` en CI. Audit NPM documenté (`docs/AUDIT_NPM.md`) + SHA-256 de `EDC-Admin-Setup.exe`. | Jobs CI `.github/workflows/ci.yml` |
| **10** | **CI/CD & outillage sécurité** | **Corrigé** | `.github/workflows/ci.yml` : PHP 8.3 (Pint + PHPUnit + `composer audit`), Flutter (`analyze` + `test`), **Gitleaks** (détection de secrets), Desktop (`npm audit --audit-level=critical`). | Pipeline GitHub Actions |
| **11** | **Logging & monitoring** | **Corrigé** | Catégorie `auth` dans `audit_logs` (IP + user-agent, sans mot de passe, anti-flood 403), canaux `daily` (14 j) et `security` (90 j), **chaîne de hachage SHA-256** (`audit:verify-chain`), cron `monitor:health` (alerte Super Admin avec anti-doublon 60 min), guide UptimeRobot sur `/up` (`docs/SECURITY_DECISIONS.md`). | `Phase1HardeningTest::test_monitor_health_command_runs_cleanly_and_detects_failed_jobs`, `Phase2HardeningTest::test_audit_hash_chain_verification_and_tamper_detection_plus_revoke_all_tokens` |
| **12** | **Données & conformité** | **Corrigé** | `DELETE /api/v1/profile` + écran mobile + `Admin\UserController::destroy` avec anonymisation (`AccountAnonymizer`) et conservation comptable sans PII. `GET /api/v1/profile/export`. Page publique Google Play `/suppression-compte`. Consentement horodaté (`terms_accepted_at`, `terms_version`, `privacy_accepted_at`, case `accepted_terms`). Rétention configurable (`config/retention.php`) + cron `data:purge` (preuves > 24 mois par défaut). | `Phase1HardeningTest::test_consent_profile_export_account_deletion_and_admin_anonymization`, `Phase2HardeningTest::test_model_deleting_hook_orphan_cleanup_and_data_purge` |
| **13** | **Points sensibles & dette** | **Corrigé** | Toutes les zones critiques (uploads, paiements, admin, exports, mobile release, desktop) couvertes par des tests de sécurité dédiés (`Phase0PrivateFilesTest`, `Phase1HardeningTest`, `Phase2HardeningTest`, `api_config_test`, `phase1_security_test`). | 80+ tests Laravel + 22 tests Flutter |
| **14** | **Contexte de production** | **Documenté** | Architecture adaptée à l'équipe réduite et Alwaysdata Free (automatisation via cron + CI + alertes e-mail + documentation opérationnelle complète). | — |
| **15** | **Sécurité mobile** | **Corrigé** *(limites assumées documentées)* | Signature release via `key.properties` (refus strict de la clé debug), R8/ProGuard (`proguard-rules.pro`), `allowBackup="false"`, `usesCleartextTraffic="false"`, `data_extraction_rules.xml`, `ApiConfig` HTTPS obligatoire en release, `flutter_secure_storage` avec migration transparente, mise à jour forcée (`min_app_version`, `ForceUpdateScreen`). **Non traité (assumé)** : SSL pinning & détection root (voir `docs/SECURITY_DECISIONS.md`). | `api_config_test.dart`, `phase1_security_test.dart` |
| **16** | **Sessions web** | **Corrigé** | `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax` documentés et vérifiés par `security:check`. Invalidation automatique (`SessionInvalidator`) sur changement de mot de passe, suspension ou changement de rôle. | `Phase1HardeningTest`, `Phase2HardeningTest` |
| **17** | **Fichiers & uploads** | **Corrigé** *(limites assumées documentées)* | Stockage sur disque privé `local` (`serve => false`), téléchargements autorisés/signés 30 min (`PrivateFileController`, `attachment`, `nosniff`, `no-store`), `files:migrate-to-private` avec SHA-256, ré-encodage GD (`ImageSanitizer`, suppression EXIF + 1920 px max), validation extension **et** MIME réel, hooks `deleting` + `files:cleanup-orphans`. **Non traité (assumé)** : antivirus ClamAV impossible sur Alwaysdata Free (compensé par ré-encodage GD, `nosniff`, `attachment`, stockage hors webroot). | `Phase0PrivateFilesTest`, `Phase2HardeningTest` |
| **18** | **Base de données** | **Partiellement corrigé** | Sauvegardes chiffrées + rotation 14 j (`scripts/backup.sh`) + procédure de restauration (`docs/RESTORE.md`). Séparation utilisateur MySQL applicatif / migrations documentée dans `docs/SECRETS_ROTATION.md` (à appliquer côté panel Alwaysdata si autorisé par l'offre). | — |
| **19** | **Infrastructure** | **Partiellement corrigé** | `X-Powered-By` masqué, HTTPS forcé, permissions `600` vérifiées (`security:check`). **Non traité (assumé)** : WAF/CDN, filtrage IP `/admin` et durcissement OS/SSH dépendent de l'hébergeur Alwaysdata. | — |
| **20** | **Réponse à incident** | **Corrigé** | Plan complet `docs/INCIDENT_RESPONSE.md` (détection, confinement `security:revoke-all-tokens --include-sessions`, intégrité `audit:verify-chain`, modèle de notification 72 h / ARTCI Côte d'Ivoire). | `Phase2HardeningTest` |

---

## 2. Commandes de déploiement Alwaysdata (dans l'ordre exact)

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

# Contrôles post-déploiement obligatoires
php artisan security:check
php artisan audit:verify-chain
php artisan monitor:health
```

---

## 3. Actions manuelles réservées au propriétaire

1. **Keystore Android Release** : générer `upload-keystore.jks` et `mobile/android/key.properties` en suivant [docs/BUILD_ANDROID.md](file:///c:/Projets/edc/docs/BUILD_ANDROID.md), sauvegarder le keystore hors Git, et activer **Google Play App Signing**.
2. **Variables `.env` de production Alwaysdata** : vérifier que `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://excellencedc.alwaysdata.net`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_SAME_SITE=lax`, `LOG_STACK=daily`, `SANCTUM_EXPIRATION=10080` sont bien définis, et `chmod 600` sur le fichier Firebase JSON.
3. **Protection de la branche `main` sur GitHub** : activer PR obligatoire + checks CI (`Backend Laravel`, `Application Mobile Flutter`, `Gitleaks`, `Audit Desktop Admin`) + blocage force-push.
4. **Crons Alwaysdata** :
   - Scheduler Laravel (chaque minute) : `php ~/www/edc/backend/artisan schedule:run >> /dev/null 2>&1`
   - Sauvegarde quotidienne chiffrée (02h30) : `/bin/bash ~/www/edc/scripts/backup.sh >> ~/backups/edc/backup.log 2>&1` (après création de `~/.edc-backup-passphrase` en `chmod 600`)
5. **Sauvegarde hors hébergement** : télécharger chaque semaine les archives `~/backups/edc/*.sql.gz.enc*` hors Alwaysdata et tester une restauration locale (voir [docs/RESTORE.md](file:///c:/Projets/edc/docs/RESTORE.md)).
6. **Surveillance externe** : créer le moniteur gratuit **UptimeRobot** sur `https://excellencedc.alwaysdata.net/up` (voir [docs/SECURITY_DECISIONS.md](file:///c:/Projets/edc/docs/SECURITY_DECISIONS.md)).
7. **2FA Admin** : à la prochaine connexion sur `/admin`, scanner le QR code TOTP et conserver les 8 codes de secours en lieu sûr.
8. **Confirmation juridique & métier** : confirmer la durée de conservation des preuves de paiement (`RETENTION_PAYMENT_PROOFS_MONTHS=24` par défaut) et valider la procédure de notification ARTCI avec votre conseil juridique.
