<?php

namespace Tests\Feature\Api\V1;

use App\Models\Certificate;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizAndCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_quiz_and_questions_and_paid_learner_earns_certificate(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $module = Module::create([
            'name' => 'Débutant',
            'slug' => 'debutant-quiz',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Bureautique',
            'slug' => 'bureautique-quiz',
            'description' => 'Formation bureautique.',
            'price' => 15000,
            'duration' => '3 semaines',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.quizzes.store'), [
                'formation_id' => $formation->id,
                'title' => 'Quiz Bureautique',
                'description' => 'Évaluation finale.',
                'duration_minutes' => 10,
                'passing_score' => 70,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $quiz = Quiz::query()->firstOrFail();

        $this->post(route('admin.quizzes.questions.store', $quiz), [
            'question' => 'Quel logiciel sert aux présentations ?',
            'options' => ['Word', 'Excel', 'PowerPoint', 'Access'],
            'correct_option_index' => 2,
        ])->assertRedirect(route('admin.quizzes.edit', $quiz));

        $this->post(route('admin.quizzes.questions.store', $quiz), [
            'question' => 'Quel logiciel est un tableur ?',
            'options' => ['Word', 'Excel', 'Paint', 'Bloc-notes'],
            'correct_option_index' => 1,
        ])->assertRedirect(route('admin.quizzes.edit', $quiz));

        $quiz->load('questions');
        $this->assertCount(2, $quiz->questions);

        auth('web')->logout();
        $this->app['auth']->forgetGuards();

        $client = User::factory()->create(['name' => 'Awa Traoré']);
        $token = $client->createToken('mobile')->plainTextToken;

        // Non inscrit -> 403
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/quiz")
            ->assertForbidden();

        // Inscription validée + payée
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $enrollment->payments()->create([
            'amount' => 15000,
            'currency' => 'XOF',
            'type' => FormationPayment::TYPE_TOTAL,
            'status' => FormationPayment::STATUS_PAID,
            'provider' => 'cinetpay',
            'provider_transaction_id' => 'PAY-QUIZ-001',
            'paid_at' => now(),
        ]);

        // Accès au quiz sans fuite de correct_option_index
        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/quiz")
            ->assertOk()
            ->assertJsonPath('data.title', 'Quiz Bureautique')
            ->assertJsonMissingPath('data.questions.0.correct_option_index');

        [$q1, $q2] = [$quiz->questions[0], $quiz->questions[1]];

        // Tentative échouée (50% < 70%) -> pas de certificat
        $this->withToken($token)
            ->postJson("/api/v1/quiz/{$quiz->id}/submit", [
                'answers' => [
                    (string) $q1->id => 2,
                    (string) $q2->id => 0,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.score', 50)
            ->assertJsonPath('data.passed', false)
            ->assertJsonPath('data.certificate', null);

        $this->assertDatabaseCount('certificates', 0);

        // Tentative réussie (100% >= 70%) -> certificat généré
        $submitResponse = $this->withToken($token)
            ->postJson("/api/v1/quiz/{$quiz->id}/submit", [
                'answers' => [
                    (string) $q1->id => 2,
                    (string) $q2->id => 1,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.score', 100)
            ->assertJsonPath('data.passed', true);

        $code = $submitResponse->json('data.certificate.certificate_code');
        $this->assertNotEmpty($code);

        // Liste des certificats du client
        $this->withToken($token)
            ->getJson('/api/v1/certificats')
            ->assertOk()
            ->assertJsonFragment(['certificate_code' => $code]);

        // Vérification publique API + page web imprimable
        $this->getJson("/api/v1/certificats/verify/{$code}")
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('data.learner_name', 'Awa Traoré');

        $this->get("/certificats/{$code}")
            ->assertOk()
            ->assertSee('Awa Traoré')
            ->assertSee($code);

        $this->assertNotNull(Certificate::query()->where('certificate_code', $code)->firstOrFail()->downloaded_at);
    }

    public function test_admin_can_configure_quiz_and_certificate_settings(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $this->actingAs($admin)
            ->get(route('admin.configuration.index', ['tab' => 'quiz']))
            ->assertOk()
            ->assertSee('Paramètres des quiz');

        $this->put(route('admin.configuration.quiz.update'), [
            'default_duration_minutes' => 25,
            'default_passing_score' => 80,
            'max_attempts' => 2,
            'cooldown_minutes' => 0,
        ])->assertRedirect(route('admin.configuration.index', ['tab' => 'quiz']));

        $this->get(route('admin.configuration.index', ['tab' => 'certificat']))
            ->assertOk()
            ->assertSee('Paramètres des certificats');

        $this->put(route('admin.configuration.certificate.update'), [
            'code_prefix' => 'CERT-EDC',
            'organization_name' => 'Excellence Digital Center CI',
            'tagline' => 'Former • Innover • Réussir',
            'title' => 'Attestation Officielle',
            'eyebrow' => 'Certification EDC',
            'signatory_name' => 'Francis Eboah',
            'signatory_role' => 'Directeur',
            'city' => 'Korhogo',
            'auto_issue' => '1',
            'show_score' => '1',
        ])->assertRedirect(route('admin.configuration.index', ['tab' => 'certificat']));

        $code = Certificate::generateCode();
        $this->assertStringStartsWith('CERT-EDC-', $code);
    }

    public function test_admin_can_create_multiple_quizzes_edit_questions_preview_without_saving_and_publish(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'admin_permissions' => array_keys(User::ADMIN_SECTIONS),
        ]);
        $admin->role = 'admin';
        $admin->save();

        $module = Module::create([
            'name' => 'Bureautique Mod',
            'slug' => 'bureautique-mod-multi',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Bureautique',
            'slug' => 'bureautique-multi-quiz',
            'description' => 'Word, Excel et PowerPoint.',
            'price' => 20000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        // 1. Créer 3 quiz distincts (Word, Excel, PowerPoint) en brouillon pour la même formation
        $quizzes = [];
        foreach (['Word', 'Excel', 'PowerPoint'] as $title) {
            $this->actingAs($admin)
                ->post(route('admin.quizzes.store'), [
                    'formation_id' => $formation->id,
                    'title' => $title,
                    'duration_minutes' => 10,
                    'passing_score' => 70,
                    'is_active' => '0',
                ])
                ->assertRedirect();

            $quizzes[$title] = Quiz::query()->where('title', $title)->firstOrFail();
            $this->assertFalse($quizzes[$title]->is_active);
        }

        // Impossible de publier un quiz sans question
        $this->actingAs($admin)
            ->patch(route('admin.quizzes.toggle-publish', $quizzes['Word']), ['publish' => '1'])
            ->assertSessionHas('error');
        $this->assertFalse($quizzes['Word']->fresh()->is_active);

        // 2. Ajouter une question puis la modifier sur Word
        $this->actingAs($admin)
            ->post(route('admin.quizzes.questions.store', $quizzes['Word']), [
                'question' => 'Ancienne question Word',
                'options' => ['Choix 1', 'Choix 2'],
                'correct_option_index' => 0,
            ])
            ->assertRedirect(route('admin.quizzes.edit', $quizzes['Word']));

        $question = $quizzes['Word']->questions()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.quizzes.questions.update', [$quizzes['Word'], $question]), [
                'question' => 'Quelle touche met le texte en gras dans Word ?',
                'options' => ['Ctrl+G', 'Ctrl+X', 'Ctrl+Z', 'Ctrl+P'],
                'correct_option_index' => 0,
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.quizzes.edit', $quizzes['Word']));

        $question->refresh();
        $this->assertSame('Quelle touche met le texte en gras dans Word ?', $question->question);
        $this->assertCount(4, $question->options);
        $this->assertSame(0, $question->correct_option_index);

        // Ajouter une question à Excel et PowerPoint
        foreach (['Excel', 'PowerPoint'] as $title) {
            $this->actingAs($admin)
                ->post(route('admin.quizzes.questions.store', $quizzes[$title]), [
                    'question' => "Question test {$title}",
                    'options' => ['Vrai', 'Faux'],
                    'correct_option_index' => 0,
                ])
                ->assertRedirect();
        }

        // 3. Aperçu interactif admin sans sauvegarder aucune tentative
        $this->actingAs($admin)
            ->get(route('admin.quizzes.preview', $quizzes['Word']))
            ->assertOk()
            ->assertSee('Mode aperçu administrateur')
            ->assertSee('Quelle touche met le texte en gras dans Word ?')
            ->assertSee('Publier le quiz');

        $this->assertDatabaseCount('quiz_attempts', 0);

        // 4. Publier les 3 quiz via le bouton Publier
        foreach ($quizzes as $quiz) {
            $this->actingAs($admin)
                ->patch(route('admin.quizzes.toggle-publish', $quiz), ['publish' => '1'])
                ->assertSessionHas('success');
            $this->assertTrue($quiz->fresh()->is_active);
        }

        // 5. L'apprenant autorisé voit les 3 quiz et peut charger celui de son choix via ?quiz_id=
        auth('web')->logout();
        $this->app['auth']->forgetGuards();

        $client = User::factory()->create();
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        $enrollment->payments()->create([
            'amount' => 20000,
            'currency' => 'XOF',
            'type' => FormationPayment::TYPE_TOTAL,
            'status' => FormationPayment::STATUS_PAID,
            'provider' => 'Wave',
            'provider_transaction_id' => 'PAY-MULTI-QUIZ',
            'paid_at' => now(),
        ]);

        $token = $client->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/quiz")
            ->assertOk()
            ->assertJsonPath('data.title', 'Word')
            ->assertJsonCount(3, 'data.available_quizzes')
            ->assertJsonPath('data.available_quizzes.0.title', 'Word')
            ->assertJsonPath('data.available_quizzes.1.title', 'Excel')
            ->assertJsonPath('data.available_quizzes.2.title', 'PowerPoint');

        $this->withToken($token)
            ->getJson("/api/v1/formations/{$formation->id}/quiz?quiz_id={$quizzes['Excel']->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Excel')
            ->assertJsonPath('data.questions.0.question', 'Question test Excel');
    }
}
