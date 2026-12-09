# Étude & Architecture d'Intégration — Chariow Payments (EDC)

> **Date** : 09/12/2026  
> **Statut** : Implémenté, testé et en production (`v1.1.6+25` → `v1.1.8+27`)  
> **Documentation officielle** : https://chariow.dev/en/introduction/overview

---

## 1. Objectif pour Excellence Digital Center (EDC)

Automatiser l'encaissement des formations (Mobile Money : Wave, Orange Money, MTN, Moov + Carte bancaire) via **Chariow** afin que :

1. L'apprenant paie directement depuis l'application mobile EDC sans avoir à envoyer manuellement une capture d'écran ;
2. Le serveur Laravel reçoive une confirmation sécurisée en temps réel (**Pulse / Webhook**) ;
3. Le paiement soit automatiquement validé (`paye`), le reçu officiel EDC soit généré, et **les cours, vidéos, fiches et quiz se débloquent instantanément**.

---

## 2. Synthèse de l'API Chariow (`api.chariow.com/v1`)

### 2.1 Authentification & conventions
- **URL de base** : `https://api.chariow.com/v1`
- **Authentification** : `Authorization: Bearer <CHARIOW_API_KEY>` (clé générée dans le tableau de bord Chariow → *Developer*, avec scopes dédiés).
- **Format** : JSON (`data` pour un objet unique, pagination par curseur `cursor` / `per_page` pour les listes).

### 2.2 Initiation d'un paiement (`POST /v1/checkout`)
Endpoint : `POST https://api.chariow.com/v1/checkout`

| Paramètre | Type | Requis | Usage côté EDC |
| :--- | :--- | :--- | :--- |
| `product_id` | `string` | **Oui** | Identifiant du produit Chariow lié à la formation (`prd_...`) |
| `email` | `string` | **Oui** | E-mail de l'apprenant connecté |
| `first_name` / `last_name` | `string` | Non | Nom/prénom de l'apprenant |
| `phone` | `object` | Non | `{ "number": "...", "country_code": "CI" }` |
| `redirect_url` | `string` | Non | URL de retour après paiement (supporte `{sale_id}`) |
| `discount_code` | `string` | Non | Code promo éventuel |
| `custom_metadata` | `object` | Non | Références internes EDC (`edc_payment_id`, `edc_enrollment_id`, `edc_user_id`) |

**Réponse type (produit payant)** :
```json
{
  "data": {
    "step": "payment",
    "payment": {
      "checkout_url": "https://checkout.chariow.com/pay/chk_xyz789..."
    },
    "purchase": {
      "id": "sal_abc123xyz"
    }
  }
}
```
Autres valeurs possibles de `data.step` :
- `"completed"` : produit gratuit validé immédiatement.
- `"already_purchased"` : le client possède déjà l'accès côté Chariow.

### 2.3 Confirmation temps réel — Pulses (Webhooks)
Un **Pulse** Chariow envoie un `HTTP POST` vers notre backend Laravel dès qu'une vente réussit (`successful_sale`).

**En-têtes critiques envoyés par Chariow** :
- `x-chariow-signature` : signature HMAC-SHA256 au format `sha256=<hex_digest>`
- `x-pulse-delivery-id` : identifiant unique de livraison (clé d'idempotence anti-doublon)
- `x-pulse-event` : type d'événement (ex. `successful_sale`)

---

## 3. Contraintes importantes & Stratégie Hybride EDC

> [!IMPORTANT]
> D'après la documentation `POST /v1/checkout`, Chariow **ne supporte pas** via cet endpoint :
> - les montants libres (*pay-what-you-want*) ;
> - les produits de type *Service* ou *Coaching*.
> Chaque appel `POST /v1/checkout` doit cibler un **produit numérique publié** (`product_id`) dont le prix est défini sur Chariow.

### Stratégie hybride implémentée pour EDC (dual-mode + bascule auto Wave)
Le flux Wave reste disponible en complément, avec **basculement automatique selon le seuil configuré** (`payment_chariow_min_amount`, **5 000 FCFA** par défaut dans **Admin → Configuration → Paiement**, `0` = aucune limite) :

| Cas d'usage EDC | Moyen de paiement | Validation |
| :--- | :--- | :--- |
| **Formation avec `chariow_product_id` (paiement intégral ≥ seuil)** | **Chariow Checkout API** (mode `fixed`) + Wave en option | **Automatique** via Pulse/Webhook |
| **Paiement partiel / acompte ou Service ≥ seuil** | **Chariow Prix libre** (mode `flexible`, URL produit + rapprochement e-mail) + Wave en option | **Automatique** via Pulse/Webhook |
| **Montant restant ou partiel < seuil (ex. service à 2 000 FCFA)** | **Wave uniquement** (bloc Chariow masqué automatiquement ou bouton désactivé + refus API `422`) | Manuelle dans Admin (capture) |

Avantages :
- **Zéro blocage côté client** : aucun apprenant n'est envoyé sur une page Chariow exigeant 5 000 FCFA pour un service de 2 000 FCFA.
- **Zéro faux « Envoyer la preuve »** : une intention Chariow abandonnée avant paiement n'apparaît pas comme un paiement en attente de capture sur *Mes formations*.
- **Protection contre les trop-perçus** : en mode Prix libre, si le client verse plus que le prix attendu (ex. `35 000 FCFA` pour `30 000 FCFA`), le solde passe à `0` et `admin_note` indique automatiquement `Trop-perçu de X FCFA à vérifier`.

---

## 4. Architecture d'intégration envisagée (Laravel + Flutter)

### 4.1 Configuration & Secrets (`.env` / `config/services.php`)
Ne **jamais** embarquer de clé Chariow dans l'application Flutter. Tout passe par Laravel :

```env
CHARIOW_ENABLED=true
CHARIOW_API_KEY=sk_live_...
CHARIOW_WEBHOOK_SECRET=whsec_...
CHARIOW_BASE_URL=https://api.chariow.com/v1
```

### 4.2 Base de données (Migrations Laravel)
1. Table `formations` :
   - `chariow_product_id` (`string(64)`, nullable, indexé) — éditable dans le formulaire Admin Formation.
2. Table `paiements` (`FormationPayment`) :
   - Réutilisation de `provider = 'chariow'` et `provider_transaction_id = 'sal_...'`.
   - Nouvelle colonne `webhook_delivery_id` (`string(128)`, nullable, unique) pour garantir l'idempotence des Pulses.

### 4.3 Flux de bout en bout

```mermaid
sequenceDiagram
    participant App as App Flutter EDC
    participant API as Backend Laravel EDC
    participant Chariow as API Chariow

    App->>API: POST /api/v1/paiements/chariow/initier {enrollment_id}
    API->>API: Crée FormationPayment (status=en_attente, provider=chariow)
    API->>Chariow: POST /v1/checkout (product_id, email, custom_metadata)
    Chariow-->>API: { checkout_url, purchase.id }
    API->>API: Enregistre provider_transaction_id = purchase.id
    API-->>App: { checkout_url, payment_id }
    App->>Chariow: Ouvre checkout_url (WebView / Custom Tab)
    Chariow-->>App: Redirection vers URL de retour EDC
    Chariow->>API: POST /api/v1/webhooks/chariow (Pulse successful_sale + HMAC)
    API->>API: Vérifie HMAC-SHA256 + idempotence + passe paiement en paye
    API->>App: Notification push + cours débloqués + reçu PDF prêt
```

### 4.4 Backend Laravel implémenté
- `App\Services\ChariowClient` : client HTTP (`Http::withToken(...)`, timeout 15s, vérification HMAC-SHA256).
- `App\Http\Controllers\Api\V1\ChariowPaymentController` :
  - `POST /api/v1/paiements/chariow/initier` (`auth:sanctum`) :
    - Vérifie que Chariow est activé, que la cible (formation ou demande de service) appartient à l'utilisateur et n'est pas soldée, et que le montant demandé respecte le seuil `chariow_min_amount` (`422` sinon).
    - Choisit automatiquement le mode `fixed` (Checkout API si paiement intégral et `chariow_product_id` renseigné) ou `flexible` (lien Prix libre configuré dans `AppSetting`).
    - Crée/met à jour une intention `FormationPayment` (`provider = 'chariow'`, `status = en_attente`) ignorée par `FormationPayment::summarizeWorkflowState()` tant qu'elle n'est pas confirmée.
  - `POST /api/v1/webhooks/chariow` (route publique hors Sanctum, protégée par signature HMAC-SHA256) :
    1. Vérifie `x-chariow-signature` sur le corps brut (`hash_equals`) → `401` + trace `audit_logs` si invalide.
    2. Vérifie l'idempotence sur `x-pulse-delivery-id` (`webhook_delivery_id`) et `provider_transaction_id`.
    3. Résout le paiement cible (`custom_metadata.edc_payment_id`, `sale_id`, intention Chariow en attente par e-mail, `chariow_product_id`, ou dernière inscription non soldée).
    4. Crédite le montant réel encaissé, détecte un éventuel trop-perçu dans `admin_note`, passe le statut à `paye`, approuve l'inscription en attente, déclenche l'émission automatique du certificat via `CertificateAutoIssuer` si la formation est soldée et les quiz réussis, envoie la notification push/app et journalise dans `audit_logs`.

### 4.5 Côté Application Mobile (Flutter)
- Dans `mobile/lib/models/payment_models.dart` et `mobile/lib/screens/payment_screen.dart` :
  - Le choix **Montant à verser** (*Totalité / Payer une partie*) est affiché en premier, au-dessus de Chariow et Wave.
  - Si `chariow_enabled` est actif et que le reste à payer est `>= chariow_min_amount`, affiche la carte **Paiement en ligne Chariow (Validation auto)** avec texte adapté aux formations ou aux services.
  - Le lien Chariow s'ouvre **en onglet intégré dans l'application** (`LaunchMode.inAppBrowserView` / Chrome Custom Tabs), avec vérification automatique au retour dans l'app (`AppLifecycleState.resumed`) et bouton manuel *« J’ai payé · Vérifier mon paiement »*.
  - Si le reste à payer est `< chariow_min_amount`, masque automatiquement Chariow pour basculer directement sur Wave.
  - Si le client choisit *Payer une partie* avec un montant `< chariow_min_amount`, désactive le bouton Chariow avec un message l'invitant à utiliser Wave.
  - En mode Prix libre, une fenêtre de confirmation rappelle le **montant exact à saisir** ainsi que l'**adresse e-mail EDC** à utiliser sur Chariow.

---

## 5. Checklist Sécurité

- [x] **Clés API & secret webhook** stockés uniquement dans `.env` sur le serveur Alwaysdata (jamais dans Flutter ni dans Git).
- [x] **Vérification HMAC-SHA256 sur le raw body** (`$request->getContent()`) avec `hash_equals()`.
- [x] **Idempotence stricte** sur `x-pulse-delivery-id` (colonne unique `webhook_delivery_id`) pour éviter les doubles validations en cas de retry Chariow.
- [x] **Contrôle du seuil minimum et détection de trop-perçu** (refus `422` sous `chariow_min_amount`, alerte `Trop-perçu de X FCFA à vérifier` dans `admin_note`).
- [x] **Traçabilité** : journalisation de chaque webhook validé/rejeté dans `audit_logs`.
- [x] **Tests automatisés PHPUnit & Flutter** (`ChariowPaymentTest.php`, `payment_chariow_test.dart`) :
  - Initiation checkout fixe & prix libre ;
  - Webhook avec signature invalide → `401` ;
  - Webhook valide `successful_sale` → paiement `paye` + accès cours débloqué ;
  - Replay du même `x-pulse-delivery-id` → idempotent (`200`, aucun doublon) ;
  - Seuil minimum `5 000 FCFA` (blocage API `422`, masquage/désactivation mobile) et alerte trop-perçu.

---

## 6. Prérequis avant de démarrer le développement

1. Créer/vérifier ton compte vendeur **Chariow** et publier les formations correspondantes (pour obtenir leurs `product_id`, ex. `prd_...`).
2. Générer une **clé API** (Developer → API Keys) avec les scopes `checkout` / `sales`.
3. Configurer un **Pulse** dans Chariow (Automations → Pulses) pointant vers :
   `https://excellencedc.alwaysdata.net/api/v1/webhooks/chariow`
   sur l'événement **Successful Sale**, et récupérer le **Webhook Signing Secret**.
