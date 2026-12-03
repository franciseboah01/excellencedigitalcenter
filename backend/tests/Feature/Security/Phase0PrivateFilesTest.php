<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class Phase0PrivateFilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_request_on_public_storage_payment_proof_returns_404(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/secret-proof.png', 'fake-image-content');

        $this->get('/storage/payment-proofs/secret-proof.png')
            ->assertNotFound();
    }

    public function test_client_cannot_access_another_clients_payment_proof_or_attachment(): void
    {
        Storage::fake('local');

        $clientA = User::factory()->create();
        $clientB = User::factory()->create();

        $category = Category::create([
            'name' => 'Développement',
            'slug' => 'developpement',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Site Web',
            'slug' => 'site-web',
            'description' => 'Création de site web.',
            'price' => 50000,
            'is_active' => true,
        ]);

        Storage::disk('local')->put('service-request-attachments/client-b.pdf', '%PDF-1.4 client B');
        $serviceRequestB = $clientB->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Demande confidentielle du client B.',
            'attachment_path' => 'service-request-attachments/client-b.pdf',
            'attachment_name' => 'brief-client-b.pdf',
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        Storage::disk('local')->put('payment-proofs/client-b.png', 'png-bytes-client-b');
        $paymentB = FormationPayment::create([
            'user_id' => $clientB->id,
            'service_request_id' => $serviceRequestB->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 50000,
            'fee_amount' => 0,
            'total_amount' => 50000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-CLIENT-B',
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => 'payment-proofs/client-b.png',
        ]);

        $tokenA = $clientA->createToken('mobile-a')->plainTextToken;

        $this->withToken($tokenA)
            ->get(route('api.files.payments.proof', $paymentB))
            ->assertForbidden();

        $this->withToken($tokenA)
            ->getJson(route('api.files.payments.proof-url', $paymentB))
            ->assertForbidden();

        $this->withToken($tokenA)
            ->get(route('api.files.service-requests.attachment', $serviceRequestB))
            ->assertForbidden();

        $this->withToken($tokenA)
            ->getJson(route('api.files.service-requests.attachment-url', $serviceRequestB))
            ->assertForbidden();

        // Le propriétaire (Client B) accède bien à ses propres fichiers avec les en-têtes sécurisés.
        $this->app['auth']->forgetGuards();
        $tokenB = $clientB->createToken('mobile-b')->plainTextToken;

        $proofResponse = $this->withToken($tokenB)
            ->get(route('api.files.payments.proof', $paymentB))
            ->assertOk();

        $this->assertStringContainsString('attachment;', (string) $proofResponse->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $proofResponse->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $proofResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $proofResponse->headers->get('Cache-Control'));

        $attachResponse = $this->withToken($tokenB)
            ->get(route('api.files.service-requests.attachment', $serviceRequestB))
            ->assertOk();

        $this->assertStringContainsString('attachment;', (string) $attachResponse->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $attachResponse->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $attachResponse->headers->get('Cache-Control'));
    }

    public function test_admin_without_required_tab_permission_receives_403_on_private_files(): void
    {
        Storage::fake('local');

        $client = User::factory()->create();
        $category = Category::create(['name' => 'Design', 'slug' => 'design', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Logo',
            'slug' => 'logo',
            'description' => 'Logo pro.',
            'price' => 20000,
            'is_active' => true,
        ]);

        Storage::disk('local')->put('payment-proofs/proof1.png', 'png-data');
        Storage::disk('local')->put('service-request-attachments/att1.pdf', 'pdf-data');

        $serviceRequest = $client->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Besoin urgent de logo.',
            'attachment_path' => 'service-request-attachments/att1.pdf',
            'attachment_name' => 'att1.pdf',
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        $payment = FormationPayment::create([
            'user_id' => $client->id,
            'service_request_id' => $serviceRequest->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 20000,
            'fee_amount' => 0,
            'total_amount' => 20000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-PERM-1',
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => 'payment-proofs/proof1.png',
        ]);

        $restrictedAdmin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => ['dashboard', 'blog'],
        ]);
        $restrictedAdmin->role = User::ROLE_ADMIN;
        $restrictedAdmin->save();

        $this->actingAs($restrictedAdmin)
            ->get(route('admin.payments.proof', $payment))
            ->assertForbidden();

        $this->actingAs($restrictedAdmin)
            ->get(route('admin.service-requests.attachment', $serviceRequest))
            ->assertForbidden();

        $authorizedAdmin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => ['payments', 'service_requests'],
        ]);
        $authorizedAdmin->role = User::ROLE_ADMIN;
        $authorizedAdmin->save();

        $this->actingAs($authorizedAdmin)
            ->get(route('admin.payments.proof', $payment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($authorizedAdmin)
            ->get(route('admin.service-requests.attachment', $serviceRequest))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_course_file_access_for_paid_client_unpaid_client_and_formateurs(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('course-resources/lecon-1.pdf', '%PDF-1.4 secret course');

        $moduleA = Module::create(['name' => 'Module A', 'slug' => 'module-a', 'is_active' => true]);
        $moduleB = Module::create(['name' => 'Module B', 'slug' => 'module-b', 'is_active' => true]);

        $formation = Formation::create([
            'module_id' => $moduleA->id,
            'title' => 'Laravel Pro',
            'slug' => 'laravel-pro',
            'description' => 'Formation complète Laravel.',
            'duration' => '4 semaines',
            'price' => 40000,
            'is_active' => true,
        ]);

        $course = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Introduction sécurité',
            'file_path' => 'course-resources/lecon-1.pdf',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Client ayant payé -> 200
        $paidClient = User::factory()->create();
        $paidEnrollment = $paidClient->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        FormationPayment::create([
            'user_id' => $paidClient->id,
            'formation_enrollment_id' => $paidEnrollment->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 40000,
            'fee_amount' => 0,
            'total_amount' => 40000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-PAID-1',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $paidToken = $paidClient->createToken('paid')->plainTextToken;
        $this->withToken($paidToken)
            ->get(route('api.files.courses.file', $course))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Client inscrit mais impayé -> 403
        $this->app['auth']->forgetGuards();
        $unpaidClient = User::factory()->create();
        $unpaidClient->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);
        $unpaidToken = $unpaidClient->createToken('unpaid')->plainTextToken;
        $this->withToken($unpaidToken)
            ->get(route('api.files.courses.file', $course))
            ->assertForbidden();

        // Formateur non assigné au module -> 403
        $unassignedInstructor = User::factory()->create(['is_active' => true]);
        $unassignedInstructor->role = User::ROLE_INSTRUCTOR;
        $unassignedInstructor->save();
        $unassignedInstructor->assignedModules()->sync([$moduleB->id]);

        $this->actingAs($unassignedInstructor)
            ->get(route('admin.courses.file', $course))
            ->assertForbidden();

        // Formateur assigné au module -> 200
        $assignedInstructor = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => User::INSTRUCTOR_DEFAULT_SECTIONS,
        ]);
        $assignedInstructor->role = User::ROLE_INSTRUCTOR;
        $assignedInstructor->save();
        $assignedInstructor->assignedModules()->sync([$moduleA->id]);

        $this->actingAs($assignedInstructor)
            ->get(route('admin.courses.file', $course))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_signed_url_rejects_expired_or_tampered_signatures(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/signed.png', 'signed-png-bytes');

        $client = User::factory()->create();
        $payment = FormationPayment::create([
            'user_id' => $client->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 15000,
            'fee_amount' => 0,
            'total_amount' => 15000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-SIGN-1',
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => 'payment-proofs/signed.png',
        ]);

        $validUrl = $payment->proofUrl();
        $this->assertNotNull($validUrl);

        // URL signée valide -> 200 + headers sécurisés
        $response = $this->get($validUrl)->assertOk();
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Signature altérée -> 403
        $tamperedUrl = $validUrl.'tampered';
        $this->get($tamperedUrl)->assertForbidden();

        // URL expirée -> 403
        $expiredUrl = URL::temporarySignedRoute(
            'files.payments.proof',
            now()->subMinute(),
            ['payment' => $payment->id]
        );
        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_migrate_files_to_private_command_supports_dry_run_copy_and_delete_originals(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        Storage::disk('public')->put('payment-proofs/old-proof.png', 'proof-binary-content');

        $client = User::factory()->create();
        FormationPayment::create([
            'user_id' => $client->id,
            'type' => FormationPayment::TYPE_TOTAL,
            'amount' => 10000,
            'fee_amount' => 0,
            'total_amount' => 10000,
            'currency' => 'XOF',
            'provider' => 'Wave',
            'provider_transaction_id' => 'TX-MIGRATE-1',
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => 'payment-proofs/old-proof.png',
        ]);

        // 1. Dry-run : aucune copie ni suppression
        $this->artisan('files:migrate-to-private', ['--dry-run' => true])
            ->assertSuccessful();

        Storage::disk('public')->assertExists('payment-proofs/old-proof.png');
        Storage::disk('local')->assertMissing('payment-proofs/old-proof.png');

        // 2. Copie sans suppression des originaux
        $this->artisan('files:migrate-to-private')
            ->assertSuccessful();

        Storage::disk('local')->assertExists('payment-proofs/old-proof.png');
        Storage::disk('public')->assertExists('payment-proofs/old-proof.png');
        $this->assertSame('proof-binary-content', Storage::disk('local')->get('payment-proofs/old-proof.png'));

        // 3. Suppression des originaux après vérification SHA-256
        $this->artisan('files:migrate-to-private', ['--delete-originals' => true])
            ->assertSuccessful();

        Storage::disk('local')->assertExists('payment-proofs/old-proof.png');
        Storage::disk('public')->assertMissing('payment-proofs/old-proof.png');
    }
}
