# Déploiement EDC sur Alwaysdata

## État

Ce guide prépare le déploiement de la v0.8.0 sur `excellencedc.alwaysdata.net` et la création d'un APK Android destiné aux essais internes. Le déploiement n'est pas encore effectué; les routes `/up` et `/api/v1/formations` renvoient actuellement 404. Ne jamais copier de mot de passe, de clé privée ou de fichier `.env` dans Git ou dans une conversation.

Le choix est de saisir les formations et services manuellement via l'administration; ne pas lancer le seeder de démonstration sur ce site.

Le backend exige PHP `^8.3`; choisir PHP 8.5 sur Alwaysdata, également utilisé localement. Le site Laravel doit pointer vers le dossier `backend/public`, jamais vers la racine du dépôt.

## 1. Préparer l'hébergement

Dans le panneau Alwaysdata :

1. Dans **Environment > PHP**, choisir PHP 8.5.
2. Dans **Databases > MySQL**, créer une nouvelle base MariaDB/MySQL et un utilisateur avec les droits nécessaires. Garder les noms et le mot de passe dans le panneau ou dans le `.env` du serveur; ne pas les envoyer dans le chat.
3. Dans **Remote access > SSH/SFTP**, vérifier qu'un utilisateur SSH est actif et préférer une clé SSH.
4. Après le clonage du dépôt (étape 2), ajouter le site PHP `excellencedc.alwaysdata.net`, configurer son répertoire racine vers `~/www/edc/backend/public`, puis activer le certificat HTTPS et **Force HTTPS**.

Pour Alwaysdata, l'hôte de base suit la forme `mysql-[nom_du_compte].alwaysdata.net`, port `3306`. Les valeurs exactes de la base et de son utilisateur sont visibles dans le panneau **Databases > MySQL**.

Documentation officielle : [PHP](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/), [création d'un site](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/), [MariaDB/MySQL](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/), [SSH](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/ssh/) et [HTTPS](https://help.alwaysdata.com/en/docs/web-hosting/sites/ssl-tls/redirect-http-to-https/).

## 2. Déployer le code

Depuis la session SSH Alwaysdata, cloner le dépôt dans un répertoire non public :

```sh
mkdir -p ~/www
cd ~/www
git clone https://github.com/franciseboah01/excellencedigitalcenter.git edc
cd ~/www/edc/backend
```

Le compte GitHub doit permettre au serveur de lire le dépôt. Ne pas mettre de jeton GitHub directement dans l'URL de clonage. Si l'accès est privé, utiliser une clé de déploiement SSH configurée dans GitHub.

Maintenant que le dossier `public` existe, créer le site dans **Web > Sites** et vérifier que son répertoire racine est bien `~/www/edc/backend/public`.

Vérifier les outils et choisir une version de Node compatible avec Vite 8 (Node.js 22.12 ou plus récent) :

```sh
php -v
composer --version
node --version
npm --version
```

Installer les dépendances PHP et construire les ressources de l'administration Laravel :

```sh
composer install --no-dev --optimize-autoloader --no-interaction
npm install --no-audit --no-fund
npm run build
```

`public/build` est ignoré par Git : il doit être généré sur le serveur à chaque déploiement.

## 3. Configurer Laravel en production

Créer `.env` uniquement sur le serveur, sans modifier ou publier `backend/.env.example` :

```sh
cd ~/www/edc/backend
test -f .env || cp .env.example .env
nano .env
```

Configurer au minimum ces valeurs en remplaçant les champs entre chevrons par les informations du panneau Alwaysdata :

```dotenv
APP_NAME="Excellence Digital Center"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://excellencedc.alwaysdata.net
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=mysql-excellencedc.alwaysdata.net
DB_PORT=3306
DB_DATABASE=<nom exact de la base>
DB_USERNAME=<nom exact de l'utilisateur>
DB_PASSWORD=<mot de passe de la base>

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

Ne pas conserver les valeurs de développement de `.env.example` telles que `APP_DEBUG=true` ou `DB_HOST=127.0.0.1`. Générer `APP_KEY` une seule fois pour cette installation et ne pas la régénérer lors des mises à jour :

```sh
php artisan key:generate
chmod 600 .env
chmod -R u+rwX storage bootstrap/cache
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Les éléments du `CatalogDemoSeeder` sont des exemples explicitement signalés comme tels, avec des tarifs indicatifs. **Ne pas exécuter ce seeder** : les contenus seront ajoutés manuellement à l'administration après création d'un compte admin.

## 4. Vérifier le backend

Après activation du site et du certificat HTTPS, tester :

```sh
curl -i https://excellencedc.alwaysdata.net/up
curl -i https://excellencedc.alwaysdata.net/api/v1/services
curl -i https://excellencedc.alwaysdata.net/api/v1/formations
```

La route `/up` doit répondre `200`. Si Laravel renvoie une erreur, consulter les journaux du site et `storage/logs/laravel.log`; ne pas activer `APP_DEBUG` sur le site public.

Pour le tout premier accès à l'administration uniquement, créer un compte client via l'application, puis promouvoir explicitement ce compte depuis SSH :

```sh
cd ~/www/edc/backend
php artisan edc:grant-admin <adresse-courriel-du-compte>
```

Après cette première connexion, créer les comptes administrateur supplémentaires depuis **Administration > Utilisateurs > Créer un administrateur**. Chaque administrateur a son propre e-mail et mot de passe; le mot de passe doit contenir au moins 12 caractères.

## 5. Construire et installer l'application Android

Une fois l'API HTTPS vérifiée, depuis PowerShell sur le PC :

```powershell
Set-Location 'C:\Projets\edc\mobile'
flutter clean
flutter pub get
flutter test
flutter analyze
flutter build apk --release --dart-define=API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1
```

L'APK est créé dans `build\app\outputs\flutter-apk\app-release.apk`. Le projet utilise actuellement la signature Android de débogage pour le build `release` : cet APK convient à l'installation directe pour des essais, **pas à une publication Play Store**.

Pour installer sur un téléphone Android connecté avec le débogage USB autorisé :

```powershell
adb install -r build\app\outputs\flutter-apk\app-release.apk
```

Avant une distribution publique, configurer une signature Android de production et conserver le keystore et ses mots de passe hors du dépôt.
