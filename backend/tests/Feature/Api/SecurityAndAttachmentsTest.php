<?php

namespace Tests\Feature\Api;

use App\Jobs\SendFcmPushJob;
use App\Mail\VerificationCodeMail;
use App\Models\Category;
use App\Models\DeviceToken;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Service;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_sends_verification_code_and_client_can_verify_email(): void
    {
        Mail::fake();

        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Awa Traoré',
            'email' => 'awa.verify@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'accepted_terms' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.email_verified', false);

        $token = $register->json('token');
        $sentCode = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$sentCode): bool {
            $sentCode = $mail->code;

            return $mail->hasTo('awa.verify@example.com') && strlen($mail->code) === 6;
        });

        $this->assertNotNull($sentCode);

        $this->withToken($token)
            ->postJson('/api/v1/auth/email/verify', ['code' => '000000'])
            ->assertUnprocessable();

        $this->withToken($token)
            ->postJson('/api/v1/auth/email/verify', ['code' => $sentCode])
            ->assertOk()
            ->assertJsonPath('data.email_verified', true);

        $this->assertNotNull(User::where('email', 'awa.verify@example.com')->first()?->email_verified_at);
    }

    public function test_client_can_reset_forgotten_password_with_email_code(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'reset.client@example.com',
            'password' => 'OldPassword123!',
        ]);
        $user->createToken('old-device');

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'reset.client@example.com',
        ])->assertOk();

        $resetCode = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$resetCode): bool {
            $resetCode = $mail->code;

            return $mail->hasTo('reset.client@example.com');
        });

        $this->assertNotNull($resetCode);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset.client@example.com',
            'code' => $resetCode,
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword456!', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_client_can_attach_pdf_to_service_request_and_admin_can_see_it(): void
    {
        Storage::fake('local');

        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Identité visuelle',
            'slug' => 'identite-visuelle',
            'description' => 'Création complète.',
            'price' => 30000,
            'is_active' => true,
        ]);
        $client = User::factory()->create();
        $token = $client->createToken('mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->post('/api/v1/demandes', [
                'service_id' => $service->id,
                'description' => 'Voici le cahier des charges en pièce jointe.',
                'attachment' => UploadedFile::fake()->create('brief.pdf', 120, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.attachment_name', 'brief.pdf');

        $this->assertNotNull($response->json('data.attachment_url'));

        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $this->actingAs($admin)
            ->get(route('admin.service-requests.index'))
            ->assertOk()
            ->assertSee('brief.pdf');
    }

    public function test_verification_email_is_queued_when_database_queue_is_enabled(): void
    {
        config(['queue.default' => 'database']);
        Mail::fake();

        $user = User::factory()->unverified()->create([
            'email' => 'queued.client@example.com',
        ]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/email/resend')
            ->assertOk();

        Mail::assertQueued(VerificationCodeMail::class, fn (VerificationCodeMail $mail): bool => $mail->hasTo('queued.client@example.com'));
    }

    public function test_admin_can_allow_registration_without_code_and_manually_verify_user(): void
    {
        Mail::fake();
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        // 1. Admin switches registration mode to "without code"
        $this->actingAs($admin)
            ->put(route('admin.configuration.security.update'), [
                'require_email_verification' => '0',
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'securite']));

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Kouassi Direct',
            'email' => 'direct@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'accepted_terms' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.email_verified', true);

        Mail::assertNothingSent();

        // 2. Admin manually verifies an unverified user
        $unverified = User::factory()->unverified()->create();
        $this->actingAs($admin)
            ->patch(route('admin.users.verify-email', $unverified))
            ->assertRedirect();

        $this->assertNotNull($unverified->fresh()->email_verified_at);
    }

    public function test_fcm_push_is_queued_when_database_queue_and_firebase_credentials_are_configured(): void
    {
        Queue::fake();
        config([
            'queue.default' => 'database',
            'services.firebase.credentials_path' => __FILE__,
        ]);

        $user = User::factory()->create();
        DeviceToken::create([
            'user_id' => $user->id,
            'token' => 'fake-fcm-device-token-123',
            'platform' => 'android',
        ]);

        app(NotificationDispatcher::class)->notifyUser(
            $user,
            'Paiement validé',
            'Votre paiement est confirmé.',
            'paiement',
        );

        Queue::assertPushed(SendFcmPushJob::class, function (SendFcmPushJob $job): bool {
            return $job->tokens === ['fake-fcm-device-token-123']
                && $job->title === 'Paiement validé';
        });
    }

    public function test_video_sessions_are_only_visible_to_paid_enrolled_learners(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $module = Module::create(['name' => 'Dev', 'slug' => 'dev', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Flutter Pro',
            'slug' => 'flutter-pro',
            'description' => 'Formation Flutter.',
            'price' => 30000,
            'duration' => '6 semaines',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.video-sessions.store'), [
                'formation_id' => $formation->id,
                'title' => 'Live #1 Architecture',
                'platform' => 'google_meet',
                'meeting_url' => 'https://meet.google.com/abc-defg-hij',
                'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
                'duration_minutes' => 90,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.video-sessions.index'));

        auth('web')->logout();
        $this->app['auth']->forgetGuards();

        // Unpaid enrolled client gets empty list
        $unpaidClient = User::factory()->create();
        $unpaidClient->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $unpaidToken = $unpaidClient->createToken('mobile')->plainTextToken;

        $this->withToken($unpaidToken)
            ->getJson('/api/v1/visioconferences')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->app['auth']->forgetGuards();

        // Paid client (even partial 1st payment) sees the session
        $paidClient = User::factory()->create();
        $enrollment = $paidClient->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        FormationPayment::create([
            'user_id' => $paidClient->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 10000,
            'fee_amount' => 100,
            'total_amount' => 10100,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'VISIO-PAY-001',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);
        $paidToken = $paidClient->createToken('mobile')->plainTextToken;

        $this->withToken($paidToken)
            ->getJson('/api/v1/visioconferences')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Live #1 Architecture')
            ->assertJsonPath('data.0.platform_label', 'Google Meet');
    }
}
