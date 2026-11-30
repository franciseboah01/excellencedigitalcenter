# Prochaines étapes — EDC

## État actuel

- **Version actuelle : v0.5.0 — demandes de services**
- L'authentification, les catalogues, l'accueil client et les demandes de services sont implémentés.
- La prochaine version proposée est **v0.6.0 — inscriptions aux formations**.
- Les versions ci-dessous sont une proposition de suivi, pas une autorisation de les réaliser toutes d'un coup. Attendre la demande de l'utilisateur avant de passer à chaque version suivante.

## v0.2.0 — Authentification mobile/API (terminée)

- API Sanctum d'inscription, connexion, profil et déconnexion; jetons révoqués à la déconnexion.
- Jetons avec durée de validité configurable (30 jours par défaut).
- Écrans Flutter d'inscription et de connexion; jeton conservé dans `shared_preferences`.
- Validation des formulaires et présentation des erreurs de l'API.
- Tests backend et test widget Flutter exécutés; APK Android de débogage compilé. Aucun appareil mobile n'était disponible pour un test manuel.

**Résultat :** les routes API et le flux mobile sont en place. Voir `precedent.md` pour les vérifications et les limites de validation.

## v0.3.0 — Catalogue (terminée)

- Schéma de données pour les catégories/services et modules/formations.
- Endpoints publics de consultation; éléments inactifs exclus et résultats triés.
- Écrans Flutter, filtres par catégorie/niveau, états de chargement, erreur, réessai et liste vide.
- Seeder de démonstration explicite; exemples à valider avant publication.
- Suite Laravel, tests widget, analyse Flutter et compilation APK vérifiés.

**Résultat :** les deux catalogues sont consultables depuis l'application et l'API, y compris sans connexion sur l'écran public.

## v0.4.0 — Accueil client (terminée)

- Affichage du compte client à partir du profil renvoyé par Laravel : nom, e-mail, identifiant et date d'inscription.
- Résumé avec le nombre réel de services et formations disponibles, récupéré depuis l'API.
- Accès rapide aux catalogues et déconnexion depuis l'accueil.
- États d'erreur et réessai pour le résumé; aucun indicateur de progression ou certificat fictif.
- Tests backend et widget, analyse/formatage et compilation APK vérifiés.

**Résultat :** après connexion, le client arrive sur son espace personnel. Les données de formation apparaîtront lorsque les inscriptions seront développées.

## v0.5.0 — Demandes de services (terminée)

- API Sanctum pour créer une demande et consulter les demandes du client connecté.
- Le serveur impose le propriétaire et le statut `en_attente`; les champs correspondants envoyés par le mobile ne sont pas utilisés.
- Les demandes sont stockées dans SQLite, filtrées par propriétaire et triées des plus récentes aux plus anciennes.
- Seuls les services actifs appartenant à une catégorie active peuvent être demandés; la description est validée.
- Écrans Flutter de soumission et « Mes demandes », accès depuis l'accueil et depuis le catalogue des services.
- Affichage du service, de la description, de la date et du statut; états vide, erreur et réessai.
- Aucun paiement, pièce jointe ni changement de statut administrateur dans cette version.

**Résultat :** le client connecté peut envoyer une demande réelle et suivre son statut initial depuis l'application.

## Versions ultérieures proposées

- **v0.6.0 — Inscriptions aux formations :** détail, inscription et suivi des formations.
- **v0.7.0 — Administration web Laravel :** espace sécurisé et gestion des utilisateurs, services, catégories, formations et modules, comme prévu au cahier des charges.
- **v0.8.0 et suivantes — Modules avancés :** paiements, ressources pédagogiques, QCM, certificats, notifications et autres fonctionnalités du cahier des charges V6.

L'ordre et le contenu des versions ultérieures pourront être ajustés selon les priorités du projet et les prérequis réels. Mettre à jour ce fichier et `precedent.md` à la fin de chaque version livrée.
