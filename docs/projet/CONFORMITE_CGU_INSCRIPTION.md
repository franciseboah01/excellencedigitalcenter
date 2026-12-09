# Spécification — Lecture obligatoire des CGU & Politique de confidentialité à l'inscription

> **Date** : 07/12/2026  
> **Statut** : Implémenté et testé (`v1.1.5+24`)  
> **Périmètre** : Application mobile Flutter (`mobile/`) + Backend Laravel (`backend/`)

---

## 1. Constat actuel

Lors de la création de compte dans l'application mobile EDC (`mobile/lib/main.dart`), le client peut cocher la case d'acceptation des **Conditions Générales d'Utilisation (CGU)** et de la **Politique de confidentialité** directement, sans jamais ouvrir ni lire ces documents.

### Risques identifiés
- **Juridique / RGPD / Google Play** : un consentement non éclairé (textes inaccessibles ou jamais consultés) est plus fragile en cas de litige ou de contrôle Google Play Console.
- **Relation client** : les règles importantes d'EDC (fonctionnement des paiements par tranches, déblocage des cours, obtention du certificat, confidentialité des données, suppression de compte) ne sont pas connues de l'apprenant avant son inscription.

---

## 2. Expérience utilisateur cible (UX + Conformité)

L'objectif est de **rendre la lecture réelle et obligatoire** tout en restant **fluide, rapide et sans perte de saisie** :

### Parcours proposé à l'inscription
1. Sous les champs du formulaire d'inscription (`Nom`, `E-mail`, `Mot de passe`), deux cartes/lignes cliquables remplacent le texte statique :
   - 📄 **Conditions Générales d'Utilisation (CGU)** — badge `À lire` → passe en `✓ Lu` (vert) après lecture.
   - 🔒 **Politique de confidentialité** — badge `À lire` → passe en `✓ Lu` (vert) après lecture.
2. **Ouverture intégrée dans l'application (sans quitter le formulaire)** :
   - Cliquer sur un document ouvre un écran / modal natif (`LegalDocumentScreen`) contenant :
     - Un encadré **« L'essentiel en 4 points »** en haut ;
     - Le **texte intégral** structuré et lisible ;
     - Une **barre de progression de lecture** en haut ;
     - Un bouton en bas **`J'ai lu et compris ce document`**.
3. **Défilement jusqu'en bas obligatoire** :
   - Le bouton **`J'ai lu et compris ce document`** reste **désactivé** (`Faites défiler jusqu'en bas pour valider`) tant que le client n'a pas atteint la fin du texte (`ScrollController`).
   - Une fois le bas atteint, le bouton devient actif en bleu EDC → au clic, l'écran se ferme et le document passe à **`✓ Lu`**.
4. **Activation de la case finale** :
   - Tant que `_hasReadCgu` et `_hasReadPrivacy` ne sont pas tous les deux `true` :
     - La case **`J'accepte les CGU et la Politique de confidentialité`** reste verrouillée ;
     - Un appui dessus affiche un message clair : *« Veuillez d'abord lire les CGU et la Politique de confidentialité ci-dessus. »*
   - Dès que les deux documents sont lus (`✓ Lu`) :
     - La case se déverrouille et le client peut cocher puis cliquer sur **« Créer mon compte »**.

---

## 3. Architecture technique prévue

### 3.1 Côté Backend Laravel (`backend/`)
- **Endpoint de contenu légal** : ajouter `GET /api/v1/legal` (ou enrichir `GET /api/v1/config`) renvoyant :
  - `terms_version` (déjà configuré dans `config/security.php`) ;
  - `cgu` (titre + texte complet / sections, synchronisé avec `resources/views/site/legal.blade.php`) ;
  - `privacy` (titre + texte complet / sections) ;
  - `updated_at`.
- **Avantage** : si EDC met à jour ses CGU ou sa Politique de confidentialité côté serveur, l'application mobile affiche automatiquement la nouvelle version sans avoir besoin de recompiler un APK.
- **Traçabilité en base (déjà en place)** : `users.terms_accepted_at`, `users.privacy_accepted_at`, `users.terms_version` enregistrés lors de `POST /api/v1/auth/register`.
- **Fallback hors-ligne / erreur réseau** : prévoir une copie embarquée par défaut dans Flutter si `/api/v1/legal` est temporairement lent, tout en privilégiant toujours la version serveur.

### 3.2 Côté Application Mobile Flutter (`mobile/`)
1. **Nouveau fichier `mobile/lib/screens/legal_document_screen.dart`** :
   - Affiche le document (CGU ou Politique de confidentialité) avec un `ScrollController`.
   - Calcule le pourcentage de défilement (barre de progression bleue).
   - Détecte l'arrivée en bas (`position.pixels >= position.maxScrollExtent - 24`) pour activer le bouton **`J'ai lu et compris`** (qui renvoie `true` via `Navigator.pop(context, true)`).
2. **Mise à jour de l'écran d'inscription (`mobile/lib/main.dart`)** :
   - Ajouter deux états booléens : `bool _hasReadCgu = false;` et `bool _hasReadPrivacy = false;`.
   - Afficher les deux boutons/lignes **CGU** et **Politique de confidentialité** avec leur statut (`À lire` / `✓ Lu`).
   - Conditionner la case `_acceptedTerms` à `_hasReadCgu && _hasReadPrivacy`.
   - Conserver toutes les valeurs saisies (`Nom`, `E-mail`, `Mot de passe`) intactes pendant la lecture des documents.

---

## 4. Plan de tests à ajouter lors de l'implémentation

### Backend (PHPUnit)
- `GET /api/v1/legal` retourne `200` avec `terms_version`, `cgu` et `privacy` non vides.
- `POST /api/v1/auth/register` continue de rejeter `accepted_terms = false` (`422`) et d'enregistrer `terms_accepted_at`, `privacy_accepted_at` et `terms_version` quand `accepted_terms = true`.

### Mobile (Flutter Widget Tests)
- Sur l'écran d'inscription, impossible de cocher la case CGU/Confidentialité tant que les deux documents n'ont pas été lus.
- Ouvrir **CGU**, vérifier que le bouton **`J'ai lu et compris`** est désactivé en haut de page, scroller jusqu'en bas → bouton activé → retour avec badge **`✓ Lu`**.
- Faire pareil pour **Politique de confidentialité** → la case d'acceptation devient cochable et l'inscription peut être envoyée.

---

## 5. Décisions retenues (implémentées)
1. **Défilement obligatoire jusqu'en bas** : activé dans `LegalDocumentScreen` (barre de progression + activation du bouton `J'ai lu et compris` en bas de document, avec fallback embarqué si hors-ligne).
2. **Backend & tests** : endpoint `GET /api/v1/legal` livré et couvert par tests PHPUnit et Flutter (`authentication_screen_test.dart`).
