<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CourseResource;
use App\Models\CourseResourceProgress;
use App\Models\Formation;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteAndContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_showcase_and_legal_pages_render_successfully(): void
    {
        $routes = [
            '/',
            '/services',
            '/formations',
            '/blog',
            '/faq',
            '/a-propos',
            '/contact',
            '/telecharger',
            '/mentions-legales',
            '/cgu',
            '/confidentialite',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_admin_can_publish_blog_post_and_faq_visible_on_public_site(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->role = User::ROLE_SUPER_ADMIN;
        $admin->save();

        $this->actingAs($admin)
            ->post(route('admin.blog.store'), [
                'title' => 'Réussir sa formation digitale',
                'slug' => '',
                'excerpt' => 'Nos 5 conseils clés.',
                'body' => 'Contenu détaillé de l’article EDC.',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.blog.index'));

        $this->actingAs($admin)
            ->post(route('admin.faq.store'), [
                'category' => 'Paiements',
                'question' => 'Puis-je payer en plusieurs tranches ?',
                'answer' => 'Oui, via Wave directement dans l’application.',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.faq.index'));

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Réussir sa formation digitale');

        $this->get('/blog/reussir-sa-formation-digitale')
            ->assertOk()
            ->assertSee('Contenu détaillé de l’article EDC.');

        $this->get('/faq')
            ->assertOk()
            ->assertSee('Puis-je payer en plusieurs tranches ?');
    }

    public function test_public_site_displays_formation_and_service_images(): void
    {
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique-site-img',
            'is_active' => true,
        ]);
        Formation::create([
            'module_id' => $module->id,
            'title' => 'Pack Excel Pro',
            'slug' => 'pack-excel-pro',
            'description' => 'Maîtrisez Excel.',
            'price' => 25000,
            'duration' => '4 semaines',
            'image_path' => 'formations/excel-cover.jpg',
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Design',
            'slug' => 'design-site-img',
            'is_active' => true,
        ]);
        Service::create([
            'category_id' => $category->id,
            'title' => 'Création de Logo',
            'slug' => 'creation-de-logo',
            'description' => 'Identité visuelle sur mesure.',
            'price' => 15000,
            'icon' => 'services/logo-cover.jpg',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/formations/excel-cover.jpg', false)
            ->assertSee('/storage/services/logo-cover.jpg', false);

        $this->get('/formations')
            ->assertOk()
            ->assertSee('/storage/formations/excel-cover.jpg', false);

        $this->get('/services')
            ->assertOk()
            ->assertSee('/storage/services/logo-cover.jpg', false);
    }

    public function test_public_certificate_link_and_verify_api_display_recruiter_results_safely(): void
    {
        $learner = User::factory()->create([
            'name' => 'Mariam Coulibaly',
            'email' => 'mariam.secret@example.com',
            'phone' => '0707070707',
        ]);

        $module = Module::create([
            'name' => 'Data & Bureautique',
            'slug' => 'data-bureautique-cert',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Maîtrise Excel Avancé',
            'slug' => 'maitrise-excel-avance-cert',
            'description' => 'Formation Excel complète',
            'price' => 30000,
            'duration' => '6 semaines',
            'is_active' => true,
        ]);

        $course1 = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => 'cours',
            'title' => 'Chapitre 1 : Tableaux croisés dynamiques',
            'content_html' => '<p>Contenu</p>',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $course2 = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => 'exercice',
            'title' => 'Cas pratique : Tableau de bord financier',
            'content_html' => '<p>Exercice</p>',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        CourseResourceProgress::create([
            'user_id' => $learner->id,
            'course_resource_id' => $course1->id,
            'started_at' => now()->subDays(2),
            'completed_at' => now()->subDays(2),
        ]);
        CourseResourceProgress::create([
            'user_id' => $learner->id,
            'course_resource_id' => $course2->id,
            'started_at' => now()->subDay(),
            'completed_at' => now()->subDay(),
        ]);

        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Évaluation finale Excel',
            'passing_score' => 70,
            'duration_minutes' => 15,
            'is_active' => true,
        ]);
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'QUESTION_SECRETE_NE_PAS_AFFICHER',
            'options' => ['A', 'B'],
            'correct_option_index' => 0,
            'sort_order' => 1,
        ]);

        // Tentative échouée (ne doit PAS apparaître)
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $learner->id,
            'score' => 40,
            'correct_count' => 4,
            'total_questions' => 10,
            'passed' => false,
            'completed_at' => now()->subDays(2),
        ]);

        // Meilleure tentative réussie (90% -> Mention Excellent)
        $passingAttempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $learner->id,
            'score' => 90,
            'correct_count' => 9,
            'total_questions' => 10,
            'passed' => true,
            'completed_at' => now()->subDay(),
        ]);

        $certificate = Certificate::create([
            'user_id' => $learner->id,
            'formation_id' => $formation->id,
            'quiz_attempt_id' => $passingAttempt->id,
            'certificate_code' => 'EDC-2026-VERIFY1',
            'issued_at' => now(),
        ]);

        // 1. Page publique / QR code
        $this->get(route('certificates.show', ['code' => $certificate->certificate_code]))
            ->assertOk()
            ->assertSee('Certificat authentique vérifié')
            ->assertSee('Imprimer / PDF (Certificat + Relevé)')
            ->assertSee('Mention : Excellent')
            ->assertSee('90 %')
            ->assertSee('Évaluation finale Excel')
            ->assertSee('Chapitre 1 : Tableaux croisés dynamiques')
            ->assertSee('Cas pratique : Tableau de bord financier')
            ->assertDontSee('mariam.secret@example.com')
            ->assertDontSee('0707070707')
            ->assertDontSee('QUESTION_SECRETE_NE_PAS_AFFICHER')
            ->assertDontSee('40 %');

        // 2. Endpoint API public de vérification
        $this->getJson('/api/v1/certificats/verify/EDC-2026-VERIFY1')
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('data.overall_score', 90)
            ->assertJsonPath('data.mention', 'Excellent')
            ->assertJsonPath('data.quizzes.0.title', 'Évaluation finale Excel')
            ->assertJsonPath('data.quizzes.0.score', 90)
            ->assertJsonPath('data.courses_completed', 2)
            ->assertJsonPath('data.completed_courses.0.title', 'Chapitre 1 : Tableaux croisés dynamiques');

        // 3. Respect du réglage show_score = false
        AppSetting::putMany([AppSetting::KEY_CERT_SHOW_SCORE => '0']);

        $this->get(route('certificates.show', ['code' => $certificate->certificate_code]))
            ->assertOk()
            ->assertSee('Évaluation finale Excel')
            ->assertDontSee('90 %')
            ->assertDontSee('Mention : Excellent');
    }
}
