# Excellence Digital Center — MVP

## Consigne préalable pour tout agent

**Avant de commencer toute tâche sur ce projet, chaque agent doit lire `precedent.md` et `suivant.md` à la racine.** Ces fichiers indiquent le niveau de version actuel, le travail déjà réalisé et l'étape prévue. Ne pas commencer la version suivante ni élargir le périmètre sans la demande explicite de l'utilisateur. Après chaque version livrée, mettre à jour ces deux fichiers.

Le workspace contient les deux applications du MVP :

- `backend/` : API Laravel avec Laravel Sanctum.
- `mobile/` : application Flutter pour Android et iOS, avec `shared_preferences` pour le stockage local du jeton.

Le cahier des charges V6 demande Laravel 11, qui n'est plus maintenu. Le backend a donc été créé avec Laravel 13.17, compatible avec PHP 8.5 installé sur la machine. La version mobile actuelle est **v0.5.0**, avec inscription, connexion, catalogues, accueil client et demandes de services.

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

Les demandes sont enregistrées dans la base de données avec le statut initial `en_attente`. Le client connecté ne peut consulter que ses propres demandes. Les paiements, pièces jointes et changements de statut par l'administration ne sont pas encore inclus.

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
