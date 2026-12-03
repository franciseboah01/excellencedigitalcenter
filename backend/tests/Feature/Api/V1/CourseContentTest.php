<?php

namespace Tests\Feature\Api\V1;

use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_course_resources(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $formation = $this->createFormation();

        $this->actingAs($admin)
            ->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Cours &amp; Ressources', false);

        $this->post(route('admin.courses.store'), [
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Leçon 1 : Découvrir Word',
            'description' => 'Introduction au traitement de texte.',
            'duration' => '15 min',
            'resource_url' => 'https://video.example.com/word-1',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.courses.index', ['formation_id' => $formation->id]));

        $resource = CourseResource::query()->firstOrFail();
        $this->assertSame('Leçon 1 : Découvrir Word', $resource->title);

        $this->delete(route('admin.courses.destroy', $resource))
            ->assertRedirect(route('admin.courses.index'));
        $this->assertDatabaseMissing('course_resources', ['id' => $resource->id]);
    }

    public function test_course_content_is_blocked_until_enrollment_is_approved_and_paid(): void
    {
        $client = User::factory()->create();
        $formation = $this->createFormation();
        $resource = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Leçon 1 : Découvrir Word',
            'duration' => '15 min',
            'resource_url' => 'https://video.example.com/word-1',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_RESOURCE,
            'title' => 'Support brouillon inactif',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $token = $client->createToken('mobile')->plainTextToken;

        // 1. Non inscrit -> 403
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertForbidden()
            ->assertJsonPath('access_reason', 'non_inscrit');

        // 2. Inscrit en attente -> 403
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_PENDING,
        ]);
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertForbidden()
            ->assertJsonPath('access_reason', FormationEnrollment::ACCESS_REASON_ENROLLMENT_PENDING);

        // 3. Validé sans paiement -> 403
        $enrollment->update(['status' => FormationEnrollment::STATUS_APPROVED]);
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertForbidden()
            ->assertJsonPath('access_reason', FormationEnrollment::ACCESS_REASON_PAYMENT_REQUIRED);

        // 4. Validé + paiement intégral confirmé -> 200 + progression
        $enrollment->payments()->create([
            'amount' => $formation->price,
            'currency' => 'XOF',
            'type' => FormationPayment::TYPE_TOTAL,
            'status' => FormationPayment::STATUS_PAID,
            'provider' => 'cinetpay',
            'provider_transaction_id' => 'PAY-COURS-001',
            'paid_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertOk()
            ->assertJsonPath('data.progress.total_count', 1)
            ->assertJsonPath('data.progress.completed_count', 0)
            ->assertJsonPath('data.progress.percent', 0)
            ->assertJsonFragment(['title' => 'Leçon 1 : Découvrir Word'])
            ->assertJsonMissing(['title' => 'Support brouillon inactif']);

        $this->withToken($token)
            ->postJson("/api/v1/cours/{$resource->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertOk()
            ->assertJsonPath('data.progress.completed_count', 1)
            ->assertJsonPath('data.progress.percent', 100);
    }

    private function createFormation(): Formation
    {
        $module = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant-cours',
            'is_active' => true,
        ]);

        return Formation::create([
            'module_id' => $module->id,
            'title' => 'Bureautique',
            'slug' => 'bureautique-cours',
            'description' => 'Formation bureautique complète.',
            'price' => 15000,
            'duration' => '3 semaines',
            'is_active' => true,
        ]);
    }
}
