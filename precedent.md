# Étapes et fonctionnalités déjà réalisées — EDC

## Niveau de version actuel : v0.5.0 — demandes de services

Les versions v0.1.0 à v0.3.0 ont établi le socle, l'authentification et les catalogues. La version v0.4.0 ajoute l'accueil client; la v0.5.0 permet au client de soumettre et consulter ses demandes de services. **Les inscriptions, la progression, les certificats et la gestion administrative restent à développer.**

### Réalisé

- Création de `backend/` avec Laravel 13.17 et PHP 8.5.
- Installation de Laravel Sanctum et création des routes API.
- Présence de la route protégée `GET /api/v1/user`.
- Configuration locale du backend avec SQLite et création de la base `database/database.sqlite`.
- Conservation de MySQL dans la configuration modèle `.env.example`, conformément à la cible prévue par le cahier des charges.
- Création de `mobile/` avec Flutter pour Android et iOS.
- Ajout de `shared_preferences` pour le stockage local du jeton d'authentification.
- Ajout du README racine avec les commandes de démarrage des projets.
- Ajout de l'authentification API : inscription, connexion, consultation du profil et déconnexion avec jetons Laravel Sanctum.
- Normalisation des adresses e-mail lors de l'inscription et de la connexion; hachage des mots de passe via le cast Laravel.
- Protection des routes de profil et de déconnexion par Sanctum; limitation des tentatives d'inscription et de connexion.
- Durée de validité Sanctum configurable, avec une valeur par défaut de 30 jours.
- Ajout des tests backend couvrant inscription, validation, connexion, identifiants invalides, profil protégé et révocation du jeton.
- Ajout des écrans Flutter de connexion et d'inscription, avec validation locale des champs et affichage des erreurs API.
- Persistance du jeton avec `shared_preferences`, restauration de session au démarrage et suppression locale à la déconnexion.
- Configuration de l'adresse API via `API_BASE_URL`, avec valeurs par défaut pour le Web et l'émulateur Android.
- Ajout de l'autorisation réseau Android et activation du HTTP non chiffré uniquement dans la configuration Android de débogage.
- Version de l'application Flutter portée à `0.2.0+2`.
- Ajout des modèles, relations et migrations Laravel pour les catégories, services, modules et formations.
- Ajout des endpoints publics `GET /api/v1/services` et `GET /api/v1/formations`, avec ressources JSON et limitation de débit.
- Masquage des services/formations inactifs et de ceux liés à une catégorie/un module inactif; tri des services et des formations selon leur catégorie ou niveau.
- Ajout d'un seeder de démonstration distinct et relançable, avec des exemples clairement à valider avant publication.
- Ajout des écrans Flutter de catalogue après connexion et d'un accès public depuis l'écran de connexion.
- Ajout du filtrage par catégorie de service et niveau de formation, avec états de chargement, erreur/réessai et liste vide.
- Version de l'application Flutter portée à `0.3.0+3`.
- Ajout de la date de création du compte à la réponse du profil Laravel, sans exposer de données sensibles.
- Ajout de l'accueil client Flutter après authentification : identité, adresse e-mail, identifiant client et date d'inscription.
- Affichage des nombres réels de services et de formations disponibles, chargés depuis les endpoints du catalogue.
- Ajout de raccourcis vers les onglets Services et Formations, avec accès à la déconnexion.
- Ajout des états de chargement, erreur et réessai pour les indicateurs du catalogue.
- Affichage explicite du fait que les inscriptions, la progression et les certificats ne sont pas encore disponibles; aucun faux indicateur de progression n'est présenté.
- Version de l'application Flutter portée à `0.4.0+4`.
- Ajout du stockage des demandes de services dans `demandes_service` avec des relations vers le client et le service.
- Ajout des endpoints Sanctum `GET /api/v1/demandes` et `POST /api/v1/demandes`, limités au propriétaire connecté.
- Attribution serveur du client et du statut initial `en_attente`; les champs `user_id` et `status` fournis par le mobile ne sont pas acceptés comme source d'autorité.
- Refus des services inactifs ou liés à une catégorie inactive; validation des descriptions.
- Ajout des écrans Flutter de soumission et de consultation des demandes, avec accès depuis l'accueil et le catalogue.
- Affichage des statuts et des états de chargement, erreur, réessai et liste vide.
- Version de l'application Flutter portée à `0.5.0+5`.

### Vérifications effectuées

- Migrations Laravel exécutées avec succès.
- Suite Laravel complète : **11 tests, 57 assertions réussis**.
- Suite Laravel après v0.5.0 : **16 tests, 84 assertions réussis**.
- Tests widget Flutter : **10 tests** sur l'authentification, le catalogue, l'accueil client et les demandes.
- `flutter analyze` exécuté sans problème.
- Formatage Dart vérifié; PHP Pint passe sur les fichiers concernés par la v0.5.0.
- APK Android de débogage compilé avec succès (`mobile/build/app/outputs/flutter-apk/app-debug.apk`).
- Appels HTTP réels vérifiés sur les deux endpoints; le catalogue de démonstration renvoie 3 services et 3 formations.
- Parcours manuel sur un téléphone/émulateur non vérifié : aucun appareil Android ou iOS n'était disponible dans l'environnement.

### Pas encore réalisé

- CRUD administrateur des services, catégories, modules et formations.
- Inscriptions, paiements et autres fonctionnalités métier.
- Pour les demandes de services : pièces jointes, paiements et gestion des statuts par l'administration.
- Progression réelle des formations et certificats; ils nécessitent les modules d'inscription et de certification.
- Vérification de l'adresse e-mail à l'inscription.
- Connexion à une base de données MySQL locale ou de production.

La prochaine étape proposée est décrite dans [`suivant.md`](./suivant.md). Ne pas la démarrer sans la demande de l'utilisateur.
