# Décisions d'architecture sécurité et surveillance externe — EDC

## 1. Surveillance externe gratuite sur `/up` (UptimeRobot)

Étant donné que les workers web Alwaysdata Free ne peuvent pas ouvrir de connexions sortantes (empêchant l'usage d'un SDK Sentry côté web), la surveillance de disponibilité repose sur deux niveaux complémentaires :

1. **Interne (cron Alwaysdata toutes les 5 min)** : `php artisan monitor:health` vérifie `failed_jobs`, le retard de la file d'attente, les pics d'échecs d'authentification et l'espace disque, puis envoie un e-mail au `super_admin` (avec anti-doublon 60 min).
2. **Externe (UptimeRobot gratuit)** :
   - Créez un compte gratuit sur [https://uptimerobot.com](https://uptimerobot.com).
   - Ajoutez un moniteur **HTTP(s)** :
     - **URL** : `https://excellencedc.alwaysdata.net/up`
     - **Intervalle** : 5 minutes
     - **Alerte** : e-mail du `super_admin` (et optionnellement Telegram/WhatsApp/SMS).
   - UptimeRobot vérifie aussi automatiquement l'expiration du certificat TLS et alerte en cas d'indisponibilité ou d'erreur 5xx.

---

## 2. Choix assumé : pas de SSL Pinning en Phase 1

- **Décision** : Le certificate/public-key pinning n'est **pas** implémenté dans l'application mobile Flutter en Phase 1.
- **Justification** : Alwaysdata gère et renouvelle automatiquement les certificats TLS Let's Encrypt tous les 60–90 jours. Sans infrastructure de rotation dynamique de pins (ou backup pins gérés sur une CA dédiée), un renouvellement de certificat bloquerait immédiatement tous les utilisateurs mobiles tant qu'ils ne mettent pas l'application à jour.
- **Mesures compensatoires en place** : `usesCleartextTraffic="false"` dans `AndroidManifest.xml`, contrôle strict `https://` obligatoire dans `ApiConfig` en release, HSTS activé côté serveur.
- **Conditions pour le réévaluer** : Passage sur un domaine propre + CDN (ex. Cloudflare) ou gestion maîtrisée des clés TLS avec au moins 2 pins de secours (SPKI) et processus de mise à jour forcée validé en production.

---

## 3. Choix assumé : signature Authenticode Windows (option budgétaire)

- **Décision** : L'installateur Windows `EDC-Admin-Setup.exe` n'est pas signé Authenticode pour l'instant (certificat payant OV/EV ~200–400 €/an).
- **Mesure compensatoire** : Publication systématique de l'empreinte **SHA-256** à côté du lien de téléchargement afin que les administrateurs et formateurs puissent vérifier l'intégrité du fichier avant exécution (`Get-FileHash EDC-Admin-Setup.exe -Algorithm SHA256`).
