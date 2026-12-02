# Étapes et fonctionnalités déjà réalisées — EDC

## Niveau de version actuel : v0.10.0 — Cours, Quiz, Certificats, Messagerie et Refonte EDC

Les versions v0.1.0 à v0.8.0 ont posé le socle, l'authentification, les catalogues, l'accueil client, les demandes, les inscriptions, l'administration Laravel et les fondations de paiement/accès. Depuis v0.8.0, les améliorations de production et les modules pédagogiques (**v0.10.0**) ont été livrés : page d'accueil web, refonte complète de l'app mobile EDC, configuration dynamique, actualités/notifications ciblées, messagerie style WhatsApp, cours & ressources protégés, quiz chronométrés et certificats vérifiables.

### Réalisé (v0.1.0 à v0.8.0)

- Socle Laravel 13.17 (PHP 8.5) + Sanctum (`backend/`) et Flutter Android/iOS (`mobile/`).
- Authentification API (`register`, `login`, `user`, `logout`) avec jetons Sanctum, normalisation e-mail et persistance `shared_preferences`.
- Catalogues publics `GET /api/v1/services` et `GET /api/v1/formations` avec filtrage, masquage des inactifs et seeder de démo distinct.
- Demandes de services (`GET/POST /api/v1/demandes`) et inscriptions aux formations (`GET/POST /api/v1/inscriptions-formations`).
- Administration web `/admin` (rôles `client`/`admin`, commande `edc:grant-admin`, CRUD catégories/services/modules/formations, traitement des demandes et inscriptions).
- Registre `paiements` (XOF) et évaluation serveur stricte des conditions d'accès (`accessAssessment()`).
- Déploiement de test sur Alwaysdata (`https://excellencedc.alwaysdata.net`) et génération d'APK Android de test.

### Réalisé (v0.9.x / v0.10.0 — Production, Expérience Mobile, Cours, Quiz & Certificats)

- **Portail web & Administration Laravel :**
  - Page d'accueil publique EDC (`/`) remplaçant la page Laravel par défaut, avec bouton **« Se connecter en tant qu'administrateur »** vers `/admin/login`.
  - Refonte de l'administration avec **barre latérale gauche fixe** (responsive sur mobile) et **boîtes de dialogue de confirmation stylisées** (`<dialog>`) sur toutes les actions critiques.
  - **CRUD complet des utilisateurs** (`/admin/users`) : bouton « Ajouter », création/modification (client ou admin), suspension/réactivation (révocation des jetons API) et suppression protégée (blocage compte courant et comptes avec demandes/inscriptions).
  - **Transitions de statut strictes** sur les demandes de services et les inscriptions (impossible de revenir de `en_cours` vers `en_attente`, statuts finaux verrouillés).
  - **Listes déroulantes uniformisées** commençant toutes par `---------------`.
  - **Page Configuration (`/admin/configuration`)** avec 3 onglets centralisés dans `app_settings` :
    - **Contact** (WhatsApp, téléphone, e-mail, localisation) exposé publiquement via `GET /api/v1/config`.
    - **Quiz** (durée par défaut, score minimal, nombre max de tentatives, délai d'attente après échec — appliqués côté serveur).
    - **Certificat** (préfixe de code, organisme, slogan, mention officielle, titre, signataire, fonction, ville, délivrance auto, affichage du score).
  - **Page Actualités & Notifications (`/admin/actualites`)** avec 3 onglets :
    - **Actualités** (publication avec lien cliquable facultatif + option notification globale).
    - **Notifications ciblées** (tous les clients, un client précis, clients inscrits à une formation spécifique avec filtre statut, clients ayant demandé un service spécifique, etc.).
    - **Messages** (messagerie client ↔ admin style WhatsApp Web avec liste des discussions à gauche, bouton `+ Nouveau` et fil de discussion à droite).
  - **Notifications automatiques** (`NotificationDispatcher`, prêt pour FCM HTTP v1 via `FIREBASE_CREDENTIALS_PATH`) déclenchées à chaque ajout de formation/service actif, changement de statut demande/inscription, message admin ou réussite de quiz.
  - **Cours & Ressources pédagogiques (`/admin/cours`)** : CRUD leçons, supports téléchargeables (PDF/Office/ZIP jusqu'à 10 Mo), vidéos/liens, exercices ; API protégée `GET /api/v1/formations/{formation}/cours` et `POST /api/v1/cours/{courseResource}/complete` avec suivi réel de progression.
  - **Quiz & Certificats (`/admin/quiz`)** : CRUD quiz QCM + questions A/B/C/D, API protégée `GET /api/v1/formations/{formation}/quiz`, notation serveur `POST /api/v1/quiz/{quiz}/submit`, délivrance automatique de certificats (`GET /api/v1/certificats`), vérification publique JSON `GET /api/v1/certificats/verify/{code}` et page officielle imprimable en PDF avec QR code `GET /certificats/{code}`.

- **Application mobile Flutter (`EDC`) :**
  - Icône bleue **EDC** remplaçant le logo Flutter sur Android et iOS ; application renommée **`EDC`**.
  - Thème clair bleu/blanc/jaune fidèle aux maquettes EDC ; retrait du bouton public sur la page de connexion ; messages réseau uniformisés en **« Vérifiez votre connexion internet. »**.
  - Navigation 5 onglets : **Accueil**, **Nos Formations**, **Nos Services**, **Actualités**, **Profil**.
  - Pages **Nos Formations** et **Nos Services** uniformisées (bouton « Voir mes formations / Voir mes demandes » en haut, barre de recherche, filtres horizontaux à défilement automatique sans coche, grille 2 colonnes).
  - **Profil / Contact dynamique** (zéro donnée en dur) : coordonnées chargées depuis `/api/v1/config`, boutons **WhatsApp** et **Appeler**, écran **Modifier mon profil** (téléphone + mot de passe uniquement, nom/e-mail non modifiables).
  - **Actualités / Notifications / Messages** : badge non-lu sur la cloche d'Accueil et l'onglet Actualités, actualisation automatique toutes les 30 s, retrait du décompte après lecture, chat direct avec l'admin et cartes cliquables (liens externes webinaire, ouverture messagerie/sections).
  - **Cours & Ressources** (onglets *Leçons*, *Ressources*, *Exercices* + barre de progression réelle), **Quiz chronométré** (`MM:SS` + écran résultat) et **Mes certificats** (ouverture/téléchargement PDF).

### Vérifications effectuées

- Migrations locales appliquées jusqu'à `2026_12_02_120000_create_quizzes_and_certificates_tables`.
- Suite Laravel complète : **46 tests, 348 assertions réussis** ; PHP Pint **OK**.
- Suite Flutter complète : **15 tests widget réussis** ; `flutter analyze` **aucun souci**.

### Pas encore réalisé (voir `suivant.md`)

- Intégration d'un prestataire de paiement réel + enregistrement manuel des paiements sur place + paiement fractionné + paiement des services + duplicata payant.
- Sessions de visioconférence dédiées.
- Push notifications Firebase sur écran verrouillé (configuration client Flutter + clé serveur Alwaysdata).
- Pièces jointes aux demandes de services, mot de passe oublié et vérification d'e-mail.
- Site web vitrine public, Blog & FAQ, pages légales (CGU / Confidentialité).
- Rôle Super Admin / journal d'audit et signature de production Play Store / App Store.

La feuille de route détaillée des fonctionnalités restantes est maintenue dans [`suivant.md`](./suivant.md). Ne pas démarrer une étape sans la demande explicite de l'utilisateur.
