<?php

namespace App\Services;

use App\Jobs\SendFcmPushJob;
use App\Models\ClientNotification;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationDispatcher
{
    /**
     * Durée de vie par défaut (en heures) des notifications automatiques
     * (non envoyées manuellement par un administrateur).
     */
    public const AUTO_EXPIRATION_HOURS = 72;

    public function notifyAll(
        string $title,
        string $body,
        string $category = 'general',
        ?string $actionUrl = null,
        ?\DateTimeInterface $expiresAt = null,
        bool $manualAdmin = false,
    ): ClientNotification {
        $effectiveExpiresAt = $expiresAt ?? ($manualAdmin ? null : now()->addHours(self::AUTO_EXPIRATION_HOURS));

        $notification = ClientNotification::create([
            'user_id' => null,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'category' => $category,
            'expires_at' => $effectiveExpiresAt,
        ]);

        $tokens = DeviceToken::query()->pluck('token')->all();
        $this->dispatchPushIfConfigured($tokens, $title, $body, $category);

        return $notification;
    }

    public function notifyUser(
        User $user,
        string $title,
        string $body,
        string $category = 'general',
        ?string $actionUrl = null,
        ?\DateTimeInterface $expiresAt = null,
        bool $manualAdmin = false,
    ): ClientNotification {
        $effectiveExpiresAt = $expiresAt ?? ($manualAdmin ? null : now()->addHours(self::AUTO_EXPIRATION_HOURS));

        $notification = ClientNotification::create([
            'user_id' => $user->id,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'category' => $category,
            'expires_at' => $effectiveExpiresAt,
        ]);

        $tokens = DeviceToken::query()
            ->where('user_id', $user->id)
            ->pluck('token')
            ->all();
        $this->dispatchPushIfConfigured($tokens, $title, $body, $category);

        return $notification;
    }

    /**
     * Dispatch FCM delivery via queue when database queue is enabled (required on shared hosts
     * like Alwaysdata where web workers cannot open outbound HTTPS sockets).
     *
     * @param  list<string>  $tokens
     */
    private function dispatchPushIfConfigured(array $tokens, string $title, string $body, string $category): void
    {
        if ($tokens === []) {
            return;
        }

        $credentialsPath = (string) config('services.firebase.credentials_path', '');
        if ($credentialsPath === '' || ! is_file($credentialsPath)) {
            return;
        }

        if (config('queue.default', 'sync') !== 'sync') {
            SendFcmPushJob::dispatch($tokens, $title, $body, $category);

            return;
        }

        $this->deliverFcmNow($tokens, $title, $body, $category);
    }

    /**
     * Détermine si l'identifiant enregistré est un ancien jeton FCM (`token`)
     * ou un Firebase Installation ID (`fid`, introduit avec firebase_messaging 17+).
     */
    public static function resolveFcmTargetField(string $identifier): string
    {
        if (str_contains($identifier, ':') || strlen($identifier) > 64) {
            return 'token';
        }

        return 'fid';
    }

    /**
     * Envoi Firebase Cloud Messaging (HTTP v1) lorsqu'un compte de service Firebase est configuré.
     *
     * @param  list<string>  $tokens
     */
    public function deliverFcmNow(array $tokens, string $title, string $body, string $category): void
    {
        if ($tokens === []) {
            return;
        }

        $credentialsPath = (string) config('services.firebase.credentials_path', '');
        if ($credentialsPath === '' || ! is_file($credentialsPath)) {
            return;
        }

        try {
            $raw = file_get_contents($credentialsPath);
            $credentials = is_string($raw) ? json_decode($raw, true) : null;
            if (! is_array($credentials) || empty($credentials['project_id']) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
                Log::warning('FCM credentials file is invalid or incomplete.', [
                    'path' => $credentialsPath,
                ]);

                return;
            }

            $accessToken = $this->fetchGoogleAccessToken($credentials);
            if ($accessToken === null) {
                return;
            }

            $endpoint = "https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send";
            foreach ($tokens as $token) {
                $targetField = self::resolveFcmTargetField($token);
                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($endpoint, [
                        'message' => [
                            $targetField => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'android' => [
                                'priority' => 'high',
                                'notification' => [
                                    'channel_id' => 'edc_notifications',
                                    'sound' => 'default',
                                ],
                            ],
                            'data' => [
                                'category' => $category,
                            ],
                        ],
                    ]);

                if (! $response->successful()) {
                    $responseBody = $response->body();
                    $errorStatus = (string) ($response->json('error.status') ?? '');
                    $errorMessage = (string) ($response->json('error.message') ?? '');

                    Log::warning('FCM message send failed.', [
                        'http_status' => $response->status(),
                        'target_field' => $targetField,
                        'token_suffix' => substr($token, -6),
                        'fcm_status' => $errorStatus,
                        'fcm_message' => $errorMessage !== '' ? $errorMessage : mb_substr($responseBody, 0, 200),
                    ]);

                    // Remove invalid/unregistered FCM tokens or FIDs automatically
                    if ($response->status() === 404 || str_contains($responseBody, 'UNREGISTERED')) {
                        DeviceToken::query()->where('token', $token)->delete();
                    }
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('FCM notification delivery failed.', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function fetchGoogleAccessToken(array $credentials): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signature = '';
        $signed = openssl_sign("{$header}.{$claims}", $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (! $signed) {
            Log::warning('FCM JWT signing failed with Firebase service account private key.');

            return null;
        }

        $jwt = "{$header}.{$claims}.".$this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(10)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful()) {
            Log::warning('FCM Google OAuth2 token exchange failed.', [
                'http_status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 200),
            ]);

            return null;
        }

        $token = $response->json('access_token');

        return is_string($token) ? $token : null;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
