<?php

namespace Tests\Feature\Api\V1;

use App\Models\AppSetting;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FormationPaymentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_requires_approved_enrollment_and_one_confirmed_full_payment(): void
    {
        [$client, $formation] = $this->createClientAndFormation();
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);
        $token = $client->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonPath('data.0.access.granted', false)
            ->assertJsonPath(
                'data.0.access.reason',
                FormationEnrollment::ACCESS_REASON_ENROLLMENT_PENDING,
            );

        $enrollment->update(['status' => FormationEnrollment::STATUS_APPROVED]);

        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonPath('data.0.access.granted', false)
            ->assertJsonPath(
                'data.0.access.reason',
                FormationEnrollment::ACCESS_REASON_PAYMENT_REQUIRED,
            );

        $this->createPayment($enrollment, 25000, paidAt: now());

        // 1er paiement partiel validé -> accès Cours & Quiz accordé, mais certificat pas encore éligible
        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonPath('data.0.access.granted', true)
            ->assertJsonPath('data.0.access.certificate_eligible', false)
            ->assertJsonPath('data.0.payment_summary.paid_amount', 25000)
            ->assertJsonPath('data.0.payment_summary.remaining_amount', 50000);

        $this->createPayment($enrollment, 50000, paidAt: now());

        // Paiement total cumulé -> certificat éligible, reste à payer = 0
        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonPath('data.0.access.granted', true)
            ->assertJsonPath('data.0.access.certificate_eligible', true)
            ->assertJsonPath('data.0.payment_summary.remaining_amount', 0)
            ->assertJsonPath('data.0.access.reason', null);
    }

    public function test_unconfirmed_or_non_xof_payments_do_not_grant_access(): void
    {
        [$client, $formation] = $this->createClientAndFormation();
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $token = $client->createToken('test-device')->plainTextToken;

        $this->createPayment($enrollment, $formation->price, paidAt: null);
        $this->createPayment(
            $enrollment,
            $formation->price,
            currency: 'USD',
            paidAt: now(),
        );
        $enrollment->payments()->create([
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => $formation->price,
            'currency' => 'XOF',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);
        $enrollment->payments()->create([
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => $formation->price,
            'currency' => 'XOF',
            'provider' => 'test-provider',
            'provider_transaction_id' => fake()->unique()->uuid(),
            'status' => FormationPayment::STATUS_FAILED,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonPath('data.0.access.granted', false)
            ->assertJsonPath(
                'data.0.access.reason',
                FormationEnrollment::ACCESS_REASON_PAYMENT_REQUIRED,
            );
    }

    public function test_payment_fee_rounding_is_always_a_multiple_of_five_fcfa(): void
    {
        $exact = AppSetting::calculatePaymentAmounts(5000, 1.0);
        $this->assertSame(5000, $exact['net_amount']);
        $this->assertSame(50, $exact['fee_amount']);
        $this->assertSame(5050, $exact['total_amount']);

        $rounded = AppSetting::calculatePaymentAmounts(1250, 1.0);
        $this->assertSame(1250, $rounded['net_amount']);
        $this->assertSame(15, $rounded['fee_amount']);
        $this->assertSame(1265, $rounded['total_amount']);
        $this->assertSame(0, $rounded['total_amount'] % 5);
    }

    public function test_inactive_formation_never_grants_access(): void
    {
        [$client, $formation] = $this->createClientAndFormation();
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $this->createPayment($enrollment, $formation->price, paidAt: now());
        $formation->update(['is_active' => false]);
        $token = $client->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonPath('data.0.access.granted', false)
            ->assertJsonPath(
                'data.0.access.reason',
                FormationEnrollment::ACCESS_REASON_FORMATION_UNAVAILABLE,
            );
    }

    /**
     * @return array{User, Formation}
     */
    private function createClientAndFormation(): array
    {
        $module = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Développement web',
            'slug' => 'developpement-web',
            'description' => 'Formation de démonstration.',
            'price' => 75000,
            'duration' => '8 semaines',
            'is_active' => true,
        ]);

        return [User::factory()->create(), $formation];
    }

    private function createPayment(
        FormationEnrollment $enrollment,
        int $amount,
        string $currency = 'XOF',
        ?Carbon $paidAt = null,
    ): FormationPayment {
        return $enrollment->payments()->create([
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => $amount,
            'currency' => $currency,
            'provider' => 'test-provider',
            'provider_transaction_id' => fake()->unique()->uuid(),
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => $paidAt,
        ]);
    }
}
