<?php

namespace Tests\Feature\Api\V1;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\ClientMessage;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChariowPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function signPayload(string $rawBody, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $rawBody, $secret);
    }

    public function test_admin_can_configure_chariow_and_fixed_checkout_plus_pulse_webhook_unlocks_courses(): void
    {
        config([
            'services.chariow.enabled' => true,
            'services.chariow.api_key' => 'sk_test_chariow_key',
            'services.chariow.webhook_secret' => 'whsec_test_secret_123',
            'services.chariow.base_url' => 'https://api.chariow.com/v1',
        ]);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.configuration.payment.update'), [
                'provider_name' => 'Wave',
                'base_url' => 'https://pay.wave.com/m/edc',
                'fee_percent' => 1,
                'chariow_enabled' => '1',
                'chariow_flexible_url' => 'https://edc.mychariow.shop/paiement-libre',
                'chariow_flexible_product_id' => 'prd_flexible_001',
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'paiement']));

        $module = Module::create(['name' => 'Débutant', 'slug' => 'debutant-chw', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Pack Bureautique',
            'slug' => 'pack-bureautique-chw',
            'description' => 'Word, Excel, PowerPoint',
            'price' => 25000,
            'min_payment_amount' => 10000,
            'chariow_product_id' => 'prd_bureautique_25k',
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        $client = User::factory()->create([
            'name' => 'Awa Koné',
            'email' => 'awa.kone@example.com',
            'role' => User::ROLE_CLIENT,
        ]);
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);

        Http::fake([
            'https://api.chariow.com/v1/checkout' => Http::response([
                'data' => [
                    'step' => 'payment',
                    'payment' => [
                        'checkout_url' => 'https://checkout.chariow.com/pay/chk_12345',
                    ],
                    'purchase' => [
                        'id' => 'sal_fixed_98765',
                    ],
                ],
            ], 200),
        ]);

        Sanctum::actingAs($client);

        // 1. Initiation Checkout API (paiement intégral)
        $initResponse = $this->postJson('/api/v1/paiements/chariow/initier', [
            'target_type' => 'formation',
            'target_id' => $enrollment->id,
        ]);

        $initResponse->assertOk()
            ->assertJsonPath('data.mode', 'fixed')
            ->assertJsonPath('data.checkout_url', 'https://checkout.chariow.com/pay/chk_12345')
            ->assertJsonPath('data.purchase_id', 'sal_fixed_98765');

        $paymentId = (int) $initResponse->json('data.payment_id');

        Http::assertSent(function (HttpClientRequest $request) use ($paymentId): bool {
            return $request->url() === 'https://api.chariow.com/v1/checkout'
                && ($request->data()['product_id'] ?? null) === 'prd_bureautique_25k'
                && ($request->data()['custom_metadata']['edc_payment_id'] ?? null) === $paymentId;
        });

        // 2. Webhook avec mauvaise signature -> 401
        $webhookPayload = json_encode([
            'event' => 'successful_sale',
            'data' => [
                'sale' => [
                    'id' => 'sal_fixed_98765',
                    'amount' => ['value' => 25000, 'currency' => 'XOF'],
                ],
                'product' => ['id' => 'prd_bureautique_25k'],
                'customer' => ['email' => 'awa.kone@example.com'],
                'custom_metadata' => ['edc_payment_id' => $paymentId],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => 'sha256=invalidsignature',
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_001',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $webhookPayload,
        )->assertUnauthorized();

        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.chariow_webhook_rejected']);

        // 3. Webhook avec signature HMAC-SHA256 valide -> paiement payé + inscription approuvée
        $validSignature = $this->signPayload($webhookPayload, 'whsec_test_secret_123');
        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => $validSignature,
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_001',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $webhookPayload,
        )->assertOk()
            ->assertJsonPath('status', 'processed')
            ->assertJsonPath('payment_id', $paymentId);

        $payment = FormationPayment::query()->findOrFail($paymentId);
        $this->assertSame(FormationPayment::STATUS_PAID, $payment->status);
        $this->assertSame(FormationPayment::TYPE_TOTAL, $payment->type);
        $this->assertSame('dlv_001', $payment->webhook_delivery_id);
        $this->assertSame(FormationEnrollment::STATUS_APPROVED, $enrollment->fresh()->status);
        $this->assertTrue($enrollment->fresh()->paymentSummary()['is_fully_paid']);

        // 4. Replay avec le même x-pulse-delivery-id -> idempotent sans doublon
        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => $validSignature,
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_001',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $webhookPayload,
        )->assertOk()
            ->assertJsonPath('status', 'already_processed');

        $this->assertDatabaseCount('paiements', 1);
    }

    public function test_flexible_chariow_partial_payments_credit_real_paid_amount_via_pulse_email_matching(): void
    {
        config([
            'services.chariow.enabled' => true,
            'services.chariow.api_key' => '',
            'services.chariow.webhook_secret' => 'whsec_flex_secret',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_PAYMENT_CHARIOW_ENABLED => '1',
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL => 'https://edc.mychariow.shop/paiement-libre',
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_PRODUCT_ID => 'prd_libre_1',
        ]);

        $module = Module::create(['name' => 'Intermédiaire', 'slug' => 'inter-chw', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Développement Web',
            'slug' => 'dev-web-chw',
            'description' => 'HTML, CSS, JS',
            'price' => 30000,
            'min_payment_amount' => 10000,
            'duration' => '6 semaines',
            'is_active' => true,
        ]);

        $client = User::factory()->create([
            'email' => 'moussa.diallo@example.com',
            'role' => User::ROLE_CLIENT,
        ]);
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        Sanctum::actingAs($client);

        // 1. Le client choisit de payer un acompte partiel de 12 000 FCFA via le lien Chariow Prix libre
        $this->postJson('/api/v1/paiements/chariow/initier', [
            'target_type' => 'formation',
            'target_id' => $enrollment->id,
            'mode' => 'flexible',
            'amount' => 12000,
        ])->assertOk()
            ->assertJsonPath('data.mode', 'flexible')
            ->assertJsonPath('data.checkout_url', 'https://edc.mychariow.shop/paiement-libre')
            ->assertJsonPath('data.reminder_email', 'moussa.diallo@example.com');

        // Tant que le client n'a pas payé sur Chariow (abandon), "Mes formations" ne demande
        // aucune preuve de capture et le solde payable reste intact (30 000 FCFA).
        $summaryBeforePay = $enrollment->fresh()->paymentSummary();
        $this->assertSame(0, $summaryBeforePay['pending_amount']);
        $this->assertNull($summaryBeforePay['latest_pending_payment']);
        $this->assertSame(30000, $summaryBeforePay['payable_amount']);
        $this->getJson('/api/v1/paiements')->assertOk()->assertJsonCount(0, 'data');

        // 2. Sur Chariow, le client saisit finalement 15 000 FCFA -> Pulse crédite exactement 15 000 FCFA (partiel)
        $pulse1 = json_encode([
            'event' => 'successful_sale',
            'data' => [
                'sale' => [
                    'id' => 'sal_flex_001',
                    'amount' => ['value' => 15000, 'currency' => 'XOF'],
                ],
                'product' => ['id' => 'prd_libre_1'],
                'customer' => ['email' => 'MOUSSA.DIALLO@example.com'],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => $this->signPayload($pulse1, 'whsec_flex_secret'),
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_flex_1',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $pulse1,
        )->assertOk()
            ->assertJsonPath('status', 'processed');

        $summaryAfterFirst = $enrollment->fresh()->paymentSummary();
        $this->assertSame(15000, $summaryAfterFirst['paid_amount']);
        $this->assertSame(15000, $summaryAfterFirst['remaining_amount']);
        $this->assertFalse($summaryAfterFirst['is_fully_paid']);

        // 3. Deuxième versement libre de 15 000 FCFA -> solde réglé à 100% !
        $pulse2 = json_encode([
            'event' => 'successful_sale',
            'data' => [
                'sale' => [
                    'id' => 'sal_flex_002',
                    'amount' => ['value' => 15000, 'currency' => 'XOF'],
                ],
                'product' => ['id' => 'prd_libre_1'],
                'customer' => ['email' => 'moussa.diallo@example.com'],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => $this->signPayload($pulse2, 'whsec_flex_secret'),
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_flex_2',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $pulse2,
        )->assertOk()
            ->assertJsonPath('status', 'processed');

        $summaryAfterSecond = $enrollment->fresh()->paymentSummary();
        $this->assertSame(30000, $summaryAfterSecond['paid_amount']);
        $this->assertSame(0, $summaryAfterSecond['remaining_amount']);
        $this->assertTrue($summaryAfterSecond['is_fully_paid']);
    }

    public function test_chariow_min_amount_blocks_small_amounts_and_webhook_flags_overpayment(): void
    {
        config([
            'services.chariow.enabled' => true,
            'services.chariow.webhook_secret' => 'whsec_threshold_secret',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_PAYMENT_PROVIDER_NAME => 'Wave',
            AppSetting::KEY_PAYMENT_CHARIOW_ENABLED => '1',
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL => 'https://edc.mychariow.shop/paiement-libre',
            AppSetting::KEY_PAYMENT_CHARIOW_MIN_AMOUNT => '5000',
        ]);

        // La configuration publique expose bien le seuil minimum
        $this->getJson('/api/v1/config')
            ->assertOk()
            ->assertJsonPath('data.payment.chariow_min_amount', 5000);

        $category = Category::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique-chw',
            'is_active' => true,
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Mise en page CV',
            'slug' => 'mise-en-page-cv',
            'description' => 'Service rapide',
            'price' => 2000,
            'is_active' => true,
        ]);

        $module = Module::create(['name' => 'Avancé', 'slug' => 'avance-chw', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Excel Pro',
            'slug' => 'excel-pro-chw',
            'description' => 'Tableaux dynamiques',
            'price' => 30000,
            'min_payment_amount' => 10000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        $client = User::factory()->create([
            'email' => 'fatou.ndiaye@example.com',
            'role' => User::ROLE_CLIENT,
        ]);

        $serviceRequest = $client->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Besoin CV pro',
        ]);
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        Sanctum::actingAs($client);

        // 1. Un service à 2 000 FCFA est refusé sur Chariow (< seuil 5 000 FCFA) -> bascule Wave
        $this->postJson('/api/v1/paiements/chariow/initier', [
            'target_type' => 'service',
            'target_id' => $serviceRequest->id,
        ])->assertStatus(422)
            ->assertJsonFragment(['message' => 'Le paiement en ligne est disponible à partir de 5000 FCFA. Utilisez Wave pour ce montant.']);

        // 2. Formation à 30 000 FCFA acceptée sur Chariow
        $init = $this->postJson('/api/v1/paiements/chariow/initier', [
            'target_type' => 'formation',
            'target_id' => $enrollment->id,
        ])->assertOk();

        $paymentId = (int) $init->json('data.payment_id');

        // 3. Si le client saisit 35 000 FCFA pour une formation à 30 000 FCFA, le trop-perçu est signalé
        $pulseOverpaid = json_encode([
            'event' => 'successful_sale',
            'data' => [
                'sale' => [
                    'id' => 'sal_overpay_001',
                    'amount' => ['value' => 35000, 'currency' => 'XOF'],
                ],
                'customer' => ['email' => 'fatou.ndiaye@example.com'],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => $this->signPayload($pulseOverpaid, 'whsec_threshold_secret'),
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_overpay_1',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $pulseOverpaid,
        )->assertOk();

        $payment = FormationPayment::query()->findOrFail($paymentId);
        $this->assertSame(35000, $payment->amount);
        $this->assertStringContainsString('Trop-perçu de 5000 FCFA', (string) $payment->admin_note);
        $this->assertTrue($enrollment->fresh()->paymentSummary()['is_fully_paid']);
        $this->assertSame(0, $enrollment->fresh()->paymentSummary()['remaining_amount']);
    }

    public function test_chariow_webhook_auto_issues_certificate_when_quiz_already_passed_and_balance_settled(): void
    {
        config([
            'services.chariow.enabled' => true,
            'services.chariow.webhook_secret' => 'whsec_cert_secret',
        ]);

        AppSetting::putMany([
            AppSetting::KEY_PAYMENT_CHARIOW_ENABLED => '1',
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL => 'https://edc.mychariow.shop/paiement-libre',
            AppSetting::KEY_CERT_AUTO_ISSUE => '1',
        ]);

        $module = Module::create(['name' => 'Pro', 'slug' => 'pro-cert-chw', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Comptabilité Pratique',
            'slug' => 'compta-cert-chw',
            'description' => 'Formation complète',
            'price' => 30000,
            'min_payment_amount' => 10000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Final',
            'passing_score' => 70,
            'duration_minutes' => 15,
            'is_active' => true,
            'weight' => 1,
        ]);
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Que signifie EDC ?',
            'options' => ['Excellence Digital Center', 'Autre'],
            'correct_option_index' => 0,
            'sort_order' => 1,
        ]);

        $client = User::factory()->create([
            'email' => 'issouf.cert@example.com',
            'role' => User::ROLE_CLIENT,
        ]);
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        // 1er acompte Wave validé (15 000 FCFA) -> cours/quiz accessibles, pas encore soldé
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 15000,
            'total_amount' => 15000,
            'currency' => 'XOF',
            'provider' => 'wave',
            'provider_transaction_id' => 'WAVE-PART-1',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now()->subDay(),
        ]);

        // L'apprenant a déjà réussi le quiz mais n'a pas encore son certificat
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $client->id,
            'score' => 90,
            'correct_count' => 9,
            'total_questions' => 10,
            'passed' => true,
            'completed_at' => now()->subHours(2),
        ]);
        $this->assertDatabaseCount('certificates', 0);

        // Solde final de 15 000 FCFA via Chariow Pulse -> doit délivrer le certificat automatiquement !
        $pulse = json_encode([
            'event' => 'successful_sale',
            'data' => [
                'sale' => [
                    'id' => 'sal_cert_balance_01',
                    'amount' => ['value' => 15000, 'currency' => 'XOF'],
                ],
                'customer' => ['email' => 'issouf.cert@example.com'],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            '/api/v1/webhooks/chariow',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CHARIOW_SIGNATURE' => $this->signPayload($pulse, 'whsec_cert_secret'),
                'HTTP_X_PULSE_DELIVERY_ID' => 'dlv_cert_auto_1',
                'HTTP_X_PULSE_EVENT' => 'successful_sale',
            ],
            $pulse,
        )->assertOk();

        $this->assertDatabaseHas('certificates', [
            'user_id' => $client->id,
            'formation_id' => $formation->id,
        ]);
        $this->assertSame(1, Certificate::query()->where('user_id', $client->id)->count());
    }

    public function test_cancelled_or_unquoted_service_requests_are_blocked_from_payment_and_hidden_from_client(): void
    {
        config(['services.chariow.enabled' => true]);
        AppSetting::putMany([
            AppSetting::KEY_PAYMENT_CHARIOW_ENABLED => '1',
            AppSetting::KEY_PAYMENT_CHARIOW_FLEXIBLE_URL => 'https://edc.mychariow.shop/paiement-libre',
            AppSetting::KEY_PAYMENT_CHARIOW_MIN_AMOUNT => '0',
        ]);

        $category = Category::create(['name' => 'Design', 'slug' => 'design-guard', 'is_active' => true]);
        $pricedService = Service::create([
            'category_id' => $category->id,
            'title' => 'Logo Express',
            'slug' => 'logo-express-guard',
            'description' => 'Création logo',
            'price' => 15000,
            'is_active' => true,
        ]);
        $quoteService = Service::create([
            'category_id' => $category->id,
            'title' => 'Site Sur Mesure',
            'slug' => 'site-sur-mesure-guard',
            'description' => 'Sur devis',
            'price' => null,
            'is_active' => true,
        ]);

        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $cancelledReq = $client->serviceRequests()->create([
            'service_id' => $pricedService->id,
            'description' => 'Logo annulé par admin',
            'quoted_price' => 15000,
            'status' => ServiceRequest::STATUS_CANCELLED,
        ]);
        $unquotedReq = $client->serviceRequests()->create([
            'service_id' => $quoteService->id,
            'description' => 'Besoin devis site vitrine',
            'quoted_price' => null,
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        Sanctum::actingAs($client);

        // La demande annulée ne doit plus apparaître dans "Mes demandes"
        $this->getJson('/api/v1/demandes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $unquotedReq->id);

        // Ni Wave ni Chariow ne doivent permettre de payer une demande annulée
        $this->postJson('/api/v1/paiements/initier', [
            'target_type' => 'service',
            'target_id' => $cancelledReq->id,
            'amount' => 15000,
            'payer_phone' => '0700000000',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/paiements/chariow/initier', [
            'target_type' => 'service',
            'target_id' => $cancelledReq->id,
        ])->assertUnprocessable();

        // Chariow ne doit pas permettre de payer un service sans devis fixé
        $this->postJson('/api/v1/paiements/chariow/initier', [
            'target_type' => 'service',
            'target_id' => $unquotedReq->id,
        ])->assertUnprocessable();
    }

    public function test_messages_endpoint_returns_latest_100_messages_in_chronological_order(): void
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        for ($i = 1; $i <= 105; $i++) {
            ClientMessage::create([
                'user_id' => $client->id,
                'sender_id' => $client->id,
                'is_from_admin' => false,
                'body' => "Message #{$i}",
            ]);
        }

        Sanctum::actingAs($client);

        $response = $this->getJson('/api/v1/messages')->assertOk();
        $response->assertJsonCount(100, 'data');
        $this->assertSame('Message #6', $response->json('data.0.body'));
        $this->assertSame('Message #105', $response->json('data.99.body'));
    }
}
