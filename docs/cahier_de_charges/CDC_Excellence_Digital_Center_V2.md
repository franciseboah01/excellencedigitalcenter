# CAHIER DES CHARGES — CDC Excellence Digital Center V2

> **Projet :** Excellence Digital Center (EDC)
> **Version :** V2.0
> **Date de rédaction :** Juin 2026
> **Localisation :** Korhogo / Sirasso, Côte d'Ivoire
> **Contact :** WhatsApp +225 07 48 74 61 40
> **Slogan :** *Former • Créer • Réussir 🚀*

---

## Table des matières

1. [Vision & Objectifs stratégiques](#1-vision--objectifs-stratégiques)
2. [Stack technique](#2-stack-technique)
3. [Base de données — Schéma relationnel](#3-base-de-données--schéma-relationnel)
4. [Architecture des rôles & permissions](#4-architecture-des-rôles--permissions)
5. [Modules fonctionnels détaillés](#5-modules-fonctionnels-détaillés)
6. [Interface utilisateur (UX/UI)](#6-interface-utilisateur-uxui)
7. [Sécurité](#7-sécurité)
8. [Gestion des erreurs & Logs](#8-gestion-des-erreurs--logs)
9. [SEO & Performance](#9-seo--performance)
10. [Plan de développement par phases](#10-plan-de-développement-par-phases)
11. [Déploiement & Hébergement](#11-déploiement--hébergement)
12. [Livrables finaux](#12-livrables-finaux)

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

---

## 2. Stack technique

| Composant | Technologie | Justification |
|---|---|---|
| Backend | PHP 8.2 / Laravel 11 | Robustesse, sécurité, écosystème mature |
| Frontend | Blade + Alpine.js + Tailwind CSS | Performance, maintenabilité, UI réactive |
| Base de données | MySQL 8.0 | Relationnelle, fiable, adaptée au volume |
| Authentification | Laravel Breeze + Spatie Laravel Permission | Gestion fine des rôles (4 niveaux) |
| Gestion de fichiers | Laravel Storage + Spatie Media Library | URLs signées, organisation, sécurité |
| PDF | Barryvdh DomPDF | Certificats, reçus de paiement |
| Graphiques | Chart.js | Dashboards admin et client |
| Paiements | Orange Money, MTN MoMo, Wave via PayDunya | Intégration simplifiée, webhooks |
| Queue & Jobs | Laravel Queues + Redis | Emails, notifications, génération PDF asynchrone |
| Hébergement | VPS (Hostinger / DigitalOcean) avec SSL | Contrôle total, support SSH, Laravel natif |

---

## 3. Base de données — Schéma relationnel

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
certificats             — Certificats délivrés (numéro_unique, QR code, user_id, formation_id)

demandes_service        — Demandes clients (service_id, statut, timeline)
paiements               — Transactions (montant, moyen, transaction_id, statut, payable)

messages                — Messagerie interne (expéditeur, destinataire, contenu, lu)
notifications           — Notifications système (type, contenu, user_id, lu)

temoignages             — Avis clients (note, commentaire, validé)
articles                — Blog / Actualités (titre, contenu, slug, image)
faqs                    — Foire aux questions (question, réponse, catégorie)
configurations          — Paramètres système (clé, valeur, groupe)
mails_log               — Journal des emails envoyés
equipes                 — Membres de l'équipe EDC
```

### Relations clés

```
users → inscriptions_formation → formations → niveaux_formation → ressources
formations → qcms → questions_qcm → reponses_qcm
sessions_qcm → certificats
users → demandes_service → services → paiements
```

### Indexation recommandée

- `users.email` (unique)
- `inscriptions_formation.user_id`, `inscriptions_formation.formation_id`
- `paiements.user_id`, `paiements.statut`, `paiements.transaction_id`
- `sessions_qcm.user_id`, `sessions_qcm.qcm_id`
- `certificats.numero_unique` (unique)

---

## 4. Architecture des rôles & permissions

### Vue d'ensemble

| Rôle | Espace | Permissions clés |
|---|---|---|
| **Visiteur** | Pages publiques uniquement | `view_services`, `view_formations`, `view_blog` |
| **Client** | Dashboard client | `create_demande`, `view_own_formations`, `take_qcm`, `download_certificate` |
| **Enseignant** | Dashboard enseignant | `create_ressource`, `create_qcm`, `view_results`, `notify_apprenants` |
| **Administrateur** | Dashboard global | `manage_users`, `manage_services`, `manage_payments`, `manage_config` |

### Détail par rôle

#### 1. Visiteur (non connecté)

- Page d'accueil : hero, services, formations, témoignages, équipe
- Pages : Services, Formations, Blog, FAQ, Contact
- Formulaire de demande de service public
- Inscription et connexion (avec vérification email)
- Barre de recherche globale avec autocomplétion

#### 2. Client (inscrit et vérifié)

- Dashboard avec statistiques personnelles (demandes, formations, notifications)
- Demandes de service avec suivi par statuts et timeline visuelle
- Catalogue des formations et inscriptions
- Accès aux ressources (conditionné au paiement validé)
- Passage de QCMs avec minuteur
- Obtention et téléchargement de certificat PDF (1 fois gratuit)
- Demande de duplicata payant (1 000 FCFA)
- Paiements en ligne (Mobile Money, Visa, Mastercard)
- Messagerie interne
- Notifications système
- Gestion du profil

#### 3. Enseignant

- Dashboard avec statistiques (apprenants actifs, ressources, formations)
- Upload de ressources pédagogiques (PDF, vidéo, lien, ebook)
- Création de QCMs avec questions et réponses
- Consultation des résultats et scores des apprenants
- Envoi de notifications ciblées aux apprenants
- Messagerie interne

#### 4. Administrateur

- Dashboard global avec graphiques (inscriptions, revenus, certificats délivrés)
- Gestion des utilisateurs (clients, enseignants) : création, suspension, rôles
- CRUD : Services, Formations, Modules, Catégories
- Gestion des demandes de service (statuts, suivi, commentaires)
- Modération des témoignages (validation / suppression)
- Suivi complet des paiements + génération de reçus PDF
- Supervision des QCMs et des sessions d'examen
- Supervision et révocation des certificats
- Blog, Articles, FAQ
- Configuration système (institution, stockage, sécurité, certificats)
- Système d'emails : envoi individuel, par formation, diffusion globale
- Notifications groupées par rôle

---

## 5. Modules fonctionnels détaillés

### 5.1 Services & Demandes

- Catalogue organisé par catégories avec filtres (prix, popularité)
- Formulaire de demande : champs pré-remplis pour clients connectés, pièce jointe optionnelle
- **4 statuts :** `en_attente` → `en_cours` → `termine` / `annule`
- Timeline visuelle de progression avec dates et commentaires
- Paiement obligatoire avant validation définitive de la demande

### 5.2 Formations & Inscriptions

- Catalogue trié par modules (Débutant → Expert)
- Niveaux internes par formation (Introduction, Développement, Perfectionnement)
- Système de file d'attente si formation complète
- Inscription validée par l'administrateur
- Accès aux ressources débloqué après confirmation du paiement (webhook)

### 5.3 Ressources pédagogiques

- **Types acceptés :** PDF, DOC, MP4, JPG, PNG (taille max : 50 Mo)
- **Protection :** URLs signées (validité : 30 minutes) + visionneuse PDF intégrée (PDF.js)
- Organisation par formation et par niveau interne
- Contrôle d'accès strict : inscription validée + paiement confirmé requis

### 5.4 QCMs & Certification

| Paramètre | Valeur |
|---|---|
| Réponses par question | 2 à 4 propositions (1 seule correcte) |
| Barème | Paramétrable (20, 50 ou 100 points) |
| Minuteur | Paramétrable par question |
| Seuil de réussite | Configurable (ex : 70%) |
| Téléchargement certificat | 1 fois gratuit |
| Duplicata | 1 000 FCFA — génération d'un nouveau code unique |
| QR code | Présent sur chaque certificat (lien de vérification) |

**Workflow QCM :**
1. L'enseignant crée le QCM et l'associe à une formation
2. Le client passe le QCM avec minuteur (correction automatique à la fin)
3. Si score ≥ seuil → génération automatique du certificat PDF
4. Téléchargement unique disponible dans le dashboard client

### 5.5 Paiements

**Moyens disponibles :** Orange Money, MTN MoMo, Wave, Carte Visa/Mastercard (via PayDunya)

**Workflow de paiement :**
```
1. Client initie le paiement
2. Redirection vers la page opérateur
3. API retourne un transaction_id
4. Webhook confirme le paiement → statut mis à jour : "payé"
5. Email de confirmation + reçu PDF envoyé automatiquement
6. Accès aux ressources / formation débloqué
```

**Gestion des échecs :** statut `echoue`, possibilité de réessayer depuis le dashboard.

### 5.6 Messagerie interne

- Conversations privées entre utilisateurs (tous rôles confondus)
- Interface type chat avec bulles de messages
- Badge de messages non lus (cloche + compteur)
- Actualisation toutes les 30 secondes (polling — temps réel en V3)

### 5.7 Notifications

- Système interne : cloche avec compteur dans le header
- Notification par email (Laravel Mail + file d'attente Redis)
- **Envoi ciblé :** un utilisateur précis, tous les apprenants d'une formation, diffusion globale

### 5.8 Blog & FAQ

- Articles avec image, catégorie, auteur, slug, date de publication
- FAQ interactive en accordéon (Alpine.js), organisée par thème
- Barre de recherche globale avec suggestions (recherche `LIKE` MySQL en V1)

### 5.9 Configuration système

Interface par onglets :

| Onglet | Paramètres |
|---|---|
| Institution | Nom, logo, adresse, contact, réseaux sociaux |
| Stockage | Taille max upload, types autorisés, durée URLs signées |
| Sécurité | Rate limiting connexions, durée session |
| Certificats | Seuil de réussite QCM, prix duplicata, design |

---

## 6. Interface utilisateur (UX/UI)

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
- Badges de statut colorés (en_attente, en_cours, terminé, annulé)
- Sidebar admin **rétractable**
- Menu sticky avec effet de **blur** au scroll
- Transitions CSS fluides (`transition-all duration-300`)

### Responsive

- **Mobile-first** (breakpoint de base : 360px)
- Adaptatif : smartphone → tablette → desktop
- Navigation mobile : bottom nav bar pour les espaces connectés
- Accessibilité : contraste suffisant, balises ARIA, navigation clavier

---

## 7. Sécurité

| Mesure | Détail |
|---|---|
| Authentification | Vérification email obligatoire à l'inscription |
| 2FA | Optionnelle pour les administrateurs (V2) |
| Rôles & permissions | Spatie Laravel Permission |
| Middleware | Protection par rôle sur toutes les routes privées |
| CSRF | Activé sur tous les formulaires |
| Validation | `FormRequest` Laravel sur toutes les entrées |
| Rate Limiting | 5 tentatives de connexion par minute |
| Fichiers privés | URLs signées (validité configurable) |
| Données sensibles | Chiffrement des tokens (`Crypt`) |
| Logs critiques | Connexions admin, paiements, modifications de rôles |
| SSL | Let's Encrypt, redirection HTTPS forcée |

---

## 8. Gestion des erreurs & Logs

- **Sentry** : surveillance des erreurs en production (exceptions non capturées)
- **Logs personnalisés** : échecs de paiement, échecs de génération de certificat
- **Notification admin** : email automatique en cas d'erreur critique
- **Logs de la table `mails_log`** : historique complet des emails envoyés
- **HTTP 404 / 403 / 500** : pages d'erreur personnalisées au design EDC

---

## 9. SEO & Performance

### SEO

- Balises `<meta>` dynamiques par page (titre, description, Open Graph)
- URLs propres et lisibles : `/formations/{slug}`, `/articles/{slug}`
- `sitemap.xml` auto-généré (spatie/laravel-sitemap)
- `robots.txt` configuré
- Structure HTML sémantique (h1, h2, article, nav...)

### Performance

- **Cache Laravel** : catalogue formations, configurations système
- **Compression Gzip** : activée côté serveur (Nginx)
- **Images** : format WebP, lazy loading natif (`loading="lazy"`)
- **Queue Redis** : emails et PDF générés en arrière-plan
- **CDN** : assets CSS/JS (Tailwind CDN ou build Vite)
- **Google Analytics 4** : intégré sur le site vitrine

---

## 10. Plan de développement par phases

### Phase 1 — MVP (Semaines 1–4)

> *Objectif : avoir un site fonctionnel et publiable*

- [ ] Installation Laravel 11, configuration environnement
- [ ] Migrations + Seeders (utilisateurs fictifs, rôles, permissions)
- [ ] Authentification (Breeze + Spatie + vérification email)
- [ ] Site vitrine : accueil, services, formations, blog, FAQ, contact
- [ ] CRUD Services + Catégories (admin)
- [ ] CRUD Formations + Modules (admin)
- [ ] Demandes de service (public + client dashboard)
- [ ] Blog & FAQ (admin CRUD + affichage public)
- [ ] Thème "Tech Crépusculaire" appliqué (Tailwind)

### Phase 2 — V1 (Semaines 5–9)

> *Objectif : monétisation et formation opérationnelles*

- [ ] Intégration paiements PayDunya (sandbox puis production)
- [ ] Ressources pédagogiques (upload sécurisé + URLs signées + visionneuse)
- [ ] Système QCM complet (création enseignant + passage client + correction auto)
- [ ] Génération de certificats PDF (DomPDF + QR code)
- [ ] Téléchargement unique + duplicata payant
- [ ] Notifications système (interne + email)
- [ ] Dashboard client avec statistiques
- [ ] Dashboard admin avec graphiques (Chart.js)

### Phase 3 — V2 (Semaines 10–13)

> *Objectif : expérience utilisateur avancée*

- [ ] Messagerie interne (conversations privées + badge non lus)
- [ ] Notifications en temps réel (Laravel Reverb ou polling optimisé)
- [ ] 2FA admin (Google Authenticator)
- [ ] SEO avancé (sitemap, Open Graph, balises dynamiques)
- [ ] Configuration système par onglets (admin)
- [ ] Recherche globale avec autocomplétion
- [ ] Optimisations performance (cache, WebP, lazy loading)
- [ ] Tests et corrections (UAT avec utilisateurs réels)

---

## 11. Déploiement & Hébergement

### Environnements

| Environnement | Outil | Usage |
|---|---|---|
| Développement local | Laravel Herd / Valet | Développement quotidien |
| Staging | Sous-domaine du VPS (`staging.edc.ci`) | Tests avant mise en production |
| Production | VPS Hostinger (4 vCPU, 8 Go RAM) | Site live |

### Stack serveur production

```
Système      : Ubuntu 22.04 LTS
Serveur web  : Nginx
PHP          : PHP 8.2-FPM
Base données : MySQL 8.0
Cache/Queue  : Redis
SSL          : Let's Encrypt (Certbot)
Supervision  : Uptime Robot (monitoring 24/7)
Sauvegardes  : Quotidiennes (mysqldump + fichiers → stockage distant)
```

### Déploiement

```bash
# Commandes de déploiement standard
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

---

## 12. Livrables finaux

| Livrable | Description |
|---|---|
| **Code source** | Dépôt Git (GitHub/GitLab) avec README complet |
| **Base de données** | Migrations + Seeders (10 utilisateurs fictifs, rôles variés) |
| **Guide d'installation** | Étape par étape (dev local + production) |
| **Documentation technique** | Architecture, routes, services, scheduling |
| **Guide d'administration** | Manuel EDC : utilisateurs, formations, paiements, QCM |
| **Assets design** | Variables CSS, composants Tailwind réutilisables |

---

## Historique des versions

| Version | Date | Auteur | Modifications |
|---|---|---|---|
| V1.0 | Mai 2026 | EDC | Rédaction initiale du périmètre fonctionnel |
| V2.0 | Juin 2026 | EDC | Ajout KPIs, phasing, paiements API, sécurité renforcée, SEO, plan de déploiement |

---

*Excellence Digital Center — Korhogo / Sirasso, Côte d'Ivoire*
*WhatsApp : +225 07 48 74 61 40*
*Former • Créer • Réussir 🚀*
