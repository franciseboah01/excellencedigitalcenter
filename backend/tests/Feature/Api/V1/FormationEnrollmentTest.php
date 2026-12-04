<?php

namespace Tests\Feature\Api\V1;

use App\Models\Formation;
use App\Models\FormationEnrollment;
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
