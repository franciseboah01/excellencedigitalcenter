# CAHIER DES CHARGES — CDC Excellence Digital Center V5

> **Projet :** Excellence Digital Center (EDC)
> **Version :** V5.0
> **Date de rédaction :** Juin 2026
> **Localisation :** Korhogo / Sirasso, Côte d'Ivoire
> **Contact :** WhatsApp +225 07 48 74 61 40
> **Slogan :** *Former • Créer • Réussir 🚀*

---

## Table des matières

1. [Vision & Objectifs stratégiques](#1-vision--objectifs-stratégiques)
2. [Étude de marché & Positionnement](#2-étude-de-marché--positionnement)
3. [Stack technique](#3-stack-technique)
4. [Base de données — Schéma relationnel](#4-base-de-données--schéma-relationnel)
5. [Architecture des rôles & permissions](#5-architecture-des-rôles--permissions)
6. [Modules fonctionnels détaillés](#6-modules-fonctionnels-détaillés)
7. [Application mobile Flutter — UX native](#7-application-mobile-flutter--ux-native)
8. [API REST — Ouverture vers le mobile](#8-api-rest--ouverture-vers-le-mobile)
9. [Interface utilisateur (UX/UI)](#9-interface-utilisateur-uxui)
10. [Tests & Assurance qualité](#10-tests--assurance-qualité)
11. [Sécurité & Conformité légale](#11-sécurité--conformité-légale)
12. [Gestion des erreurs & Logs](#12-gestion-des-erreurs--logs)
13. [SEO & Performance](#13-seo--performance)
14. [Plan de développement par phases](#14-plan-de-développement-par-phases)
15. [Budget prévisionnel](#15-budget-prévisionnel)
16. [Plan marketing & Communication](#16-plan-marketing--communication)
17. [Déploiement & Hébergement](#17-déploiement--hébergement)
18. [Plan de maintenance & Continuité](#18-plan-de-maintenance--continuité)
19. [Livrables finaux](#19-livrables-finaux)
20. [Glossaire & Acronymes](#20-glossaire--acronymes)

---

## 1. Vision & Objectifs stratégiques

### Mission

Devenir le centre de référence en formation et services digitaux dans le Nord de la Côte d'Ivoire, en offrant une expérience utilisateur fluide, professionnelle et accessible depuis un smartphone.

### Objectifs SMART

| Indicateur | Objectif | Délai |
|---|---|---|
| Clients actifs | 100 utilisateurs inscrits et vérifiés | 6 mois |
| Inscriptions formations | 50 inscriptions payées | 6 mois |
| Certificats délivrés | 30 certificats QCM validés | 6 mois |
| Chiffre d'affaires | 5 000 000 FCFA (services + formations) | 12 mois |
| Satisfaction client | Note moyenne ≥ 4,5 / 5 | 6 mois |
| Performance mobile | Temps de chargement < 2s (PageSpeed) | Dès le lancement |
| Téléchargements app | 200 installations Flutter (iOS + Android) | 6 mois après lancement app |

---

## 2. Étude de marché & Positionnement

### Analyse concurrentielle

| Concurrent | Forces | Faiblesses | Opportunité EDC |
|---|---|---|---|
| OpenClassrooms | Formations certifiantes reconnues | Pas de présence locale, prix élevés | Offrir des prix adaptés au marché ivoirien |
| TIC Formation (Abidjan) | Présence physique, réseau | Uniquement à Abidjan | Être présent à Korhogo + digital |
| Google Digital Garage | Contenu gratuit de qualité | Pas de certificat officiel reconnu | Certificats payants avec QR code de vérification |
| Centres locaux | Prix abordables | Pas de digital, pas de QCM/certification | Digitaliser la certification et le suivi |

### Cibles principales

| Cible | Tranche d'âge | Besoin principal |
|---|---|---|
| Jeunes diplômés | 18–30 ans | Compétences digitales pour l'emploi |
| Employés de bureau | 25–45 ans | Montée en compétences bureautiques |
| Entrepreneurs | 25–50 ans | Services digitaux (site web, marketing) |
| Étudiants | 17–25 ans | Compléments de formation pratique |

### Positionnement

> **Premier centre de formation digitale de proximité dans le Nord de la Côte d'Ivoire**, alliant plateforme web, application mobile native et accompagnement humain.

---

## 3. Stack technique

### Web (Backend + Frontend)

| Composant | Technologie | Justification |
|---|---|---|
| Backend | PHP 8.2 / Laravel 11 | Robustesse, sécurité, écosystème mature |
| Frontend | Blade + Alpine.js + Tailwind CSS | Performance, maintenabilité, UI réactive |
| Base de données | MySQL 8.0 | Relationnelle, fiable, adaptée au volume |
| Authentification | Laravel Breeze + Spatie Laravel Permission | Gestion fine des 4 niveaux de rôles |
| Gestion de fichiers | Laravel Storage + Spatie Media Library | URLs signées, organisation, sécurité |
| PDF | Barryvdh DomPDF | Certificats avec fond personnalisable, reçus |
| Images | Intervention Image (PHP) | Superposition logo/texte/QR code sur fond certificat |
| QR Code | simplesoftwareio/simple-qrcode | Génération QR code avec token unique |
| Graphiques | Chart.js | Dashboards admin et client |
| Paiements | Orange Money, MTN MoMo, Wave via PayDunya | Intégration simplifiée, gestion des webhooks |
| Queue & Jobs | Laravel Queues + Redis | Emails, notifications, génération PDF/image asynchrone |
| API Mobile | Laravel Sanctum | Tokens sécurisés pour l'app Flutter |
| Hébergement | VPS Hostinger (4 vCPU, 8 Go RAM) avec SSL | SSH, Laravel natif, contrôle total |

### Mobile (App Flutter)

| Composant | Technologie | Justification |
|---|---|---|
| Framework | Flutter (Dart) | Code unique iOS + Android, performance native |
| Communication | API Laravel Sanctum (tokens) | Compatible avec le backend existant |
| Stockage local | Shared Preferences / Hive | Tokens, préférences, cache ressources (offline first) |
| Notifications push | Firebase Cloud Messaging (FCM) | Alertes en temps réel |
| Visioconférence | WebView / SDK Zoom | Redirection vers les sessions en direct |

### Visioconférence

| Service | Mode d'intégration |
|---|---|
| Zoom | API Zoom (génération automatique de liens de réunion) |
| Microsoft Teams | Lien manuel ou via API Graph |
| Google Meet | Lien manuel (généré par l'enseignant) |
| Jitsi / BigBlueButton | Option open source hébergée sur le VPS |

---

## 4. Base de données — Schéma relationnel

### Tables principales

```
users                   — Tous les utilisateurs (4 rôles)
roles                   — Spatie : visiteur, client, enseignant, admin
permissions             — Spatie : permissions granulaires
role_has_permissions    — Pivot Spatie

categories              — Catégories de services (bureautique, design, web...)
services                — Services proposés (prix, icône, description)

modules                 — Niveaux généraux (Débutant, Intermédiaire, Avancé, Expert)
formations              — Formations (titre, prix, durée, image, module_id)
niveaux_formation       — Niveaux internes (Introduction, Développement, Perfectionnement)
inscriptions_formation  — Inscription client à une formation (statut, date_paiement)

ressources              — Fichiers pédagogiques (PDF, vidéo, lien, ebook)
qcms                    — Questionnaires créés par les enseignants
questions_qcm           — Questions liées à un QCM
reponses_qcm            — Réponses possibles par question (bonne/mauvaise)
sessions_qcm            — Passage d'un QCM par un apprenant (score, statut, durée)

certificats             — Certificats délivrés
                          Champs : id, numero_unique (token), parent_id (nullable),
                          user_id, formation_id, date_emission, downloaded_at (nullable),
                          duplicata (boolean), qr_code (string)

demandes_service        — Demandes clients (service_id, statut, timeline)
paiements               — Transactions globales (montant, moyen, transaction_id, statut, payable)
paiements_fractionnes   — Paiements par module (user_id, formation_id, module_id, montant_paye, date)

visioconferences        — Sessions en direct (formation_id, lien, date, durée, enseignant_id)
acces_visio             — Accès client à une session (user_id, visioconference_id, statut)

messages                — Messagerie interne (expéditeur, destinataire, contenu, lu)
notifications           — Notifications système (type, contenu, user_id, lu)

temoignages             — Avis clients (note, commentaire, validé)
articles                — Blog / Actualités (titre, contenu, slug, image)
faqs                    — Foire aux questions (question, réponse, catégorie)
mails_log               — Journal des emails envoyés
equipes                 — Membres de l'équipe EDC

configurations          — Paramètres système (clé, valeur, groupe)
                          Inclut : certificate_background_path, certificate_logo_path,
                          certificate_signature_path, certificate_title,
                          certificate_font_family, qcm_seuil, duplicata_prix,
                          formats_autorises, validite_certificat
```

### Relations clés

```
users → inscriptions_formation → formations → niveaux_formation → ressources
formations → qcms → questions_qcm → reponses_qcm
sessions_qcm → certificats (numero_unique, parent_id pour duplicatas)
users → demandes_service → services → paiements
users → paiements_fractionnes → formations → niveaux_formation
formations → visioconferences → acces_visio → users
```

### Traçabilité des certificats (token + parent_id)

| Type | numero_unique | parent_id |
|---|---|---|
| Original | `CERT-ABC123XYZ` | `null` |
| Duplicata 1 | `CERT-DUP001` | `CERT-ABC123XYZ` |
| Duplicata 2 | `CERT-DUP002` | `CERT-ABC123XYZ` |

### Indexation recommandée

- `users.email` (unique)
- `inscriptions_formation.user_id`, `inscriptions_formation.formation_id`
- `paiements.user_id`, `paiements.statut`, `paiements.transaction_id`
- `paiements_fractionnes.user_id`, `paiements_fractionnes.formation_id`, `paiements_fractionnes.module_id`
- `sessions_qcm.user_id`, `sessions_qcm.qcm_id`
- `certificats.numero_unique` (unique), `certificats.parent_id`, `certificats.user_id`
- `visioconferences.formation_id`, `visioconferences.date`

---

## 5. Architecture des rôles & permissions

### Vue d'ensemble

| Rôle | Espace | Permissions clés |
|---|---|---|
| **Visiteur** | Pages publiques + téléchargement app | `view_services`, `view_formations`, `view_blog` |
| **Client** | App mobile (principal) + dashboard web | `create_demande`, `view_own_formations`, `take_qcm`, `download_certificate`, `access_visio` |
| **Enseignant** | Dashboard enseignant (web) | `create_ressource`, `create_qcm`, `view_results`, `notify_apprenants`, `manage_visio` |
| **Administrateur** | Dashboard global (web) | `manage_users`, `manage_services`, `manage_payments`, `manage_config`, `manage_visio` |

### Détail par rôle

#### 1. Visiteur (non connecté)

- Page d'accueil : hero, services, formations, témoignages, équipe
- Pages : Services, Formations, Blog, FAQ, Contact, Mentions légales, Politique de confidentialité
- Page "Téléchargez l'application" (QR codes + liens stores)
- Bouton de téléchargement de l'app présent dans le header et le footer
- Inscription et connexion (avec vérification email)

#### 2. Client (inscrit et vérifié)

- **Expérience principale via l'app mobile Flutter**
- Dashboard avec statistiques (formations, certificats, progression modules)
- Catalogue des formations et inscriptions
- Accès aux ressources selon les modules payés
- Accès aux sessions de visioconférence (si paiement ≥ seuil configuré)
- Passage de QCMs avec minuteur
- Téléchargement de certificat (1 fois gratuit, format PDF/PNG/JPG au choix)
- Demande de duplicata payant avec paiement intégré
- Paiements en ligne : total ou fractionné par module
- Notifications push (mobile) + messagerie interne
- Gestion du profil

#### 3. Enseignant

- Dashboard avec statistiques (apprenants actifs, ressources, formations)
- Upload de ressources pédagogiques (PDF, vidéo, lien, ebook)
- Création de QCMs avec questions et réponses
- Consultation des résultats et scores des apprenants
- Création et gestion des sessions de visioconférence
- Envoi de notifications ciblées aux apprenants
- Messagerie interne

#### 4. Administrateur

- Dashboard global avec graphiques (inscriptions, revenus, certificats délivrés)
- Gestion des utilisateurs (clients, enseignants) : création, suspension, rôles
- CRUD : Services, Formations, Modules, Catégories
- Gestion des demandes de service (statuts, suivi, commentaires)
- Modération des témoignages (validation / suppression)
- Suivi complet des paiements (total + fractionné) + génération de reçus PDF
- Supervision des QCMs et des sessions d'examen
- Supervision et révocation des certificats + historique des duplicatas
- Gestion des visioconférences (création, accès, révocation)
- Blog, Articles, FAQ
- Configuration système complète (dont fond de certificat, logo, signature)
- Système d'emails : envoi individuel, par formation, diffusion globale
- Notifications groupées par rôle

---

## 6. Modules fonctionnels détaillés

### 6.1 Services & Demandes

- Catalogue organisé par catégories avec filtres (prix, popularité)
- Formulaire de demande : champs pré-remplis pour clients connectés, pièce jointe optionnelle
- **4 statuts :** `en_attente` → `en_cours` → `termine` / `annule`
- Timeline visuelle de progression avec dates et commentaires
- Paiement obligatoire avant validation définitive de la demande

### 6.2 Formations & Inscriptions

- Catalogue trié par modules (Débutant → Expert)
- Niveaux internes par formation (Introduction, Développement, Perfectionnement)
- Système de file d'attente si formation complète
- Inscription validée par l'administrateur
- Accès aux ressources débloqué après paiement (total ou fractionné par module)

### 6.3 Ressources pédagogiques

- **Types acceptés :** PDF, DOC, MP4, JPG, PNG (taille max : 50 Mo)
- **Protection :** URLs signées (validité : 30 minutes) + visionneuse intégrée (PDF.js web, visionneuse native Flutter)
- Organisation par formation et par niveau interne
- Contrôle d'accès : inscription validée + module correspondant payé
- Mode offline Flutter : ressources consultées mises en cache (Hive)

### 6.4 QCMs & Certification

#### Paramètres généraux

| Paramètre | Valeur |
|---|---|
| Réponses par question | 2 à 4 propositions (1 seule correcte) |
| Barème | Paramétrable (20, 50 ou 100 points) |
| Minuteur | Paramétrable par question |
| Seuil de réussite | Configurable par l'admin (ex : 70%) |
| Téléchargement certificat | 1 fois gratuit (PDF, PNG ou JPG au choix) |
| Duplicata | Payant — prix configurable par l'admin (ex : 1 000 FCFA) |
| QR code | Présent sur chaque certificat avec token unique et parent_id |

#### Workflow QCM

```
1. Enseignant crée le QCM et l'associe à une formation
2. Client passe le QCM avec minuteur (web ou app mobile)
3. Correction automatique à la fin du passage
4. Si score ≥ seuil → génération automatique du certificat PDF en arrière-plan
5. Le certificat apparaît dans le dashboard (web + app) avec choix du format
6. Téléchargement unique → flag downloaded_at enregistré
7. Si déjà téléchargé → bouton remplacé par "Demander un duplicata"
```

#### 6.4.1 Design du certificat — fond d'image personnalisable

**Objectif :** L'administrateur uploade une image de fond (diplôme officiel, trame EDC) sur laquelle sont superposées automatiquement toutes les informations du certificat.

**Workflow admin :**

```
1. Admin → Configuration → Certificats → "Fond du certificat"
2. Upload d'une image (JPG, PNG, WebP) — recommandé : 2480 × 3508 px (A4 paysage)
3. Image stockée via Spatie Media Library (tag : certificate_background)
4. Redimensionnement et optimisation automatiques
5. Fond appliqué à tous les certificats (originaux + duplicatas)
```

**Composition automatique du certificat (superposition) :**

| Élément | Position | Taille | Source |
|---|---|---|---|
| Logo EDC | Haut gauche (x: 5%, y: 5%) | 15% de la largeur | Uploadé dans Configuration |
| Titre "Certificat de formation" | Centre (x: 50%, y: 20%) | 40px | Texte fixe |
| Nom de l'apprenant | Centre (x: 50%, y: 35%) | 48px, gras | `user.name` |
| Formation + module | Centre (x: 50%, y: 45%) | 28px | `formation.title` + `niveau.title` |
| Date d'obtention | Centre (x: 50%, y: 55%) | 20px | `certificat.date_emission` |
| Numéro unique (token) | Bas gauche (x: 5%, y: 85%) | 16px | `certificat.numero_unique` |
| QR code | Bas droite (x: 85%, y: 75%) | 150 × 150 px | Généré dynamiquement |
| Mention "DUPLICATA" | Bas centre (x: 50%, y: 92%) | 18px, rouge | Si `duplicata = true` |
| Signature du directeur | Bas centre (x: 50%, y: 88%) | Image | Uploadée par admin (optionnel) |

**Technologies de génération :**

- **DomPDF** — génération PDF avec positionnement absolu
- **Intervention Image** — superposition pour PNG/JPG
- **simplesoftwareio/simple-qrcode** — génération QR code

**Fallback :** si aucune image de fond n'est uploadée, un fond gris clair avec motif géométrique EDC est utilisé par défaut.

#### 6.4.2 Formats de téléchargement

| Format | Usage | Délai de génération |
|---|---|---|
| PDF | Version officielle, imprimable | Immédiat |
| PNG | Partage réseaux sociaux, qualité maximale | Immédiat |
| JPG | Partage mobile, fichier léger | Immédiat |

Le client sélectionne le format **avant** de cliquer sur "Télécharger". Le fichier est généré à la volée.

#### 6.4.3 Contrôle du téléchargement unique

- **Flag :** `certificats.downloaded_at` (nullable → devient timestamp au 1er téléchargement)
- **Vérification :** avant chaque tentative, le système vérifie si `downloaded_at` est `null`
- **Si déjà téléchargé :** le bouton "Télécharger" est remplacé par "Demander un duplicata"

#### 6.4.4 QR code — structure et traçabilité

**Contenu encodé dans le QR code :**

```json
{
  "nom": "Kouassi Jean",
  "formation": "Développement Web",
  "module": "JavaScript",
  "date": "2026-06-27",
  "token": "CERT-ABC123XYZ",
  "parent_id": null,
  "duplicata": false
}
```

**Pour les duplicatas :** `parent_id` contient le token de l'original, `duplicata` passe à `true`, nouveau token unique généré.

#### 6.4.5 Workflow du duplicata payant

```
1. Client clique sur "Demander un duplicata"
2. Système affiche le prix (configurable admin, ex : 1 000 FCFA)
3. Client choisit le format (PDF, PNG ou JPG)
4. Paiement initié (Orange Money, MTN MoMo, Wave)
5. Paiement confirmé (webhook) → génération d'un nouveau certificat :
   - Nouveau token unique (ex : CERT-DUP001)
   - parent_id = token de l'original
   - duplicata = true
   - Mention "DUPLICATA" en rouge sur le fond
6. Disponible immédiatement au téléchargement
7. Chaque duplicata est traçable via parent_id
```

**Dashboard client :** "Original (téléchargé le 27/06/2026)" + "Duplicata ×2 (payants)"
**Dashboard admin :** historique complet (dates, montants, formats demandés)

### 6.5 Paiements

**Moyens disponibles :** Orange Money, MTN MoMo, Wave, Carte Visa/Mastercard (via PayDunya)

**Workflow de paiement :**

```
1. Client choisit : paiement total ou paiement par module
2. Redirection vers la page opérateur
3. API retourne un transaction_id
4. Webhook confirme le paiement → statut mis à jour : "payé"
5. Email de confirmation + reçu PDF envoyé automatiquement
6. Accès débloqué (toutes ressources ou module concerné)
```

**Gestion des échecs :** statut `echoue`, possibilité de réessayer depuis le dashboard.

### 6.6 Paiement fractionné

| Mode | Description |
|---|---|
| Paiement total | 100% payé → accès immédiat à toutes les ressources et visioconférences |
| Paiement par module | Paiement d'un ou plusieurs modules → accès aux ressources de ces modules uniquement |
| Paiement à la carte | Le client choisit exactement les modules qu'il veut payer |

**Exemple — Formation Web (100 000 FCFA) :**

```
Module 1 : HTML/CSS       — 30 000 FCFA → ressources module 1
Module 2 : JavaScript     — 30 000 FCFA → ressources module 2
Module 3 : PHP/MySQL      — 40 000 FCFA → ressources module 3
Paiement total            — 100 000 FCFA → accès complet + visioconférence
```

**Paramètres configurables (admin) :**

| Paramètre | Valeur par défaut |
|---|---|
| Fractionnement activé | Oui |
| Nombre minimum de modules pour fractionner | 2 |
| Seuil paiement pour accès visioconférence | 100% (configurable) |

### 6.7 Visioconférence

**Workflow d'accès :**

```
1. Client paie la formation (seuil configurable)
2. Enseignant ou admin crée la session de visioconférence
3. Lien envoyé via dashboard + email + notification push
4. Client clique → redirection vers la session
5. Lien expire après la session (durée configurable)
```

**Types de sessions :**

| Type | Description |
|---|---|
| Sessions programmées | Cours en direct à date fixe |
| Sessions individuelles | Séances avec un enseignant (payant en supplément) |
| Réunions de suivi | Point de progression avec les apprenants |

### 6.8 Messagerie interne

- Conversations privées entre utilisateurs (tous rôles confondus)
- Interface type chat avec bulles de messages
- Badge de messages non lus (cloche + compteur)
- Actualisation toutes les 30 secondes (polling — temps réel en V-next)

### 6.9 Notifications

- Système interne : cloche avec compteur dans le header
- Notification par email (Laravel Mail + file d'attente Redis)
- Notifications push via Firebase Cloud Messaging (app Flutter)
- **Envoi ciblé :** un utilisateur précis, tous les apprenants d'une formation, diffusion globale

### 6.10 Blog & FAQ

- Articles avec image, catégorie, auteur, slug, date de publication
- FAQ interactive en accordéon (Alpine.js), organisée par thème
- Barre de recherche globale avec suggestions

### 6.11 Configuration système

Interface par onglets :

| Onglet | Paramètres |
|---|---|
| Institution | Nom, logo, adresse, contact, réseaux sociaux |
| Stockage | Taille max upload, types autorisés, durée URLs signées |
| Sécurité | Rate limiting connexions, durée session |
| Certificats | Seuil QCM, prix duplicata, formats autorisés (PDF/PNG/JPG), validité, fond d'image, logo, signature |
| Paiements | Activation fractionnement, modules min, seuil accès visio |
| Visioconférence | Service par défaut, durée de validité des liens |

**Paramètres certificats (détail) :**

| Champ | Type | Défaut | Description |
|---|---|---|---|
| `qcm_seuil` | int | 70 | Pourcentage minimal pour valider le QCM |
| `duplicata_prix` | int | 1000 | Prix en FCFA d'un duplicata |
| `formats_autorises` | array | ['pdf','png','jpg'] | Formats disponibles |
| `validite_certificat` | int | 365 | Validité en jours |
| `certificate_background_path` | string | null | Chemin du fond uploadé |
| `certificate_logo_path` | string | null | Chemin du logo EDC |
| `certificate_signature_path` | string | null | Chemin de la signature (optionnel) |
| `certificate_title` | string | "Certificat de formation" | Titre affiché sur le certificat |
| `certificate_font_family` | string | "Arial" | Police du certificat |

### 6.12 Site web — Pages publiques & téléchargement de l'app

**Pages publiques disponibles sans authentification :**

| Page | Description |
|---|---|
| Accueil | Hero, services, formations, témoignages, équipe |
| Services | Catalogue des services avec filtres |
| Formations | Catalogue des formations avec détails |
| Blog | Articles et actualités |
| FAQ | Foire aux questions |
| Contact | Formulaire de contact et informations EDC |
| **Téléchargez l'app** | Page dédiée au téléchargement (QR codes + liens stores) |
| Mentions légales | Identité de l'éditeur, hébergeur |
| Politique de confidentialité | RGPD + loi ivoirienne |

**Bouton de téléchargement de l'app :**
- Présent dans le **header** (en haut à droite)
- Présent dans le **footer**
- Page dédiée `/telecharger-lapp`

**Page "Téléchargez l'application" :**

```
Titre        : "Excellence Digital Center — Partout avec vous"
Sous-titre   : "Accédez à vos formations, certificats et visioconférences
                depuis votre smartphone."

QR codes     : Android (Play Store) | iOS (App Store)
Boutons      : "Télécharger sur Google Play" | "Disponible sur l'App Store"
Captures     : 3–4 screenshots de l'app avec légendes
```

**Stratégie web vs mobile :**

> Le site web est un **site vitrine** enrichi. L'expérience client complète (paiement, QCM, certificat, visioconférence) se déroule dans l'**application Flutter**. Cette approche réduit la complexité web et garantit une expérience mobile optimale.

---

## 7. Application mobile Flutter — UX native

### Objectif

Offrir une expérience mobile native, rapide et intuitive pour accompagner le client de l'inscription à l'obtention du certificat, avec un minimum de friction.

### Écrans principaux

| Écran | Description |
|---|---|
| Splash Screen | Logo EDC + animation de chargement (3s) |
| Onboarding (3 slides) | Présentation des fonctionnalités clés avec illustrations |
| Authentification | Connexion / Inscription avec validation en temps réel |
| Dashboard | Formations en cours, certificats, notifications, progression |
| Catalogue formations | Liste avec filtres (module, prix, popularité) |
| Détail formation | Description, modules, prix (total / fractionné), bouton "S'inscrire" |
| Paiement mobile | Choix du moyen (Orange Money, MTN MoMo, Wave) + confirmation |
| Ressources | Liste des ressources des modules payés avec visionneuse intégrée |
| QCM | Passage avec minuteur visuel et progression par question |
| Résultat QCM | Score, seuil atteint ou non, animation succès/échec |
| Certificat | Aperçu du certificat, choix du format, bouton téléchargement unique |
| Duplicata | Bouton "Demander un duplicata" + paiement intégré |
| Visioconférence | Lien de session + WebView de la réunion |
| Profil | Gestion du compte, historique paiements, certificats |

### Micro-interactions clés

| Interaction | Effet |
|---|---|
| Bouton d'action | Animation de pulsation + feedback haptique |
| Téléchargement réussi | Animation de confettis + notification push locale |
| Échec QCM | Animation de secousse + message encourageant |
| Paiement validé | Badge vert + vibration + notification locale |
| Module débloqué | Animation "déverrouillage" + notification push FCM |

### Mode hors ligne (Offline First)

- Les certificats téléchargés restent accessibles sans connexion
- Les ressources consultées sont mises en cache (Hive)
- Le catalogue est chargé une fois et mis à jour en arrière-plan
- Les QCM commencés peuvent être repris si connexion coupée

### Calendrier de développement mobile

| Semaine | Tâches |
|---|---|
| 14 | Configuration Flutter + API Sanctum, authentification, onboarding, splash screen |
| 15 | Dashboard client, catalogue formations, détail formation, modules |
| 16 | Paiements mobiles (total + fractionné), gestion des ressources |
| 17 | QCM mobile avec minuteur natif, résultat, animation succès/échec |
| 18 | Certificat (fond personnalisé, formats PDF/PNG/JPG), contrôle téléchargement unique |
| 19 | Duplicata payant, paiement intégré, QR code, traçabilité parent_id |
| 20 | Notifications push FCM, visioconférence (WebView), partage certificat, mode offline |
| 21 | Tests UAT (5 utilisateurs réels sur 5 appareils), déploiement Play Store + App Store |

---

## 8. API REST — Ouverture vers le mobile

### Objectif

Alimenter l'application Flutter et ouvrir la plateforme à des intégrations partenaires, via **Laravel Sanctum**.

### Endpoints prévus (Phase 2)

| Endpoint | Méthode | Description |
|---|---|---|
| `/api/v1/formations` | GET | Liste des formations disponibles |
| `/api/v1/formations/{id}/modules` | GET | Modules d'une formation avec statut de paiement |
| `/api/v1/services` | GET | Liste des services |
| `/api/v1/certificats/verify/{code}` | GET | Vérification publique d'un certificat |
| `/api/v1/certificats/{id}/download` | POST | Téléchargement (format: pdf/png/jpg) |
| `/api/v1/certificats/{id}/duplicata` | POST | Demande de duplicata payant |
| `/api/v1/auth/login` | POST | Connexion utilisateur |
| `/api/v1/auth/register` | POST | Inscription utilisateur |
| `/api/v1/demandes` | POST | Soumettre une demande de service |
| `/api/v1/notifications` | GET | Notifications de l'utilisateur connecté |
| `/api/v1/paiements/fractionne` | POST | Initier un paiement partiel (module) |
| `/api/v1/visioconferences` | GET | Sessions disponibles pour l'utilisateur |

### Sécurité API

- Tokens Sanctum avec expiration configurable
- Rate limiting (60 requêtes / minute par token)
- CORS configuré (origines autorisées uniquement)
- Validation stricte des entrées sur chaque endpoint

---

## 9. Interface utilisateur (UX/UI)

### Design System — "Tech Crépusculaire"

| Token | Valeur |
|---|---|
| Fond principal | `#0f0f1a` |
| Fond secondaire | `#1a1a2e` |
| Accent primaire | `#6c63ff` (violet) |
| Accent secondaire | `#00d4ff` (cyan) |
| Texte principal | `#e2e8f0` |
| Texte secondaire | `#94a3b8` |
| Succès | `#10b981` |
| Erreur | `#ef4444` |
| Avertissement | `#f59e0b` |

### Composants clés

- Cartes avec effet **glassmorphism** (`backdrop-filter: blur`)
- Boutons avec effet **glow** sur hover
- Badges de statut colorés (`en_attente`, `en_cours`, `terminé`, `annulé`)
- Barre de progression des modules payés
- Sidebar admin **rétractable**
- Menu sticky avec effet de **blur** au scroll
- Transitions CSS fluides (`transition-all duration-300`)

### Responsive

- **Mobile-first** (breakpoint de base : 360px)
- Adaptatif : smartphone → tablette → desktop
- Navigation mobile : bottom nav bar pour les espaces connectés
- Accessibilité : contraste suffisant, balises ARIA, navigation clavier

### Parcours utilisateur (User Journey)

**Inscription + paiement fractionné (app mobile) :**

```
Splash → Onboarding → Inscription → Dashboard
→ Catalogue → Détail formation → Choisir modules
→ Paiement partiel (Orange Money) → Module débloqué (animation)
→ Ressources → QCM → Score ≥ seuil → Certificat généré
→ Choisir format (PDF/PNG/JPG) → Téléchargement unique
```

**Duplicata depuis l'app :**

```
Dashboard → Mes certificats → "Déjà téléchargé"
→ "Demander un duplicata" → Choisir format
→ Paiement (1 000 FCFA) → Duplicata avec mention rouge généré
→ Téléchargement disponible
```

**Participation à une visioconférence :**

```
Dashboard → Mes formations → Session en direct disponible
→ Vérification accès (paiement seuil) → Rejoindre (WebView Zoom / Meet)
```

**Demande de service (web) :**

```
Page services → Sélection service → Formulaire demande
→ Paiement → Suivi statut (dashboard) → Service terminé → Avis client
```

---

## 10. Tests & Assurance qualité

### Stratégie de test

| Type de test | Outil | Couverture |
|---|---|---|
| Tests unitaires | PHPUnit / Pest | Modèles, services, helpers, génération certificat |
| Tests fonctionnels | PHPUnit / Pest | Routes, contrôleurs, middleware |
| Tests de navigation | Laravel Dusk | Parcours utilisateur (inscription, paiement, certificat) |
| Tests API | Postman / Pest HTTP | Endpoints API (Sanctum, paiements, certificats, visio) |
| Tests mobiles | Flutter Test | Composants UI, flux QCM, téléchargement certificat |
| Tests de performance | K6 | Charge (100 utilisateurs simultanés) |
| Tests de sécurité | OWASP ZAP | Vulnérabilités (XSS, SQL Injection, CSRF) |

### Workflow de test

```
Pull Request → Tests unitaires (CI) → Tests fonctionnels
→ Tests API (Postman) → Revue de code → Déploiement staging
→ Tests E2E (Dusk) → Tests mobiles Flutter → Validation UAT → Production
```

### Critères de validation

- Couverture de code backend : ≥ 80%
- Temps de réponse API moyen : < 300 ms
- Aucune erreur critique en staging
- Validation avec 5 utilisateurs réels sur 5 appareils différents (UAT)

---

## 11. Sécurité & Conformité légale

### Mesures de sécurité

| Mesure | Détail |
|---|---|
| Authentification | Vérification email obligatoire à l'inscription |
| 2FA | Optionnelle pour les administrateurs (Phase 3) |
| Rôles & permissions | Spatie Laravel Permission |
| Middleware | Protection par rôle sur toutes les routes privées |
| CSRF | Activé sur tous les formulaires web |
| Validation | `FormRequest` Laravel sur toutes les entrées |
| Rate Limiting | 5 tentatives de connexion par minute (web + API) |
| Fichiers privés | URLs signées (validité configurable) |
| Certificats | Token unique non réutilisable, parent_id traçable |
| Données sensibles | Chiffrement des tokens (`Crypt`) |
| Logs critiques | Connexions admin, paiements, téléchargements certificats |
| SSL | Let's Encrypt, redirection HTTPS forcée |
| Liens visio | Expiration automatique après la session |

### Conformité légale

**RGPD :**
- Consentement explicite pour la collecte des données
- Droit d'accès, de rectification et d'effacement
- Politique de confidentialité accessible depuis toutes les pages
- Durée de conservation : 2 ans (sauf obligations légales)

**Loi ivoirienne n° 2013-450 du 19 juin 2013 :**
- Déclaration à la Commission de l'Informatique et des Libertés (CIL)

**Pages légales obligatoires :**
1. Mentions légales
2. Conditions Générales d'Utilisation (CGU)
3. Politique de confidentialité
4. Politique des cookies

---

## 12. Gestion des erreurs & Logs

- **Sentry** : surveillance des exceptions non capturées en production (web + API)
- **Logs personnalisés** : échecs de paiement, échecs de génération de certificat, liens visio expirés, duplicatas refusés
- **Notification admin** : email automatique en cas d'erreur critique
- **Table `mails_log`** : historique complet des emails envoyés
- **Pages d'erreur personnalisées** : 404, 403, 500 au design EDC

---

## 13. SEO & Performance

### SEO

- Balises `<meta>` dynamiques par page (titre, description, Open Graph)
- URLs propres et lisibles : `/formations/{slug}`, `/articles/{slug}`
- `sitemap.xml` auto-généré (`spatie/laravel-sitemap`)
- `robots.txt` configuré
- Structure HTML sémantique (`h1`, `h2`, `article`, `nav`...)

### Performance

- **Cache Laravel** : catalogue formations, configurations système
- **Compression Gzip** : activée côté serveur (Nginx)
- **Images** : format WebP, lazy loading natif (`loading="lazy"`)
- **Queue Redis** : emails, PDF et images certificats générés en arrière-plan
- **CDN** : assets CSS/JS (build Vite)
- **Google Analytics 4** : intégré sur le site vitrine

---

## 14. Plan de développement par phases

### Phase 1 — MVP Web (Semaines 1–4)

> *Objectif : site vitrine fonctionnel et publiable*

- [ ] Installation Laravel 11, configuration environnement
- [ ] Migrations + Seeders (utilisateurs fictifs, rôles, permissions)
- [ ] Authentification (Breeze + Spatie + vérification email)
- [ ] Site vitrine : accueil, services, formations, blog, FAQ, contact
- [ ] Page "Téléchargez l'application" (header + footer + page dédiée)
- [ ] CRUD Services + Catégories (admin)
- [ ] CRUD Formations + Modules (admin)
- [ ] Demandes de service (public + dashboard client)
- [ ] Blog & FAQ (admin CRUD + affichage public)
- [ ] Thème "Tech Crépusculaire" complet (Tailwind)

### Phase 2 — Monétisation & Formation (Semaines 5–9)

> *Objectif : paiements et formations opérationnels*

- [ ] Intégration paiements PayDunya (total — sandbox → production)
- [ ] Paiement fractionné par module (`paiements_fractionnes`)
- [ ] Ressources pédagogiques (upload sécurisé + URLs signées + visionneuse)
- [ ] Système QCM complet (création enseignant + passage client + correction auto)
- [ ] Génération de certificats PDF/PNG/JPG (DomPDF + Intervention Image)
- [ ] Fond de certificat personnalisable (upload admin + superposition)
- [ ] QR code avec token unique + parent_id (simplesoftwareio/simple-qrcode)
- [ ] Contrôle téléchargement unique (`downloaded_at`)
- [ ] Duplicata payant avec paiement intégré
- [ ] Notifications système (interne + email)
- [ ] Dashboard client avec statistiques et barre de progression modules
- [ ] Dashboard admin avec graphiques (Chart.js)
- [ ] API REST v1 (Laravel Sanctum — endpoints de base)

### Phase 3 — Expérience avancée (Semaines 10–13)

> *Objectif : visioconférence, messagerie, SEO*

- [ ] Visioconférence (intégration Zoom / Meet, gestion des liens)
- [ ] Messagerie interne (conversations privées + badge non lus)
- [ ] 2FA admin (Google Authenticator)
- [ ] SEO avancé (sitemap, Open Graph, balises dynamiques)
- [ ] Configuration système par onglets (admin) — dont certificats
- [ ] Recherche globale avec autocomplétion
- [ ] Optimisations performance (cache, WebP, lazy loading)
- [ ] Tests automatisés (PHPUnit/Pest + Laravel Dusk)
- [ ] Tests de charge (K6)
- [ ] UAT web avec 5 utilisateurs réels

### Phase 4 — Application Mobile Flutter (Semaines 14–21)

> *Objectif : app native iOS + Android avec expérience premium*

- [ ] Configuration Flutter + connexion API Laravel Sanctum
- [ ] Authentification mobile, splash screen, onboarding (3 slides)
- [ ] Dashboard client mobile + catalogue formations avec filtres
- [ ] Paiements mobiles (total + fractionné), micro-interactions
- [ ] Accès aux ressources (URLs signées), mode offline (Hive)
- [ ] QCM mobile avec minuteur natif, animations succès/échec
- [ ] Certificat (fond personnalisé, formats PDF/PNG/JPG, téléchargement unique)
- [ ] Duplicata payant, paiement intégré, QR code, traçabilité parent_id
- [ ] Visioconférence mobile (WebView Zoom / Meet)
- [ ] Notifications push Firebase (FCM)
- [ ] Tests UAT (5 utilisateurs réels, 5 appareils)
- [ ] Déploiement Play Store + App Store

---

## 15. Budget prévisionnel

### Développement web

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Développement backend (Laravel) | 3 000 000 | 120h × 25 000 FCFA/h |
| Développement frontend (Tailwind) | 1 500 000 | 60h × 25 000 FCFA/h |
| Intégration paiements (total + fractionné) | 500 000 | PayDunya, Orange Money API |
| Intégration visioconférence | 500 000 | API Zoom / Teams, gestion des liens |
| Design UI/UX | 500 000 | Maquettes, composants |
| Système certificats personnalisables | 500 000 | Fond, logo, QR code, PDF/PNG/JPG, superposition |
| Tests & QA web | 500 000 | Tests automatisés, UAT |
| **Sous-total web** | **7 000 000** | |

### Développement mobile Flutter

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Développement Flutter (UX + UI + micro-interactions) | 3 500 000 | Parcours complet, animations, offline first |
| Système certificats mobile (QR code, token, parent_id) | 500 000 | Génération, traçabilité, formats |
| Duplicata payant + paiement intégré | 500 000 | Workflow duplicata, historique |
| Intégration API + Firebase (FCM) | 500 000 | Sanctum, notifications push |
| Tests mobiles + UAT (5 appareils) | 300 000 | Android + iOS |
| **Sous-total mobile** | **5 300 000** | |

### Infrastructure annuelle

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| VPS (4 vCPU, 8 Go RAM) | 240 000 | 20 000 FCFA/mois |
| Nom de domaine (.ci) | 15 000 | 1 an |
| Sauvegardes (stockage distant) | 60 000 | 5 000 FCFA/mois |
| Compte développeur Play Store | 15 000 | Unique (25 USD) |
| Compte développeur App Store | 50 000 | Annuel (99 USD) |
| **Sous-total infrastructure** | **380 000** | |

### Maintenance mensuelle

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Mises à jour de sécurité | 50 000 | 2h × 25 000 FCFA |
| Support technique | 100 000 | 4h × 25 000 FCFA |
| **Total mensuel** | **150 000** | |

### Récapitulatif 1ère année

| Poste | Montant (FCFA) |
|---|---|
| Développement web | 7 000 000 |
| Développement mobile | 5 300 000 |
| Infrastructure (1 an) | 380 000 |
| Maintenance (1 an) | 1 800 000 |
| **Budget total 1ère année** | **14 480 000** |

---

## 16. Plan marketing & Communication

### Avant le lancement (M-1)

| Action | Détail | Budget (FCFA) |
|---|---|---|
| Page d'attente | Landing page avec formulaire d'inscription anticipée | Gratuit |
| Réseaux sociaux | Création Facebook, LinkedIn, WhatsApp Business | Gratuit |
| Teaser vidéo | Vidéo 30s de présentation des services EDC | 100 000 |
| Partenariats locaux | Université de Korhogo, lycées, mairie | Gratuit |

### Au lancement (M+0)

| Action | Détail | Budget (FCFA) |
|---|---|---|
| Offre de lancement | -20% sur la première formation | Gratuit |
| Publicité Facebook | 500 000 impressions dans le Nord CI | 300 000 |
| Flyers et affiches | Distribution à Korhogo et Sirasso | 150 000 |

### Après le lancement (M+1 à M+6)

| Action | Détail | Budget (FCFA) |
|---|---|---|
| Newsletter mensuelle | Envoi aux inscrits (offres, nouveautés) | Gratuit |
| TikTok / Reels | Vidéos courtes sur les formations | 50 000 |
| Programme de parrainage | 10% de réduction pour le parrain | Gratuit |
| Témoignages vidéo | Clients satisfaits filmés | 100 000 |
| Promotion app mobile | Bannières + réseaux sociaux "Téléchargez l'app !" | 100 000 |

### Indicateurs de suivi marketing

- **Trafic :** visiteurs uniques (Google Analytics 4)
- **Taux de conversion :** inscriptions / visiteurs
- **Installations app :** téléchargements Play Store / App Store
- **CAC :** coût d'acquisition client
- **ROI :** retour sur investissement des campagnes

---

## 17. Déploiement & Hébergement

### Environnements

| Environnement | Outil | Usage |
|---|---|---|
| Développement local | Laravel Herd / Valet | Développement quotidien |
| Staging | Sous-domaine VPS (`staging.edc.ci`) | Tests avant mise en production |
| Production | VPS Hostinger (4 vCPU, 8 Go RAM) | Site live |
| App mobile | Play Store + App Store | Distribution app Flutter |

### Stack serveur production

```
Système       : Ubuntu 22.04 LTS
Serveur web   : Nginx
PHP           : PHP 8.2-FPM
Base données  : MySQL 8.0
Cache / Queue : Redis
SSL           : Let's Encrypt (Certbot)
Supervision   : Uptime Robot (monitoring 24/7)
Sauvegardes   : Quotidiennes (mysqldump + fichiers → stockage distant)
```

### Commandes de déploiement web

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

---

## 18. Plan de maintenance & Continuité

### Calendrier de maintenance

| Fréquence | Action | Responsable |
|---|---|---|
| Quotidienne | Vérification logs (Sentry, Uptime Robot) | Équipe technique |
| Hebdomadaire | Mise à jour des dépendances (composer, npm, Flutter) | Développeur |
| Mensuelle | Revue de sécurité, rotation des clés API | Admin système |
| Trimestrielle | Sauvegarde complète, test de restauration, mise à jour stores | Admin système |
| Annuelle | Renouvellement domaine, audit de sécurité, renouvellement App Store | Direction EDC |

### Plan de continuité

- **Backup :** sauvegardes quotidiennes avec 30 jours de rétention
- **Restauration :** procédure documentée, objectif < 2 heures
- **Transfert :** documentation complète pour reprise par une autre équipe

---

## 19. Livrables finaux

| Livrable | Description |
|---|---|
| **Code source web** | Dépôt Git (GitHub/GitLab) Laravel avec README complet |
| **Code source mobile** | Dépôt Git Flutter (iOS + Android) avec README |
| **Base de données** | Migrations + Seeders (10 utilisateurs fictifs, rôles variés) |
| **Guide d'installation** | Étape par étape (dev local + production + app mobile) |
| **Documentation technique** | Architecture, routes, services, scheduling, API REST, certificats |
| **Guide administrateur** | Manuel EDC : utilisateurs, formations, paiements, QCM, certificats, visio |
| **Guide client** | PDF + vidéo YouTube : inscription, paiement, certificat, duplicata, app |
| **Guide enseignant** | PDF + vidéo YouTube : ressources, QCM, visioconférence |
| **FAQ avancée** | Page web interactive (tous utilisateurs) |
| **Assets design** | Variables CSS, composants Tailwind + thème Flutter + fond certificat par défaut |

---

## 20. Glossaire & Acronymes

### Glossaire technique

| Terme | Définition |
|---|---|
| API | Interface de programmation permettant la communication entre applications |
| CDN | Réseau de diffusion de contenu (accélère la livraison des assets) |
| CSRF | Protection contre les requêtes intersites forgées |
| Duplicata | Copie payante d'un certificat déjà téléchargé, avec nouveau token et mention "DUPLICATA" |
| FCM | Firebase Cloud Messaging — service de notifications push Google |
| Flutter | Framework Google pour créer des apps mobiles natives iOS et Android |
| Hive | Base de données clé/valeur locale pour Flutter (cache offline) |
| Intervention Image | Bibliothèque PHP pour la superposition d'images (génération PNG/JPG certificat) |
| Offline First | Stratégie mobile : l'app fonctionne sans connexion grâce au cache local |
| parent_id | Référence au token du certificat original dans un duplicata |
| Paiement fractionné | Paiement d'une formation module par module plutôt qu'en totalité |
| Queue | File d'attente pour l'exécution de tâches en arrière-plan |
| Sanctum | Package Laravel pour l'authentification légère par token |
| Slug | Version URL d'un titre (ex : "ma-formation" pour "Ma Formation") |
| Seeder | Script de peuplement initial de la base de données |
| Token | Identifiant unique non devinable (ex : CERT-ABC123XYZ) |
| UAT | Tests d'acceptation utilisateur (validation avec de vrais utilisateurs) |
| URL signée | Lien temporaire sécurisé donnant accès à un fichier privé |
| Visioconférence | Session de cours en direct via Zoom, Meet ou outil open source |
| Webhook | Notification automatique envoyée par un service externe lors d'un événement |

### Acronymes

| Acronyme | Signification |
|---|---|
| EDC | Excellence Digital Center |
| CDC | Cahier des Charges |
| CIL | Commission de l'Informatique et des Libertés (Côte d'Ivoire) |
| FCFA | Franc CFA (monnaie de l'Afrique de l'Ouest) |
| FCM | Firebase Cloud Messaging |
| MVP | Produit Minimum Viable |
| QCM | Questionnaire à Choix Multiples |
| RGPD | Règlement Général sur la Protection des Données |
| SMART | Spécifique, Mesurable, Atteignable, Réaliste, Temporel |
| SSL | Couche de connexion sécurisée (protocole HTTPS) |
| UAT | User Acceptance Testing |
| VPS | Serveur Privé Virtuel |

---

## Historique des versions

| Version | Date | Modifications principales |
|---|---|---|
| V1.0 | Mai 2026 | Rédaction initiale du périmètre fonctionnel |
| V2.0 | Juin 2026 | KPIs SMART, phasing, paiements API, sécurité renforcée, SEO, déploiement |
| V3.0 | Juin 2026 | Étude de marché, budget, marketing, maintenance, conformité légale, tests, API REST, glossaire |
| V4.0 | Juin 2026 | App mobile Flutter, visioconférence, paiement fractionné, Phase 4, budget 12 980 000 FCFA |
| V5.0 | Juin 2026 | UX Flutter détaillée (onboarding, micro-interactions, offline first), certificat personnalisable (fond image, logo, signature, superposition), formats PDF/PNG/JPG, téléchargement unique, duplicata payant (parent_id, token), page téléchargement app, site web vitrine, budget 14 480 000 FCFA |

---

*Excellence Digital Center — Korhogo / Sirasso, Côte d'Ivoire*
*WhatsApp : +225 07 48 74 61 40*
*Former • Créer • Réussir 🚀*
