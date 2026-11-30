# Prochaines étapes — EDC

## État actuel

- **Version actuelle : v0.8.0 — fondations de paiement et règles d'accès**
- L'authentification, les catalogues, l'accueil client, les demandes de services, les inscriptions aux formations et l'administration web sont implémentés.
- La v0.8.0 établit les règles d'accès conditionnées par une inscription validée, une formation active et un paiement intégral confirmé.
- Avant v0.9.0, l'utilisateur a demandé le déploiement de test sur Alwaysdata (`excellencedc.alwaysdata.net`) et le build d'un APK Android. Le site et l'API répondent maintenant; `/api/v1/formations` renvoie un catalogue vide tant que les contenus ne sont pas saisis. Les contenus seront saisis manuellement; le seeder de démonstration ne doit pas être exécuté. L'interface de création d'administrateurs dédiée est ajoutée localement et devra être déployée sur Alwaysdata.
- La prochaine version à cadrer est **v0.9.0 — intégration d'un prestataire de paiement**, après choix explicite du prestataire.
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

## v0.6.0 — Inscriptions aux formations (terminée)

- API Sanctum pour demander une inscription et consulter les inscriptions du client connecté.
- Unicité par client et formation; le serveur attribue le client et le statut `en_attente`.
- Les formations inactives et celles d'un module inactif ne peuvent pas être demandées.
- Écran de détail avec module, durée, tarif indicatif et description; accès à la demande d'inscription depuis le catalogue.
- Écran « Mes formations » avec le statut de validation, la date de la demande, les états vide/erreur et le réessai.
- La validation administrative, le paiement, les ressources et la progression pédagogique ne sont pas inclus dans cette version.

**Résultat :** le client peut demander une inscription et suivre son état de validation; aucune validation ou progression fictive n'est affichée.

## v0.7.0 — Administration web Laravel (terminée)

- Espace web `/admin` protégé par session Laravel et rôle administrateur actif.
- Authentification réservée aux administrateurs actifs; la première promotion se fait via `php artisan edc:grant-admin <email>`, puis les admins actifs peuvent créer d'autres comptes admin distincts depuis « Utilisateurs ». Aucun rôle admin n'est attribuable par l'inscription publique.
- Tableau de bord avec compteurs réels et navigation vers les fonctions de gestion.
- CRUD des catégories, services, modules et formations, avec validation, recherche/tri de base et pagination.
- Gestion des utilisateurs avec recherche et suspension/réactivation; suspension révoque les jetons API.
- Traitement des demandes de services et validation/refus des inscriptions aux formations.
- Suppression bloquée pour les éléments encore référencés.
- Aucun paiement, gestion pédagogique, QCM, certificat, blog ou configuration générale dans cette version.

**Résultat :** les administrateurs autorisés peuvent maintenir les catalogues et traiter les demandes depuis Laravel.

## v0.8.0 — Fondations de paiement et accès aux formations (terminée)

- Ajout du registre `paiements`, lié aux inscriptions de formation, avec montant entier en XOF, type, statut, prestataire/référence facultatifs et date de confirmation.
- Une référence de transaction ne peut être enregistrée qu'une fois par prestataire.
- Évaluation d'accès côté serveur : inscription validée, formation et module actifs, et au moins un paiement intégral confirmé dont le montant couvre le tarif.
- Un paiement en attente, échoué, sans `paid_at`, dans une autre devise ou constitué de versements partiels ne donne pas accès.
- Ajout de l'état des conditions d'accès à la réponse des inscriptions et affichage explicatif dans « Mes formations ».
- Aucun paiement n'est créé ou confirmé par une route publique; aucun prestataire, flux de paiement simulé, fractionnement ou contenu pédagogique n'est ajouté.

**Résultat :** les règles serveur et la structure nécessaires sont en place sans prétendre recevoir ou vérifier un paiement réel.

## Versions ultérieures proposées

- **v0.9.0 — Intégration d'un prestataire de paiement :** choisir le prestataire, cadrer les clés/secrets et intégrer le parcours réel avec vérification serveur des notifications avant tout accès.
- **v0.10.0 et suivantes — Modules pédagogiques :** ressources protégées, progression, QCM, certificats, notifications et autres fonctionnalités du cahier des charges V6.

L'ordre et le contenu des versions ultérieures pourront être ajustés selon les priorités du projet et les prérequis réels. Mettre à jour ce fichier et `precedent.md` à la fin de chaque version livrée.
