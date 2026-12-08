<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourseResource;
use App\Models\CourseResourceProgress;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Services\CourseGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseContentController extends Controller
{
    public function __construct(
        private readonly CourseGateService $gateService,
    ) {}

    public function show(Request $request, Formation $formation): JsonResponse
    {
        $enrollment = $this->findAuthorizedEnrollment($request, $formation);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $gate = $this->gateService->evaluate($request->user(), $formation);

        return response()->json([
            'data' => [
                'formation' => [
                    'id' => $formation->id,
                    'title' => $formation->title,
                    'duration' => $formation->duration,
                    'module_name' => $formation->module?->name ?? '',
                ],
                'progress' => [
                    'completed_count' => $gate['completed_count'],
                    'total_count' => $gate['total_count'],
                    'percent' => $gate['percent'],
                    'required_completed_count' => $gate['required_completed_count'],
                    'required_total_count' => $gate['required_total_count'],
                    'required_percent' => $gate['required_percent'],
                ],
                'quiz_gate' => [
                    'require_course_completion' => $gate['settings']['require_course_completion'],
                    'required_scope' => $gate['settings']['required_course_scope'],
                    'min_read_seconds' => $gate['settings']['min_course_read_seconds'],
                    'sequential_courses' => $gate['settings']['sequential_courses'],
                    'quiz_unlocked' => $gate['quiz_unlocked'],
                    'lock_message' => $gate['quiz_lock_message'],
                    'required_completed_count' => $gate['required_completed_count'],
                    'required_total_count' => $gate['required_total_count'],
                ],
                'resources' => $gate['resources']->map(function (CourseResource $item) use ($gate): array {
                    $state = $gate['resource_states'][$item->id];

                    return [
                        'id' => $item->id,
                        'section' => $item->section,
                        'title' => $item->title,
                        'description' => $item->description,
                        'content_html' => $state['is_locked'] ? null : $item->resolvedContentHtml(),
                        'duration' => $item->duration,
                        'video_provider' => $state['is_locked'] ? null : $item->video_provider,
                        'video_id' => $state['is_locked'] ? null : $item->video_id,
                        'resource_url' => $state['is_locked'] ? null : $item->resource_url,
                        'file_url' => $state['is_locked'] ? null : $item->fileUrl(),
                        'completed' => $state['completed'],
                        'is_required' => $state['is_required'],
                        'is_locked' => $state['is_locked'],
                        'lock_message' => $state['lock_message'],
                        'min_read_seconds' => $state['min_read_seconds'],
                        'started_at' => $state['started_at'],
                        'remaining_read_seconds' => $state['remaining_read_seconds'],
                    ];
                })->values(),
            ],
        ]);
    }

    public function startReading(Request $request, CourseResource $courseResource): JsonResponse
    {
        $courseResource->loadMissing('formation.module');
        if (! $courseResource->is_active || $courseResource->formation === null) {
            return response()->json([
                'message' => 'Cette ressource pédagogique n’est pas disponible.',
            ], 404);
        }

        $enrollment = $this->findAuthorizedEnrollment($request, $courseResource->formation);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $gate = $this->gateService->evaluate($request->user(), $courseResource->formation);
        $state = $gate['resource_states'][$courseResource->id] ?? null;

        if ($state !== null && $state['is_locked']) {
            return response()->json([
                'message' => $state['lock_message'] ?? 'Ce cours est encore verrouillé.',
                'access_reason' => 'cours_precedent_requis',
            ], 403);
        }

        $entry = CourseResourceProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('course_resource_id', $courseResource->id)
            ->first();

        if ($entry === null) {
            $entry = CourseResourceProgress::create([
                'user_id' => $request->user()->id,
                'course_resource_id' => $courseResource->id,
                'started_at' => now(),
                'completed_at' => null,
            ]);
        } elseif ($entry->started_at === null && $entry->completed_at === null) {
            $entry->forceFill(['started_at' => now()])->save();
        }

        $minSeconds = $state['min_read_seconds'] ?? 0;
        $isCompleted = $entry->completed_at !== null;
        $remaining = 0;

        if (! $isCompleted && $minSeconds > 0 && $entry->started_at !== null) {
            $elapsed = max(0, now()->timestamp - $entry->started_at->timestamp);
            $remaining = max(0, $minSeconds - $elapsed);
        }

        return response()->json([
            'data' => [
                'course_resource_id' => $courseResource->id,
                'started_at' => $entry->started_at?->toIso8601String(),
                'completed' => $isCompleted,
                'min_read_seconds' => $isCompleted ? 0 : $minSeconds,
                'remaining_read_seconds' => $remaining,
            ],
        ]);
    }

    public function toggleComplete(Request $request, CourseResource $courseResource): JsonResponse
    {
        $courseResource->loadMissing('formation.module');
        if (! $courseResource->is_active || $courseResource->formation === null) {
            return response()->json([
                'message' => 'Cette ressource pédagogique n’est pas disponible.',
            ], 404);
        }

        $enrollment = $this->findAuthorizedEnrollment($request, $courseResource->formation);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $gate = $this->gateService->evaluate($request->user(), $courseResource->formation);
        $state = $gate['resource_states'][$courseResource->id] ?? null;

        $existing = CourseResourceProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('course_resource_id', $courseResource->id)
            ->first();

        // Un cours déjà validé reste définitivement terminé et libre d'accès pour révision.
        if ($existing !== null && $existing->completed_at !== null) {
            return response()->json([
                'data' => [
                    'course_resource_id' => $courseResource->id,
                    'completed' => true,
                    'quiz_unlocked' => $gate['quiz_unlocked'],
                    'required_completed_count' => $gate['required_completed_count'],
                    'required_total_count' => $gate['required_total_count'],
                ],
            ]);
        }

        if ($state !== null && $state['is_locked']) {
            return response()->json([
                'message' => $state['lock_message'] ?? 'Terminez d’abord le cours précédent.',
                'access_reason' => 'cours_precedent_requis',
            ], 403);
        }

        $minReadSeconds = $state['min_read_seconds'] ?? 0;
        if ($minReadSeconds > 0) {
            if ($existing === null || $existing->started_at === null) {
                return response()->json([
                    'message' => "Ouvrez et lisez d’abord ce cours pendant {$minReadSeconds} secondes avant de le valider.",
                    'remaining_seconds' => $minReadSeconds,
                ], 422);
            }

            $elapsed = max(0, now()->timestamp - $existing->started_at->timestamp);
            if ($elapsed < $minReadSeconds) {
                $remaining = $minReadSeconds - $elapsed;

                return response()->json([
                    'message' => "Temps de lecture insuffisant. Patientez encore {$remaining} seconde(s) avant de valider ce cours.",
                    'remaining_seconds' => $remaining,
                ], 422);
            }
        }

        if ($existing === null) {
            CourseResourceProgress::create([
                'user_id' => $request->user()->id,
                'course_resource_id' => $courseResource->id,
                'started_at' => now(),
                'completed_at' => now(),
            ]);
        } else {
            $existing->forceFill(['completed_at' => now()])->save();
        }

        $updatedGate = $this->gateService->evaluate($request->user(), $courseResource->formation);

        return response()->json([
            'data' => [
                'course_resource_id' => $courseResource->id,
                'completed' => true,
                'quiz_unlocked' => $updatedGate['quiz_unlocked'],
                'required_completed_count' => $updatedGate['required_completed_count'],
                'required_total_count' => $updatedGate['required_total_count'],
            ],
        ]);
    }

    private function findAuthorizedEnrollment(Request $request, Formation $formation): FormationEnrollment|JsonResponse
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
            $message = match ($access['reason']) {
                FormationEnrollment::ACCESS_REASON_ENROLLMENT_PENDING => 'Votre inscription n’est pas encore validée.',
                FormationEnrollment::ACCESS_REASON_PAYMENT_REQUIRED => 'Un paiement intégral confirmé est requis pour accéder aux cours.',
                FormationEnrollment::ACCESS_REASON_FORMATION_UNAVAILABLE => 'Cette formation est actuellement indisponible.',
                default => 'Accès au cours non autorisé.',
            };

            return response()->json([
                'message' => $message,
                'access_reason' => $access['reason'],
            ], 403);
        }

        return $enrollment;
    }
}
