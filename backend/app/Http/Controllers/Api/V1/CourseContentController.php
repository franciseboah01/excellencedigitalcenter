<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourseResource;
use App\Models\CourseResourceProgress;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseContentController extends Controller
{
    public function show(Request $request, Formation $formation): JsonResponse
    {
        $enrollment = $this->findAuthorizedEnrollment($request, $formation);
        if ($enrollment instanceof JsonResponse) {
            return $enrollment;
        }

        $resources = $formation->resources()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $completedIds = CourseResourceProgress::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('course_resource_id', $resources->pluck('id'))
            ->pluck('course_resource_id')
            ->all();

        $completedLookup = array_flip($completedIds);
        $totalCount = $resources->count();
        $completedCount = count($completedIds);
        $progressPercent = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;

        return response()->json([
            'data' => [
                'formation' => [
                    'id' => $formation->id,
                    'title' => $formation->title,
                    'duration' => $formation->duration,
                    'module_name' => $formation->module?->name ?? '',
                ],
                'progress' => [
                    'completed_count' => $completedCount,
                    'total_count' => $totalCount,
                    'percent' => $progressPercent,
                ],
                'resources' => $resources->map(fn (CourseResource $item): array => [
                    'id' => $item->id,
                    'section' => $item->section,
                    'title' => $item->title,
                    'description' => $item->description,
                    'content_html' => $item->resolvedContentHtml(),
                    'duration' => $item->duration,
                    'video_provider' => $item->video_provider,
                    'video_id' => $item->video_id,
                    'resource_url' => $item->resource_url,
                    'file_url' => $item->fileUrl(),
                    'completed' => isset($completedLookup[$item->id]),
                ])->values(),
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

        $existing = CourseResourceProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('course_resource_id', $courseResource->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $completed = false;
        } else {
            CourseResourceProgress::create([
                'user_id' => $request->user()->id,
                'course_resource_id' => $courseResource->id,
                'completed_at' => now(),
            ]);
            $completed = true;
        }

        return response()->json([
            'data' => [
                'course_resource_id' => $courseResource->id,
                'completed' => $completed,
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
