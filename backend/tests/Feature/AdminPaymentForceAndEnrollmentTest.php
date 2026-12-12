<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminPaymentForceAndEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        return $admin;
    }

    private function createActiveFormation(int $price = 30000): Formation
    {
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique-'.uniqid(),
            'is_active' => true,
        ]);

        return Formation::create([
            'module_id' => $module->id,
            'title' => 'Excel Pro',
            'slug' => 'excel-pro-'.uniqid(),
            'description' => 'Formation Excel complète.',
            'price' => $price,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);
    }

    public function test_wave_reusing_chariow_pending_payment_and_admin_validation_immediately_activates_client(): void
    {
        $admin = $this->createSuperAdmin();
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        $formation = $this->createActiveFormation(30000);

        // Inscription encore en_attente + tentative Chariow flexible sans provider_transaction_id
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);

        $chariowPending = FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 10000,
            'fee_amount' => 0,
            'total_amount' => 10000,
            'currency' => 'XOF',
            'provider' => 'chariow',
            'provider_transaction_id' => null,
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => null,
        ]);

        // 1. Le client bascule sur Wave -> initiate() réutilise la ligne et génère provider_transaction_id
        Sanctum::actingAs($client);
        $this->postJson('/api/v1/paiements/initier', [
            'target_type' => 'formation',
            'target_id' => $enrollment->id,
            'amount' => 10000,
            'payer_phone' => '0707070707',
        ])->assertCreated();

        $chariowPending->refresh();
        $this->assertNotNull($chariowPending->provider_transaction_id);
        $this->assertSame('Wave', $chariowPending->provider);

        // Simule aussi un ancien paiement sans provider_transaction_id mais avec preuve
        $chariowPending->forceFill([
            'provider_transaction_id' => null,
            'proof_path' => 'payment-proofs/wave-proof.jpg',
        ])->save();

        // 2. L'admin valide -> provider_transaction_id complété ET inscription activée immédiatement !
        $this->actingAs($admin)
            ->patch(route('admin.payments.status', $chariowPending), [
                'decision' => 'approve',
            ])
            ->assertRedirect();

        $chariowPending->refresh();
        $enrollment->refresh()->load(['formation.module', 'payments']);

        $this->assertSame(FormationPayment::STATUS_PAID, $chariowPending->status);
        $this->assertNotNull($chariowPending->provider_transaction_id);
        $this->assertSame(FormationEnrollment::STATUS_APPROVED, $enrollment->status);

        $summary = $enrollment->paymentSummary();
        $this->assertSame(10000, $summary['paid_amount']);
        $this->assertSame(20000, $summary['remaining_amount']);
        $this->assertTrue($summary['has_payment']);
        $this->assertTrue($enrollment->accessAssessment()['granted']);
    }

    public function test_admin_can_force_approve_payment_without_proof_or_previously_rejected(): void
    {
        $admin = $this->createSuperAdmin();
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        $formation = $this->createActiveFormation(25000);

        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);

        $payment = FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 25000,
            'fee_amount' => 0,
            'total_amount' => 25000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => null,
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => null,
        ]);

        // La validation standard sans preuve reste bloquée
        $this->actingAs($admin)
            ->patch(route('admin.payments.status', $payment), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('payment');

        // Refus puis validation forcée possible sur un paiement refusé sans preuve
        $this->actingAs($admin)
            ->patch(route('admin.payments.status', $payment), [
                'decision' => 'reject',
                'admin_note' => 'Erreur initiale',
            ])
            ->assertRedirect();

        $this->assertSame(FormationPayment::STATUS_FAILED, $payment->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.payments.status', $payment), [
                'decision' => 'force_approve',
                'admin_note' => 'Reçu Wave vérifié sur WhatsApp',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payment->refresh();
        $enrollment->refresh()->load(['formation.module', 'payments']);

        $this->assertSame(FormationPayment::STATUS_PAID, $payment->status);
        $this->assertNotNull($payment->provider_transaction_id);
        $this->assertSame('Reçu Wave vérifié sur WhatsApp', $payment->admin_note);
        $this->assertSame(FormationEnrollment::STATUS_APPROVED, $enrollment->status);
        $this->assertTrue($enrollment->accessAssessment()['granted']);
        $this->assertTrue($enrollment->accessAssessment()['certificate_eligible']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payment.force_approved',
            'subject_id' => $payment->id,
        ]);
    }

    public function test_admin_can_manually_enroll_client_unpaid_partial_or_fully_paid(): void
    {
        $admin = $this->createSuperAdmin();
        $client1 = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        $client2 = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        $client3 = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        $formation = $this->createActiveFormation(30000);

        // 1. Inscription manuelle sans paiement (en attente de règlement par le client)
        $this->actingAs($admin)
            ->post(route('admin.formation-enrollments.store'), [
                'user_id' => $client1->id,
                'formation_id' => $formation->id,
            ])
            ->assertRedirect(route('admin.formation-enrollments.index'))
            ->assertSessionHas('success');

        $enrollment1 = FormationEnrollment::query()
            ->where('user_id', $client1->id)
            ->where('formation_id', $formation->id)
            ->with(['formation.module', 'payments'])
            ->firstOrFail();

        $this->assertSame(FormationEnrollment::STATUS_APPROVED, $enrollment1->status);
        $this->assertFalse($enrollment1->accessAssessment()['granted']);

        // Doublon refusé proprement
        $this->actingAs($admin)
            ->post(route('admin.formation-enrollments.store'), [
                'user_id' => $client1->id,
                'formation_id' => $formation->id,
            ])
            ->assertSessionHasErrors('user_id');

        // 2. Inscription manuelle avec acompte partiel encaissé (10 000 FCFA) -> accès immédiat aux cours
        $this->actingAs($admin)
            ->post(route('admin.formation-enrollments.store'), [
                'user_id' => $client2->id,
                'formation_id' => $formation->id,
                'paid_amount' => 10000,
                'provider' => 'Espèces',
                'admin_note' => 'Acompte reçu au secrétariat',
            ])
            ->assertRedirect(route('admin.formation-enrollments.index'));

        $enrollment2 = FormationEnrollment::query()
            ->where('user_id', $client2->id)
            ->where('formation_id', $formation->id)
            ->with(['formation.module', 'payments'])
            ->firstOrFail();

        $this->assertTrue($enrollment2->accessAssessment()['granted']);
        $this->assertFalse($enrollment2->accessAssessment()['certificate_eligible']);
        $this->assertSame(10000, $enrollment2->paymentSummary()['paid_amount']);
        $this->assertSame(20000, $enrollment2->paymentSummary()['remaining_amount']);

        // 3. Inscription manuelle soldée à 100 % -> accès complet + éligible certificat
        $this->actingAs($admin)
            ->post(route('admin.formation-enrollments.store'), [
                'user_id' => $client3->id,
                'formation_id' => $formation->id,
                'mark_fully_paid' => '1',
                'provider' => 'Administration',
            ])
            ->assertRedirect(route('admin.formation-enrollments.index'));

        $enrollment3 = FormationEnrollment::query()
            ->where('user_id', $client3->id)
            ->where('formation_id', $formation->id)
            ->with(['formation.module', 'payments'])
            ->firstOrFail();

        $this->assertTrue($enrollment3->accessAssessment()['granted']);
        $this->assertTrue($enrollment3->accessAssessment()['certificate_eligible']);
        $this->assertSame(30000, $enrollment3->paymentSummary()['paid_amount']);
        $this->assertSame(0, $enrollment3->paymentSummary()['remaining_amount']);
        $this->assertSame(3, AuditLog::query()->where('action', 'enrollment.created_by_admin')->count());
    }

    public function test_admin_can_revoke_a_validated_payment_and_force_cancel_a_paid_enrollment(): void
    {
        $admin = $this->createSuperAdmin();
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);
        $formation = $this->createActiveFormation(20000);

        // 1. Inscription manuelle avec paiement validé (erreur d'inattention)
        $this->actingAs($admin)
            ->post(route('admin.formation-enrollments.store'), [
                'user_id' => $client->id,
                'formation_id' => $formation->id,
                'paid_amount' => 20000,
                'provider' => 'Wave',
            ])
            ->assertRedirect(route('admin.formation-enrollments.index'));

        $enrollment = FormationEnrollment::query()
            ->where('user_id', $client->id)
            ->where('formation_id', $formation->id)
            ->with(['formation.module', 'payments'])
            ->firstOrFail();
        $payment = $enrollment->payments->firstOrFail();

        $this->assertTrue($enrollment->accessAssessment()['granted']);

        // 2. Annulation de la validation du paiement -> solde revient à 0 et accès suspendu
        $this->actingAs($admin)
            ->patch(route('admin.payments.status', $payment), [
                'decision' => 'revoke',
                'admin_note' => 'Capture incorrecte',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $payment->refresh();
        $enrollment->refresh()->load(['formation.module', 'payments']);

        $this->assertSame(FormationPayment::STATUS_FAILED, $payment->status);
        $this->assertNull($payment->paid_at);
        $this->assertSame(0, $enrollment->paymentSummary()['paid_amount']);
        $this->assertFalse($enrollment->accessAssessment()['granted']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'payment.revoked',
            'subject_id' => $payment->id,
        ]);

        // 3. Re-validation puis annulation forcée de toute l'inscription (ex. mauvaise personne inscrite)
        $this->actingAs($admin)
            ->patch(route('admin.payments.status', $payment), [
                'decision' => 'force_approve',
            ])
            ->assertRedirect();

        // Sans force=1 -> bloqué par sécurité
        $this->actingAs($admin)
            ->delete(route('admin.formation-enrollments.destroy', $enrollment))
            ->assertSessionHasErrors('status');

        // Avec force=1 -> inscription et paiements supprimés proprement
        $this->actingAs($admin)
            ->delete(route('admin.formation-enrollments.destroy', $enrollment), [
                'force' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('inscriptions_formation', ['id' => $enrollment->id]);
        $this->assertDatabaseMissing('paiements', ['id' => $payment->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'enrollment.force_deleted_by_admin',
        ]);
    }

    public function test_admin_can_send_direct_message_to_client_and_client_receives_it_in_api(): void
    {
        $admin = $this->createSuperAdmin();
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);

        // 1. La liste Utilisateurs propose le lien direct Message vers ce client
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Message')
            ->assertSee(route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $client->id]));

        // 2. L'admin envoie un message au client
        $this->actingAs($admin)
            ->post(route('admin.announcements.messages.send'), [
                'client_id' => $client->id,
                'body' => 'Bonjour, votre accès formation est activé !',
            ])
            ->assertRedirect(route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $client->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('messages', [
            'user_id' => $client->id,
            'sender_id' => $admin->id,
            'is_from_admin' => true,
            'body' => 'Bonjour, votre accès formation est activé !',
        ]);

        // 3. Le client voit le message dans l'API mobile et la notification associée
        Sanctum::actingAs($client);
        $this->getJson('/api/v1/messages')
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Bonjour, votre accès formation est activé !')
            ->assertJsonPath('data.0.is_from_admin', true);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.category', 'message')
            ->assertJsonPath('data.0.body', 'Bonjour, votre accès formation est activé !');
    }
}
