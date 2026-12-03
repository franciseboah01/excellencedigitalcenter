<?php

namespace Tests\Feature\Security;

use App\Http\Controllers\Admin\ExportController;
use App\Models\AuditLog;
use App\Models\AuthVerificationCode;
use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use App\Support\SqlSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_deny_permissions_and_policy_matrix(): void
    {
        $adminNoPerms = User::factory()->create(['is_active' => true, 'admin_permissions' => null]);
        $adminNoPerms->role = User::ROLE_ADMIN;
        $adminNoPerms->save();

        // Refus par défaut quand admin_permissions est null ou vide
        $this->assertFalse($adminNoPerms->canAccessAdminSection('users'));
        $this->assertFalse($adminNoPerms->canAccessAdminSection('payments'));

        // Super Admin conserve tous les accès
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->role = User::ROLE_SUPER_ADMIN;
        $superAdmin->save();
        $this->assertTrue($superAdmin->canAccessAdminSection('audit'));
        $this->assertTrue($superAdmin->canAccessAdminSection('users'));

        // Admin classique avec permission 'users' ne peut PAS créer/modifier/supprimer un admin via admin.users.*
        $regularAdmin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => ['dashboard', 'users'],
        ]);
        $regularAdmin->role = User::ROLE_ADMIN;
        $regularAdmin->save();

        $otherAdmin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => ['dashboard'],
        ]);
        $otherAdmin->role = User::ROLE_ADMIN;
        $otherAdmin->save();

        $client = User::factory()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('createAdmin', User::class));
        $this->assertFalse(Gate::forUser($regularAdmin)->allows('createAdmin', User::class));
        $this->assertTrue(Gate::forUser($regularAdmin)->allows('update', $client));
        $this->assertFalse(Gate::forUser($regularAdmin)->allows('update', $otherAdmin));
        $this->assertFalse(Gate::forUser($client)->allows('viewAny', User::class));

        $this->actingAs($regularAdmin)
            ->post(route('admin.users.admins.store'), [
                'name' => 'Unauthorized Admin',
                'email' => 'unauth.admin@example.com',
                'password' => 'StrongAdmin#2026!',
                'password_confirmation' => 'StrongAdmin#2026!',
            ])
            ->assertForbidden();

        $this->actingAs($regularAdmin)
            ->delete(route('admin.users.destroy', $otherAdmin))
            ->assertForbidden();
    }

    public function test_sql_like_escaping_and_csv_injection_protection(): void
    {
        $this->assertSame('100\\%\\_test\\\\ok', SqlSearch::escapeLike('100%_test\\ok'));
        $this->assertSame('%100\\%\\_test%', SqlSearch::containsPattern('100%_test'));

        $this->assertSame("'=CMD|' /C calc'!A0", ExportController::sanitizeCsvCell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", ExportController::sanitizeCsvCell('+1+1'));
        $this->assertSame("'-2+3", ExportController::sanitizeCsvCell('-2+3'));
        $this->assertSame("'@SUM(A1:A2)", ExportController::sanitizeCsvCell('@SUM(A1:A2)'));
        $this->assertSame("'\tmalicious", ExportController::sanitizeCsvCell("\tmalicious"));
        $this->assertSame('Normal Text', ExportController::sanitizeCsvCell('Normal Text'));
    }

    public function test_idempotency_key_replays_response_without_duplicating_enrollment(): void
    {
        $module = Module::create(['name' => 'Dev', 'slug' => 'dev', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Flutter Avancé',
            'slug' => 'flutter-avance',
            'description' => 'Formation complète.',
            'duration' => '6 semaines',
            'price' => 35000,
            'is_active' => true,
        ]);

        $client = User::factory()->create();
        $token = $client->createToken('mobile')->plainTextToken;
        $key = '550e8400-e29b-41d4-a716-446655440000';

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/inscriptions-formations', ['formation_id' => $formation->id])
            ->assertCreated();

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/inscriptions-formations', ['formation_id' => $formation->id])
            ->assertCreated()
            ->assertHeader('X-Idempotent-Replay', 'true');

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, $client->formationEnrollments()->count());
    }

    public function test_model_deleting_hook_orphan_cleanup_and_data_purge(): void
    {
        Storage::fake('local');

        $module = Module::create(['name' => 'Sec', 'slug' => 'sec', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Cybersécurité',
            'slug' => 'cybersecurite',
            'description' => 'Desc.',
            'duration' => '4 semaines',
            'price' => 50000,
            'is_active' => true,
        ]);

        Storage::disk('local')->put('course-resources/support.pdf', 'pdf');
        $resource = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Leçon 1',
            'file_path' => 'course-resources/support.pdf',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $resource->delete();
        Storage::disk('local')->assertMissing('course-resources/support.pdf');

        // Fichier orphelin nettoyé par files:cleanup-orphans
        Storage::disk('local')->put('payment-proofs/orphan.jpg', 'orphan');
        $this->artisan('files:cleanup-orphans')->assertSuccessful();
        Storage::disk('local')->assertMissing('payment-proofs/orphan.jpg');

        // data:purge supprime OTP expirés et captures > 24 mois tout en conservant la ligne comptable
        $client = User::factory()->create();
        AuthVerificationCode::create([
            'user_id' => $client->id,
            'email' => $client->email,
            'purpose' => AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION,
            'code_hash' => 'hash',
            'attempts' => 0,
            'expires_at' => now()->subDays(10),
        ]);

        Storage::disk('local')->put('payment-proofs/ancient.jpg', 'old');
        $oldPayment = FormationPayment::create([
            'user_id' => $client->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 50000,
            'fee_amount' => 0,
            'total_amount' => 50000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-OLD-1',
            'status' => FormationPayment::STATUS_PAID,
            'proof_path' => 'payment-proofs/ancient.jpg',
            'paid_at' => now()->subMonths(30),
        ]);
        DB::table($oldPayment->getTable())
            ->where('id', $oldPayment->id)
            ->update(['created_at' => now()->subMonths(30)]);

        $this->artisan('data:purge')->assertSuccessful();

        $this->assertDatabaseCount('auth_verification_codes', 0);
        Storage::disk('local')->assertMissing('payment-proofs/ancient.jpg');
        $oldPayment->refresh();
        $this->assertNull($oldPayment->proof_path);
        $this->assertSame(50000, $oldPayment->amount);
    }

    public function test_audit_hash_chain_verification_and_tamper_detection_plus_revoke_all_tokens(): void
    {
        $request = Request::create('/admin', 'GET');
        AuditLog::record($request, 'test.event_1', AuditLog::CATEGORY_OPERATION, 'Premier événement.');
        AuditLog::record($request, 'test.event_2', AuditLog::CATEGORY_OPERATION, 'Second événement.');

        $this->artisan('audit:verify-chain')->assertSuccessful();

        // Altération directe en base -> doit être détectée
        $firstId = AuditLog::query()->orderBy('id')->value('id');
        DB::table('audit_logs')->where('id', $firstId)->update(['description' => 'Falsifié !']);

        $this->artisan('audit:verify-chain')->assertFailed();

        // Confinement : security:revoke-all-tokens révoque tous les jetons Sanctum
        $user = User::factory()->create();
        $user->createToken('device-1');
        $user->createToken('device-2');
        $this->assertSame(2, $user->tokens()->count());

        $this->artisan('security:revoke-all-tokens')->assertSuccessful();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_security_check_fails_in_non_production_testing_environment(): void
    {
        $this->artisan('security:check')->assertFailed();
    }

    public function test_maintenance_tab_can_force_purge_test_client_with_pending_payments_and_logs_audit(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $module = Module::create(['name' => 'TestMod', 'slug' => 'testmod', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Test Form',
            'slug' => 'test-form',
            'description' => 'Desc.',
            'duration' => '2 semaines',
            'price' => 15000,
            'is_active' => true,
        ]);

        $testClient = User::factory()->create(['email' => 'compte.test@example.com']);
        $enrollment = $testClient->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => 'en_attente',
        ]);
        Storage::disk('local')->put('payment-proofs/test-purge.jpg', 'img');
        $payment = FormationPayment::create([
            'user_id' => $testClient->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 15000,
            'fee_amount' => 0,
            'total_amount' => 15000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-PURGE-1',
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => 'payment-proofs/test-purge.jpg',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.configuration.index', ['tab' => 'maintenance']))
            ->assertOk()
            ->assertSee('compte.test@example.com');

        $this->actingAs($admin)
            ->post(route('admin.configuration.maintenance.purge-accounts'), [
                'user_ids' => [$testClient->id],
                'actions' => ['delete_payments', 'delete_enrollments', 'delete_service_requests', 'delete_account'],
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'maintenance']));

        $this->assertDatabaseMissing('users', ['id' => $testClient->id]);
        $this->assertDatabaseMissing($payment->getTable(), ['id' => $payment->id]);
        Storage::disk('local')->assertMissing('payment-proofs/test-purge.jpg');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'maintenance.accounts_purged',
            'category' => AuditLog::CATEGORY_USER,
        ]);
    }
}
