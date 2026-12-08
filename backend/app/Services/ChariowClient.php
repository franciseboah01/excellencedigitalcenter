<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ChariowClient
{
    public function isApiConfigured(): bool
    {
        return trim((string) config('services.chariow.api_key', '')) !== '';
    }

    public function hasWebhookSecret(): bool
    {
        return trim((string) config('services.chariow.webhook_secret', '')) !== '';
    }

    /**
     * Initie une session Checkout Chariow (produit à prix fixe uniquement).
     *
     * @param  array<string, mixed>  $metadata
     * @return array{step: string, checkout_url: ?string, purchase_id: ?string}
     */
    public function createCheckout(
        string $productId,
        User $user,
        array $metadata = [],
        ?string $redirectUrl = null,
    ): array {
        $apiKey = trim((string) config('services.chariow.api_key', ''));
        if ($apiKey === '') {
            throw new RuntimeException('La clé API Chariow n’est pas configurée sur le serveur.');
        }

        $baseUrl = rtrim((string) config('services.chariow.base_url', 'https://api.chariow.com/v1'), '/');
        [$firstName, $lastName] = $this->splitName((string) $user->name);

        $payload = [
            'product_id' => trim($productId),
            'email' => $user->email,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ];

        $digits = preg_replace('/[^0-9]/', '', (string) ($user->phone ?? ''));
        if (is_string($digits) && strlen($digits) >= 8) {
            $payload['phone'] = [
                'number' => $digits,
                'country_code' => 'CI',
            ];
        }

        if ($redirectUrl !== null && trim($redirectUrl) !== '') {
            $payload['redirect_url'] = trim($redirectUrl);
        }

        if ($metadata !== []) {
            $payload['custom_metadata'] = $metadata;
        }

        $response = Http::withToken($apiKey)
            ->timeout(15)
            ->acceptJson()
            ->post("{$baseUrl}/checkout", $payload);

        if (! $response->successful()) {
            $remoteMsg = $response->json('message');
            $detail = is_string($remoteMsg) && $remoteMsg !== ''
                ? $remoteMsg
                : "HTTP {$response->status()}";

            throw new RuntimeException("Impossible d’initier le paiement Chariow ({$detail}).");
        }

        $data = $response->json('data');
        if (! is_array($data)) {
            throw new RuntimeException('Réponse Chariow invalide lors de la création du paiement.');
        }

        $step = (string) ($data['step'] ?? 'payment');
        $checkoutUrl = $data['payment']['checkout_url'] ?? $data['checkout_url'] ?? null;
        $purchaseId = $data['purchase']['id'] ?? $data['sale']['id'] ?? null;

        return [
            'step' => $step,
            'checkout_url' => is_string($checkoutUrl) && trim($checkoutUrl) !== '' ? trim($checkoutUrl) : null,
            'purchase_id' => is_string($purchaseId) && trim($purchaseId) !== '' ? trim($purchaseId) : null,
        ];
    }

    /**
     * Vérifie la signature HMAC-SHA256 d'un Pulse Chariow à temps constant.
     */
    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = trim((string) config('services.chariow.webhook_secret', ''));
        if ($secret === '' || $signatureHeader === null || trim($signatureHeader) === '') {
            return false;
        }

        $received = trim($signatureHeader);
        if (str_starts_with(strtolower($received), 'sha256=')) {
            $received = substr($received, 7);
        }
        $received = strtolower(trim($received));
        if ($received === '') {
            return false;
        }

        $computed = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($computed, $received);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $cleaned = trim((string) preg_replace('/\s+/', ' ', $fullName));
        if ($cleaned === '') {
            return ['Apprenant', 'EDC'];
        }

        $parts = explode(' ', $cleaned, 2);

        return [
            $parts[0],
            $parts[1] ?? 'EDC',
        ];
    }
}
