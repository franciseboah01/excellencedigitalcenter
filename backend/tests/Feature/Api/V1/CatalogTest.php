<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_are_public_sorted_and_include_their_category(): void
    {
        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design',
            'is_active' => true,
        ]);

        Service::create([
            'category_id' => $category->id,
            'title' => 'Service B',
            'slug' => 'service-b',
            'description' => 'Visible',
            'price' => 10000,
            'is_active' => true,
            'sort_order' => 2,
        ]);
        Service::create([
            'category_id' => $category->id,
            'title' => 'Service A',
            'slug' => 'service-a',
            'description' => 'Visible',
            'price' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        Service::create([
            'category_id' => $category->id,
            'title' => 'Service masqué',
            'slug' => 'service-masque',
            'description' => 'Non visible',
            'is_active' => false,
        ]);

        $this->getJson('/api/v1/services')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Service A')
            ->assertJsonPath('data.0.price', null)
            ->assertJsonPath('data.0.category.name', 'Design')
            ->assertJsonMissing(['title' => 'Service masqué']);
    }

    public function test_services_in_inactive_categories_are_not_public(): void
    {
        $category = Category::create([
            'name' => 'Archive',
            'slug' => 'archive',
            'is_active' => false,
        ]);

        Service::create([
            'category_id' => $category->id,
            'title' => 'Service archivé',
            'slug' => 'service-archive',
            'description' => 'Non visible',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/services')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_formations_are_public_sorted_by_module_and_include_their_module(): void
    {
        $advancedModule = Module::create([
            'name' => 'Avancé',
            'slug' => 'avance',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        $beginnerModule = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Formation::create([
            'module_id' => $advancedModule->id,
            'title' => 'Formation avancée',
            'slug' => 'formation-avancee',
            'description' => 'Visible',
            'price' => 40000,
            'duration' => '6 semaines',
            'is_active' => true,
        ]);
        Formation::create([
            'module_id' => $beginnerModule->id,
            'title' => 'Formation B',
            'slug' => 'formation-b',
            'description' => 'Visible',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => true,
            'sort_order' => 2,
        ]);
        Formation::create([
            'module_id' => $beginnerModule->id,
            'title' => 'Formation A',
            'slug' => 'formation-a',
            'description' => 'Visible',
            'price' => 30000,
            'duration' => '5 semaines',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->getJson('/api/v1/formations')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.title', 'Formation A')
            ->assertJsonPath('data.0.duration', '5 semaines')
            ->assertJsonPath('data.0.module.name', 'Débutant');
    }

    public function test_formations_in_inactive_modules_are_not_public(): void
    {
        $module = Module::create([
            'name' => 'Archive',
            'slug' => 'archive',
            'is_active' => false,
        ]);

        Formation::create([
            'module_id' => $module->id,
            'title' => 'Formation archivée',
            'slug' => 'formation-archivee',
            'description' => 'Non visible',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/formations')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
