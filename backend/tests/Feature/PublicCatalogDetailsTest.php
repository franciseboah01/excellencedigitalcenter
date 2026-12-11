<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_formations_returns_enriched_product_details_without_leaking_content(): void
    {
        $module = Module::create([
            'name' => 'Développement',
            'slug' => 'developpement',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Développement Web Pro',
            'slug' => 'developpement-web-pro',
            'description' => 'Formation complète pratique.',
            'objectives' => "- Créer un site vitrine\n- Déployer en ligne",
            'prerequisites' => 'Aucun prérequis technique.',
            'price' => 30000,
            'min_payment_amount' => 10000,
            'duration' => '6 semaines',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_COURSE,
            'title' => 'Introduction HTML & CSS',
            'content_html' => '<p>CONTENU_SECRET_PAYANT</p>',
            'duration' => '25 min',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Module 1',
            'duration_minutes' => 15,
            'passing_score' => 70,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/formations')
            ->assertOk()
            ->assertJsonPath('data.0.min_payment_amount', 10000)
            ->assertJsonPath('data.0.objectives', ['Créer un site vitrine', 'Déployer en ligne'])
            ->assertJsonPath('data.0.prerequisites', 'Aucun prérequis technique.')
            ->assertJsonPath('data.0.courses_count', 1)
            ->assertJsonPath('data.0.quizzes_count', 1)
            ->assertJsonPath('data.0.curriculum_preview.0.title', 'Introduction HTML & CSS');

        $this->assertStringNotContainsString('CONTENU_SECRET_PAYANT', $response->getContent());
    }

    public function test_public_formation_and_service_detail_pages_render_and_hide_inactive_items(): void
    {
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Excel Professionnel',
            'slug' => 'excel-professionnel',
            'description' => 'Maîtrisez les tableaux croisés dynamiques.',
            'objectives' => "Automatiser vos tableaux\nCréer des graphiques clairs",
            'prerequisites' => 'Savoir utiliser un ordinateur.',
            'price' => 25000,
            'min_payment_amount' => 5000,
            'duration' => '3 semaines',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_LESSON,
            'title' => 'Formules essentielles',
            'duration' => '20 min',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $inactiveFormation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Archive',
            'slug' => 'archive-formation',
            'description' => 'Non publiée.',
            'price' => 10000,
            'duration' => '1 semaine',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'title' => 'Création de logo',
            'slug' => 'creation-de-logo',
            'description' => 'Logo vectoriel moderne pour votre marque.',
            'price' => 15000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->get('/formations/'.$formation->slug)
            ->assertOk()
            ->assertSee('Excel Professionnel')
            ->assertSee('og:title', false)
            ->assertSee('Payable en tranches dès 5 000 FCFA')
            ->assertSee('Automatiser vos tableaux')
            ->assertSee('Formules essentielles');

        $this->get('/formations/'.$inactiveFormation->slug)->assertNotFound();

        $this->get('/services/'.$service->slug)
            ->assertOk()
            ->assertSee('Création de logo')
            ->assertSee('og:title', false)
            ->assertSee('15 000 FCFA')
            ->assertSee('Comment ça se passe ?');
    }
}
