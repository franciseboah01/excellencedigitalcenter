<?php

namespace App\Services;

use App\Models\ClientNotification;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationDispatcher
{
    public function notifyAll(
        string $title,
        string $body,
        string $category = 'general',
        ?string $actionUrl = null,
        ?\DateTimeInterface $expiresAt = null,
    ): ClientNotification {
        $notification = ClientNotification::create([
            'user_id' => null,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'category' => $category,
            'expires_at' => $expiresAt,
        ]);

        $tokens = DeviceToken::query()->pluck('token')->all();
        $this->sendPushIfConfigured($tokens, $title, $body, $category);

        return $notification;
    }

    public function notifyUser(
        User $user,
        string $title,
        string $body,
        string $category = 'general',
        ?string $actionUrl = null,
        ?\DateTimeInterface $expiresAt = null,
    ): ClientNotification {
        $notification = ClientNotification::create([
            'user_id' => $user->id,
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'category' => $category,
            'expires_at' => $expiresAt,
        ]);

        $tokens = DeviceToken::query()
            ->where('user_id', $user->id)
            ->pluck('token')
            ->all();
        $this->sendPushIfConfigured($tokens, $title, $body, $category);

        return $notification;
    }

    /**
     * Envoi Firebase Cloud Messaging (HTTP v1) lorsqu'un compte de service Firebase est configuré via FIREBASE_CREDENTIALS_PATH.
     *
     * @param  list<string>  $tokens
     */
    private function sendPushIfConfigured(array $tokens, string $title, string $body, string $category): void
    {
        if ($tokens === []) {
            return;
        }

        $credentialsPath = (string) env('FIREBASE_CREDENTIALS_PATH', '');
        if ($credentialsPath === '' || ! is_file($credentialsPath)) {
            return;
        }

        try {
            $raw = file_get_contents($credentialsPath);
            $credentials = is_string($raw) ? json_decode($raw, true) : null;
            if (! is_array($credentials) || empty($credentials['project_id']) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
                return;
            }

            $accessToken = $this->fetchGoogleAccessToken($credentials);
            if ($accessToken === null) {
                return;
            }

            $endpoint = "https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send";
            foreach ($tokens as $token) {
                Http::withToken($accessToken)
                    ->timeout(8)
                    ->post($endpoint, [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'data' => [
                                'category' => $category,
                            ],
                        ],
                    ]);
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
            return null;
        }

        $jwt = "{$header}.{$claims}.".$this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(8)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful()) {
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
