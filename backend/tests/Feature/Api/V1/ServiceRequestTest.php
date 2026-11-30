<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_can_submit_a_request_for_an_active_service(): void
    {
        $client = User::factory()->create();
        $anotherClient = User::factory()->create();
        $service = $this->createActiveService();
        $token = $client->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/demandes', [
                'service_id' => $service->id,
                'description' => 'Je souhaite créer un site vitrine.',
                'status' => ServiceRequest::STATUS_COMPLETED,
                'user_id' => $anotherClient->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', ServiceRequest::STATUS_PENDING)
            ->assertJsonPath('data.description', 'Je souhaite créer un site vitrine.')
            ->assertJsonPath('data.service.title', 'Site vitrine')
            ->assertJsonMissingPath('data.user_id');

        $this->assertDatabaseHas('demandes_service', [
            'user_id' => $client->id,
            'service_id' => $service->id,
            'status' => ServiceRequest::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('demandes_service', [
            'user_id' => $anotherClient->id,
        ]);
    }

    public function test_a_client_cannot_request_an_inactive_service(): void
    {
        $category = Category::create([
            'name' => 'Web',
            'slug' => 'web',
            'is_active' => true,
        ]);
        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Service masqué',
            'slug' => 'service-masque',
            'description' => 'Ce service est inactif.',
            'is_active' => false,
        ]);
        $inactiveCategory = Category::create([
            'name' => 'Archive',
            'slug' => 'archive',
            'is_active' => false,
        ]);
        $serviceInInactiveCategory = Service::create([
            'category_id' => $inactiveCategory->id,
            'title' => 'Service de catégorie masquée',
            'slug' => 'service-categorie-masquee',
            'description' => 'La catégorie est inactive.',
            'is_active' => true,
        ]);
        $client = User::factory()->create();
        $token = $client->createToken('test-device')->plainTextToken;

        foreach ([$service, $serviceInInactiveCategory] as $unavailableService) {
            $this->withToken($token)
                ->postJson('/api/v1/demandes', [
                    'service_id' => $unavailableService->id,
                    'description' => 'Je souhaite demander ce service.',
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['service_id']);
        }

        $this->assertDatabaseCount('demandes_service', 0);
    }

    public function test_description_is_required_and_must_be_clear(): void
    {
        $service = $this->createActiveService();
        $client = User::factory()->create();
        $token = $client->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/demandes', [
                'service_id' => $service->id,
                'description' => 'Court',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);

        $this->assertDatabaseCount('demandes_service', 0);
    }

    public function test_a_client_can_only_view_their_own_requests(): void
    {
        $client = User::factory()->create();
        $anotherClient = User::factory()->create();
        $service = $this->createActiveService();
        $token = $client->createToken('test-device')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/demandes', [
            'service_id' => $service->id,
            'description' => 'Première demande du client.',
        ])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/demandes', [
            'service_id' => $service->id,
            'description' => 'Deuxième demande du client.',
        ])->assertCreated();

        $anotherClient->serviceRequests()->create([
            'service_id' => $service->id,
            'description' => 'Demande privée d’un autre client.',
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/demandes')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.description', 'Deuxième demande du client.')
            ->assertJsonPath('data.1.description', 'Première demande du client.')
            ->assertJsonMissing(['description' => 'Demande privée d’un autre client.']);
    }

    public function test_requests_require_authentication(): void
    {
        $this->getJson('/api/v1/demandes')->assertUnauthorized();

        $this->postJson('/api/v1/demandes', [
            'service_id' => 1,
            'description' => 'Je souhaite demander un service.',
        ])->assertUnauthorized();
    }

    private function createActiveService(): Service
    {
        $category = Category::create([
            'name' => 'Développement web',
            'slug' => 'developpement-web',
            'is_active' => true,
        ]);

        return Service::create([
            'category_id' => $category->id,
            'title' => 'Site vitrine',
            'slug' => 'site-vitrine',
            'description' => 'Création de site vitrine.',
            'price' => null,
            'is_active' => true,
        ]);
    }
}
