# CAHIER DES CHARGES — CDC Excellence Digital Center V3

> **Projet :** Excellence Digital Center (EDC)
> **Version :** V3.0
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
7. [API REST — Ouverture vers le mobile](#7-api-rest--ouverture-vers-le-mobile)
8. [Interface utilisateur (UX/UI)](#8-interface-utilisateur-uxui)
9. [Tests & Assurance qualité](#9-tests--assurance-qualité)
10. [Sécurité & Conformité légale](#10-sécurité--conformité-légale)
11. [Gestion des erreurs & Logs](#11-gestion-des-erreurs--logs)
12. [SEO & Performance](#12-seo--performance)
13. [Plan de développement par phases](#13-plan-de-développement-par-phases)
14. [Budget prévisionnel](#14-budget-prévisionnel)
15. [Plan marketing & Communication](#15-plan-marketing--communication)
16. [Déploiement & Hébergement](#16-déploiement--hébergement)
17. [Plan de maintenance & Continuité](#17-plan-de-maintenance--continuité)
18. [Livrables finaux](#18-livrables-finaux)
19. [Glossaire & Acronymes](#19-glossaire--acronymes)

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

> **Premier centre de formation digitale de proximité dans le Nord de la Côte d'Ivoire**, alliant plateforme en ligne et accompagnement humain.

---

## 3. Stack technique

| Composant | Technologie | Justification |
|---|---|---|
| Backend | PHP 8.2 / Laravel 11 | Robustesse, sécurité, écosystème mature |
| Frontend | Blade + Alpine.js + Tailwind CSS | Performance, maintenabilité, UI réactive |
| Base de données | MySQL 8.0 | Relationnelle, fiable, adaptée au volume |
| Authentification | Laravel Breeze + Spatie Laravel Permission | Gestion fine des 4 niveaux de rôles |
| Gestion de fichiers | Laravel Storage + Spatie Media Library | URLs signées, organisation, sécurité |
| PDF | Barryvdh DomPDF | Certificats, reçus de paiement |
| Graphiques | Chart.js | Dashboards admin et client |
| Paiements | Orange Money, MTN MoMo, Wave via PayDunya | Intégration simplifiée, gestion des webhooks |
| Queue & Jobs | Laravel Queues + Redis | Emails, notifications, génération PDF asynchrone |
| API Mobile | Laravel Sanctum | Tokens sécurisés, future app mobile |
| Hébergement | VPS Hostinger (4 vCPU, 8 Go RAM) avec SSL | SSH, Laravel natif, contrôle total |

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

## 5. Architecture des rôles & permissions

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
- Accès aux ressources débloqué après confirmation du paiement (webhook)

### 6.3 Ressources pédagogiques

- **Types acceptés :** PDF, DOC, MP4, JPG, PNG (taille max : 50 Mo)
- **Protection :** URLs signées (validité : 30 minutes) + visionneuse PDF intégrée (PDF.js)
- Organisation par formation et par niveau interne
- Contrôle d'accès strict : inscription validée + paiement confirmé requis

### 6.4 QCMs & Certification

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

```
1. Enseignant crée le QCM et l'associe à une formation
2. Client passe le QCM avec minuteur
3. Correction automatique à la fin du passage
4. Si score ≥ seuil → génération automatique du certificat PDF
5. Téléchargement unique disponible dans le dashboard client
```

### 6.5 Paiements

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

### 6.6 Messagerie interne

- Conversations privées entre utilisateurs (tous rôles confondus)
- Interface type chat avec bulles de messages
- Badge de messages non lus (cloche + compteur)
- Actualisation toutes les 30 secondes (polling — temps réel en V-next)

### 6.7 Notifications

- Système interne : cloche avec compteur dans le header
- Notification par email (Laravel Mail + file d'attente Redis)
- **Envoi ciblé :** un utilisateur précis, tous les apprenants d'une formation, diffusion globale

### 6.8 Blog & FAQ

- Articles avec image, catégorie, auteur, slug, date de publication
- FAQ interactive en accordéon (Alpine.js), organisée par thème
- Barre de recherche globale avec suggestions (recherche `LIKE` MySQL en V1)

### 6.9 Configuration système

Interface par onglets :

| Onglet | Paramètres |
|---|---|
| Institution | Nom, logo, adresse, contact, réseaux sociaux |
| Stockage | Taille max upload, types autorisés, durée URLs signées |
| Sécurité | Rate limiting connexions, durée session |
| Certificats | Seuil de réussite QCM, prix duplicata, design |

---

## 7. API REST — Ouverture vers le mobile

### Objectif

Permettre une future application mobile native (Flutter / React Native) et des intégrations partenaires, via **Laravel Sanctum**.

### Endpoints prévus (Phase 2)

| Endpoint | Méthode | Description |
|---|---|---|
| `/api/v1/formations` | GET | Liste des formations disponibles |
| `/api/v1/services` | GET | Liste des services |
| `/api/v1/certificats/verify/{code}` | GET | Vérification publique d'un certificat |
| `/api/v1/auth/login` | POST | Connexion utilisateur |
| `/api/v1/auth/register` | POST | Inscription utilisateur |
| `/api/v1/demandes` | POST | Soumettre une demande de service |
| `/api/v1/notifications` | GET | Notifications de l'utilisateur connecté |

### Sécurité API

- Tokens Sanctum avec expiration configurable
- Rate limiting (60 requêtes / minute par token)
- CORS configuré (origines autorisées uniquement)
- Validation stricte des entrées sur chaque endpoint

---

## 8. Interface utilisateur (UX/UI)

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
- Sidebar admin **rétractable**
- Menu sticky avec effet de **blur** au scroll
- Transitions CSS fluides (`transition-all duration-300`)

### Responsive

- **Mobile-first** (breakpoint de base : 360px)
- Adaptatif : smartphone → tablette → desktop
- Navigation mobile : bottom nav bar pour les espaces connectés
- Accessibilité : contraste suffisant, balises ARIA, navigation clavier

### Parcours utilisateur (User Journey)

**Inscription à une formation :**

```
Page d'accueil → Catalogue formations → Détail formation → S'inscrire
→ Paiement (Orange Money) → Confirmation email → Accès aux ressources
→ Visionnage des vidéos → Passage du QCM → Obtention du certificat
```

**Demande de service :**

```
Page services → Sélection service → Formulaire demande
→ Paiement → Suivi statut (dashboard) → Service terminé → Avis client
```

---

## 9. Tests & Assurance qualité

### Stratégie de test

| Type de test | Outil | Couverture |
|---|---|---|
| Tests unitaires | PHPUnit / Pest | Modèles, services, helpers |
| Tests fonctionnels | PHPUnit / Pest | Routes, contrôleurs, middleware |
| Tests de navigation | Laravel Dusk | Parcours utilisateur (inscription, paiement) |
| Tests de performance | K6 | Charge (100 utilisateurs simultanés) |
| Tests de sécurité | OWASP ZAP | Vulnérabilités (XSS, SQL Injection, CSRF) |

### Workflow de test

```
Pull Request → Tests unitaires (CI) → Tests fonctionnels
→ Revue de code → Déploiement staging → Tests E2E (Dusk)
→ Validation → Production
```

### Critères de validation avant mise en production

- Couverture de code : ≥ 80%
- Temps de réponse moyen : < 300 ms
- Aucune erreur critique en staging
- Validation avec 5 utilisateurs réels (UAT)

---

## 10. Sécurité & Conformité légale

### Mesures de sécurité

| Mesure | Détail |
|---|---|
| Authentification | Vérification email obligatoire à l'inscription |
| 2FA | Optionnelle pour les administrateurs (Phase 3) |
| Rôles & permissions | Spatie Laravel Permission |
| Middleware | Protection par rôle sur toutes les routes privées |
| CSRF | Activé sur tous les formulaires |
| Validation | `FormRequest` Laravel sur toutes les entrées |
| Rate Limiting | 5 tentatives de connexion par minute |
| Fichiers privés | URLs signées (validité configurable) |
| Données sensibles | Chiffrement des tokens (`Crypt`) |
| Logs critiques | Connexions admin, paiements, modifications de rôles |
| SSL | Let's Encrypt, redirection HTTPS forcée |

### Conformité légale

**RGPD (applicable aux données personnelles) :**

- Consentement explicite pour la collecte des données
- Droit d'accès, de rectification et d'effacement
- Politique de confidentialité accessible depuis toutes les pages
- Durée de conservation : 2 ans (sauf obligations légales)

**Loi ivoirienne n° 2013-450 du 19 juin 2013 :**

- Déclaration à la Commission de l'Informatique et des Libertés (CIL)

**Pages légales obligatoires :**

1. Mentions légales (identité de l'éditeur et de l'hébergeur)
2. Conditions Générales d'Utilisation (CGU)
3. Politique de confidentialité
4. Politique des cookies

---

## 11. Gestion des erreurs & Logs

- **Sentry** : surveillance des exceptions non capturées en production
- **Logs personnalisés** : échecs de paiement, échecs de génération de certificat
- **Notification admin** : email automatique en cas d'erreur critique
- **Table `mails_log`** : historique complet des emails envoyés
- **Pages d'erreur personnalisées** : 404, 403, 500 au design EDC

---

## 12. SEO & Performance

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
- **Queue Redis** : emails et PDF générés en arrière-plan
- **CDN** : assets CSS/JS (build Vite)
- **Google Analytics 4** : intégré sur le site vitrine

---

## 13. Plan de développement par phases

### Phase 1 — MVP (Semaines 1–4)

> *Objectif : site fonctionnel et publiable*

- [ ] Installation Laravel 11, configuration environnement
- [ ] Migrations + Seeders (utilisateurs fictifs, rôles, permissions)
- [ ] Authentification (Breeze + Spatie + vérification email)
- [ ] Site vitrine : accueil, services, formations, blog, FAQ, contact
- [ ] CRUD Services + Catégories (admin)
- [ ] CRUD Formations + Modules (admin)
- [ ] Demandes de service (public + dashboard client)
- [ ] Blog & FAQ (admin CRUD + affichage public)
- [ ] Thème "Tech Crépusculaire" complet (Tailwind)

### Phase 2 — V1 (Semaines 5–9)

> *Objectif : monétisation et formation opérationnelles*

- [ ] Intégration paiements PayDunya (sandbox → production)
- [ ] Ressources pédagogiques (upload sécurisé + URLs signées + visionneuse)
- [ ] Système QCM complet (création enseignant + passage client + correction auto)
- [ ] Génération de certificats PDF (DomPDF + QR code)
- [ ] Téléchargement unique + duplicata payant
- [ ] Notifications système (interne + email)
- [ ] Dashboard client avec statistiques
- [ ] Dashboard admin avec graphiques (Chart.js)
- [ ] API REST v1 (Laravel Sanctum — endpoints de base)

### Phase 3 — V2 (Semaines 10–13)

> *Objectif : expérience utilisateur avancée*

- [ ] Messagerie interne (conversations privées + badge non lus)
- [ ] 2FA admin (Google Authenticator)
- [ ] SEO avancé (sitemap, Open Graph, balises dynamiques)
- [ ] Configuration système par onglets (admin)
- [ ] Recherche globale avec autocomplétion
- [ ] Optimisations performance (cache, WebP, lazy loading)
- [ ] Tests automatisés (PHPUnit/Pest + Laravel Dusk)
- [ ] Tests de charge (K6)
- [ ] UAT avec 5 utilisateurs réels avant lancement

---

## 14. Budget prévisionnel

### Investissement initial — Développement

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Développement backend (Laravel) | 3 000 000 | 120h × 25 000 FCFA/h |
| Développement frontend (Tailwind) | 1 500 000 | 60h × 25 000 FCFA/h |
| Intégration paiements | 500 000 | PayDunya, Orange Money API |
| Design UI/UX | 500 000 | Maquettes, composants |
| Tests & QA | 500 000 | Tests automatisés, UAT |
| **Total développement** | **6 000 000** | |

### Infrastructure annuelle

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| VPS (4 vCPU, 8 Go RAM) | 240 000 | 20 000 FCFA/mois |
| Nom de domaine (.ci) | 15 000 | 1 an |
| Sauvegardes (stockage distant) | 60 000 | 5 000 FCFA/mois |
| **Total infrastructure** | **315 000** | |

### Maintenance mensuelle

| Poste | Montant (FCFA) | Détail |
|---|---|---|
| Mises à jour de sécurité | 50 000 | 2h × 25 000 FCFA |
| Support technique | 100 000 | 4h × 25 000 FCFA |
| **Total mensuel** | **150 000** | |

### Récapitulatif

| Poste | Montant (FCFA) |
|---|---|
| Développement | 6 000 000 |
| Infrastructure (1 an) | 315 000 |
| Maintenance (1 an) | 1 800 000 |
| **Budget total 1ère année** | **8 115 000** |

---

## 15. Plan marketing & Communication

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

### Indicateurs de suivi marketing

- **Trafic :** visiteurs uniques (Google Analytics 4)
- **Taux de conversion :** inscriptions / visiteurs
- **CAC :** coût d'acquisition client
- **ROI :** retour sur investissement des campagnes

---

## 16. Déploiement & Hébergement

### Environnements

| Environnement | Outil | Usage |
|---|---|---|
| Développement local | Laravel Herd / Valet | Développement quotidien |
| Staging | Sous-domaine VPS (`staging.edc.ci`) | Tests avant mise en production |
| Production | VPS Hostinger (4 vCPU, 8 Go RAM) | Site live |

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

## 17. Plan de maintenance & Continuité

### Calendrier de maintenance

| Fréquence | Action | Responsable |
|---|---|---|
| Quotidienne | Vérification logs (Sentry, Uptime Robot) | Équipe technique |
| Hebdomadaire | Mise à jour des dépendances (composer, npm) | Développeur |
| Mensuelle | Revue de sécurité, rotation des clés API | Admin système |
| Trimestrielle | Sauvegarde complète, test de restauration | Admin système |
| Annuelle | Renouvellement domaine, audit de sécurité | Direction EDC |

### Plan de continuité

- **Backup :** sauvegardes quotidiennes avec 30 jours de rétention
- **Restauration :** procédure documentée, objectif < 2 heures
- **Transfert :** documentation complète pour reprise par une autre équipe

---

## 18. Livrables finaux

| Livrable | Description |
|---|---|
| **Code source** | Dépôt Git (GitHub/GitLab) avec README complet |
| **Base de données** | Migrations + Seeders (10 utilisateurs fictifs, rôles variés) |
| **Guide d'installation** | Étape par étape (dev local + production) |
| **Documentation technique** | Architecture, routes, services, scheduling, API |
| **Guide administrateur** | Manuel EDC : utilisateurs, formations, paiements, QCM |
| **Guide client** | PDF + vidéo YouTube : inscription, paiement, certificat |
| **Guide enseignant** | PDF + vidéo YouTube : ressources, QCM, résultats |
| **FAQ avancée** | Page web interactive (tous utilisateurs) |
| **Assets design** | Variables CSS, composants Tailwind réutilisables |

---

## 19. Glossaire & Acronymes

### Glossaire technique

| Terme | Définition |
|---|---|
| API | Interface de programmation permettant la communication entre applications |
| CDN | Réseau de diffusion de contenu (accélère la livraison des assets) |
| CSRF | Protection contre les requêtes intersites forgées |
| Webhook | Notification automatique envoyée par un service externe lors d'un événement |
| URL signée | Lien temporaire sécurisé donnant accès à un fichier privé |
| Queue | File d'attente pour l'exécution de tâches en arrière-plan |
| Sanctum | Package Laravel pour l'authentification légère par token |
| Slug | Version URL d'un titre (ex : "ma-formation" pour "Ma Formation") |
| Seeder | Script de peuplement initial de la base de données |
| UAT | Tests d'acceptation utilisateur (validation avec de vrais utilisateurs) |

### Acronymes

| Acronyme | Signification |
|---|---|
| EDC | Excellence Digital Center |
| CDC | Cahier des Charges |
| CIL | Commission de l'Informatique et des Libertés (Côte d'Ivoire) |
| FCFA | Franc CFA (monnaie de l'Afrique de l'Ouest) |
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
| V3.0 | Juin 2026 | Étude de marché, budget, marketing, maintenance, conformité légale, tests, API REST, user journey, glossaire |

---

*Excellence Digital Center — Korhogo / Sirasso, Côte d'Ivoire*
*WhatsApp : +225 07 48 74 61 40*
*Former • Créer • Réussir 🚀*
