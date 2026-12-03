import java.io.FileInputStream
import java.util.Properties
import org.gradle.api.GradleException

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
    id("com.google.gms.google-services")
}

val keystorePropertiesFile = rootProject.file("key.properties")
val keystoreProperties = Properties()
val hasKeystoreProperties = keystorePropertiesFile.exists()
if (hasKeystoreProperties) {
    FileInputStream(keystorePropertiesFile).use { keystoreProperties.load(it) }
}

val isReleaseBuildRequested = gradle.startParameter.taskNames.any { task ->
    task.contains("Release", ignoreCase = true)
}

android {
    namespace = "ci.edc.edc_mobile"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        applicationId = "com.excellencedigital.edc"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    signingConfigs {
        create("release") {
            if (hasKeystoreProperties) {
                val storeFilePath = keystoreProperties.getProperty("storeFile")?.trim().orEmpty()
                val storePasswordValue = keystoreProperties.getProperty("storePassword")?.trim().orEmpty()
                val keyAliasValue = keystoreProperties.getProperty("keyAlias")?.trim().orEmpty()
                val keyPasswordValue = keystoreProperties.getProperty("keyPassword")?.trim().orEmpty()

                val resolvedStoreFile = if (storeFilePath.isNotEmpty()) {
                    val direct = file(storeFilePath)
                    if (direct.exists()) direct else rootProject.file(storeFilePath)
                } else {
                    null
                }

                if (isReleaseBuildRequested) {
                    if (storeFilePath.isEmpty() || storePasswordValue.isEmpty() || keyAliasValue.isEmpty() || keyPasswordValue.isEmpty()) {
                        throw GradleException(
                            "Configuration de signature release incomplète dans mobile/android/key.properties. " +
                                "Renseignez storeFile, storePassword, keyAlias et keyPassword (voir docs/BUILD_ANDROID.md)."
                        )
                    }
                    if (resolvedStoreFile == null || !resolvedStoreFile.exists()) {
                        throw GradleException(
                            "Fichier keystore introuvable : '$storeFilePath'. " +
                                "Vérifiez le chemin storeFile dans mobile/android/key.properties (voir docs/BUILD_ANDROID.md)."
                        )
                    }
                }

                if (resolvedStoreFile != null && resolvedStoreFile.exists()) {
                    storeFile = resolvedStoreFile
                    storePassword = storePasswordValue
                    keyAlias = keyAliasValue
                    keyPassword = keyPasswordValue
                }
            } else if (isReleaseBuildRequested) {
                throw GradleException(
                    "Build release impossible : le fichier mobile/android/key.properties est manquant. " +
                        "La signature avec la clé debug est interdite en release. " +
                        "Suivez la procédure dans docs/BUILD_ANDROID.md pour générer votre keystore."
                )
            }
        }
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("release")
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}

// Crée automatiquement une copie nommée EDC-App.apk lors de chaque build release APK.
tasks.matching { it.name == "assembleRelease" }.configureEach {
    doLast {
        val releaseApk = layout.buildDirectory.file("outputs/apk/release/app-release.apk").get().asFile
        if (releaseApk.exists()) {
            releaseApk.copyTo(File(releaseApk.parentFile, "EDC-App.apk"), overwrite = true)
        }
        val flutterApkDir = rootProject.file("../build/app/outputs/flutter-apk")
        val flutterApk = File(flutterApkDir, "app-release.apk")
        if (flutterApk.exists()) {
            flutterApk.copyTo(File(flutterApkDir, "EDC-App.apk"), overwrite = true)
        }
    }
}
