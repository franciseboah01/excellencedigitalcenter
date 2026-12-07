<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;

class FormationQuizProgressService
{
    /**
     * Évalue l'avancement d'un apprenant sur l'ensemble des quiz actifs d'une formation.
     *
     * @return array{
     *     total_quizzes: int,
     *     passed_quizzes: int,
     *     remaining_quizzes: int,
     *     all_passed: bool,
     *     weighted_score: int|null,
     *     latest_passing_attempt: QuizAttempt|null,
     * }
     */
    public function evaluate(User $user, int $formationId): array
    {
        $activeQuizIds = Quiz::query()
            ->where('formation_id', $formationId)
            ->where('is_active', true)
            ->has('questions')
            ->pluck('id');

        $totalQuizzes = $activeQuizIds->count();
        if ($totalQuizzes === 0) {
            return [
                'total_quizzes' => 0,
                'passed_quizzes' => 0,
                'remaining_quizzes' => 0,
                'all_passed' => false,
                'weighted_score' => null,
                'latest_passing_attempt' => null,
            ];
        }

        $passingAttemptsByQuiz = QuizAttempt::query()
            ->whereIn('quiz_id', $activeQuizIds)
            ->where('user_id', $user->id)
            ->where('passed', true)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->get()
            ->groupBy('quiz_id');

        $passedQuizzes = $passingAttemptsByQuiz->count();
        $totalCorrect = 0;
        $totalQuestions = 0;
        $latestPassingAttempt = null;

        foreach ($passingAttemptsByQuiz as $attempts) {
            /** @var QuizAttempt $best */
            $best = $attempts->first();
            $totalCorrect += (int) $best->correct_count;
            $totalQuestions += (int) $best->total_questions;

            if ($latestPassingAttempt === null || $best->id > $latestPassingAttempt->id) {
                $latestPassingAttempt = $best;
            }
        }

        $weightedScore = $totalQuestions > 0
            ? (int) round(($totalCorrect / $totalQuestions) * 100)
            : null;

        return [
            'total_quizzes' => $totalQuizzes,
            'passed_quizzes' => $passedQuizzes,
            'remaining_quizzes' => max(0, $totalQuizzes - $passedQuizzes),
            'all_passed' => $passedQuizzes === $totalQuizzes,
            'weighted_score' => $weightedScore,
            'latest_passing_attempt' => $latestPassingAttempt,
        ];
    }

    /**
     * Construit la correction détaillée question par question pour une tentative terminée.
     *
     * @return list<array{
     *     question_id: int,
     *     question: string,
     *     options: list<string>,
     *     selected_option_index: int|null,
     *     correct_option_index: int,
     *     is_correct: bool,
     * }>
     */
    public function buildReview(Quiz $quiz, QuizAttempt $attempt): array
    {
        $quiz->loadMissing('questions');
        $answers = is_array($attempt->answers) ? $attempt->answers : [];

        return $quiz->questions->map(function (QuizQuestion $question) use ($answers): array {
            $key = (string) $question->id;
            $rawSelected = $answers[$key] ?? $answers[$question->id] ?? null;
            $selectedIndex = $rawSelected !== null ? (int) $rawSelected : null;
            $correctIndex = (int) $question->correct_option_index;

            return [
                'question_id' => $question->id,
                'question' => $question->question,
                'options' => array_values($question->options),
                'selected_option_index' => $selectedIndex,
                'correct_option_index' => $correctIndex,
                'is_correct' => $selectedIndex !== null && $selectedIndex === $correctIndex,
            ];
        })->values()->all();
    }
}
