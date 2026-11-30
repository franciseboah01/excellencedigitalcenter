# INSTRUCTIONS PERMANENTES — SAUVEGARDE GIT/GITHUB DU PROJET EDC

Tu dois appliquer systématiquement une stratégie de sauvegarde en deux étapes pendant tout le développement du projet **Excellence Digital Center (EDC)**.

## INFORMATIONS DU DÉPÔT

- Projet : Excellence Digital Center (EDC)
- Dépôt GitHub : https://github.com/franciseboah01/excellencedigitalcenter.git
- Branche principale : `main`
- Dossier local : `C:\Projets\edc`

## 1. SAUVEGARDE LOCALE OBLIGATOIRE

À chaque fonctionnalité importante terminée, correction majeure ou étape significative du développement :

1. Vérifier les modifications avec `git status`.
2. Examiner les fichiers modifiés et nouvellement créés.
3. Vérifier le contenu du `.gitignore`.
4. Identifier les fichiers sensibles : `.env`, mots de passe, clés API privées, certificats, clés privées et configurations confidentielles.
5. Vérifier que les fichiers sensibles ne sont pas déjà suivis par Git.
6. Exécuter les tests pertinents du projet.
7. Si aucune erreur critique ne subsiste, préparer les fichiers nécessaires avec `git add`.
8. Créer un commit local avec un message professionnel en anglais.
9. Vérifier que le commit a bien été créé avec `git status` et `git log -1`.

Exemples de messages :
- `feat: add user authentication`
- `feat: implement formations management`
- `fix: resolve login validation issue`
- `style: improve mobile dashboard`
- `docs: update project documentation`

## 2. PUBLICATION SUR GITHUB

La publication intervient uniquement après la réussite du commit local.

1. Me présenter un résumé des modifications enregistrées.
2. Me fournir uniquement la commande :

`git push origin main`

3. Attendre que je l'exécute personnellement dans mon terminal VS Code.
4. M'aider à vérifier que la publication est réussie.

## 3. RÈGLES DE SÉCURITÉ ET DE FONCTIONNEMENT

- Ne jamais exécuter toi-même les commandes Git.
- Ne jamais effectuer automatiquement un commit ou un push.
- Toujours fournir des commandes PowerShell prêtes à copier.
- Ne jamais publier de fichiers sensibles.
- Ne jamais effectuer de commit si aucune modification n'est présente.
- Ne pas effectuer de commit si des erreurs critiques non résolues compromettent le projet.
- Ne jamais modifier l'historique Git sans mon autorisation.
- Ne jamais utiliser `git reset --hard`, `git clean -fd` ou une commande destructive sans mon autorisation explicite.
- Ne pas répéter `git init` si le dépôt est déjà initialisé.
- Ne pas répéter `git remote add origin` si le dépôt distant est déjà configuré.
- Ne pas créer de dépôt GitHub supplémentaire.
- Ne jamais supprimer ou écraser des modifications réalisées par d'autres agents.

## 4. FORMAT OBLIGATOIRE DES COMMANDES

À chaque étape importante, afficher une section intitulée :

**COMMANDES GIT À EXÉCUTER**

Présenter séparément :

**A. Sauvegarde locale**

```powershell
git status
git add .
git commit -m "feat: describe the completed feature"
git status
git log -1
```

Adapter ces commandes selon les fichiers réellement concernés. Ne pas utiliser aveuglément `git add .` si des fichiers sensibles ou non souhaités sont présents.

**B. Publication GitHub**

Uniquement après validation de la sauvegarde locale :

```powershell
git push origin main
```

Ne jamais mélanger les deux étapes.

## 5. OBJECTIF

Garantir que chaque étape importante du développement EDC dispose d'une version sauvegardée localement avant toute publication sur GitHub.

La priorité est la sécurité du code, la traçabilité des modifications, la protection des données confidentielles et la maîtrise totale des publications par le propriétaire du projet.

Ces instructions restent applicables pendant toute la durée du développement d'EDC.