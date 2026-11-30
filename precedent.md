# Étapes et fonctionnalités déjà réalisées — EDC

## Niveau de version actuel : v0.8.0 — fondations de paiement et accès aux formations

Les versions v0.1.0 à v0.7.0 ont établi le socle, l'authentification, les catalogues, l'accueil client, les demandes de services et d'inscription, ainsi que l'administration Laravel. La v0.8.0 ajoute le registre initial des paiements et l'évaluation serveur des conditions d'accès. **Aucun prestataire de paiement ni contenu pédagogique protégé n'est encore intégré.**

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
- Ajout du stockage des inscriptions aux formations dans `inscriptions_formation`, avec unicité par client et formation.
- Ajout des endpoints Sanctum `GET` et `POST /api/v1/inscriptions-formations`, limités au propriétaire connecté.
- Attribution serveur du client et du statut initial `en_attente`; refus des formations inactives et des modules inactifs.
- Ajout de l'écran détail formation et du parcours de demande d'inscription depuis le catalogue.
- Ajout de « Mes formations » avec date et statut de validation, accessible depuis l'accueil client.
- Version de l'application Flutter portée à `0.6.0+6`.
- Ajout des rôles `client`/`admin` et du statut actif/inactif des comptes; les inscriptions publiques ne peuvent pas attribuer le rôle administrateur.
- Ajout de l'authentification web Laravel, de la protection du back-office et de la commande `edc:grant-admin` pour promouvoir explicitement un compte existant.
- Ajout du tableau de bord d'administration et des interfaces CRUD pour catégories, services, modules et formations.
- Ajout de la recherche des utilisateurs et de leur suspension/réactivation; la suspension révoque les jetons API.
- Ajout de la création de comptes administrateur dédiés depuis la page « Utilisateurs » de l'administration; les mots de passe doivent contenir au moins 12 caractères. La commande `edc:grant-admin` reste réservée au premier accès initial.
- Ajout du traitement des demandes de services et de la validation/refus des demandes d'inscription aux formations.
- Blocage des suppressions d'entités encore référencées par des services, formations ou inscriptions.
- Ajout du registre `paiements` lié aux inscriptions, avec montant en XOF, type, statut, prestataire/référence facultatifs et date de confirmation.
- Ajout des règles d'accès serveur : inscription validée, formation/module actifs et paiement intégral confirmé (statut `paye`, `paid_at` renseigné, XOF, montant au moins égal au tarif).
- Exclusion des paiements en attente/échoués/non confirmés, des autres devises et de paiements partiels; aucun endpoint client ne peut déclarer un paiement réussi.
- Ajout de l'évaluation d'accès à la réponse API des inscriptions et d'un indicateur explicatif dans l'écran Flutter « Mes formations ».
- Version mobile portée à `0.8.0+8`.

### Vérifications effectuées

- Migrations v0.7.0 exécutées sur la base locale; migration v0.8.0 appliquée à SQLite locale et exercée par la suite de tests avec `RefreshDatabase`.
- Suite Laravel complète : **11 tests, 57 assertions réussis**.
- Suite Laravel après v0.5.0 : **16 tests, 84 assertions réussis**.
- Suite Laravel après v0.6.0 : **21 tests, 110 assertions réussis**.
- Suite Laravel après v0.7.0 : **32 tests, 173 assertions réussis**.
- Tests widget Flutter après v0.7.0 : **13 tests** sur l'authentification, le catalogue, l'accueil client, les demandes et les inscriptions aux formations.
- `flutter analyze` exécuté sans problème.
- Suite Laravel complète après la v0.8.0 : **35 tests, 191 assertions réussis**.
- Suite Laravel après ajout de la création d'administrateurs depuis l'espace web : **37 tests, 209 assertions réussis**.
- Tests widget Flutter relancés après v0.8.0 : **13 tests réussis**; `flutter analyze` sans problème.
- Pint passe sur les fichiers PHP modifiés; formatage Dart effectué sur les fichiers Flutter modifiés.
- Formatage Dart vérifié; PHP Pint passe sur les fichiers concernés par la v0.7.0.
- APK Android de débogage compilé avec succès (`mobile/build/app/outputs/flutter-apk/app-debug.apk`).
- Appels HTTP réels vérifiés sur les deux endpoints; le catalogue de démonstration renvoie 3 services et 3 formations.
- Parcours manuel sur un téléphone/émulateur non vérifié : aucun appareil Android ou iOS n'était disponible dans l'environnement.

### Pas encore réalisé

- Intégration d'un prestataire, initiation des paiements et vérification serveur des notifications.
- Paiements des demandes de services et versements fractionnés.
- Ressources pédagogiques, progression réelle, QCM et certificats.
- Pièces jointes aux demandes de services.
- Vérification de l'adresse e-mail à l'inscription.
- Connexion à une base de données MySQL locale ou de production.

La prochaine étape proposée est décrite dans [`suivant.md`](./suivant.md). Ne pas la démarrer sans la demande de l'utilisateur.
