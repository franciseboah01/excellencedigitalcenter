<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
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

        $certificate = Certificate::query()
            ->where('user_id', $request->user()->id)
            ->where('formation_id', $formation->id)
            ->first();

        $availableQuizzes = $quizzes->map(function (Quiz $item) use ($attemptsByQuiz): array {
            $itemAttempts = $attemptsByQuiz->get($item->id);
            $latest = $itemAttempts?->first();

            return [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'duration_minutes' => $item->duration_minutes,
                'passing_score' => $item->passing_score,
                'questions_count' => $item->questions->count(),
                'passed' => $itemAttempts?->contains('passed', true) ?? false,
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
                'questions' => $quiz->questions->map(fn (QuizQuestion $question): array => [
                    'id' => $question->id,
                    'question' => $question->question,
                    'options' => array_values($question->options),
                ])->values(),
                'latest_attempt' => $latestAttempt !== null ? [
                    'score' => $latestAttempt->score,
                    'correct_count' => $latestAttempt->correct_count,
                    'total_questions' => $latestAttempt->total_questions,
                    'passed' => $latestAttempt->passed,
                    'completed_at' => $latestAttempt->completed_at?->toIso8601String(),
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
            'answers' => ['required', 'array'],
            'answers.*' => ['integer', 'min:0', 'max:10'],
        ], [
            'answers.required' => 'Veuillez répondre aux questions du quiz.',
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

        $certSettings = AppSetting::certificateSettings();
        $certificate = null;
        $certificateBlockedReason = null;

        if ($passed && $certSettings['auto_issue']) {
            if ($isFullyPaid) {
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
                    $dispatcher->notifyUser(
                        $request->user(),
                        'Certificat EDC obtenu !',
                        "Félicitations ! Vous avez réussi le quiz « {$quiz->title} » avec {$score}% et obtenu votre certificat pour « {$quiz->formation->title} ».",
                        'formation',
                        route('certificates.show', ['code' => $certificate->certificate_code]),
                    );
                }
            } else {
                $certificateBlockedReason = 'paiement_incomplet';
            }
        }

        return response()->json([
            'data' => [
                'score' => $score,
                'correct_count' => $correctCount,
                'total_questions' => $totalQuestions,
                'passing_score' => $quiz->passing_score,
                'passed' => $passed,
                'completed_at' => $attempt->completed_at?->toIso8601String(),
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
