<?php

namespace Tests\Feature\Api\V1;

use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientJourneyPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_export_returns_real_certificate_code_and_score(): void
    {
        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $module = Module::create(['name' => 'Base', 'slug' => 'base-export', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Bureautique Export',
            'slug' => 'bureautique-export',
            'description' => 'Test export',
            'price' => 20000,
            'duration' => '2 semaines',
            'is_active' => true,
        ]);
        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Export',
            'passing_score' => 70,
            'duration_minutes' => 10,
            'is_active' => true,
        ]);
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $client->id,
            'score' => 88,
            'correct_count' => 8,
            'total_questions' => 9,
            'passed' => true,
            'completed_at' => now(),
        ]);
        Certificate::create([
            'user_id' => $client->id,
            'formation_id' => $formation->id,
            'quiz_attempt_id' => $attempt->id,
            'certificate_code' => 'EDC-2026-EXPORT',
            'issued_at' => now(),
        ]);

        Sanctum::actingAs($client);

        $this->getJson('/api/v1/profile/export')
            ->assertOk()
            ->assertJsonPath('certificates.0.code', 'EDC-2026-EXPORT')
            ->assertJsonPath('certificates.0.score', 88);
    }

    public function test_quiz_accepts_empty_answers_on_timeout_and_exposes_cooldown_and_remaining_amount(): void
    {
        AppSetting::putMany([
            AppSetting::KEY_QUIZ_REQUIRE_COURSE_COMPLETION => '0',
            AppSetting::KEY_QUIZ_COOLDOWN_MINUTES => '10',
        ]);

        $client = User::factory()->create(['role' => User::ROLE_CLIENT]);
        $module = Module::create(['name' => 'Avancé', 'slug' => 'avance-quiz-lot3', 'is_active' => true]);
        $formation = Formation::create([
            'module_id' => $module->id,
            'title' => 'Excel Lot 3',
            'slug' => 'excel-lot3',
            'description' => 'Formation Excel',
            'price' => 30000,
            'duration' => '4 semaines',
            'is_active' => true,
        ]);
        $enrollment = $client->formationEnrollments()->create([
            'formation_id' => $formation->id,
            'status' => FormationEnrollment::STATUS_APPROVED,
        ]);
        FormationPayment::create([
            'user_id' => $client->id,
            'formation_enrollment_id' => $enrollment->id,
            'type' => FormationPayment::TYPE_PARTIAL,
            'amount' => 10000,
            'total_amount' => 10000,
            'currency' => 'XOF',
            'provider' => 'wave',
            'provider_transaction_id' => 'WAVE-LOT3',
            'status' => FormationPayment::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $quiz = Quiz::create([
            'formation_id' => $formation->id,
            'title' => 'Quiz Chrono',
            'passing_score' => 70,
            'duration_minutes' => 10,
            'is_active' => true,
        ]);
        QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => '2 + 2 = ?',
            'options' => ['3', '4'],
            'correct_option_index' => 1,
            'sort_order' => 1,
        ]);

        Sanctum::actingAs($client);

        // 1. Soumission avec answers = [] (expiration chrono sans réponse) -> 200 avec score 0%
        $this->postJson("/api/v1/quiz/{$quiz->id}/submit", [
            'answers' => [],
        ])->assertOk()
            ->assertJsonPath('data.score', 0)
            ->assertJsonPath('data.passed', false);

        // 2. showForFormation expose le cooldown avant que le client ne recommence
        $showRes = $this->getJson("/api/v1/formations/{$formation->id}/quiz")->assertOk();
        $this->assertFalse($showRes->json('data.can_retry'));
        $this->assertGreaterThan(0, (int) $showRes->json('data.cooldown_remaining_seconds'));

        // 3. Si le client réussit le quiz malgré un solde incomplet, showForFormation expose paiement_incomplet + remaining_amount
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $client->id,
            'score' => 100,
            'correct_count' => 1,
            'total_questions' => 1,
            'passed' => true,
            'completed_at' => now()->addMinute(),
        ]);

        $this->getJson("/api/v1/formations/{$formation->id}/quiz")
            ->assertOk()
            ->assertJsonPath('data.latest_attempt.certificate_blocked_reason', 'paiement_incomplet')
            ->assertJsonPath('data.latest_attempt.remaining_amount', 20000);
    }

    public function test_register_returns_french_mixed_case_password_validation_message(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Koffi Kouassi',
            'email' => 'koffi.mixed@example.com',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            'accepted_terms' => true,
        ])->assertUnprocessable()
            ->assertJsonPath(
                'errors.password.0',
                'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
            );
    }
}
