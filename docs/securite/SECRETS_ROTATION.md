# Procédure et calendrier de rotation des secrets — EDC

## 1. Calendrier recommandé (tous les 6 à 12 mois, ou immédiatement en cas d'incident)

| Secret | Fréquence | Impact de la rotation |
| :--- | :--- | :--- |
| **`APP_KEY`** | Tous les 12 mois (ou après fuite) | **Attention** : invalide toutes les sessions web chiffrées (`SESSION_ENCRYPT=true`) et les colonnes chiffrées en base (`two_factor_secret` des admins). Avant de tourner `APP_KEY`, utilisez `APP_PREVIOUS_KEYS=<ancienne_cle>` (supporté par Laravel) puis ré-chiffrez les secrets 2FA ou réinitialisez le 2FA des comptes d'équipe. |
| **Clés API Mailjet (`MAIL_USERNAME` / `MAIL_PASSWORD`)** | Tous les 6 à 12 mois | Aucune coupure si la nouvelle clé est créée avant révocation de l'ancienne dans Mailjet. |
| **Clé de compte de service Firebase Admin (`firebase-*.json`)** | Tous les 6 à 12 mois | Générer une nouvelle clé privée JSON dans Firebase Console → uploader sur Alwaysdata (`chmod 600`) → mettre à jour `FIREBASE_CREDENTIALS` → `php artisan config:cache` → supprimer l'ancienne clé dans Firebase Console. |
| **Mot de passe MySQL (`DB_PASSWORD`)** | Tous les 6 à 12 mois | Mettre à jour dans le panel Alwaysdata → mettre à jour `.env` → `php artisan config:cache` → tester `~/www/edc/scripts/backup.sh`. |
| **Phrase secrète de sauvegarde (`~/.edc-backup-passphrase`)** | Tous les 12 mois | Conserver l'ancienne phrase dans votre coffre-fort tant que des archives chiffrées avec elle existent (14 jours + copies hors site). |

---

## 2. Séparation des privilèges MySQL (Alwaysdata)

- Dans l'interface Alwaysdata (`Bases de données → MySQL → Utilisateurs`), il est possible de créer deux utilisateurs MySQL :
  1. `excellencedc_migrate` (droits complets `ALL PRIVILEGES` sur la base) : utilisé uniquement manuellement lors des déploiements avec migrations (`php artisan migrate`).
  2. `excellencedc_app` (droits restreints `SELECT, INSERT, UPDATE, DELETE`) : renseigné dans `.env` pour l'exécution quotidienne de Laravel.
- Si votre offre Alwaysdata Free limite le nombre d'utilisateurs MySQL, conservez l'utilisateur unique avec un mot de passe aléatoire de 32+ caractères et la restriction réseau locale (`mysql-excellencedc.alwaysdata.net`, jamais exposé sur Internet).
