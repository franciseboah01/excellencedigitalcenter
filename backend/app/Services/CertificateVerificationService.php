<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\CourseResource;
use App\Models\CourseResourceProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Carbon;

class CertificateVerificationService
{
    /**
     * Construit le relevé officiel de vérification destiné aux recruteurs et organismes tiers.
     * Ne contient aucune donnée privée (e-mail, téléphone, paiements, échecs ou réponses de quiz).
     *
     * @return array{
     *     overall_score: ?int,
     *     mention: ?string,
     *     show_score: bool,
     *     quizzes_passed: int,
     *     quizzes_total: int,
     *     quizzes: list<array{
     *         title: string,
     *         score: int,
     *         correct_count: int,
     *         total_questions: int,
     *         passing_score: int,
     *         passed_at: ?Carbon
     *     }>,
     *     courses_completed: int,
     *     courses_total: int,
     *     courses: list<array{
     *         title: string,
     *         section_label: string,
     *         completed_at: ?Carbon
     *     }>
     * }
     */
    public function build(Certificate $certificate): array
    {
        $certificate->loadMissing(['user:id,name', 'formation.module:id,name', 'quizAttempt']);
        $showScore = (bool) (AppSetting::certificateSettings()['show_score'] ?? true);

        $eligibility = CertificateEligibilityService::evaluate(
            (int) $certificate->user_id,
            (int) $certificate->formation_id,
        );
        $overallScore = $eligibility['weighted_score'] ?? $certificate->quizAttempt?->score;
        $overallScore = $overallScore !== null ? (int) $overallScore : null;

        // 1. Meilleures réussites sur chaque quiz actif de la formation
        $activeQuizzes = Quiz::query()
            ->where('formation_id', $certificate->formation_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'title', 'passing_score']);

        $quizIds = $activeQuizzes->pluck('id')->all();
        if ($certificate->quizAttempt !== null && ! in_array($certificate->quizAttempt->quiz_id, $quizIds, true)) {
            $fallbackQuiz = Quiz::query()->find($certificate->quizAttempt->quiz_id, ['id', 'title', 'passing_score']);
            if ($fallbackQuiz !== null) {
                $activeQuizzes->push($fallbackQuiz);
                $quizIds[] = $fallbackQuiz->id;
            }
        }

        $passingAttemptsByQuiz = $quizIds === []
            ? collect()
            : QuizAttempt::query()
                ->where('user_id', $certificate->user_id)
                ->whereIn('quiz_id', $quizIds)
                ->where('passed', true)
                ->orderByDesc('score')
                ->orderByDesc('id')
                ->get()
                ->groupBy('quiz_id');

        $quizRows = [];
        foreach ($activeQuizzes as $quiz) {
            /** @var QuizAttempt|null $best */
            $best = $passingAttemptsByQuiz->get($quiz->id)?->first();
            if ($best === null) {
                continue;
            }

            $quizRows[] = [
                'title' => $quiz->title,
                'score' => (int) $best->score,
                'correct_count' => (int) $best->correct_count,
                'total_questions' => (int) $best->total_questions,
                'passing_score' => (int) $quiz->passing_score,
                'passed_at' => $best->completed_at ?? $best->created_at,
            ];
        }

        $quizzesPassed = count($quizRows);
        $quizzesTotal = max($quizzesPassed, $activeQuizzes->count());

        // 2. Chapitres / cours validés par l'apprenant
        $activeResources = CourseResource::query()
            ->where('formation_id', $certificate->formation_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'section']);

        $completedMap = $activeResources->isEmpty()
            ? collect()
            : CourseResourceProgress::query()
                ->where('user_id', $certificate->user_id)
                ->whereIn('course_resource_id', $activeResources->pluck('id'))
                ->whereNotNull('completed_at')
                ->get()
                ->keyBy('course_resource_id');

        $courseRows = [];
        foreach ($activeResources as $resource) {
            /** @var CourseResourceProgress|null $entry */
            $entry = $completedMap->get($resource->id);
            if ($entry === null) {
                continue;
            }

            $courseRows[] = [
                'title' => $resource->title,
                'section_label' => match ($resource->section) {
                    'lecon' => 'Vidéo',
                    'ressource' => 'Ressource',
                    'exercice' => 'Exercice',
                    default => 'Cours',
                },
                'completed_at' => $entry->completed_at,
            ];
        }

        return [
            'overall_score' => $overallScore,
            'mention' => $this->resolveMention($overallScore),
            'show_score' => $showScore,
            'quizzes_passed' => $quizzesPassed,
            'quizzes_total' => $quizzesTotal,
            'quizzes' => $quizRows,
            'courses_completed' => count($courseRows),
            'courses_total' => $activeResources->count(),
            'courses' => $courseRows,
        ];
    }

    public function resolveMention(?int $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 90 => 'Excellent',
            $score >= 80 => 'Très bien',
            $score >= 70 => 'Bien',
            $score >= 50 => 'Assez bien',
            default => null,
        };
    }
}
