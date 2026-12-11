# Prochaines étapes — EDC

## État actuel

- **Version actuelle : v1.1.11+30 (prêt pour v1.1.12+31 `--force`) — Plateforme EDC Complète & Optimisée (Backend Laravel 13.17, `EDC-App.apk`, `EDC-Admin.apk`, `EDC-Admin-Setup.exe`)**
- **Déjà livré et testé** : Backend Laravel 13.17 (**120 tests**, Pint OK), Application mobile Flutter (**48 tests**, `flutter analyze` 0 issue), Application Android Admin (`mobile-admin/`), **site public refondu façon marketing émotionnel** (`home`, `download`, `about`, `formations`, `services`, `layout` avec bouton WhatsApp flottant) + **fiches partageables `/formations/{slug}` et `/services/{slug}` (Open Graph)**, **notifications push FCM FID 100 % fonctionnelles**, certificat public recruteur avec relevé de résultats, **mise à jour APK intégrée** (anti-retéléchargement), paiement hybride marque blanche, et nouvelles fiches mobiles Formations & Services (paiement direct sur prix fixe).
- **Important** : attendre la demande explicite de l'utilisateur avant d'engager une nouvelle évolution.

---

## Récemment livré (v1.1.4 → v1.1.11+30 & Refonte Site Public)

- [x] **Refonte émotionnelle du site public EDC** (`docs/marketing/06_brief_refonte_site_public.md`) : Hero émotionnel + 3 cartes de réassurance, guide anti-peur Android `.apk`, mot du fondateur + bloc *Ce qu'EDC est vs. n'est pas*, boutons WhatsApp flottant et par carte, et fiches partageables `/formations/{slug}` et `/services/{slug}` (Open Graph).
- [x] **Notifications Push FCM fiabilisées (FID + canal Android + routage au clic)** + anti-retéléchargement de mise à jour + libellé paiement marque blanche + page publique Certificat & Relevé recruteur.
- [x] **Fiches mobiles Formations & Services façon e-commerce** (programme verrouillé, paiement en tranches, Sticky CTA, paiement direct service à prix fixe).

- [x] **OTP de connexion Admin & Formateur** : livré sur `/admin/verification-otp` (désactivé par défaut `ADMIN_LOGIN_OTP_ENABLED=false` sur Alwaysdata Free en raison du blocage des connexions sortantes Mailjet).
- [x] **CGU & Politique de confidentialité intégrées à l'inscription mobile** (liens inline sur la case à cocher + écran natif `LegalDocumentScreen` + `GET /api/v1/legal`) : voir [`CONFORMITE_CGU_INSCRIPTION.md`](./CONFORMITE_CGU_INSCRIPTION.md).
- [x] **Certificat A4 paysage (`Alex Brush`), aperçu temps réel Super Admin & correction quiz** (vert/rouge + blocage après réussite + émission auto après solde Chariow).
- [x] **Lecture obligatoire séquentielle des cours avant quiz** avec minuterie vérifiée côté serveur (et correction deadlock vidéos/cours sans HTML).
- [x] **Paiement automatisé Chariow (hybride in-app avec Wave)** + seuil minimum configurable (`5 000 FCFA`) avec bascule auto Wave, alerte trop-perçu et annulation tentative Wave : voir [`INTEGRATION_CHARIOW.md`](./INTEGRATION_CHARIOW.md).
- [x] **Annulation client/admin & expiration automatique 3 jours configurable** des inscriptions non payées + alignement Services & audit parcours client (Lots 1, 2 et 3).
- [x] **Mise à jour APK intégrée dans l'application Android** (téléchargement HTTPS avec barre de progression + installateur natif via `FileProvider`).

---

## Étapes restantes (Mise en ligne publique & Opérations)

### 1. Publication & mise en ligne mobile
- [ ] **Compiler et publier `EDC-App.apk v1.1.12+31`** sur Alwaysdata (`public/downloads/EDC-App.apk` + `php artisan app:publish-release 1.1.12 --force ...`) pour déployer les nouvelles fiches mobiles Formations & Services.
- [ ] **Publication Google Play Store** : générer `app-release.aab` (`flutter build appbundle --release --obfuscate ...`, en retirant `REQUEST_INSTALL_PACKAGES` pour la variante Play Store), activer **Google Play App Signing** et renseigner la page publique `/suppression-compte`.
- [ ] **Build & publication iOS** *(optionnel, nécessite macOS + Xcode)* pour **App Store**.

### 2. Exploitation & sécurité continue (actions propriétaire)
- [ ] **Crons Alwaysdata** : vérifier/ajouter `schedule:run` (chaque minute) et `scripts/backup.sh` (quotidien 02h30 après création de `~/.edc-backup-passphrase` en `chmod 600`), plus copie hebdomadaire hors hébergement.
- [ ] **Surveillance & GitHub** : créer le moniteur gratuit **UptimeRobot** sur `https://excellencedc.alwaysdata.net/up` et activer la protection de la branche `main` sur GitHub.
- [ ] **Nom de domaine personnalisé** : brancher le domaine officiel en HTTPS sur Alwaysdata.

### 3. Évolutions optionnelles ultérieures
- [ ] **Réactivation de l'OTP e-mail / 2FA TOTP sur `/admin`** : passer `ADMIN_LOGIN_OTP_ENABLED=true` (dès qu'un hébergement autorisant les e-mails sortants SMTP/HTTPS est utilisé) et/ou `ADMIN_2FA_ENABLED=true` dans `.env`.
- [ ] **Duplicata payant de certificat** (si téléchargement unique activé dans Configuration → Certificat).

---

Mettre à jour ce fichier et [`precedent.md`](./precedent.md) après chaque fonctionnalité ou correctif livré.
