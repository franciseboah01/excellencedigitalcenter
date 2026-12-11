# Étapes et fonctionnalités déjà réalisées — EDC

## Niveau de version actuel : v1.1.11+30 — Plateforme EDC Complète (Refonte Émotionnelle Site Public, Fiches Produits Web/Mobile & Push FCM Fiabilisé)

Toutes les fonctionnalités du cahier des charges V6 **et** l'ensemble du plan de durcissement sécurité (Phases 0, 1 et 2) sont livrés, testés et déployés sur Alwaysdata (`https://excellencedc.alwaysdata.net`).

---

### Réalisé (v0.1.0 à v1.0.0)
- Socle Laravel 13.17 (PHP 8.5) + Sanctum (`backend/`), application mobile Flutter (`mobile/`), site vitrine public + Blog + FAQ + pages légales, logiciel Windows installable `EDC-Admin-Setup.exe` (`desktop-admin/`).
- Paiements par lien Wave + frais arrondis au multiple de 5 FCFA, paiement partiel/total, captures de preuve, accès Cours/Quiz/Visioconférences dès le 1er paiement validé, certificats vérifiables par QR code.
- Mailjet SMTP via file d'attente `database`, Push Notifications Firebase FCM (`SendFcmPushJob`), rôles Super Admin / Administrateur / Formateur (assigné par module) / Client, permissions par onglet, Exports CSV et Journal d'audit.

---

### Réalisé (v1.1.0 — Sécurité Phases 0/1/2, UX Admin, Images Catalogue, Bannières/Promos & MAJ Auto)

- **Durcissement sécurité complet (Phases 0, 1 et 2 — voir [`SECURITY_REPORT.md`](../securite/SECURITY_REPORT.md)) :**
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
  - Sortie nommée `EDC-App.apk`, commande `php artisan app:publish-release`, popup automatique de mise à jour facultative + écran bloquant pour mise à jour obligatoire, script 1-clic [`scripts/release-mobile.ps1`](../../scripts/release-mobile.ps1) et guide [`commande.md`](../deploiement/commande.md).

---

### Réalisé (v1.1.1 à v1.1.7+26 — Conformité, Certificat A4, Lecture Séquentielle & Paiement Chariow Hybride)

- **Conformité inscription mobile & Administration (`v1.1.4`–`v1.1.5+24`) :**
  - **Lecture obligatoire des CGU et de la Politique de confidentialité** à l'inscription mobile (`GET /api/v1/legal`, `LegalDocumentScreen`, barre de progression et défilement obligatoire jusqu'en bas pour déverrouiller la case d'acceptation — voir [`CONFORMITE_CGU_INSCRIPTION.md`](./CONFORMITE_CGU_INSCRIPTION.md)).
  - **OTP de connexion Admin & Formateur par e-mail** (`/admin/verification-otp`) implémenté et testé, puis conservé désactivé par défaut (`ADMIN_LOGIN_OTP_ENABLED=false` dans `config/security.php`) car l'hébergement Alwaysdata Free coupe les connexions sortantes vers Mailjet.
  - **Liste des utilisateurs Admin** triée par date d'inscription décroissante (plus récents en premier).
- **Quiz enrichis & Certificat A4 paysage (`v1.1.5+24`) :**
  - **Correction visuelle des quiz** (réponses justes en vert, erreurs en rouge), verrouillage définitif des nouvelles tentatives une fois le quiz réussi (Option B), et calcul du score pondéré multi-quiz pour l'attribution du certificat (`CertificateEligibilityService`, `FormationQuizProgressService`).
  - **Certificat A4 paysage repensé** : police cursive `Alex Brush` auto-hébergée (`backend/public/fonts/AlexBrush-Regular.ttf`) en doré `#a0712d`, mise en forme Title Case UTF-8 et retour sur 2 lignes pour les noms longs, badge EDC en haut à gauche, modèle vierge personnalisable + **aperçu temps réel Super Admin** dans **Admin → Configuration → Certificat** (`GET /admin/configuration/certificat/apercu`), mise à l'échelle fixe `1123×794` dans la WebView mobile et impression PDF verrouillée sur **1 seule page A4 paysage** (`297mm × 209mm`).
- **Lecture obligatoire des cours avant quiz (`v1.1.6+25`) :**
  - Migration `started_at` / `completed_at` sur `course_resource_progress`, service `CourseGateService` et endpoint `POST /api/v1/cours/{id}/start`.
  - **Verrouillage séquentiel** des cours (`sequential_courses`), **temps minimum de lecture** vérifié côté serveur (configurable dans **Admin → Configuration → Quiz**, jusqu'à 600 s, défaut 180 s = 3 min), défilement obligatoire + minuteur intégré dans Flutter (`CourseReaderScreen`, `FileViewerScreen`, `CourseContentScreen`) et relecture libre une fois le cours validé.
- **Paiement en ligne Chariow dual-mode & basculement automatique Wave (`v1.1.6+25` → `v1.1.7+26`) :**
  - Migration `formations.chariow_product_id` et `paiements.webhook_delivery_id`, client `ChariowClient`, routes `POST /api/v1/paiements/chariow/initier` et `POST /api/v1/webhooks/chariow` (vérification HMAC-SHA256 sur corps brut + idempotence `x-pulse-delivery-id` — voir [`INTEGRATION_CHARIOW.md`](./INTEGRATION_CHARIOW.md)).
  - **Mode hybride** : Checkout API prix fixe pour les formations configurées + lien produit Prix libre pour acomptes/services (rapprochement par e-mail + rappel du montant exact à saisir).
  - **Seuil minimum Chariow configurable** (`payment_chariow_min_amount`, défaut `5 000 FCFA`, `0` = sans limite) dans **Admin → Configuration → Paiement** : si le montant restant est `< seuil`, Chariow est automatiquement masqué côté mobile (et refusé `422` côté API) au profit de **Wave** ; si un montant partiel saisi est `< seuil`, le bouton Chariow est désactivé avec indication vers Wave.
  - **Alerte automatique de trop-perçu** : si le client verse plus que le prix attendu via Prix libre, le solde passe à `0` et `admin_note` signale `Trop-perçu de X FCFA à vérifier`.
  - **Abandons Chariow & UX paiements mobile** : les intentions Chariow non finalisées ne déclenchent plus « Envoyer la preuve » dans *Mes formations* ; soumettre une demande de service redirige directement vers *Mes demandes* (onglet *Non payées*) ; l'onglet *Non payées* s'affiche en **rouge** par défaut (uniquement s'il y a au moins 1 élément non payé) puis passe en **jaune** lorsqu'il est sélectionné (*Mes formations* & *Mes demandes*).
- **Parcours Client Optimisé (`v1.1.8+27` — Chariow In-App, Annulations, Expiration 3j & Audit 3 lots) :**
  - **Chariow intégré dans l'application** : ouverture dans un onglet intégré (`LaunchMode.inAppBrowserView` / Chrome Custom Tabs + `<queries>` CustomTabsService dans `AndroidManifest.xml`), vérification automatique au retour dans l'app (`AppLifecycleState.resumed`) + bouton manuel *« J’ai payé · Vérifier mon paiement »*.
  - **Gestion complète des inscriptions & demandes non payées** : annulation côté client (`DELETE /api/v1/inscriptions-formations/{id}` et `DELETE /api/v1/demandes/{id}`), annulation/retrait côté Admin (`DELETE /admin/inscriptions/{id}`), masquage des inscriptions `refusee` et demandes `annule` (avec réinscription débloquée), et **expiration automatique configurable (`3` jours par défaut)** via `enrollments:expire-unpaid` (planifiée chaque heure) + affichage du délai d'expiration (`expires_at`) sur chaque carte non payée.
  - **Lot 1 (Bugs critiques)** : service partagé `CertificateAutoIssuer` déclenchant l'émission automatique du certificat après un solde Chariow, correction du deadlock vidéos/cours obligatoires sans HTML, messagerie retournant les **100 derniers messages** avec ouverture en bas (`reverse: true`) et rafraîchissement live, blocage API (`422`) sur paiement de services annulés ou sans devis.
  - **Lot 2 (Parcours Paiement, Formations & Services)** : réorganisation de `PaymentScreen` (montant au-dessus de Chariow/Wave, texte adapté aux services, annulation d'une tentative Wave sans preuve via `DELETE /api/v1/paiements/{id}`), affichage de `service.description` sur le formulaire de demande, `FormationDetailsScreen` intelligent si déjà inscrit (*Accéder aux cours* / *Finaliser le paiement*), et rafraîchissement automatique du Dashboard.
  - **Lot 3 (Notifications, Historique, Quiz, Certificats & Compte)** : clics notifications fermant la modale + support catégorie `paiement` + *Tout marquer comme lu* + marqueurs isolés par utilisateur ; note Chariow verte + statut `rembourse` + moyen/n° reçu dans l'historique paiements ; cooldown + solde + soumission vide chrono dans `QuizController` + `PopScope` dans `QuizScreen` ; partage/copie du lien certificat et bouton secours navigateur dans `FileViewerScreen` ; export RGPD corrigé (`certificate_code` + score), cache local `verifyEmail`/`updateProfile`, règles mot de passe majuscule/minuscule FR et bouton *Modifier l'e-mail* sur Mot de passe oublié.
- **Mise à jour APK in-app & Inscription allégée (`v1.1.9+28`) :**
  - **Inscription mobile allégée** : suppression des 2 gros blocs CGU/Confidentialité au profit d'une ligne compacte avec liens cliquables bleus soulignés (`CGU` et `politique de confidentialité`) ouvrant `LegalDocumentScreen` en lecture libre et case à cocher directement accessible.
  - **Mise à jour Android intégrée dans l'application** : téléchargement streaming HTTPS d'`EDC-App.apk` avec barre de progression temps réel (`InAppUpdater`, `in_app_update_dialog.dart`), vérification binaire ZIP/APK (`PK`), permission `REQUEST_INSTALL_PACKAGES` + `FileProvider` dédié (`update_file_paths.xml`) et lancement direct de l'installateur Android via `MethodChannel` dans `MainActivity.kt` (branché sur `ForceUpdateScreen`, la popup MAJ facultative et les notifications `update`).
- **Certificat Recruteur, Push FCM FID, Fiches Produits & Refonte Émotionnelle du Site Public (`v1.1.10+29` → `v1.1.11+30` + refonte web) :**
  - **Page publique Certificat + Relevé Recruteur** (`/certificats/{code}` & `/api/v1/certificats/verify/{code}`) : bandeau authentique, moyenne/mention, tableau des quiz réussis, cours validés, impression 1 page (Certificat seul) ou 2 pages (Certificat + Relevé), sans exposer de données privées.
  - **Anti-retéléchargement de mise à jour** (`AppVersion.isAlreadyInstalled`, badge vert *« ✓ Déjà installée »*) et **libellé paiement en ligne marque blanche** côté client (*« Paiement en ligne sécurisé »*, reçu PDF *« Paiement en ligne »*).
  - **Notifications Push FCM 100 % opérationnelles** : balise Android `firebase_messaging_installation_id_enabled`, création native du canal `edc_notifications` (`MainActivity.kt`), ciblage rétrocompatible `fid`/`token` dans `NotificationDispatcher`, support `FIREBASE_CREDENTIALS_PATH`/`FIREBASE_CREDENTIALS`, logs d'erreur FCM, désinscription `DELETE /api/v1/device-tokens` au logout, capture au démarrage (`onMessageOpenedApp` / `getInitialMessage`), synchro live de l'écran Notifications et redirection intelligente (Chat / Actualités / Notifications).
  - **Fiches Formations & Services façon e-commerce (Web + Mobile)** : champs optionnels Admin `objectives` et `prerequisites`, API `/api/v1/formations` enrichie (tranches `min_payment_amount`, compteurs chapitres/quiz/apprenants, aperçu verrouillé du programme), pages partageables `/formations/{slug}` et `/services/{slug}` avec Open Graph (`og:image`, `og:title`), refonte mobile `FormationDetailsScreen` (Sticky CTA, programme verrouillé) et paiement direct sur les services à prix fixe (`ServiceRequestFormScreen`).
  - **Refonte émotionnelle du site vitrine public** (`docs/marketing/06_brief_refonte_site_public.md`) : refonte complète de `layout.blade.php` (bouton flottant WhatsApp EDC conditionnel, styles `.btn.whatsapp`, `.btn.ghost-light`, `.trust-grid`, `.compare-grid`, `.cta-band`, footer mis à jour), `home.blade.php` (Hero émotionnel + 3 cartes de réassurance, sections émotion/formations/services/certificat/CTA final), `download.blade.php` (guide anti-peur Android `.apk` en 30 secondes + 4 bénéfices), `about.blade.php` (mot du fondateur M. EBOAH Amon Francis + bloc *Ce qu'EDC est vs. n'est pas*), `formations.blade.php` et `services.blade.php` (boutons WhatsApp pré-remplis par carte + encart preuve vivante).

---

### Vérifications effectuées
- **Laravel** : **120 tests** réussis ; PHP Pint **PASS** ; `php artisan security:check` **OK** sur Alwaysdata.
- **Flutter** : **48 tests** réussis ; `flutter analyze` **0 issue**.

Les prochaines étapes (publication Google Play, domaine personnalisé, actions manuelles finales) sont suivies dans [`suivant.md`](./suivant.md).
