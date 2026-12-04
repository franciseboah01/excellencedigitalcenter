# Prochaines étapes — EDC

## État actuel

- **Version actuelle : v1.1.0 — Plateforme EDC Complète & Durcie (Sécurité Phases 0/1/2 + Bannières/Promos + MAJ auto `EDC-App.apk`)**
- **Déjà livré et testé** : Backend Laravel 13.17 (**82 tests, 689 assertions**, Pint OK, `security:check` 8/8 OK sur Alwaysdata), Application mobile Flutter (**22 tests**, `flutter analyze` 0 issue), Logiciel Windows `EDC-Admin-Setup.exe`, CI GitHub Actions + Dependabot, et documentation complète (`docs/commande.md`, `docs/SECURITY_REPORT.md`, `docs/BUILD_ANDROID.md`, `docs/RESTORE.md`).
- **Important** : attendre la demande explicite de l'utilisateur avant d'engager une nouvelle évolution.

---

## Étapes restantes (Mise en ligne publique & Opérations)

### 1. Publication & mise en ligne mobile
- [ ] **Exécuter le 1er build release `EDC-App.apk`** avec `.\scripts\release-mobile.ps1 -Version "1.0.0" -BuildNumber 9 ...` pour activer le téléchargement direct sur `/telecharger` et les notifications de mise à jour automatiques.
- [ ] **Publication Google Play Store** : générer `app-release.aab` (`flutter build appbundle --release --obfuscate ...`), activer **Google Play App Signing** et renseigner la page publique `/suppression-compte`.
- [ ] **Build & publication iOS** *(optionnel, nécessite macOS + Xcode)* pour **App Store**.

### 2. Exploitation & sécurité continue (actions propriétaire)
- [ ] **Crons Alwaysdata** : vérifier/ajouter `schedule:run` (chaque minute) et `scripts/backup.sh` (quotidien 02h30 après création de `~/.edc-backup-passphrase` en `chmod 600`), plus copie hebdomadaire hors hébergement.
- [ ] **Surveillance & GitHub** : créer le moniteur gratuit **UptimeRobot** sur `https://excellencedc.alwaysdata.net/up` et activer la protection de la branche `main` sur GitHub.
- [ ] **Nom de domaine personnalisé** : brancher le domaine officiel en HTTPS sur Alwaysdata.

### 3. Évolutions optionnelles ultérieures
- [ ] **Réactivation du 2FA TOTP sur `/admin`** : passer simplement `ADMIN_2FA_ENABLED=true` dans `.env` quand vous souhaiterez l'activer.
- [ ] **Duplicata payant de certificat** (si téléchargement unique activé dans Configuration → Certificat).
- [ ] **Paiement automatisé par webhook API** (si passage futur d'un lien Wave à une API directe CinetPay / Wave / FedaPay).

---

Mettre à jour ce fichier et [`precedent.md`](./precedent.md) après chaque fonctionnalité ou correctif livré.
