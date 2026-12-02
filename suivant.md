# Prochaines étapes — EDC

## État actuel

- **Version actuelle : v0.10.0 — Cours, Quiz, Certificats, Messagerie et Refonte EDC**
- **Déjà livré et testé** : authentification, catalogues, demandes de services, inscriptions, administration web complète (sidebar gauche, CRUD utilisateurs, Configuration Contact/Quiz/Certificat, Actualités/Notifications ciblées, Messagerie WhatsApp, Cours & Ressources, Quiz & Certificats) et application mobile Flutter EDC complète (46 tests Laravel + 15 tests Flutter au vert).
- **Important** : la liste ci-dessous recense **toutes les fonctionnalités restantes du cahier des charges V6** afin de ne rien oublier. Attendre la demande explicite de l'utilisateur avant de démarrer chaque bloc.

---

## Liste des fonctionnalités restantes (Cahier des charges V6)

### 1. Paiements & Monétisation *(Sections 6.4, 6.5 & 6.6 — Priorité n°1)*
- [x] **Paiement par lien (Wave `?amount=...`) + frais arrondis au multiple de 5 FCFA** : onglet **Paiement** dans Admin → Configuration, paiement partiel ou total (Formations & Services), montant minimum par formation, envoi de capture d'écran, validation/refus admin dans `/admin/paiements` avec notifications automatiques, accès Cours/Quiz dès le 1er paiement validé et certificat après paiement total, historique des paiements dans l'app.
- [ ] **Paiement en ligne automatisé par webhook API** *(optionnel plus tard si passage d'un lien Wave à une API directe CinetPay/Wave/FedaPay)*.
- [ ] **Montant sur devis modifiable par l'admin** dans `/admin/demandes` (colonne `quoted_price` déjà prête en base).
- [ ] **Duplicata payant de certificat** (si téléchargement unique activé dans la configuration Certificat).

### 2. Visioconférence — Sessions dédiées *(Section 6.7)*
- [ ] **Table & gestion admin des sessions visio** (formation, titre, date/heure, lien Google Meet / Zoom / Jitsi, seuil d'accès configurable).
- [ ] **Endpoint `GET /api/v1/visioconferences`** protégé par les règles d'accès.
- [ ] **Affichage des prochaines séances visio** dans l'app mobile avec ouverture directe du lien.

### 3. Push Notifications Firebase — Écran verrouillé *(Section 6.9 — reporté à plus tard)*
- [ ] **Backend Alwaysdata** : déposer la clé JSON du compte de service Firebase Admin hors Git et définir `FIREBASE_CREDENTIALS_PATH` dans `.env` (le code FCM HTTP v1 est déjà prêt dans `NotificationDispatcher`).
- [ ] **Mobile Flutter** : configurer `google-services.json` (Android), ajouter `firebase_core` + `firebase_messaging`, demander la permission push et envoyer le token FCM vers `POST /api/v1/device-tokens`.

### 4. Compléments Sécurité & Demandes *(Sections 6.1 & 11)*
- [ ] **Mot de passe oublié** (envoi de lien/code de réinitialisation par e-mail depuis l'écran de connexion).
- [ ] **Vérification d'adresse e-mail** à l'inscription.
- [ ] **Pièces jointes** (images/PDF) lors de la soumission d'une demande de service (mobile + consultation dans l'admin).

### 5. Site web vitrine, Blog & FAQ *(Sections 6.10 & 6.12)*
- [ ] **Pages publiques du site vitrine** : présentation complète des Services, des Formations, À propos, Contact et page de téléchargement de l'application mobile.
- [ ] **Blog & FAQ** (administration + affichage public).
- [ ] **Pages légales** : Mentions légales, CGU et Politique de confidentialité.

### 6. Rôle Super Admin & Mise en ligne Stores *(Section 5 & Phase 4)*
- [ ] **Distinction Super Admin / Admin** + journal d'activité (audit des actions sensibles).
- [ ] **Signature Android de production** (keystore conservé hors Git) pour publication sur Google Play Store.
- [ ] **Build & publication iOS** (nécessite macOS) pour App Store.

---

Mettre à jour ce fichier et [`precedent.md`](./precedent.md) après chaque fonctionnalité livrée.
