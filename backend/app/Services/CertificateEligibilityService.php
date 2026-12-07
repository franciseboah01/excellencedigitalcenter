<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;

class CertificateEligibilityService
{
    /**
     * Évalue la progression multi-quiz d'un apprenant sur une formation
     * et calcule la moyenne pondérée globale (somme des bonnes réponses / somme des questions).
     *
     * @return array{
     *     total_quizzes_count: int,
     *     passed_quizzes_count: int,
     *     remaining_quizzes_count: int,
     *     all_quizzes_passed: bool,
     *     weighted_score: ?int
     * }
     */
    public static function evaluate(int $userId, int $formationId): array
    {
        $activeQuizIds = Quiz::query()
            ->where('formation_id', $formationId)
            ->where('is_active', true)
            ->has('questions')
            ->pluck('id');

        $totalQuizzes = $activeQuizIds->count();
        if ($totalQuizzes === 0) {
            return [
                'total_quizzes_count' => 0,
                'passed_quizzes_count' => 0,
                'remaining_quizzes_count' => 0,
                'all_quizzes_passed' => false,
                'weighted_score' => null,
            ];
        }

        $passedAttempts = QuizAttempt::query()
            ->where('user_id', $userId)
            ->whereIn('quiz_id', $activeQuizIds)
            ->where('passed', true)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->get()
            ->groupBy('quiz_id');

        $passedQuizzes = $passedAttempts->count();
        $remainingQuizzes = max(0, $totalQuizzes - $passedQuizzes);
        $allPassed = $passedQuizzes >= $totalQuizzes;

        $weightedScore = null;
        if ($passedQuizzes > 0) {
            $totalCorrect = 0;
            $totalQuestions = 0;

            foreach ($passedAttempts as $attemptsForQuiz) {
                /** @var QuizAttempt $best */
                $best = $attemptsForQuiz->first();
                $totalCorrect += (int) $best->correct_count;
                $totalQuestions += (int) $best->total_questions;
            }

            if ($totalQuestions > 0) {
                $weightedScore = (int) round(($totalCorrect / $totalQuestions) * 100);
            }
        }

        return [
            'total_quizzes_count' => $totalQuizzes,
            'passed_quizzes_count' => $passedQuizzes,
            'remaining_quizzes_count' => $remainingQuizzes,
            'all_quizzes_passed' => $allPassed,
            'weighted_score' => $weightedScore,
        ];
    }
}
