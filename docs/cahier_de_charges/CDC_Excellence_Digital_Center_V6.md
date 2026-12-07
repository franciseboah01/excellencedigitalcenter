# CAHIER DES CHARGES — CDC Excellence Digital Center V6

> **Projet :** Excellence Digital Center (EDC)
> **Version :** V6.0 — Version réaliste et allégée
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
7. [Application mobile Flutter](#7-application-mobile-flutter)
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
| Téléchargements app | 200 installations Flutter (iOS + Android) | 6 mois après lancement |

---

## 2. Étude de marché & Positionnement

### Analyse concurrentielle

| Concurrent | Forces | Faiblesses | Opportunité EDC |
|---|---|---|---|
| OpenClassrooms | Formations certifiantes reconnues | Pas de présence locale, prix élevés | Prix adaptés au marché ivoirien |
| TIC Formation (Abidjan) | Présence physique, réseau | Uniquement à Abidjan | Présence à Korhogo + digital |
| Google Digital Garage | Contenu gratuit de qualité | Pas de certificat officiel | Certificats payants avec QR code |
| Centres locaux | Prix abordables | Pas de digital, pas de certification | Digitaliser la certification |

### Cibles principales

| Cible | Tranche d'âge | Besoin principal |
|---|---|---|
| Jeunes diplômés | 18–30 ans | Compétences digitales pour l'emploi |
| Employés de bureau | 25–45 ans | Montée en compétences bureautiques |
| Entrepreneurs | 25–50 ans | Services digitaux (site web, marketing) |
| Étudiants | 17–25 ans | Compléments de formation pratique |

### Positionnement

> **Premier centre de formation digitale de proximité dans le Nord de la Côte d'Ivoire**, alliant plateforme web, application mobile et accompagnement humain.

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
| QR Code | simplesoftwareio/simple-qrcode | Token unique sur certificat |
| Graphiques | Chart.js | Dashboards admin et client |
| Paiements | Orange Money, MTN MoMo, Wave via PayDunya | Intégration simplifiée, webhooks |
| Queue & Jobs | Laravel Queues (driver database) | Emails, notifications, génération PDF |
| API Mobile | Laravel Sanctum | Tokens sécurisés pour l'app Flutter |
| Hébergement | VPS Hostinger (4 vCPU, 8 Go RAM) avec SSL | SSH, Laravel natif, contrôle total |

> **Note :** Redis remplacé par le driver `database` pour les queues — plus simple à déployer sur VPS sans configuration supplémentaire.

### Mobile (App Flutter)

| Composant | Technologie | Justification |
|---|---|---|
| Framework | Flutter (Dart) | Code unique iOS + Android, performance native |
| Communication | API Laravel Sanctum (tokens) | Compatible avec le backend existant |
| Stockage local | Shared Preferences | Sauvegarde du token de connexion uniquement |
| Notifications push | Firebase Cloud Messaging (FCM) | Alertes en temps réel |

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
                          Champs clés :
                          - numero_unique  (string, token ex: CERT-ABC123)
                          - parent_id      (string nullable, token de l'original)
                          - user_id        (int)
                          - formation_id   (int)
                          - date_emission  (datetime)
                          - downloaded_at  (datetime nullable — téléchargement unique)
                          - duplicata      (boolean)
                          - qr_code        (string — URL de vérification)

demandes_service        — Demandes clients (service_id, statut, timeline)
paiements               — Transactions (montant, moyen, transaction_id, statut, payable)
paiements_fractionnes   — Paiements par module (user_id, formation_id, module_id, montant, date)

visioconferences        — Sessions planifiées
                          Champs clés :
                          - formation_id   (int)
                          - enseignant_id  (int)
                          - lien           (string — URL Zoom/Meet/Teams collée)
                          - date_session   (datetime)
                          - description    (text nullable)

messages                — Messagerie interne (expéditeur, destinataire, contenu, lu)
notifications           — Notifications système (type, contenu, user_id, lu)
temoignages             — Avis clients (note, commentaire, validé)
articles                — Blog / Actualités (titre, contenu, slug, image)
faqs                    — Foire aux questions (question, réponse, catégorie)
configurations          — Paramètres système (clé, valeur, groupe)
                          Inclut : certificate_background_path, certificate_logo_path,
                          certificate_signature_path, certificate_title,
                          qcm_seuil, duplicata_prix, validite_certificat
mails_log               — Journal des emails envoyés
equipes                 — Membres de l'équipe EDC
jobs                    — File d'attente Laravel (driver database)
```

### Relations clés

```
users → inscriptions_formation → formations → niveaux_formation → ressources
formations → qcms → questions_qcm → reponses_qcm
sessions_qcm → certificats (numero_unique + parent_id pour duplicatas)
users → demandes_service → services → paiements
users → paiements_fractionnes → niveaux_formation
formations → visioconferences → notifications → users
```

### Traçabilité des certificats

| Type | numero_unique | parent_id |
|---|---|---|
| Original | `CERT-ABC123XYZ` | `null` |
| Duplicata 1 | `CERT-DUP001` | `CERT-ABC123XYZ` |
| Duplicata 2 | `CERT-DUP002` | `CERT-ABC123XYZ` |

### Indexation recommandée

- `users.email` (unique)
- `inscriptions_formation.user_id`, `inscriptions_formation.formation_id`
- `paiements.user_id`, `paiements.statut`, `paiements.transaction_id`
- `paiements_fractionnes.user_id`, `paiements_fractionnes.formation_id`
- `sessions_qcm.user_id`, `sessions_qcm.qcm_id`
- `certificats.numero_unique` (unique), `certificats.parent_id`
- `visioconferences.formation_id`, `visioconferences.date_session`

---

## 5. Architecture des rôles & permissions

### Vue d'ensemble

| Rôle | Espace | Permissions clés |
|---|---|---|
| **Visiteur** | Pages publiques + page téléchargement app | `view_services`, `view_formations`, `view_blog` |
| **Client** | App mobile (principal) + dashboard web | `create_demande`, `view_own_formations`, `take_qcm`, `download_certificate` |
| **Enseignant** | Dashboard enseignant (web) | `create_ressource`, `create_qcm`, `view_results`, `manage_visio` |
| **Administrateur** | Dashboard global (web) | `manage_users`, `manage_services`, `manage_payments`, `manage_config` |

### Détail par rôle

#### 1. Visiteur (non connecté)

- Page d'accueil : hero, services, formations, témoignages, équipe
- Pages : Services, Formations, Blog, FAQ, Contact, Mentions légales
- Page "Téléchargez l'application" (QR codes Play Store + App Store)
- Bouton téléchargement app dans le header et le footer
- Inscription et connexion (avec vérification email)

#### 2. Client (inscrit et vérifié)

- **Expérience principale via l'app mobile Flutter**
- Dashboard : formations en cours, certificats, progression modules
- Catalogue des formations et inscriptions
- Accès aux ressources selon les modules payés
- Réception du lien de visioconférence via notification interne + email
- Passage de QCMs avec minuteur
- Téléchargement de certificat PDF (1 fois gratuit)
- Demande de duplicata payant
- Paiements : total ou fractionné par module
- Messagerie interne
- Notifications système + push mobile (FCM)
- Gestion du profil

#### 3. Enseignant

- Dashboard avec statistiques (apprenants actifs, ressources, formations)
- Upload de ressources pédagogiques (PDF, vidéo, lien, ebook)
- Création de QCMs avec questions et réponses
- Consultation des résultats et scores des apprenants
- Création de sessions visio : coller un lien Zoom/Meet + date + description
- Envoi de notifications aux apprenants (lien visio + rappels)
- Messagerie interne

#### 4. Administrateur

- Dashboard global avec graphiques (inscriptions, revenus, certificats)
- Gestion des utilisateurs : création, suspension, rôles
- CRUD : Services, Formations, Modules, Catégories
- Gestion des demandes de service (statuts, suivi, commentaires)
- Modération des témoignages
- Suivi des paiements (total + fractionné) + reçus PDF
- Supervision des QCMs, sessions et certificats
- Historique des duplicatas
- Blog, Articles, FAQ
- Configuration système complète
- Emails : individuel, par formation, diffusion globale
- Notifications groupées par rôle

---

## 6. Modules fonctionnels détaillés

### 6.1 Services & Demandes

- Catalogue organisé par catégories
- Formulaire de demande : champs pré-remplis pour clients connectés, pièce jointe optionnelle
- **4 statuts :** `en_attente` → `en_cours` → `termine` / `annule`
- Timeline visuelle de progression
- Paiement obligatoire avant validation définitive

### 6.2 Formations & Inscriptions

- Catalogue trié par modules (Débutant → Expert)
- Niveaux internes par formation (Introduction, Développement, Perfectionnement)
- Formation complète → afficher "Complet — Contactez-nous sur WhatsApp"
- Inscription validée par l'administrateur
- Accès aux ressources débloqué après paiement (total ou module concerné)

### 6.3 Ressources pédagogiques

- **Types acceptés :** PDF, DOC, MP4, JPG, PNG (taille max : 50 Mo)
- **Protection :** URLs signées (validité : 30 minutes) + visionneuse PDF (PDF.js)
- Organisation par formation et par niveau interne
- Contrôle d'accès : inscription validée + module payé

### 6.4 QCMs & Certification

#### Paramètres généraux

| Paramètre | Valeur |
|---|---|
| Réponses par question | 2 à 4 propositions (1 seule correcte) |
| Barème | Paramétrable (20, 50 ou 100 points) |
| Minuteur | Paramétrable par question |
| Seuil de réussite | Configurable par l'admin (ex : 70%) |
| Format certificat | PDF uniquement |
| Téléchargement | 1 fois gratuit |
| Duplicata | Payant — prix configurable (ex : 1 000 FCFA) |
| QR code | Token unique sur chaque certificat |

#### Workflow QCM

```
1. Enseignant crée le QCM et l'associe à une formation
2. Client passe le QCM avec minuteur (web ou app)
3. Correction automatique à la fin
4. Si score ≥ seuil → génération certificat PDF en arrière-plan (queue)
5. Certificat disponible dans le dashboard + app
6. Client clique "Télécharger" → downloaded_at enregistré
7. Si déjà téléchargé → bouton remplacé par "Demander un duplicata"
```

#### 6.4.1 Design du certificat — fond personnalisable

L'admin uploade une image de fond (A4 paysage, JPG/PNG/WebP) sur laquelle DomPDF superpose automatiquement les informations.

**Composition du certificat :**

| Élément | Position | Source |
|---|---|---|
| Logo EDC | Haut gauche | Uploadé dans Configuration |
| Titre "Certificat de formation" | Centre haut | Texte configurable |
| Nom de l'apprenant | Centre | `user.name` |
| Formation + module | Centre | `formation.title` + `niveau.title` |
| Date d'obtention | Centre bas | `certificat.date_emission` |
| Numéro unique (token) | Bas gauche | `certificat.numero_unique` |
| QR code | Bas droite | Généré via simple-qrcode |
| Mention "DUPLICATA" | Bas centre, rouge | Si `duplicata = true` |
| Signature (optionnel) | Bas centre | Image uploadée par admin |

**Fallback :** fond gris clair avec motif géométrique EDC si aucune image uploadée.

#### 6.4.2 Contrôle du téléchargement unique

- `certificats.downloaded_at` : `null` → devient timestamp au 1er téléchargement
- Avant chaque tentative : vérification si `downloaded_at` est `null`
- Si déjà téléchargé → bouton "Télécharger" remplacé par "Demander un duplicata"

#### 6.4.3 QR code — structure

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

#### 6.4.4 Workflow duplicata payant

```
1. Client clique "Demander un duplicata"
2. Système affiche le prix (configurable, ex : 1 000 FCFA)
3. Client initie le paiement (Orange Money, MTN MoMo, Wave)
4. Paiement confirmé (webhook) → nouveau certificat généré :
   - Nouveau token (ex : CERT-DUP001)
   - parent_id = token de l'original
   - duplicata = true
   - Mention "DUPLICATA" en rouge sur le fond
5. Disponible immédiatement au téléchargement
```

### 6.5 Paiements

**Moyens :** Orange Money, MTN MoMo, Wave, Carte Visa/Mastercard (via PayDunya)

**Workflow :**

```
1. Client choisit paiement total ou par module
2. Redirection vers la page opérateur
3. API retourne un transaction_id
4. Webhook → statut "payé" → accès débloqué
5. Email de confirmation + reçu PDF
```

**Gestion des échecs :** statut `echoue`, possibilité de réessayer.

### 6.6 Paiement fractionné

| Mode | Description |
|---|---|
| Paiement total | Accès à toutes les ressources + lien visio |
| Paiement par module | Accès aux ressources du module payé uniquement |

**Exemple — Formation Web (100 000 FCFA) :**

```
Module 1 : HTML/CSS    — 30 000 FCFA → ressources module 1
Module 2 : JavaScript  — 30 000 FCFA → ressources module 2
Module 3 : PHP/MySQL   — 40 000 FCFA → ressources module 3
Total                  — 100 000 FCFA → accès complet + lien visio
```

### 6.7 Visioconférence — Lien externe simple

**Principe :** l'enseignant ou l'admin colle un lien Zoom/Meet/Teams. Le système l'envoie aux clients via notification interne + email. Aucune intégration API externe.

**Workflow :**

```
1. Enseignant/Admin crée une session : colle le lien + date + description
2. Système envoie automatiquement :
   - Notification interne (dashboard client)
   - Email avec le lien et la date
   - Notification push FCM (app mobile)
3. Client clique sur le lien → redirigé vers Zoom/Meet/Teams
4. Le lien reste visible dans le dashboard jusqu'à la date de la session
```

**Table `visioconferences` :**

```
id, formation_id, enseignant_id, lien (URL), date_session, description, created_at
```

> Simple, rapide à développer, aucune dépendance externe.

### 6.8 Messagerie interne

- Conversations privées entre utilisateurs (tous rôles)
- Interface type chat avec bulles de messages
- Badge de messages non lus
- Actualisation toutes les 30 secondes (polling)

### 6.9 Notifications

- Cloche avec compteur dans le header
- Email (Laravel Mail + queue database)
- Notifications push FCM (app Flutter)
- **Envoi ciblé :** un utilisateur, tous les apprenants d'une formation, diffusion globale

### 6.10 Blog & FAQ

- Articles avec image, catégorie, auteur, slug, date
- FAQ accordéon (Alpine.js), organisée par thème
- Barre de recherche simple (LIKE MySQL, sans autocomplétion)

### 6.11 Configuration système

Interface par onglets :

| Onglet | Paramètres |
|---|---|
| Institution | Nom, logo, adresse, contact, réseaux sociaux |
| Stockage | Taille max upload, types autorisés, durée URLs signées |
| Sécurité | Rate limiting connexions, durée session |
| Certificats | Seuil QCM, prix duplicata, validité, fond image, logo, titre, signature |
| Paiements | Activation fractionnement, modules min, seuil accès lien visio |

**Paramètres certificats :**

| Clé | Défaut | Description |
|---|---|---|
| `qcm_seuil` | 70 | % minimal pour valider le QCM |
| `duplicata_prix` | 1000 | Prix FCFA d'un duplicata |
| `validite_certificat` | 365 | Validité en jours |
| `certificate_background_path` | null | Fond uploadé |
| `certificate_logo_path` | null | Logo EDC |
| `certificate_signature_path` | null | Signature (optionnel) |
| `certificate_title` | "Certificat de formation" | Titre affiché |

### 6.12 Site web — Pages publiques & téléchargement app

**Pages publiques (sans authentification) :**

| Page | Description |
|---|---|
| Accueil | Hero, services, formations, témoignages, équipe |
| Services | Catalogue avec filtres |
| Formations | Catalogue avec détails |
| Blog | Articles et actualités |
| FAQ | Foire aux questions |
| Contact | Formulaire + infos EDC |
| Téléchargez l'app | QR codes + liens Play Store / App Store |
| Mentions légales | Identité éditeur, hébergeur |
| Politique de confidentialité | RGPD + loi ivoirienne |

**Bouton téléchargement app :** présent dans le header, le footer et la page dédiée `/telecharger-lapp`.

> Le site web est un **site vitrine**. L'expérience client complète (paiement, QCM, certificat) se passe dans l'**app Flutter**.

---

## 7. Application mobile Flutter

### Objectif

App native simple et fonctionnelle pour accompagner le client de l'inscription à l'obtention du certificat.

### Écrans principaux

| Écran | Description |
|---|---|
| Splash Screen | Logo EDC + chargement |
| Authentification | Connexion / Inscription |
| Dashboard | Formations en cours, certificats, notifications |
| Catalogue formations | Liste avec filtres (module, prix) |
| Détail formation | Description, modules, prix, bouton "S'inscrire" |
| Paiement mobile | Choix du moyen + confirmation |
| Ressources | Liste ressources des modules payés + visionneuse |
| QCM | Minuteur visuel, progression par question |
| Résultat QCM | Score, réussite ou échec |
| Certificat | Aperçu PDF, bouton téléchargement unique |
| Duplicata | Bouton + paiement intégré |
| Notifications | Liste des notifications + liens visio |
| Profil | Compte, historique paiements, certificats |

### Stockage local

- **Shared Preferences uniquement** : token de connexion + préférences basiques
- Pas de cache offline pour les ressources (connexion requise)

### Calendrier de développement mobile

| Semaine | Tâches |
|---|---|
| 14 | Configuration Flutter + API Sanctum, authentification, splash screen |
| 15 | Dashboard, catalogue formations, détail, modules |
| 16 | Paiements mobiles (total + fractionné), accès ressources |
| 17 | QCM mobile avec minuteur, résultat |
| 18 | Certificat PDF, téléchargement unique, duplicata payant, QR code |
| 19 | Notifications push FCM, liens visio, messagerie |
| 20 | Tests UAT (5 utilisateurs, 5 appareils), corrections |
| 21 | Déploiement Play Store + App Store |

---

## 8. API REST — Ouverture vers le mobile

### Endpoints (Phase 2)

| Endpoint | Méthode | Description |
|---|---|---|
| `/api/v1/formations` | GET | Liste des formations |
| `/api/v1/formations/{id}/modules` | GET | Modules + statut paiement |
| `/api/v1/services` | GET | Liste des services |
| `/api/v1/certificats/verify/{code}` | GET | Vérification publique certificat |
| `/api/v1/certificats/{id}/download` | POST | Téléchargement PDF |
| `/api/v1/certificats/{id}/duplicata` | POST | Demande de duplicata |
| `/api/v1/auth/login` | POST | Connexion |
| `/api/v1/auth/register` | POST | Inscription |
| `/api/v1/demandes` | POST | Soumettre une demande |
| `/api/v1/notifications` | GET | Notifications utilisateur |
| `/api/v1/paiements/fractionne` | POST | Paiement partiel (module) |
| `/api/v1/visioconferences` | GET | Sessions visio disponibles |

### Sécurité API

- Tokens Sanctum avec expiration configurable
- Rate limiting : 60 requêtes / minute par token
- CORS configuré (origines autorisées uniquement)
- Validation stricte sur chaque endpoint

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

- Cartes avec effet **glassmorphism**
- Boutons avec effet **glow** sur hover
- Badges de statut colorés
- Barre de progression des modules payés
- Sidebar admin rétractable
- Menu sticky avec blur au scroll
- Transitions fluides (`transition-all duration-300`)

### Responsive

- Mobile-first (360px de base)
- Adaptatif : smartphone → tablette → desktop
- Bottom nav bar mobile pour les espaces connectés
- Balises ARIA, navigation clavier

### Parcours utilisateur (User Journey)

**Inscription + paiement fractionné (app) :**

```
Splash → Connexion → Dashboard → Catalogue
→ Détail formation → Choisir module → Paiement
→ Module débloqué → Ressources → QCM
→ Score ≥ seuil → Certificat PDF → Téléchargement unique
```

**Duplicata (app) :**

```
Dashboard → Mes certificats → "Déjà téléchargé"
→ "Demander un duplicata" → Paiement (1 000 FCFA)
→ Duplicata généré avec mention DUPLICATA rouge
```

**Lien visio (app) :**

```
Notification push → "Session en direct disponible"
→ Dashboard → Lien Zoom/Meet → Clic → Redirection externe
```

**Demande de service (web) :**

```
Page services → Sélection → Formulaire → Paiement
→ Suivi statut → Service terminé → Avis client
```

---

## 10. Tests & Assurance qualité

### Stratégie de test

| Type | Outil | Couverture |
|---|---|---|
| Tests unitaires | PHPUnit / Pest | Modèles, services, génération certificat |
| Tests fonctionnels | PHPUnit / Pest | Routes, contrôleurs, middleware |
| Tests API | Postman | Endpoints Sanctum, paiements, certificats |
| Tests mobiles | Flutter Test | Flux authentification, QCM, certificat |
| Tests manuels | 5 utilisateurs réels | UAT complet avant lancement |

### Critères de validation

- Temps de réponse API : < 300 ms
- Aucune erreur critique en staging
- Validation avec 5 utilisateurs réels sur 5 appareils

---

## 11. Sécurité & Conformité légale

### Mesures de sécurité

| Mesure | Détail |
|---|---|
| Authentification | Vérification email obligatoire |
| Rôles & permissions | Spatie Laravel Permission |
| Middleware | Protection par rôle sur toutes les routes privées |
| CSRF | Activé sur tous les formulaires web |
| Validation | `FormRequest` sur toutes les entrées |
| Rate Limiting | 5 tentatives de connexion par minute |
| Fichiers privés | URLs signées (validité configurable) |
| Certificats | Token unique non réutilisable, parent_id traçable |
| SSL | Let's Encrypt, HTTPS forcé |

### Conformité légale

- **RGPD :** consentement explicite, droit d'accès/rectification/effacement, conservation 2 ans
- **Loi ivoirienne n° 2013-450 :** déclaration à la CIL

**Pages légales obligatoires :** Mentions légales, CGU, Politique de confidentialité, Politique des cookies.

---

## 12. Gestion des erreurs & Logs

- **Laravel Log** natif : journal des erreurs en production (`storage/logs`)
- **Email admin** automatique en cas d'erreur critique (Mail + queue)
- **Logs personnalisés** : échecs de paiement, échecs de génération de certificat
- **Table `mails_log`** : historique des emails envoyés
- **Pages d'erreur personnalisées** : 404, 403, 500 au design EDC

---

## 13. SEO & Performance

### SEO

- Balises `<meta>` dynamiques (titre, description, Open Graph)
- URLs propres : `/formations/{slug}`, `/articles/{slug}`
- `sitemap.xml` auto-généré (spatie/laravel-sitemap)
- `robots.txt` configuré
- Structure HTML sémantique

### Performance

- **Cache Laravel** : catalogue formations, configurations
- **Compression Gzip** : activée côté Nginx
- **Images** : format WebP, lazy loading (`loading="lazy"`)
- **Queue database** : emails et PDF en arrière-plan
- **Google Analytics 4** : intégré sur le site vitrine

---

## 14. Plan de développement par phases

### Phase 1 — MVP Web (Semaines 1–4)

> *Site vitrine fonctionnel et publiable*

- [ ] Installation Laravel 11, configuration VPS
- [ ] Migrations + Seeders (utilisateurs fictifs, rôles, permissions)
- [ ] Authentification (Breeze + Spatie + vérification email)
- [ ] Site vitrine : accueil, services, formations, blog, FAQ, contact
- [ ] Page "Téléchargez l'application" + bouton header/footer
- [ ] CRUD Services + Catégories (admin)
- [ ] CRUD Formations + Modules (admin)
- [ ] Demandes de service (public + dashboard client)
- [ ] Blog & FAQ (admin CRUD + affichage public)
- [ ] Thème "Tech Crépusculaire" complet (Tailwind)

### Phase 2 — Monétisation & Formation (Semaines 5–9)

> *Paiements, formations et certificats opérationnels*

- [ ] Intégration paiements PayDunya (sandbox → production)
- [ ] Paiement fractionné par module
- [ ] Ressources pédagogiques (upload + URLs signées + visionneuse PDF)
- [ ] Système QCM complet (création + passage + correction auto)
- [ ] Génération certificat PDF (DomPDF + fond personnalisable + QR code)
- [ ] Token unique + parent_id + downloaded_at
- [ ] Duplicata payant avec paiement intégré
- [ ] Notifications internes + email (queue database)
- [ ] Dashboard client (statistiques + barre progression modules)
- [ ] Dashboard admin (graphiques Chart.js)
- [ ] API REST v1 (Sanctum — endpoints de base)

### Phase 3 — Expérience avancée (Semaines 10–13)

> *Visio, messagerie, SEO, config avancée*

- [ ] Visioconférence : saisie lien externe + envoi notification/email aux clients
- [ ] Messagerie interne (conversations + badge non lus)
- [ ] SEO avancé (sitemap, Open Graph, balises dynamiques)
- [ ] Configuration système par onglets (admin)
- [ ] Recherche simple (LIKE MySQL)
- [ ] Optimisations performance (cache, WebP, lazy loading)
- [ ] Tests PHPUnit/Pest + tests API Postman
- [ ] UAT web avec 5 utilisateurs réels

### Phase 4 — Application Mobile Flutter (Semaines 14–21)

> *App native iOS + Android*

- [ ] Configuration Flutter + API Sanctum
- [ ] Authentification mobile + splash screen
- [ ] Dashboard + catalogue formations
- [ ] Paiements mobiles (total + fractionné)
- [ ] Accès aux ressources (URLs signées)
- [ ] QCM mobile avec minuteur
- [ ] Certificat PDF, téléchargement unique, duplicata payant
- [ ] Notifications push FCM + liens visio
- [ ] Tests UAT (5 utilisateurs, 5 appareils)
- [ ] Déploiement Play Store + App Store

---

## 15. Budget prévisionnel

### Développement web

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Backend Laravel | 3 000 000 | 120h × 25 000 FCFA/h |
| Frontend Tailwind | 1 500 000 | 60h × 25 000 FCFA/h |
| Paiements (total + fractionné) | 500 000 | PayDunya, webhooks |
| Visioconférence (lien simple) | 100 000 | Saisie + notifications |
| Certificats (PDF + fond + QR code) | 500 000 | DomPDF, simple-qrcode |
| Design UI/UX | 500 000 | Maquettes, composants |
| Tests & QA web | 300 000 | PHPUnit, Postman, UAT |
| **Sous-total web** | **6 400 000** | |

### Développement mobile Flutter

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Développement Flutter | 3 000 000 | App complète iOS + Android |
| Intégration API + FCM | 500 000 | Sanctum + notifications push |
| Tests mobiles + UAT | 300 000 | 5 appareils réels |
| **Sous-total mobile** | **3 800 000** | |

### Infrastructure annuelle

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| VPS Hostinger | 240 000 | 20 000 FCFA/mois |
| Nom de domaine (.ci) | 15 000 | 1 an |
| Sauvegardes | 60 000 | 5 000 FCFA/mois |
| Compte Play Store | 15 000 | Unique (25 USD) |
| Compte App Store | 50 000 | Annuel (99 USD) |
| **Sous-total infrastructure** | **380 000** | |

### Maintenance mensuelle

| Poste | Montant (FCFA) |
|---|---|
| Mises à jour + support | 150 000 |

### Récapitulatif 1ère année

| Poste | Montant (FCFA) |
|---|---|
| Développement web | 6 400 000 |
| Développement mobile | 3 800 000 |
| Infrastructure (1 an) | 380 000 |
| Maintenance (1 an) | 1 800 000 |
| **Budget total 1ère année** | **12 380 000** |

---

## 16. Plan marketing & Communication

### Avant le lancement (M-1)

| Action | Détail | Budget (FCFA) |
|---|---|---|
| Page d'attente | Landing page + formulaire inscription anticipée | Gratuit |
| Réseaux sociaux | Facebook, LinkedIn, WhatsApp Business | Gratuit |
| Teaser vidéo | Vidéo 30s de présentation EDC | 100 000 |
| Partenariats locaux | Université de Korhogo, lycées, mairie | Gratuit |

### Au lancement (M+0)

| Action | Détail | Budget (FCFA) |
|---|---|---|
| Offre de lancement | -20% sur la première formation | Gratuit |
| Publicité Facebook | 500 000 impressions Nord CI | 300 000 |
| Flyers et affiches | Distribution Korhogo + Sirasso | 150 000 |

### Après le lancement (M+1 à M+6)

| Action | Détail | Budget (FCFA) |
|---|---|---|
| Newsletter mensuelle | Offres, nouveautés | Gratuit |
| TikTok / Reels | Vidéos courtes formations | 50 000 |
| Programme de parrainage | 10% réduction pour le parrain | Gratuit |
| Témoignages vidéo | Clients satisfaits | 100 000 |
| Promotion app mobile | "Téléchargez l'app !" | 100 000 |

### Indicateurs de suivi

- Visiteurs uniques (Google Analytics 4)
- Taux de conversion : inscriptions / visiteurs
- Installations app (Play Store / App Store)
- Coût d'acquisition client (CAC)

---

## 17. Déploiement & Hébergement

### Environnements

| Environnement | Outil | Usage |
|---|---|---|
| Développement local | Laravel Herd / Valet | Développement quotidien |
| Staging | Sous-domaine VPS (`staging.edc.ci`) | Tests avant production |
| Production | VPS Hostinger (4 vCPU, 8 Go RAM) | Site live |
| App mobile | Play Store + App Store | Distribution Flutter |

### Stack serveur production

```
Système       : Ubuntu 22.04 LTS
Serveur web   : Nginx
PHP           : PHP 8.2-FPM
Base données  : MySQL 8.0
Queue         : Driver database (table jobs)
SSL           : Let's Encrypt (Certbot)
Supervision   : Uptime Robot (monitoring 24/7)
Sauvegardes   : Quotidiennes (mysqldump + fichiers)
```

### Commandes de déploiement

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

| Fréquence | Action |
|---|---|
| Quotidienne | Vérification logs Laravel + Uptime Robot |
| Hebdomadaire | Mise à jour dépendances (composer, Flutter) |
| Mensuelle | Revue sécurité, rotation clés API |
| Trimestrielle | Sauvegarde complète, test de restauration |
| Annuelle | Renouvellement domaine + App Store |

- **Backup :** quotidien, 30 jours de rétention
- **Restauration :** procédure documentée, objectif < 2 heures

---

## 19. Livrables finaux

| Livrable | Description |
|---|---|
| **Code source web** | Dépôt Git Laravel avec README |
| **Code source mobile** | Dépôt Git Flutter avec README |
| **Base de données** | Migrations + Seeders (10 utilisateurs fictifs) |
| **Guide d'installation** | Dev local + production + app mobile |
| **Documentation technique** | Architecture, routes, API, certificats |
| **Guide administrateur** | Utilisateurs, formations, paiements, QCM, certificats |
| **Guide client** | Inscription, paiement, certificat, duplicata, app |
| **Guide enseignant** | Ressources, QCM, session visio |
| **Assets design** | Variables CSS + composants Tailwind + fond certificat défaut |

---

## 20. Glossaire & Acronymes

### Glossaire technique

| Terme | Définition |
|---|---|
| API | Interface de programmation entre applications |
| Duplicata | Copie payante d'un certificat déjà téléchargé |
| FCM | Firebase Cloud Messaging — notifications push Google |
| Flutter | Framework Google pour apps mobiles natives iOS + Android |
| parent_id | Token du certificat original référencé dans un duplicata |
| Paiement fractionné | Paiement d'une formation module par module |
| Queue | File d'attente pour tâches asynchrones (emails, PDF) |
| Sanctum | Package Laravel pour authentification par token |
| Slug | Version URL d'un titre (`ma-formation`) |
| Token | Identifiant unique non devinable (`CERT-ABC123XYZ`) |
| UAT | Tests d'acceptation avec de vrais utilisateurs |
| URL signée | Lien temporaire sécurisé pour fichiers privés |
| Visioconférence | Lien externe (Zoom/Meet) envoyé via notification interne |
| Webhook | Notification automatique d'un service externe (paiement) |

### Acronymes

| Acronyme | Signification |
|---|---|
| EDC | Excellence Digital Center |
| CDC | Cahier des Charges |
| CIL | Commission de l'Informatique et des Libertés (Côte d'Ivoire) |
| FCFA | Franc CFA |
| FCM | Firebase Cloud Messaging |
| MVP | Produit Minimum Viable |
| QCM | Questionnaire à Choix Multiples |
| RGPD | Règlement Général sur la Protection des Données |
| SSL | Protocole HTTPS sécurisé |
| UAT | User Acceptance Testing |
| VPS | Serveur Privé Virtuel |

---

## Historique des versions

| Version | Date | Modifications principales |
|---|---|---|
| V1.0 | Mai 2026 | Périmètre fonctionnel initial |
| V2.0 | Juin 2026 | KPIs, phasing, paiements API, sécurité, SEO |
| V3.0 | Juin 2026 | Marché, budget, marketing, conformité, tests, API REST |
| V4.0 | Juin 2026 | Flutter, visioconférence, paiement fractionné, Phase 4 |
| V5.0 | Juin 2026 | UX Flutter, certificat personnalisable, téléchargement unique, duplicata, site vitrine |
| V6.0 | Juin 2026 | **Version allégée et réaliste** : visio = lien simple + notification, PDF uniquement, pas de offline first, pas d'autocomplétion, pas de 2FA, queue database, logs natifs Laravel. Budget : 12 380 000 FCFA |

---

*Excellence Digital Center — Korhogo / Sirasso, Côte d'Ivoire*
*WhatsApp : +225 07 48 74 61 40*
*Former • Créer • Réussir 🚀*
