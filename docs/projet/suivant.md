# Prochaines étapes — EDC

## État actuel

- **Version actuelle : v1.1.7+26 — Plateforme EDC Complète (Backend Laravel 13.17, `EDC-App.apk`, `EDC-Admin.apk`, `EDC-Admin-Setup.exe`)**
- **Déjà livré et testé** : Backend Laravel 13.17 (**100 tests, 1 001 assertions**, Pint OK), Application mobile Flutter (**30 tests**, `flutter analyze` 0 issue), Application Android Admin (`mobile-admin/`), site public 100 % responsive, paiement hybride **Chariow / Wave** avec seuil minimum et bascule automatique, lecture obligatoire séquentielle des cours, certificat A4 paysage personnalisable, lecture obligatoire des CGU & Politique de confidentialité, et documentation organisée dans `docs/` (`projet/`, `deploiement/`, `securite/`, `cahier_de_charges/`).
- **Important** : attendre la demande explicite de l'utilisateur avant d'engager une nouvelle évolution.

---

## Récemment livré (v1.1.4 → v1.1.7+26)

- [x] **OTP de connexion Admin & Formateur** : livré sur `/admin/verification-otp` (désactivé par défaut `ADMIN_LOGIN_OTP_ENABLED=false` sur Alwaysdata Free en raison du blocage des connexions sortantes Mailjet).
- [x] **Lecture obligatoire des CGU & Politique de confidentialité à l'inscription mobile** : voir [`CONFORMITE_CGU_INSCRIPTION.md`](./CONFORMITE_CGU_INSCRIPTION.md).
- [x] **Certificat A4 paysage (`Alex Brush`), aperçu temps réel Super Admin & correction quiz** (vert/rouge + blocage après réussite).
- [x] **Lecture obligatoire séquentielle des cours avant quiz** avec minuterie vérifiée côté serveur.
- [x] **Paiement automatisé Chariow (hybride avec Wave)** + seuil minimum configurable (`5 000 FCFA`) avec bascule auto Wave et alerte trop-perçu : voir [`INTEGRATION_CHARIOW.md`](./INTEGRATION_CHARIOW.md).

---

## Étapes restantes (Mise en ligne publique & Opérations)

### 1. Publication & mise en ligne mobile
- [ ] **Publier `EDC-App.apk v1.1.7+26`** sur Alwaysdata (`public/downloads/EDC-App.apk` + `php artisan app:publish-release 1.1.7 ...`) et vérifier le bouton **Télécharger** sur `/telecharger`.
- [ ] **Publication Google Play Store** : générer `app-release.aab` (`flutter build appbundle --release --obfuscate ...`), activer **Google Play App Signing** et renseigner la page publique `/suppression-compte`.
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
