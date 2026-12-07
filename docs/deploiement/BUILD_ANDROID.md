# Guide de signature et build Android Release — EDC

Ce guide décrit la procédure sécurisée pour signer, obfusquer et générer les binaires Android de production (`AAB` pour Google Play et `APK` pour distribution directe) de l'application **Excellence Digital Center (EDC)**.

> **Sécurité :** Ne committez **jamais** `mobile/android/key.properties`, aucun fichier `.jks` / `.keystore`, ni les mots de passe associés. Ils sont exclus dans `.gitignore`. Conservez une sauvegarde chiffrée hors Git (coffre-fort de mots de passe + support externe) : perdre la clé empêche toute mise à jour ultérieure sur Google Play si Play App Signing n'est pas activé.

---

## 1. Générer la clé de signature (une seule fois)

Exécutez `keytool` (fourni avec le JDK / Android Studio) depuis PowerShell dans `c:\Projets\edc\mobile\android` :

```powershell
cd c:\Projets\edc\mobile\android

keytool -genkey -v `
  -keystore upload-keystore.jks `
  -storetype JKS `
  -keyalg RSA `
  -keysize 4096 `
  -validity 10000 `
  -alias edc-release
```

Renseignez :
- Un mot de passe fort pour le keystore (`storePassword`)
- Un mot de passe fort pour la clé (`keyPassword`)
- Les informations d'organisation (`CN=Excellence Digital Center, O=EDC, C=CI`)

---

## 2. Créer `mobile/android/key.properties`

Copiez `mobile/android/key.properties.example` vers `mobile/android/key.properties` :

```powershell
Copy-Item c:\Projets\edc\mobile\android\key.properties.example c:\Projets\edc\mobile\android\key.properties
```

Éditez `mobile/android/key.properties` avec vos valeurs :

```properties
storePassword=VOTRE_MOT_DE_PASSE_KEYSTORE
keyPassword=VOTRE_MOT_DE_PASSE_CLE
keyAlias=edc-release
storeFile=upload-keystore.jks
```

> Si `key.properties` ou le fichier `.jks` est absent, le build `--release` échoue volontairement avec une erreur explicite (aucun repli sur la clé debug n'est autorisé).

---

## 3. Générer le bundle de production (AAB — recommandé pour Google Play)

Depuis `c:\Projets\edc\mobile` :

```powershell
cd c:\Projets\edc\mobile

flutter build appbundle --release `
  --obfuscate `
  --split-debug-info=build/symbols `
  --dart-define=API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1
```

Le fichier généré se trouve dans :
`mobile/build/app/outputs/bundle/release/app-release.aab`

---

## 4. Générer l'APK signé (distribution directe sur le site vitrine)

```powershell
cd c:\Projets\edc\mobile

flutter build apk --release `
  --obfuscate `
  --split-debug-info=build/symbols `
  --dart-define=API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1
```

Le fichier généré se trouve dans :
- `mobile/build/app/outputs/flutter-apk/EDC-App.apk` (copie automatique nommée `EDC-App.apk` créée à partir de `app-release.apk`)
- Déposez-le dans `backend/public/downloads/EDC-App.apk` pour le site vitrine (`/telecharger`).

> **Rappel :** En mode `--release`, `API_BASE_URL` est **obligatoire** et doit impérativement commencer par `https://` (`usesCleartextTraffic="false"` et contrôle strict dans `ApiConfig`).

---

## 5. Recommandations Google Play

1. **Activez Google Play App Signing** lors de la première publication dans Google Play Console : Google conserve la clé de signature finale et votre fichier `upload-keystore.jks` sert de clé d'upload (révocable/remplaçable auprès de Google en cas de compromission ou de perte).
2. **Archivez `mobile/build/symbols`** à chaque version publiée (hors Git) afin de pouvoir désobfusquer les stack traces de crash si besoin.
3. **Vérification post-build** :
   - Vérifiez la signature de l'APK/AAB avec `apksigner verify --print-certs` ou `keytool -printcert -jarfile app-release.apk` (le certificat ne doit **pas** afficher `CN=Android Debug`).
