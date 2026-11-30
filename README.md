# Excellence Digital Center — MVP

## Consigne préalable pour tout agent

**Avant de commencer toute tâche sur ce projet, chaque agent doit lire `precedent.md` et `suivant.md` à la racine.** Ces fichiers indiquent le niveau de version actuel, le travail déjà réalisé et l'étape prévue. Ne pas commencer la version suivante ni élargir le périmètre sans la demande explicite de l'utilisateur. Après chaque version livrée, mettre à jour ces deux fichiers.

Le workspace contient les deux applications du MVP :

- `backend/` : API Laravel avec Laravel Sanctum.
- `mobile/` : application Flutter pour Android et iOS, avec `shared_preferences` pour le stockage local du jeton.

Le cahier des charges V6 demande Laravel 11, qui n'est plus maintenu. Le backend a donc été créé avec Laravel 13.17, compatible avec PHP 8.5 installé sur la machine. La version actuelle du projet est **v0.8.0** (application mobile `0.8.0+8`), avec inscription, connexion, catalogues, demandes de services, inscriptions aux formations, administration web Laravel et fondations d'accès conditionnel aux formations.

## Backend

Dans `backend/` :

```powershell
composer install
php artisan migrate
php artisan db:seed --class=Database\Seeders\CatalogDemoSeeder
php artisan serve
```

La configuration locale actuelle utilise SQLite (`database/database.sqlite`) afin de pouvoir démarrer sans serveur MySQL. Le fichier `.env.example` conserve MySQL, comme prévu pour l'environnement de production dans le cahier des charges.
Le seeder de démonstration ajoute des services et formations d'exemple avec des tarifs indicatifs à valider avant publication; ne pas l'exécuter sur une base de production.

Routes disponibles :

- `POST /api/v1/auth/register` — créer un compte (`name`, `email`, `password`, `password_confirmation`).
- `POST /api/v1/auth/login` — ouvrir une session (`email`, `password`).
- `GET /api/v1/user` — consulter le profil avec le jeton Bearer.
- `POST /api/v1/auth/logout` — révoquer le jeton courant.
- `GET /api/v1/services` — consulter le catalogue public des services.
- `GET /api/v1/formations` — consulter le catalogue public des formations.
- `GET /api/v1/demandes` — consulter ses demandes de services (jeton Bearer requis).
- `POST /api/v1/demandes` — envoyer une demande pour un service disponible (jeton Bearer requis).
- `GET /api/v1/inscriptions-formations` — consulter ses inscriptions (jeton Bearer requis).
- `POST /api/v1/inscriptions-formations` — demander l'inscription à une formation disponible (jeton Bearer requis).

Les demandes sont enregistrées dans la base de données avec le statut initial `en_attente`. Le client connecté ne peut consulter que ses propres demandes. Les paiements de demandes de services et les pièces jointes ne sont pas encore inclus.
Les inscriptions sont enregistrées en base avec un statut initial `en_attente`; chaque client ne peut s'inscrire qu'une fois à une formation donnée. La liste inclut un champ `access` calculé par le serveur : les conditions d'accès ne sont remplies que si l'inscription est validée, la formation et son module sont actifs, et un paiement intégral en XOF est confirmé.

La v0.8.0 fournit le schéma `paiements` et les règles d'évaluation d'accès, mais **aucun prestataire, paiement simulé, endpoint de création/confirmation de paiement, versement fractionné ou ressource pédagogique protégée**. Un paiement n'est considéré comme confirmé qu'avec le statut `paye`, une date `paid_at`, un prestataire et une référence de transaction, le type intégral, la devise XOF et un montant au moins égal au tarif de la formation. La validation doit provenir d'un mécanisme serveur de confiance qui reste à intégrer; le client ne peut pas déclarer un paiement réussi.

## Administration web

L'espace d'administration est disponible à `/admin/login`. Pour le premier accès seulement, créez un compte normal (par exemple via l'application), puis attribuez-lui le rôle administrateur en SSH depuis le dossier `backend/` :

```powershell
php artisan edc:grant-admin admin@example.com
```

Cette commande n'accepte que l'adresse d'un compte existant. Une fois connecté à `/admin`, ouvrir **Utilisateurs** pour créer directement des comptes administrateur distincts avec leur adresse e-mail et un mot de passe d'au moins 12 caractères. Les administrateurs actifs peuvent gérer les utilisateurs (recherche et suspension), les catégories, services, modules et formations, ainsi que les statuts des demandes de services et des inscriptions. Les utilisateurs suspendus ne peuvent plus se connecter à l'API et leurs jetons sont révoqués. L'inscription mobile/API ne peut pas attribuer le rôle administrateur. Ne partagez jamais les identifiants d'administration.

Les jetons Sanctum expirent après 30 jours par défaut (`SANCTUM_EXPIRATION=43200` minutes dans `.env.example`); cette durée est configurable.

## Application mobile

Dans `mobile/` :

```powershell
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

L'URL ci-dessus est prévue pour l'émulateur Android. Flutter Web utilise par défaut `http://127.0.0.1:8000/api/v1`. Pour un appareil physique, remplacer `10.0.2.2` par l'adresse IP locale du PC et lancer Laravel en écoutant sur le réseau (`php artisan serve --host=0.0.0.0`). Sur iOS, définir `API_BASE_URL` avec l'adresse joignable depuis l'appareil; les builds iOS nécessitent macOS.

## Vérifications

```powershell
# Depuis backend/
php artisan test

# Depuis mobile/
flutter test
flutter analyze
```

## Déploiement Alwaysdata

Le guide [Guide_deploiement_Alwaysdata_EDC.md](./Guide_deploiement_Alwaysdata_EDC.md) décrit le déploiement du backend Laravel sur Alwaysdata et le build Android de test via `API_BASE_URL`. Le déploiement public reste à effectuer après configuration du compte, de la base et du site HTTPS.
