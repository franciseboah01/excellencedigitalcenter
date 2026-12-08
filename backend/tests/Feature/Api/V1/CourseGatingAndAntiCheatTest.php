<?php

namespace Tests\Feature\Api\V1;

use App\Models\AppSetting;
use App\Models\CourseResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseGatingAndAntiCheatTest extends TestCase
{
    use RefreshDatabase;

    private function seedFormationWithTwoCoursesAndQuiz(): array
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique-gate',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Pack Word & Excel',
            'slug' => 'pack-word-excel-gate',
            'description' => 'Formation complète',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $enrollment->payments()->create([
            'amount' => 25000,
            'currency' => 'XOF',
            'type' => FormationPayment::TYPE_TOTAL,
            'status' => FormationPayment::STATUS_PAID,
            'provider' => 'wave',
            'provider_transaction_id' => 'PAY-GATE-001',
            'paid_at' => now(),
        ]);

        $cours1 = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_COURSE,
            'title' => 'Chapitre 1 : Découvrir Word',
            'content_html' => '<p>Contenu du chapitre 1.</p>',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $cours2 = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_COURSE,
            'title' => 'Chapitre 2 : Tableaux et Styles',
            'content_html' => '<p>Contenu du chapitre 2.</p>',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $bonusFile = CourseResource::create([
            'formation_id' => $formation->id,
            'section' => CourseResource::SECTION_RESOURCE,
            'title' => 'Fiche raccourcis PDF',
            'file_path' => 'courses/raccourcis.pdf',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Final Word',
            'duration_minutes' => 10,
            'passing_score' => 70,
            'is_active' => true,
        ]);

        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Quel logiciel sert à rédiger des lettres ?',
            'options' => ['Word', 'Excel'],
            'correct_option_index' => 0,
            'sort_order' => 1,
        ]);

        Sanctum::actingAs($client);

        return [$client, $formation, $cours1, $cours2, $bonusFile, $quiz, $question];
    }

    public function test_admin_can_configure_mandatory_course_reading_up_to_3_minutes_and_sequential_mode(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'role' => User::ROLE_ADMIN,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.configuration.index', ['tab' => 'quiz']))
            ->assertOk()
            ->assertSee('Lecture obligatoire des cours')
            ->assertSee('min_course_read_seconds');

        $this->actingAs($admin)
            ->put(route('admin.configuration.quiz.update'), [
                'default_duration_minutes' => 20,
                'default_passing_score' => 75,
                'max_attempts' => 2,
                'cooldown_minutes' => 5,
                'require_course_completion' => '1',
                'required_course_scope' => 'all',
                'min_course_read_seconds' => 180,
                'sequential_courses' => '0',
            ])
            ->assertRedirect(route('admin.configuration.index', ['tab' => 'quiz']));

        $settings = AppSetting::quizSettings();
        $this->assertTrue($settings['require_course_completion']);
        $this->assertSame('all', $settings['required_course_scope']);
        $this->assertSame(180, $settings['min_course_read_seconds']);
        $this->assertFalse($settings['sequential_courses']);
    }

    public function test_quiz_is_locked_until_required_courses_completed_and_enforces_timer_and_sequential_order(): void
    {
        [, $formation, $cours1, $cours2, $bonusFile, $quiz, $question] = $this->seedFormationWithTwoCoursesAndQuiz();

        // 1. Le quiz est verrouillé tant que les 2 cours ne sont pas terminés (GET & POST bloqués en 403)
        $this->getJson("/api/v1/formations/{$formation->id}/quiz")
            ->assertForbidden()
            ->assertJsonPath('access_reason', 'cours_incomplets')
            ->assertJsonPath('required_completed_count', 0)
            ->assertJsonPath('required_total_count', 2);

        $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [(string) $question->id => 0],
        ])->assertForbidden()
            ->assertJsonPath('access_reason', 'cours_incomplets');

        // 2. Cours 1 est déverrouillé (content_html visible), mais Cours 2 est verrouillé séquentiellement (content_html masqué)
        $this->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertOk()
            ->assertJsonPath('data.quiz_gate.quiz_unlocked', false)
            ->assertJsonPath('data.quiz_gate.min_read_seconds', 180)
            ->assertJsonPath('data.resources.0.is_locked', false)
            ->assertJsonPath('data.resources.0.content_html', '<p>Contenu du chapitre 1.</p>')
            ->assertJsonPath('data.resources.1.is_locked', true)
            ->assertJsonPath('data.resources.1.content_html', null);

        // 3. Anti-triche : impossible de sauter directement sur Cours 2 ou de valider Cours 1 sans l'ouvrir et attendre 180s
        $this->postJson("/api/v1/cours/{$cours2->id}/start")
            ->assertForbidden()
            ->assertJsonPath('access_reason', 'cours_precedent_requis');

        $this->postJson("/api/v1/cours/{$cours1->id}/complete")
            ->assertStatus(422);

        $this->postJson("/api/v1/cours/{$cours1->id}/start")
            ->assertOk()
            ->assertJsonPath('data.min_read_seconds', 180)
            ->assertJsonPath('data.remaining_read_seconds', 180);

        // Au bout de 30 secondes -> toujours refusé (150 secondes restantes)
        $this->travel(30)->seconds();
        $this->postJson("/api/v1/cours/{$cours1->id}/complete")
            ->assertStatus(422)
            ->assertJsonPath('remaining_seconds', 150);

        // Au bout de 180 secondes (3 min) -> Cours 1 validé !
        $this->travel(150)->seconds();
        $this->postJson("/api/v1/cours/{$cours1->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.quiz_unlocked', false)
            ->assertJsonPath('data.required_completed_count', 1);

        // 4. Cours 1 déjà terminé reste libre pour relecture sans min_read_seconds ; Cours 2 est maintenant déverrouillé !
        $this->getJson("/api/v1/formations/{$formation->id}/cours")
            ->assertOk()
            ->assertJsonPath('data.resources.0.completed', true)
            ->assertJsonPath('data.resources.0.is_locked', false)
            ->assertJsonPath('data.resources.0.min_read_seconds', 0)
            ->assertJsonPath('data.resources.0.content_html', '<p>Contenu du chapitre 1.</p>')
            ->assertJsonPath('data.resources.1.is_locked', false)
            ->assertJsonPath('data.resources.1.content_html', '<p>Contenu du chapitre 2.</p>');

        // Ré-appeler start ou complete sur Cours 1 terminé n'exige aucun nouveau chrono et ne le décoche pas
        $this->postJson("/api/v1/cours/{$cours1->id}/start")
            ->assertOk()
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.remaining_read_seconds', 0);

        $this->postJson("/api/v1/cours/{$cours1->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        // 5. Terminer Cours 2 (après 180s) débloque immédiatement le quiz même si la fiche bonus PDF n'est pas marquée
        $this->postJson("/api/v1/cours/{$cours2->id}/start")->assertOk();
        $this->travel(180)->seconds();
        $this->postJson("/api/v1/cours/{$cours2->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.quiz_unlocked', true)
            ->assertJsonPath('data.required_completed_count', 2)
            ->assertJsonPath('data.required_total_count', 2);

        $this->assertFalse($bonusFile->progressEntries()->whereNotNull('completed_at')->exists());

        // 6. Le quiz est désormais accessible et soumissible
        $this->getJson("/api/v1/formations/{$formation->id}/quiz")
            ->assertOk()
            ->assertJsonPath('data.title', 'Quiz Final Word');

        $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [(string) $question->id => 0],
        ])->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.score', 100);
    }
}
