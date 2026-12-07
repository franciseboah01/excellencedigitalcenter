<?php

namespace Tests\Feature\Api\V1;

use App\Models\Certificate;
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

class QuizMultiAndCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private function createPaidLearnerForFormation(): array
    {
        $user = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $module = Module::create([
            'name' => 'Bureautique',
            'slug' => 'bureautique',
            'description' => 'Module bureautique',
            'is_active' => true,
        ]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Pack Bureautique Complet',
            'slug' => 'pack-bureautique-complet',
            'description' => 'Word et Excel',
            'price' => 25000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);

        $enrollment = $user->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);

        $enrollment->payments()->create([
            'amount' => 25000,
            'currency' => 'XOF',
            'type' => FormationPayment::TYPE_TOTAL,
            'status' => FormationPayment::STATUS_PAID,
            'provider' => 'cinetpay',
            'provider_transaction_id' => 'PAY-MULTI-001',
            'paid_at' => now(),
        ]);

        Sanctum::actingAs($user);

        return [$user, $formation];
    }

    public function test_passed_quiz_cannot_be_retaken_and_returns_detailed_review(): void
    {
        [$user, $formation] = $this->createPaidLearnerForFormation();

        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Word',
            'duration_minutes' => 10,
            'passing_score' => 50,
            'is_active' => true,
        ]);

        $q1 = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Quel raccourci copie un texte ?',
            'options' => ['Ctrl+C', 'Ctrl+V', 'Ctrl+X'],
            'correct_option_index' => 0,
            'sort_order' => 1,
        ]);
        $q2 = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Quel format est un document Word ?',
            'options' => ['.xlsx', '.docx', '.pptx'],
            'correct_option_index' => 1,
            'sort_order' => 2,
        ]);

        // 1 bonne réponse sur 2 = 50% => réussi
        $response = $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [
                (string) $q1->id => 0,
                (string) $q2->id => 0, // mauvaise réponse
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.can_retry', false)
            ->assertJsonPath('data.review.0.is_correct', true)
            ->assertJsonPath('data.review.0.selected_option_index', 0)
            ->assertJsonPath('data.review.0.correct_option_index', 0)
            ->assertJsonPath('data.review.1.is_correct', false)
            ->assertJsonPath('data.review.1.selected_option_index', 0)
            ->assertJsonPath('data.review.1.correct_option_index', 1);

        // Option B : impossible de repasser un quiz déjà réussi
        $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [
                (string) $q1->id => 0,
                (string) $q2->id => 1,
            ],
        ])->assertStatus(422);

        // La consultation du quiz renvoie bien la correction de la tentative
        $this->getJson("/api/v1/formations/{$formation->id}/quiz?quiz_id={$quiz->id}")
            ->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.can_retry', false)
            ->assertJsonCount(2, 'data.latest_attempt.review');
    }

    public function test_failed_quiz_can_be_retried_until_passed(): void
    {
        [, $formation] = $this->createPaidLearnerForFormation();

        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Excel',
            'duration_minutes' => 10,
            'passing_score' => 70,
            'is_active' => true,
        ]);

        $q1 = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Quelle fonction additionne ?',
            'options' => ['MOYENNE', 'SOMME'],
            'correct_option_index' => 1,
            'sort_order' => 1,
        ]);

        // 1er essai : échec => can_retry = true
        $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [(string) $q1->id => 0],
        ])->assertOk()
            ->assertJsonPath('data.passed', false)
            ->assertJsonPath('data.can_retry', true);

        // 2e essai : réussi => can_retry = false
        $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [(string) $q1->id => 1],
        ])->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.can_retry', false);
    }

    public function test_multi_quiz_formation_issues_certificate_only_after_all_quizzes_passed_with_weighted_score(): void
    {
        [$user, $formation] = $this->createPaidLearnerForFormation();

        $quiz1 = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Word',
            'duration_minutes' => 10,
            'passing_score' => 50,
            'is_active' => true,
        ]);
        $q1a = QuizQuestion::create([
            'quiz_id' => $quiz1->id,
            'question' => 'W1',
            'options' => ['A', 'B'],
            'correct_option_index' => 0,
            'sort_order' => 1,
        ]);
        $q1b = QuizQuestion::create([
            'quiz_id' => $quiz1->id,
            'question' => 'W2',
            'options' => ['A', 'B'],
            'correct_option_index' => 0,
            'sort_order' => 2,
        ]);

        $quiz2 = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Excel',
            'duration_minutes' => 10,
            'passing_score' => 50,
            'is_active' => true,
        ]);
        $q2a = QuizQuestion::create([
            'quiz_id' => $quiz2->id,
            'question' => 'E1',
            'options' => ['A', 'B'],
            'correct_option_index' => 1,
            'sort_order' => 1,
        ]);
        $q2b = QuizQuestion::create([
            'quiz_id' => $quiz2->id,
            'question' => 'E2',
            'options' => ['A', 'B'],
            'correct_option_index' => 1,
            'sort_order' => 2,
        ]);
        $q2c = QuizQuestion::create([
            'quiz_id' => $quiz2->id,
            'question' => 'E3',
            'options' => ['A', 'B'],
            'correct_option_index' => 1,
            'sort_order' => 3,
        ]);

        // Quiz 1 réussi (1/2 = 50%), mais Quiz 2 pas encore passé => pas de certificat
        $this->postJson("/api/v1/quiz/{$quiz1->id}/submit", [
            'answers' => [
                (string) $q1a->id => 0,
                (string) $q1b->id => 1,
            ],
        ])->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.certificate', null)
            ->assertJsonPath('data.certificate_blocked_reason', 'quiz_incomplets')
            ->assertJsonPath('data.passed_quizzes_count', 1)
            ->assertJsonPath('data.total_quizzes_count', 2)
            ->assertJsonPath('data.remaining_quizzes_count', 1);

        $this->assertDatabaseCount('certificates', 0);

        // Quiz 2 réussi (3/3 = 100%) => 4/5 = 80% pondéré => certificat délivré !
        $second = $this->postJson("/api/v1/quiz/{$quiz2->id}/submit", [
            'answers' => [
                (string) $q2a->id => 1,
                (string) $q2b->id => 1,
                (string) $q2c->id => 1,
            ],
        ]);

        $second->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.passed_quizzes_count', 2)
            ->assertJsonPath('data.total_quizzes_count', 2)
            ->assertJsonPath('data.remaining_quizzes_count', 0)
            ->assertJsonPath('data.weighted_score', 80);

        $certificate = Certificate::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($certificate);

        // Vérifier le rendu A4 Paysage du certificat avec score global pondéré 80%
        $this->get(route('certificates.show', ['code' => $certificate->certificate_code]))
            ->assertOk()
            ->assertSee('size: A4 landscape', false)
            ->assertSee('certificate-bg.png', false)
            ->assertSee('80%');
    }
}
