<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Services\CourseGateService;
use App\Services\FormationQuizProgressService;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(
        private readonly FormationQuizProgressService $progressService,
        private readonly CourseGateService $courseGateService,
    ) {}

    public function showForFormation(Request $request, Formation $formation): JsonResponse
    {
        $accessError = $this->checkAccess($request, $formation);
        if ($accessError !== null) {
            return $accessError;
        }

        $quizzes = Quiz::query()
            ->where('formation_id', $formation->id)
            ->where('is_active', true)
            ->has('questions')
            ->with('questions')
            ->orderBy('id')
            ->get();

        if ($quizzes->isEmpty()) {
            return response()->json([
                'message' => 'Aucun quiz n’est encore disponible pour cette formation.',
            ], 404);
        }

        $requestedQuizId = $request->integer('quiz_id') ?: null;
        $quiz = $requestedQuizId !== null
            ? $quizzes->firstWhere('id', $requestedQuizId)
            : $quizzes->first();

        if ($quiz === null) {
            return response()->json([
                'message' => 'Le quiz demandé n’est pas disponible pour cette formation.',
            ], 404);
        }

        $attemptsByQuiz = QuizAttempt::query()
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get()
            ->groupBy('quiz_id');

        $latestAttempt = $attemptsByQuiz->get($quiz->id)?->first();
        $quizSettings = AppSetting::quizSettings();
        $currentQuizAttempts = $attemptsByQuiz->get($quiz->id);
        $hasPassedCurrent = $currentQuizAttempts?->contains('passed', true) ?? false;
        $attemptsUsedCurrent = $currentQuizAttempts?->count() ?? 0;
        $cooldownRemainingCurrent = 0;
        if (
            ! $hasPassedCurrent
            && $quizSettings['cooldown_minutes'] > 0
            && $latestAttempt !== null
            && ! $latestAttempt->passed
            && $latestAttempt->completed_at !== null
        ) {
            $nextAllowed = $latestAttempt->completed_at->copy()->addMinutes($quizSettings['cooldown_minutes']);
            if (now()->lt($nextAllowed)) {
                $cooldownRemainingCurrent = (int) now()->diffInSeconds($nextAllowed);
            }
        }
        $canRetryCurrent = ! $hasPassedCurrent
            && $cooldownRemainingCurrent === 0
            && ($quizSettings['max_attempts'] === 0 || $attemptsUsedCurrent < $quizSettings['max_attempts']);

        $progress = $this->progressService->evaluate($request->user(), $formation->id);

        $certificate = Certificate::query()
            ->where('user_id', $request->user()->id)
            ->where('formation_id', $formation->id)
            ->first();

        $enrollmentForSummary = $request->user()
            ->formationEnrollments()
            ->where('formation_id', $formation->id)
            ->with(['formation', 'payments'])
            ->first();
        $paymentSummary = $enrollmentForSummary?->paymentSummary();
        $certBlockedReason = null;
        $remainingAmount = null;
        if ($certificate === null && $progress['all_passed'] && $paymentSummary !== null && ! $paymentSummary['is_fully_paid']) {
            $certBlockedReason = 'paiement_incomplet';
            $remainingAmount = (int) $paymentSummary['remaining_amount'];
        }

        $availableQuizzes = $quizzes->map(function (Quiz $item) use ($attemptsByQuiz, $quizSettings): array {
            $itemAttempts = $attemptsByQuiz->get($item->id);
            $latest = $itemAttempts?->first();
            $itemPassed = $itemAttempts?->contains('passed', true) ?? false;
            $attemptsCount = $itemAttempts?->count() ?? 0;
            $cooldownRemaining = 0;
            if (
                ! $itemPassed
                && $quizSettings['cooldown_minutes'] > 0
                && $latest !== null
                && ! $latest->passed
                && $latest->completed_at !== null
            ) {
                $nextAllowed = $latest->completed_at->copy()->addMinutes($quizSettings['cooldown_minutes']);
                if (now()->lt($nextAllowed)) {
                    $cooldownRemaining = (int) now()->diffInSeconds($nextAllowed);
                }
            }

            return [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'duration_minutes' => $item->duration_minutes,
                'passing_score' => $item->passing_score,
                'questions_count' => $item->questions->count(),
                'passed' => $itemPassed,
                'attempts_count' => $attemptsCount,
                'cooldown_remaining_seconds' => $cooldownRemaining,
                'can_retry' => ! $itemPassed
                    && $cooldownRemaining === 0
                    && ($quizSettings['max_attempts'] === 0 || $attemptsCount < $quizSettings['max_attempts']),
                'best_score' => $itemAttempts !== null && $itemAttempts->isNotEmpty()
                    ? (int) $itemAttempts->max('score')
                    : null,
                'latest_attempt' => $latest !== null ? [
                    'score' => $latest->score,
                    'correct_count' => $latest->correct_count,
                    'total_questions' => $latest->total_questions,
                    'passed' => $latest->passed,
                    'completed_at' => $latest->completed_at?->toIso8601String(),
                ] : null,
            ];
        })->values();

        return response()->json([
            'data' => [
                'id' => $quiz->id,
                'formation_id' => $formation->id,
                'formation_title' => $formation->title,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'duration_minutes' => $quiz->duration_minutes,
                'passing_score' => $quiz->passing_score,
                'passed' => $hasPassedCurrent,
                'has_passed' => $hasPassedCurrent,
                'can_retry' => $canRetryCurrent,
                'cooldown_remaining_seconds' => $cooldownRemainingCurrent,
                'passed_quizzes_count' => $progress['passed_quizzes'],
                'total_quizzes_count' => $progress['total_quizzes'],
                'remaining_quizzes_count' => $progress['remaining_quizzes'],
                'questions' => $quiz->questions->map(fn (QuizQuestion $question): array => [
                    'id' => $question->id,
                    'question' => $question->question,
                    'options' => array_values($question->options),
                ])->values(),
                'latest_attempt' => $latestAttempt !== null ? [
                    'score' => $latestAttempt->score,
                    'correct_count' => $latestAttempt->correct_count,
                    'total_questions' => $latestAttempt->total_questions,
                    'passing_score' => $quiz->passing_score,
                    'passed' => $latestAttempt->passed,
                    'completed_at' => $latestAttempt->completed_at?->toIso8601String(),
                    'can_retry' => $canRetryCurrent,
                    'cooldown_remaining_seconds' => $cooldownRemainingCurrent,
                    'passed_quizzes_count' => $progress['passed_quizzes'],
                    'total_quizzes_count' => $progress['total_quizzes'],
                    'remaining_quizzes_count' => $progress['remaining_quizzes'],
                    'overall_score' => $progress['weighted_score'],
                    'weighted_score' => $progress['weighted_score'],
                    'certificate_blocked_reason' => $certBlockedReason,
                    'remaining_amount' => $remainingAmount,
                    'review' => $this->progressService->buildReview($quiz, $latestAttempt),
                ] : null,
                'certificate' => $certificate !== null ? $this->serializeCertificate($certificate, $formation) : null,
                'available_quizzes' => $availableQuizzes,
            ],
        ]);
    }

    public function submit(
        Request $request,
        Quiz $quiz,
        NotificationDispatcher $dispatcher,
    ): JsonResponse {
        $quiz->loadMissing(['formation.module', 'questions']);

        if (! $quiz->is_active || $quiz->formation === null || $quiz->questions->isEmpty()) {
            return response()->json([
                'message' => 'Ce quiz n’est plus disponible.',
            ], 404);
        }

        $accessError = $this->checkAccess($request, $quiz->formation);
        if ($accessError !== null) {
            return $accessError;
        }

        $quizSettings = AppSetting::quizSettings();
        $previousAttempts = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('user_id', $request->user()->id)
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        if ($previousAttempts->contains('passed', true)) {
            return response()->json([
                'message' => 'Vous avez déjà réussi ce quiz. Consultez votre résultat et votre correction.',
            ], 422);
        }

        if ($quizSettings['max_attempts'] > 0 && $previousAttempts->count() >= $quizSettings['max_attempts']) {
            return response()->json([
                'message' => "Vous avez atteint le nombre maximal de {$quizSettings['max_attempts']} tentative(s) pour ce quiz.",
            ], 422);
        }

        $lastAttempt = $previousAttempts->first();
        if (
            $quizSettings['cooldown_minutes'] > 0
            && $lastAttempt !== null
            && ! $lastAttempt->passed
            && $lastAttempt->completed_at !== null
        ) {
            $nextAllowedAt = $lastAttempt->completed_at->copy()->addMinutes($quizSettings['cooldown_minutes']);
            if (now()->lt($nextAllowedAt)) {
                $remainingMinutes = max(1, (int) ceil(now()->diffInSeconds($nextAllowedAt) / 60));

                return response()->json([
                    'message' => "Veuillez patienter encore {$remainingMinutes} minute(s) avant de retenter ce quiz.",
                ], 422);
            }
        }

        $validated = $request->validate([
            'answers' => ['present', 'array'],
            'answers.*' => ['integer', 'min:0', 'max:10'],
        ], [
            'answers.present' => 'Veuillez envoyer vos réponses au quiz.',
        ]);

        /** @var array<int|string, int> $submittedAnswers */
        $submittedAnswers = $validated['answers'];
        $totalQuestions = $quiz->questions->count();
        $correctCount = 0;

        foreach ($quiz->questions as $question) {
            $key = (string) $question->id;
            $selected = $submittedAnswers[$key] ?? $submittedAnswers[$question->id] ?? null;
            if ($selected !== null && (int) $selected === $question->correct_option_index) {
                $correctCount++;
            }
        }

        $score = (int) round(($correctCount / $totalQuestions) * 100);
        $passed = $score >= $quiz->passing_score;

        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $request->user()->id,
            'score' => $score,
            'correct_count' => $correctCount,
            'total_questions' => $totalQuestions,
            'passed' => $passed,
            'answers' => $submittedAnswers,
            'completed_at' => now(),
        ]);

        $enrollment = $request->user()
            ->formationEnrollments()
            ->where('formation_id', $quiz->formation->id)
            ->with('formation.module:id,name,slug,is_active')
            ->first();
        $paymentSummary = $enrollment?->paymentSummary();
        $isFullyPaid = $paymentSummary['is_fully_paid'] ?? false;

        $progress = $this->progressService->evaluate($request->user(), $quiz->formation->id);
        $certSettings = AppSetting::certificateSettings();
        $certificate = Certificate::query()
            ->where('user_id', $request->user()->id)
            ->where('formation_id', $quiz->formation->id)
            ->first();
        $certificateBlockedReason = null;

        if ($passed && $certSettings['auto_issue'] && $certificate === null) {
            if (! $progress['all_passed']) {
                $certificateBlockedReason = 'quiz_incomplets';
            } elseif (! $isFullyPaid) {
                $certificateBlockedReason = 'paiement_incomplet';
            } else {
                $certificate = Certificate::query()->firstOrCreate(
                    [
                        'user_id' => $request->user()->id,
                        'formation_id' => $quiz->formation->id,
                    ],
                    [
                        'quiz_attempt_id' => $attempt->id,
                        'certificate_code' => Certificate::generateCode(),
                        'issued_at' => now(),
                    ],
                );

                if ($certificate->wasRecentlyCreated) {
                    $finalScore = $progress['weighted_score'] ?? $score;
                    $dispatcher->notifyUser(
                        $request->user(),
                        'Certificat EDC obtenu !',
                        "Félicitations ! Vous avez validé l’ensemble des quiz de « {$quiz->formation->title} » avec {$finalScore}% et obtenu votre certificat officiel.",
                        'formation',
                        route('certificates.show', ['code' => $certificate->certificate_code]),
                    );
                }
            }
        }

        $attemptsUsed = $previousAttempts->count() + 1;
        $canRetry = ! $passed
            && ($quizSettings['max_attempts'] === 0 || $attemptsUsed < $quizSettings['max_attempts']);

        return response()->json([
            'data' => [
                'score' => $score,
                'correct_count' => $correctCount,
                'total_questions' => $totalQuestions,
                'passing_score' => $quiz->passing_score,
                'passed' => $passed,
                'can_retry' => $canRetry,
                'completed_at' => $attempt->completed_at?->toIso8601String(),
                'passed_quizzes_count' => $progress['passed_quizzes'],
                'total_quizzes_count' => $progress['total_quizzes'],
                'remaining_quizzes_count' => $progress['remaining_quizzes'],
                'overall_score' => $progress['weighted_score'],
                'weighted_score' => $progress['weighted_score'],
                'review' => $this->progressService->buildReview($quiz, $attempt),
                'certificate' => $certificate !== null ? $this->serializeCertificate($certificate, $quiz->formation) : null,
                'certificate_blocked_reason' => $certificateBlockedReason,
                'remaining_amount' => $paymentSummary['remaining_amount'] ?? 0,
            ],
        ]);
    }

    private function checkAccess(Request $request, Formation $formation): ?JsonResponse
    {
        $enrollment = $request->user()
            ->formationEnrollments()
            ->where('formation_id', $formation->id)
            ->with('formation.module:id,name,slug,is_active')
            ->first();

        if ($enrollment === null) {
            return response()->json([
                'message' => 'Vous n’êtes pas inscrit à cette formation.',
                'access_reason' => 'non_inscrit',
            ], 403);
        }

        $access = $enrollment->accessAssessment();
        if (! $access['granted']) {
            return response()->json([
                'message' => 'Accès au quiz réservé aux apprenants ayant une inscription validée et payée.',
                'access_reason' => $access['reason'],
            ], 403);
        }

        $courseGate = $this->courseGateService->evaluate($request->user(), $formation);
        if (! $courseGate['quiz_unlocked']) {
            return response()->json([
                'message' => $courseGate['quiz_lock_message'],
                'access_reason' => 'cours_incomplets',
                'required_completed_count' => $courseGate['required_completed_count'],
                'required_total_count' => $courseGate['required_total_count'],
            ], 403);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCertificate(Certificate $certificate, Formation $formation): array
    {
        return [
            'id' => $certificate->id,
            'certificate_code' => $certificate->certificate_code,
            'formation_title' => $formation->title,
            'module_name' => $formation->module?->name ?? '',
            'issued_at' => $certificate->issued_at?->toIso8601String(),
            'printable_url' => route('certificates.show', ['code' => $certificate->certificate_code]),
            'verify_url' => url("/api/v1/certificats/verify/{$certificate->certificate_code}"),
        ];
    }
}
