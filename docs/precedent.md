# Étapes et fonctionnalités déjà réalisées — EDC

## Niveau de version actuel : v1.1.0 — Plateforme EDC Durcie & Bannières Dynamiques

Toutes les fonctionnalités du cahier des charges V6 **et** l'ensemble du plan de durcissement sécurité (Phases 0, 1 et 2) sont livrés, testés et déployés sur Alwaysdata (`https://excellencedc.alwaysdata.net`).

---

### Réalisé (v0.1.0 à v1.0.0)
- Socle Laravel 13.17 (PHP 8.5) + Sanctum (`backend/`), application mobile Flutter (`mobile/`), site vitrine public + Blog + FAQ + pages légales, logiciel Windows installable `EDC-Admin-Setup.exe` (`desktop-admin/`).
- Paiements par lien Wave + frais arrondis au multiple de 5 FCFA, paiement partiel/total, captures de preuve, accès Cours/Quiz/Visioconférences dès le 1er paiement validé, certificats vérifiables par QR code.
- Mailjet SMTP via file d'attente `database`, Push Notifications Firebase FCM (`SendFcmPushJob`), rôles Super Admin / Administrateur / Formateur (assigné par module) / Client, permissions par onglet, Exports CSV et Journal d'audit.

---

### Réalisé (v1.1.0 — Sécurité Phases 0/1/2, UX Admin, Images Catalogue, Bannières/Promos & MAJ Auto)

- **Durcissement sécurité complet (Phases 0, 1 et 2 — voir [`docs/SECURITY_REPORT.md`](./docs/SECURITY_REPORT.md)) :**
  - **Fichiers confidentiels sur disque privé `local`** (`payment-proofs`, `service-request-attachments`, `course-resources`), téléchargements autorisés/signés 30 min (`PrivateFileController`, `attachment`, `nosniff`, `no-store`), commande `files:migrate-to-private` (SHA-256), ré-encodage GD sans EXIF (`ImageSanitizer`), hooks `deleting` et `files:cleanup-orphans`.
  - **Signature Android Release & durcissement** : `key.properties` obligatoire (refus clé debug), R8/ProGuard, `allowBackup="false"`, `usesCleartextTraffic="false"`, `ApiConfig` HTTPS strict en release, `flutter_secure_storage` avec migration transparente.
  - **En-têtes HTTP, CSP & CORS** : `SecurityHeaders` (`X-Frame-Options: DENY`, `HSTS`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, CSP avec nonce par requête), `config/cors.php`, `ForceHttps` + `trustProxies`.
  - **Authentification & sessions** : verrouillage progressif `email+IP` (`LoginLockoutService`), politique mots de passe (12+ complexes admin, 8+ + liste locale 1 091 mots de passe courants clients), `SANCTUM_EXPIRATION=7j`, `/auth/refresh`, `/auth/logout-all`, max 5 jetons/utilisateur, OTP 15 min, invalidation des sessions web, 2FA TOTP prêt en réserve (`ADMIN_2FA_ENABLED=false` par défaut).
  - **Autorisation, injections & API** : refus par défaut sur `admin_permissions`, 6 Policies, `SqlSearch::escapeLike()`, protection CSV injection + plafond 5 000 lignes, `Idempotency-Key` (24 h + UUID mobile), quotas journaliers (10/jour).
  - **Conformité, audit & ops** : suppression/anonymisation de compte (`DELETE /api/v1/profile`, écran mobile, page publique `/suppression-compte`), `GET /api/v1/profile/export`, consentement horodaté (`accepted_terms`), rétention `data:purge`, chaîne SHA-256 sur `audit_logs` (`audit:verify-chain`), `security:check` (8/8 OK sur Alwaysdata), `monitor:health`, `security:revoke-all-tokens`, `scripts/backup.sh`, CI GitHub Actions + Dependabot.
- **Améliorations Admin & UX :**
  - **Onglet Nettoyage** dans `Configuration` (`/admin/configuration?tab=maintenance`) pour supprimer définitivement des comptes clients de test (même avec paiements/inscriptions en cours) avec cases à cocher et trace complète dans `audit_logs`.
  - **Favicon EDC fond bleu** (`favicon.svg`), menu latéral en accordéon (referme les autres groupes), bouton **Afficher / Masquer** sur les champs mot de passe (Utilisateurs, Formateurs, Administrateurs), rôles verrouillés par défaut à la création (Client / Formateur) et suppression du filtre rôle dans Utilisateurs.
- **Images Services & Formations :**
  - Remplacement des champs texte icône/chemin par un **upload d'image sanitisée** avec prévisualisation 16:9 instantanée + vignettes en admin, et cartes/bannières cadrées (`BoxFit.cover`) dans Flutter.
- **Bannières dynamiques d'Accueil & Promotions temporaires :**
  - CRUD admin **Bannières & Promos** (`/admin/bannieres`, choix Formation/Service/Lien par liste déroulante, upload image, `%` de réduction, période de validité).
  - Application serveur & mobile de la réduction **uniquement aux clients n'ayant pas encore effectué de paiement avant la promo** (et gel du prix remisé dès le 1er paiement).
  - Carrousel défilant automatiquement et cliquable en haut de l'Accueil Flutter + badges `PROMO -XX%` et prix barrés.
- **Distribution `EDC-App.apk` & mises à jour automatiques :**
  - Sortie nommée `EDC-App.apk`, commande `php artisan app:publish-release`, popup automatique de mise à jour facultative + écran bloquant pour mise à jour obligatoire, script 1-clic [`scripts/release-mobile.ps1`](./scripts/release-mobile.ps1) et guide [`docs/commande.md`](./docs/commande.md).

---

### Vérifications effectuées
- **Laravel** : **82 tests, 689 assertions** réussis ; PHP Pint **PASS** ; `php artisan security:check` **8/8 OK** sur Alwaysdata.
- **Flutter** : **22 tests** réussis ; `flutter analyze` **0 issue**.

Les prochaines étapes (publication Google Play, domaine personnalisé, actions manuelles finales) sont suivies dans [`suivant.md`](./suivant.md).
