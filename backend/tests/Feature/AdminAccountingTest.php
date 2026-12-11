<?php

namespace Tests\Feature;

use App\Models\AccountingEntry;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccountingTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        return $admin;
    }

    public function test_accounting_calculates_income_expenses_refunds_overpayments_and_periods(): void
    {
        $admin = $this->createSuperAdmin();
        $client = User::factory()->create(['role' => User::ROLE_CLIENT, 'is_active' => true]);

        $module = Module::create([
            'name' => 'Développement',
            'slug' => 'dev-acct',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Laravel Pro',
            'slug' => 'laravel-pro-acct',
            'description' => 'Formation Laravel.',
            'price' => 30000,
            'duration' => '6 semaines',
            'is_active' => true,
        ]);

        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        // Paiement validé avec trop-perçu de 5 000 F (35 000 payés sur 30 000) en mars 2026
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 35000,
            'fee_amount' => 350,
            'total_amount' => 35350,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'WAVE-ACCT-1',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => '2026-03-15 10:00:00',
            'validated_by' => $admin->id,
            'validated_at' => '2026-03-15 10:00:00',
        ]);

        // Dépense d'hébergement de 10 000 F en mars 2026
        $this->actingAs($admin)
            ->post(route('admin.accounting.entries.store'), [
                'type' => AccountingEntry::TYPE_EXPENSE,
                'category' => 'depense_hebergement',
                'label' => 'Alwaysdata Mensuel',
                'amount' => 10000,
                'payment_method' => 'Wave',
                'entry_date' => '2026-03-20',
                'reference' => 'INV-2026-03',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', ['action' => 'accounting.entry_created']);

        // Vérification du bilan T1 2026 (trimestriel) -> 35 000 entrées, 10 000 sorties, solde +25 000, trop-perçu 5 000
        $service = app(AccountingService::class);
        $period = $service->resolvePeriod('quarterly', year: 2026, quarter: 1);
        $report = $service->buildReport($period['start'], $period['end'], $period['label']);

        $this->assertSame(35000, $report['kpis']['total_income']);
        $this->assertSame(10000, $report['kpis']['expenses']);
        $this->assertSame(25000, $report['kpis']['net_balance']);
        $this->assertSame(1, $report['kpis']['overpayments_count']);
        $this->assertSame(5000, $report['kpis']['overpayments_total']);

        // Enregistrement du remboursement du trop-perçu (5 000 F)
        $this->actingAs($admin)
            ->post(route('admin.accounting.entries.store'), [
                'type' => AccountingEntry::TYPE_REFUND,
                'category' => 'remboursement_trop_percu',
                'label' => 'Remboursement trop-perçu client',
                'amount' => 5000,
                'payment_method' => 'Wave',
                'entry_date' => '2026-03-22',
                'formation_enrollment_id' => $enrollment->id,
            ])
            ->assertRedirect();

        $reportAfterRefund = $service->buildReport($period['start'], $period['end'], $period['label']);
        $this->assertSame(0, $reportAfterRefund['kpis']['overpayments_count']);
        $this->assertSame(0, $reportAfterRefund['kpis']['overpayments_total']);
        $this->assertSame(5000, $reportAfterRefund['kpis']['refunds']);
        $this->assertSame(15000, $reportAfterRefund['kpis']['total_outflow']);
        $this->assertSame(20000, $reportAfterRefund['kpis']['net_balance']);
        $this->assertSame(20000, $reportAfterRefund['kpis']['global_treasury']);

        // Affichage de la page pour tous les modes de période
        foreach (['monthly', 'quarterly', 'semiannual', 'annual', 'custom'] as $mode) {
            $this->actingAs($admin)
                ->get(route('admin.accounting.index', [
                    'period' => $mode,
                    'year' => 2026,
                    'month' => 3,
                    'quarter' => 1,
                    'semester' => 1,
                    'from' => '2026-03-01',
                    'to' => '2026-03-31',
                ]))
                ->assertOk()
                ->assertSee('Comptabilité')
                ->assertSee('Alwaysdata Mensuel');
        }

        // Suppression d'une écriture comptable manuelle
        $expense = AccountingEntry::query()->where('label', 'Alwaysdata Mensuel')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.accounting.entries.destroy', $expense))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('accounting_entries', ['id' => $expense->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'accounting.entry_deleted']);
    }

    public function test_accounting_exports_and_permissions_work_from_accounting_and_exports_pages(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $restrictedAdmin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => ['dashboard'],
        ]);
        $restrictedAdmin->role = User::ROLE_ADMIN;
        $restrictedAdmin->save();

        // Admin sans droit 'accounting' -> 403
        $this->actingAs($restrictedAdmin)
            ->get(route('admin.accounting.index'))
            ->assertForbidden();

        AccountingEntry::create([
            'type' => AccountingEntry::TYPE_INCOME,
            'category' => 'entree_prestation',
            'label' => 'Prestation Excel Directe',
            'amount' => 45000,
            'payment_method' => 'Espèces',
            'entry_date' => now()->format('Y-m-d'),
            'created_by' => $superAdmin->id,
        ]);

        // Export direct depuis Comptabilité (journal & bilan)
        $ledgerResponse = $this->actingAs($superAdmin)
            ->get(route('admin.accounting.export', ['kind' => 'ledger', 'period' => 'annual', 'year' => (int) now()->year]))
            ->assertOk();
        $this->assertStringContainsString('Prestation Excel Directe', $ledgerResponse->streamedContent());

        $summaryResponse = $this->actingAs($superAdmin)
            ->get(route('admin.accounting.export', ['kind' => 'summary', 'period' => 'annual', 'year' => (int) now()->year]))
            ->assertOk();
        $this->assertStringContainsString('45000', $summaryResponse->streamedContent());

        // Export depuis la page Admin -> Exports
        $this->actingAs($superAdmin)
            ->get(route('admin.exports.index'))
            ->assertOk()
            ->assertSee('Comptabilité — Journal complet')
            ->assertSee('Comptabilité — Bilan mensuel &amp; Solde', false);

        $exportsCsv = $this->actingAs($superAdmin)
            ->post(route('admin.exports.download'), [
                'dataset' => 'accounting_ledger',
            ])
            ->assertOk();
        $this->assertStringContainsString('Prestation Excel Directe', $exportsCsv->streamedContent());
    }
}
