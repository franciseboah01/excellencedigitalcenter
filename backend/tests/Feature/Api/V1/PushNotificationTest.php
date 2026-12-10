<?php

namespace Tests\Feature\Api\V1;

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_token_registration_reassignment_and_unregistration(): void
    {
        $userA = User::factory()->create(['role' => 'client']);
        $userB = User::factory()->create(['role' => 'client']);
        $fid = 'c9Kp1-AbCdEfGhIjKlMnOp';

        // 1. User A registers device FID
        Sanctum::actingAs($userA);
        $this->postJson('/api/v1/device-tokens', [
            'token' => $fid,
            'platform' => 'android',
        ])->assertCreated()->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $userA->id,
            'token' => $fid,
            'platform' => 'android',
        ]);

        // 2. User B cannot delete User A's token
        Sanctum::actingAs($userB);
        $this->deleteJson('/api/v1/device-tokens', [
            'token' => $fid,
        ])->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $userA->id,
            'token' => $fid,
        ]);

        // 3. Account switch on same device reassigns FID to User B
        $this->postJson('/api/v1/device-tokens', [
            'token' => $fid,
            'platform' => 'android',
        ])->assertCreated();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $userB->id,
            'token' => $fid,
        ]);

        // 4. User B logs out and unregisters FID
        $this->deleteJson('/api/v1/device-tokens', [
            'token' => $fid,
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => $fid,
        ]);
    }

    public function test_resolve_fcm_target_field_distinguishes_fid_and_legacy_token(): void
    {
        $this->assertSame('fid', NotificationDispatcher::resolveFcmTargetField('c9Kp1-AbCdEfGhIjKlMnOp'));
        $this->assertSame('token', NotificationDispatcher::resolveFcmTargetField('dK9x_123456:APA91bF0_legacy_token_sample'));
        $this->assertSame('token', NotificationDispatcher::resolveFcmTargetField(str_repeat('a', 80)));
    }

    public function test_deliver_fcm_now_sends_fid_and_legacy_token_and_removes_unregistered(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $validFid = 'fId_22Chars_Valid_1234';
        $legacyToken = 'dK9x_123456:APA91bF0_legacy_fcm_registration_token_example_value';
        $staleFid = 'fId_22Chars_Stale_9999';

        foreach ([$validFid, $legacyToken, $staleFid] as $identifier) {
            DeviceToken::create([
                'user_id' => $user->id,
                'token' => $identifier,
                'platform' => 'android',
            ]);
        }

        $credentialsPath = $this->createTemporaryFirebaseCredentialsFile();

        try {
            config(['services.firebase.credentials_path' => $credentialsPath]);

            Log::shouldReceive('warning')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    return $message === 'FCM message send failed.'
                        && ($context['http_status'] ?? null) === 404
                        && ($context['target_field'] ?? null) === 'fid';
                });

            Http::fake([
                'https://oauth2.googleapis.com/token' => Http::response([
                    'access_token' => 'fake-google-oauth-token',
                    'expires_in' => 3600,
                ], 200),
                'https://fcm.googleapis.com/v1/projects/edc-test-project/messages:send' => function (HttpClientRequest $request) use ($staleFid) {
                    $message = $request->data()['message'] ?? [];
                    if (($message['fid'] ?? null) === $staleFid) {
                        return Http::response([
                            'error' => [
                                'code' => 404,
                                'message' => 'Requested entity was not found.',
                                'status' => 'NOT_FOUND',
                                'details' => [['errorCode' => 'UNREGISTERED']],
                            ],
                        ], 404);
                    }

                    return Http::response(['name' => 'projects/edc-test-project/messages/123'], 200);
                },
            ]);

            app(NotificationDispatcher::class)->deliverFcmNow(
                [$validFid, $legacyToken, $staleFid],
                'Module débloqué',
                'Votre cours est prêt.',
                'formation',
            );

            Http::assertSent(function (HttpClientRequest $request) use ($validFid): bool {
                if ($request->url() !== 'https://fcm.googleapis.com/v1/projects/edc-test-project/messages:send') {
                    return false;
                }
                $message = $request->data()['message'] ?? [];

                return ($message['fid'] ?? null) === $validFid
                    && ! array_key_exists('token', $message)
                    && ($message['android']['notification']['channel_id'] ?? null) === 'edc_notifications'
                    && ($message['data']['category'] ?? null) === 'formation';
            });

            Http::assertSent(function (HttpClientRequest $request) use ($legacyToken): bool {
                if ($request->url() !== 'https://fcm.googleapis.com/v1/projects/edc-test-project/messages:send') {
                    return false;
                }
                $message = $request->data()['message'] ?? [];

                return ($message['token'] ?? null) === $legacyToken
                    && ! array_key_exists('fid', $message);
            });

            $this->assertDatabaseHas('device_tokens', ['token' => $validFid]);
            $this->assertDatabaseHas('device_tokens', ['token' => $legacyToken]);
            $this->assertDatabaseMissing('device_tokens', ['token' => $staleFid]);
        } finally {
            @unlink($credentialsPath);
        }
    }

    public function test_deliver_fcm_now_logs_warning_on_400_without_deleting_token(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $fid = 'fId_22Chars_BadReq_567';

        DeviceToken::create([
            'user_id' => $user->id,
            'token' => $fid,
            'platform' => 'android',
        ]);

        $credentialsPath = $this->createTemporaryFirebaseCredentialsFile();

        try {
            config(['services.firebase.credentials_path' => $credentialsPath]);

            Log::shouldReceive('warning')
                ->once()
                ->withArgs(function (string $message, array $context): bool {
                    return $message === 'FCM message send failed.'
                        && ($context['http_status'] ?? null) === 400
                        && ($context['fcm_status'] ?? null) === 'INVALID_ARGUMENT';
                });

            Http::fake([
                'https://oauth2.googleapis.com/token' => Http::response([
                    'access_token' => 'fake-google-oauth-token',
                ], 200),
                'https://fcm.googleapis.com/v1/projects/edc-test-project/messages:send' => Http::response([
                    'error' => [
                        'code' => 400,
                        'message' => 'Invalid argument',
                        'status' => 'INVALID_ARGUMENT',
                    ],
                ], 400),
            ]);

            app(NotificationDispatcher::class)->deliverFcmNow(
                [$fid],
                'Test',
                'Message test',
                'general',
            );

            $this->assertDatabaseHas('device_tokens', ['token' => $fid]);
        } finally {
            @unlink($credentialsPath);
        }
    }

    private function createTemporaryFirebaseCredentialsFile(): string
    {
        $opensslConf = tempnam(sys_get_temp_dir(), 'edc_openssl_cnf_');
        $this->assertIsString($opensslConf);
        file_put_contents($opensslConf, "[req]\ndistinguished_name = req_dn\n[req_dn]\n");

        try {
            $configArgs = [
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
                'config' => $opensslConf,
            ];
            $keyResource = openssl_pkey_new($configArgs);
            $this->assertNotFalse($keyResource, 'OpenSSL RSA key generation failed in test environment.');

            $privateKeyPem = '';
            $exported = openssl_pkey_export($keyResource, $privateKeyPem, null, $configArgs);
            $this->assertTrue($exported, 'OpenSSL private key export failed in test environment.');
        } finally {
            @unlink($opensslConf);
        }

        $path = tempnam(sys_get_temp_dir(), 'edc_fcm_test_');
        $this->assertIsString($path);

        file_put_contents($path, (string) json_encode([
            'type' => 'service_account',
            'project_id' => 'edc-test-project',
            'client_email' => 'firebase-adminsdk@edc-test-project.iam.gserviceaccount.com',
            'private_key' => $privateKeyPem,
        ]));

        return $path;
    }
}
