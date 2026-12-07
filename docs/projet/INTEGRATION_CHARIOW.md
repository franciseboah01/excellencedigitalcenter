# Étude & Architecture d'Intégration — Chariow Payments (EDC)

> **Date** : 06/12/2026  
> **Statut** : Étude technique validée (prête pour implémentation V2)  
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

### Stratégie hybride recommandée pour EDC
Ne pas supprimer le flux Wave existant, mais **proposer Chariow en complément** :

| Cas d'usage EDC | Moyen de paiement | Validation |
| :--- | :--- | :--- |
| **Formation avec `chariow_product_id` (paiement intégral)** | **Chariow Checkout** (Mobile Money + Carte) | **Automatique** via Pulse/Webhook |
| **Paiement par tranches / acompte partiel** | **Wave actuel** (preuve capture) | Manuelle dans Admin |
| **Service sur devis** | **Wave actuel** (preuve capture) | Manuelle dans Admin |

Avantage : **zéro régression**, transition douce formation par formation (il suffit de renseigner le `chariow_product_id` sur les formations qu'on veut automatiser).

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

### 4.4 Backend Laravel à créer (lors de l'implémentation)
- `App\Services\ChariowClient` : client HTTP (`Http::withToken(...)`, timeout 15s, gestion erreurs 4xx/5xx).
- `POST /api/v1/paiements/chariow/initier` (`auth:sanctum`) :
  - Vérifie que l'inscription appartient à l'utilisateur, que la formation a un `chariow_product_id`, et qu'aucun paiement complet n'est déjà validé.
  - Crée un `FormationPayment` (`status = en_attente`, `provider = 'chariow'`).
  - Appelle `ChariowClient::createCheckout(...)` avec `custom_metadata` (`edc_payment_id`, `edc_enrollment_id`, `edc_user_id`).
  - Retourne `checkout_url`.
- `POST /api/v1/webhooks/chariow` (route publique hors Sanctum, exclue CSRF, protégée par signature HMAC) :
  1. Lit le **corps brut** : `$rawBody = $request->getContent();`
  2. Extrait le hash après `sha256=` dans `x-chariow-signature`.
  3. Recalcule `hash_hmac('sha256', $rawBody, config('services.chariow.webhook_secret'))`.
  4. Compare en temps constant via `hash_equals($computed, $received)` → `401` si invalide.
  5. Vérifie l'idempotence via `x-pulse-delivery-id` → si déjà traité, renvoie `200 OK` sans rien modifier.
  6. Sur `successful_sale` : retrouve le `FormationPayment` via `provider_transaction_id` ou `custom_metadata.edc_payment_id`, passe le statut à `STATUS_PAID`, renseigne `paid_at = now()`, envoie la notification EDC, et journalise dans `audit_logs`.
  7. Répond `200 OK` rapidement.

### 4.5 Côté Application Mobile (Flutter)
- Dans `PaymentScreen` :
  - Si la formation expose `chariow_enabled: true`, afficher un choix clair :
    - **« Payer en ligne (Mobile Money / Carte — validation instantanée) »** → appelle `/api/v1/paiements/chariow/initier` et ouvre `checkout_url` (dans un onglet sécurisé ou WebView), puis rafraîchit le statut de l'inscription au retour.
    - **« Payer par Wave (envoi manuel) »** → garde le flux actuel pour les tranches ou clients préférant Wave direct.

---

## 5. Checklist Sécurité

- [ ] **Clés API & secret webhook** stockés uniquement dans `.env` sur le serveur Alwaysdata (jamais dans Flutter ni dans Git).
- [ ] **Vérification HMAC-SHA256 sur le raw body** (`$request->getContent()`) avec `hash_equals()`.
- [ ] **Idempotence stricte** sur `x-pulse-delivery-id` (colonne unique `webhook_delivery_id`) pour éviter les doubles validations en cas de retry Chariow.
- [ ] **Vérification du produit / montant** avant validation (`product_id` cohérent avec la formation).
- [ ] **Traçabilité** : journalisation de chaque webhook validé/rejeté dans `audit_logs`.
- [ ] **Tests automatisés PHPUnit** :
  - Initiation checkout (mock HTTP `Http::fake`) ;
  - Webhook avec signature invalide → `401` ;
  - Webhook valide `successful_sale` → paiement `paye` + accès cours débloqué ;
  - Replay du même `x-pulse-delivery-id` → idempotent (`200`, aucun doublon).

---

## 6. Prérequis avant de démarrer le développement

1. Créer/vérifier ton compte vendeur **Chariow** et publier les formations correspondantes (pour obtenir leurs `product_id`, ex. `prd_...`).
2. Générer une **clé API** (Developer → API Keys) avec les scopes `checkout` / `sales`.
3. Configurer un **Pulse** dans Chariow (Automations → Pulses) pointant vers :
   `https://excellencedc.alwaysdata.net/api/v1/webhooks/chariow`
   sur l'événement **Successful Sale**, et récupérer le **Webhook Signing Secret**.
