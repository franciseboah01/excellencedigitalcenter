# Plan de réponse à incident de sécurité — Excellence Digital Center (EDC)

## 1. Détection
Sources d'alerte :
- E-mails automatiques de `php artisan monitor:health` (pic d'échecs d'authentification, tâches en échec, saturation disque).
- Alertes **UptimeRobot** sur `https://excellencedc.alwaysdata.net/up`.
- Signalement d'un client, formateur ou administrateur.
- Vérification d'intégrité du journal d'audit : `php artisan audit:verify-chain`.

---

## 2. Confinement immédiat (premières 15 minutes)

Connectez-vous en SSH sur Alwaysdata (`cd ~/www/edc/backend`) :

```bash
# 1. Révoquer immédiatement tous les jetons API ET toutes les sessions web
php artisan security:revoke-all-tokens --include-sessions

# 2. Si nécessaire, passer le site en mode maintenance le temps d'investiguer
php artisan down --retry=60

# 3. Vérifier que le journal d'audit n'a pas été falsifié
php artisan audit:verify-chain
```

Actions complémentaires :
- Suspendre tout compte compromis depuis `/admin/users` ou via Tinker (`User::where('email', ...)->update(['is_active' => false])`).
- Tourner immédiatement les secrets potentiellement exposés (voir `docs/SECRETS_ROTATION.md`).
- Conserver une copie des journaux (`storage/logs/security-*.log`, `storage/logs/laravel-*.log`) et exporter la table `audit_logs` avant toute modification.

---

## 3. Éradication et restauration
- Identifier la cause racine (compte compromis, dépendance vulnérable, mauvaise configuration).
- Corriger le code, exécuter `php artisan test` et `php artisan security:check`.
- Si la base de données a été altérée, restaurer la dernière sauvegarde chiffrée saine (voir `docs/RESTORE.md`).
- Remettre le service en ligne : `php artisan up`.

---

## 4. Communication et notification légale (Côte d'Ivoire — ARTCI / référence 72 h)

En cas de violation de données à caractère personnel présentant un risque pour les personnes concernées :
- **Délai de référence** : notification sous **72 heures** à l'autorité compétente (**ARTCI — Autorité de Régulation des Télécommunications/TIC de Côte d'Ivoire**, à confirmer avec votre conseil juridique selon la loi n° 2013-450 relative à la protection des données à caractère personnel) et information des personnes affectées si le risque est élevé.

### Modèle de notification aux utilisateurs concernés
> **Objet :** Information importante concernant la sécurité de votre compte Excellence Digital Center (EDC)
>
> Bonjour,
>
> Le [DATE], notre équipe technique a détecté un incident de sécurité ayant potentiellement affecté [NATURE DES DONNÉES : ex. adresses e-mail / historique de demandes].
>
> **Mesures immédiates prises :**
> - Toutes les sessions actives ont été révoquées et la faille a été corrigée le [DATE/HEURE].
> - Aucun mot de passe en clair n'était stocké (hachage bcrypt).
>
> **Actions recommandées de votre part :**
> - Réinitialisez votre mot de passe sur l'application EDC (et sur tout autre service où vous auriez réutilisé le même mot de passe).
> - Méfiez-vous de tout message suspect vous demandant un paiement ou un code de vérification.
>
> Pour toute question, contactez-nous à : [EMAIL CONTACT EDC].
>
> L'équipe Excellence Digital Center
