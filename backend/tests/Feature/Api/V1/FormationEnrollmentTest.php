<?php

namespace Tests\Feature\Api\V1;

use App\Models\AppSetting;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormationEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_can_enroll_in_an_active_formation(): void
    {
        $client = User::factory()->create();
        $anotherClient = User::factory()->create();
        $formation = $this->createActiveFormation();
        $token = $client->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/inscriptions-formations', [
                'formation_id' => $formation->id,
                'user_id' => $anotherClient->id,
                'status' => FormationEnrollment::STATUS_REJECTED,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', FormationEnrollment::STATUS_APPROVED)
            ->assertJsonPath('data.formation.title', 'Développement web')
            ->assertJsonMissingPath('data.user_id');

        $this->assertDatabaseHas('inscriptions_formation', [
            'user_id' => $client->id,
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $this->assertDatabaseMissing('inscriptions_formation', [
            'user_id' => $anotherClient->id,
        ]);
    }

    public function test_a_client_cannot_enroll_in_the_same_formation_twice(): void
    {
        $client = User::factory()->create();
        $formation = $this->createActiveFormation();
        $token = $client->createToken('test-device')->plainTextToken;
        $payload = ['formation_id' => $formation->id];

        $this->withToken($token)
            ->postJson('/api/v1/inscriptions-formations', $payload)
            ->assertCreated();
        $this->withToken($token)
            ->postJson('/api/v1/inscriptions-formations', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['formation_id']);

        $this->assertDatabaseCount('inscriptions_formation', 1);
    }

    public function test_a_client_cannot_enroll_in_an_inactive_formation_or_module(): void
    {
        $activeModule = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant',
            'is_active' => true,
        ]);
        $inactiveFormation = Formation::create([
            'module_id' => $activeModule->id,
            'title' => 'Formation masquée',
            'slug' => 'formation-masquee',
            'description' => 'Cette formation est inactive.',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => false,
        ]);
        $inactiveModule = Module::create([
            'name' => 'Archive',
            'slug' => 'archive',
            'is_active' => false,
        ]);
        $formationInInactiveModule = Formation::create([
            'module_id' => $inactiveModule->id,
            'title' => 'Formation archivée',
            'slug' => 'formation-archivee',
            'description' => 'Le module est inactif.',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);
        $client = User::factory()->create();
        $token = $client->createToken('test-device')->plainTextToken;

        foreach ([$inactiveFormation, $formationInInactiveModule] as $unavailableFormation) {
            $this->withToken($token)
                ->postJson('/api/v1/inscriptions-formations', [
                    'formation_id' => $unavailableFormation->id,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['formation_id']);
        }

        $this->assertDatabaseCount('inscriptions_formation', 0);
    }

    public function test_a_client_can_only_view_their_own_enrollments(): void
    {
        $client = User::factory()->create();
        $anotherClient = User::factory()->create();
        $firstFormation = $this->createActiveFormation();
        $secondFormation = $this->createActiveFormation(
            'Design graphique',
            'design-graphique',
        );
        $token = $client->createToken('test-device')->plainTextToken;

        $client->formationEnrollments()->create([
            'formation_id' => $firstFormation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);
        $client->formationEnrollments()->create([
            'formation_id' => $secondFormation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $anotherClient->formationEnrollments()->create([
            'formation_id' => $firstFormation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.formation.title', 'Design graphique')
            ->assertJsonPath('data.0.status', FormationEnrollment::STATUS_APPROVED)
            ->assertJsonPath('data.1.formation.title', 'Développement web')
            ->assertJsonMissingPath('data.0.user_id');
    }

    public function test_enrollment_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/inscriptions-formations')->assertUnauthorized();

        $this->postJson('/api/v1/inscriptions-formations', [
            'formation_id' => 1,
        ])->assertUnauthorized();
    }

    public function test_client_can_cancel_unpaid_enrollment_but_not_paid_or_pending_proof(): void
    {
        $client = User::factory()->create();
        $otherClient = User::factory()->create();
        $formation1 = $this->createActiveFormation('Excel', 'excel-cancel');
        $formation2 = $this->createActiveFormation('Word', 'word-cancel');
        $formation3 = $this->createActiveFormation('PowerPoint', 'ppt-cancel');

        $unpaid = $client->formationEnrollments()->create([
            'formation_id' => $formation1->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        // Intention Chariow abandonnée (sans preuve) ne doit pas bloquer l'annulation
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $unpaid->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 75000,
            'total_amount' => 75000,
            'currency' => 'XOF',
            'provider' => 'chariow',
            'status' => FormationPayment::STATUS_PENDING,
        ]);

        $withProof = $client->formationEnrollments()->create([
            'formation_id' => $formation2->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $withProof->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 75000,
            'total_amount' => 75000,
            'currency' => 'XOF',
            'provider' => 'wave',
            'proof_path' => 'payment-proofs/sample.jpg',
            'status' => FormationPayment::STATUS_PENDING,
        ]);

        $paid = $client->formationEnrollments()->create([
            'formation_id' => $formation3->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $paid->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 20000,
            'total_amount' => 20000,
            'currency' => 'XOF',
            'provider' => 'wave',
            'provider_transaction_id' => 'WAVE-123',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $token = $client->createToken('test-device')->plainTextToken;
        $otherToken = $otherClient->createToken('other-device')->plainTextToken;

        // Un autre utilisateur ne peut pas annuler l'inscription
        $this->withToken($otherToken)
            ->deleteJson("/api/v1/inscriptions-formations/{$unpaid->id}")
            ->assertNotFound();

        $this->app['auth']->forgetGuards();

        // Le client peut annuler l'inscription non payée (l'intention Chariow sans preuve est nettoyée)
        $this->withToken($token)
            ->deleteJson("/api/v1/inscriptions-formations/{$unpaid->id}")
            ->assertOk();
        $this->assertDatabaseMissing('inscriptions_formation', ['id' => $unpaid->id]);

        // Preuve en attente de vérification -> refus 422
        $this->withToken($token)
            ->deleteJson("/api/v1/inscriptions-formations/{$withProof->id}")
            ->assertUnprocessable();
        $this->assertDatabaseHas('inscriptions_formation', ['id' => $withProof->id]);

        // Paiement validé -> refus 422
        $this->withToken($token)
            ->deleteJson("/api/v1/inscriptions-formations/{$paid->id}")
            ->assertUnprocessable();
        $this->assertDatabaseHas('inscriptions_formation', ['id' => $paid->id]);
    }

    public function test_rejected_enrollments_are_hidden_from_client_and_allow_clean_reenrollment(): void
    {
        $client = User::factory()->create();
        $formation = $this->createActiveFormation('Canva Pro', 'canva-pro');
        $rejected = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_REJECTED,
        ]);

        $token = $client->createToken('test-device')->plainTextToken;

        // L'inscription refusée n'apparaît plus dans "Mes formations"
        $this->withToken($token)
            ->getJson('/api/v1/inscriptions-formations')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Le client peut se réinscrire proprement sans erreur "déjà inscrit"
        $this->withToken($token)
            ->postJson('/api/v1/inscriptions-formations', ['formation_id' => $formation->id])
            ->assertCreated()
            ->assertJsonPath('data.id', $rejected->id)
            ->assertJsonPath('data.status', FormationEnrollment::STATUS_APPROVED)
            ->assertJsonPath('data.can_cancel', true);
    }

    public function test_admin_can_delete_unpaid_enrollment_and_cannot_delete_paid_enrollment(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $client = User::factory()->create();
        $formation1 = $this->createActiveFormation('Python', 'python-admin-del');
        $formation2 = $this->createActiveFormation('Laravel', 'laravel-admin-del');

        $unpaid = $client->formationEnrollments()->create([
            'formation_id' => $formation1->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $paid = $client->formationEnrollments()->create([
            'formation_id' => $formation2->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $paid->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 75000,
            'total_amount' => 75000,
            'currency' => 'XOF',
            'provider' => 'chariow',
            'provider_transaction_id' => 'SAL-PAID-1',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.formation-enrollments.destroy', $unpaid))
            ->assertRedirect();
        $this->assertDatabaseMissing('inscriptions_formation', ['id' => $unpaid->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'enrollment.deleted_by_admin']);

        $this->actingAs($admin)
            ->delete(route('admin.formation-enrollments.destroy', $paid))
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('inscriptions_formation', ['id' => $paid->id]);
    }

    public function test_expire_unpaid_enrollments_command_respects_admin_config_days(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);

        // Par défaut : 3 jours ; vérifions aussi la sauvegarde dans Admin -> Configuration -> Paiement
        $this->assertSame(3, AppSetting::paymentSettings()['unpaid_enrollment_expiry_days']);
        $this->actingAs($admin)
            ->put(route('admin.configuration.payment.update'), [
                'provider_name' => 'Wave',
                'fee_percent' => 1,
                'unpaid_enrollment_expiry_days' => 3,
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'paiement']));

        $client = User::factory()->create();
        $fOldUnpaid = $this->createActiveFormation('Ancienne non payée', 'old-unpaid');
        $fRecentUnpaid = $this->createActiveFormation('Récente non payée', 'recent-unpaid');
        $fOldPaid = $this->createActiveFormation('Ancienne payée', 'old-paid');

        $oldUnpaid = $client->formationEnrollments()->create([
            'formation_id' => $fOldUnpaid->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $oldUnpaid->forceFill(['created_at' => now()->subDays(4)])->save();

        $recentUnpaid = $client->formationEnrollments()->create([
            'formation_id' => $fRecentUnpaid->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $recentUnpaid->forceFill(['created_at' => now()->subDays(1)])->save();

        $oldPaid = $client->formationEnrollments()->create([
            'formation_id' => $fOldPaid->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $oldPaid->forceFill(['created_at' => now()->subDays(10)])->save();
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $oldPaid->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 15000,
            'total_amount' => 15000,
            'currency' => 'XOF',
            'provider' => 'wave',
            'provider_transaction_id' => 'WAVE-OLD-1',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now()->subDays(9),
        ]);

        $this->artisan('enrollments:expire-unpaid')->assertSuccessful();

        $this->assertDatabaseMissing('inscriptions_formation', ['id' => $oldUnpaid->id]);
        $this->assertDatabaseHas('inscriptions_formation', ['id' => $recentUnpaid->id]);
        $this->assertDatabaseHas('inscriptions_formation', ['id' => $oldPaid->id]);
    }

    private function createActiveFormation(
        string $title = 'Développement web',
        string $slug = 'developpement-web',
    ): Formation {
        static $moduleOrder = 0;
        $moduleOrder++;
        $moduleSlug = "module-{$moduleOrder}";
        $module = Module::create([
            'name' => "Module {$moduleOrder}",
            'slug' => $moduleSlug,
            'is_active' => true,
        ]);

        return Formation::create([
            'module_id' => $module->id,
            'title' => $title,
            'slug' => $slug,
            'description' => 'Formation de démonstration.',
            'price' => 75000,
            'duration' => '8 semaines',
            'is_active' => true,
        ]);
    }
}
