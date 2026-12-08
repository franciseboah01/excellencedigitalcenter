<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\CourseResource;
use App\Models\CourseResourceProgress;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Support\Collection;

class CourseGateService
{
    /**
     * Évalue l'état de progression, le verrouillage séquentiel et le déblocage du quiz
     * pour un apprenant sur une formation donnée.
     *
     * @return array{
     *     settings: array{
     *         require_course_completion: bool,
     *         required_course_scope: string,
     *         min_course_read_seconds: int,
     *         sequential_courses: bool
     *     },
     *     resources: Collection<int, CourseResource>,
     *     resource_states: array<int, array{
     *         completed: bool,
     *         is_required: bool,
     *         is_locked: bool,
     *         lock_message: ?string,
     *         min_read_seconds: int,
     *         started_at: ?string,
     *         remaining_read_seconds: int
     *     }>,
     *     total_count: int,
     *     completed_count: int,
     *     percent: int,
     *     required_total_count: int,
     *     required_completed_count: int,
     *     required_percent: int,
     *     quiz_unlocked: bool,
     *     quiz_lock_message: ?string
     * }
     */
    public function evaluate(User $user, Formation $formation): array
    {
        $quizSettings = AppSetting::quizSettings();
        $requireCourseCompletion = $quizSettings['require_course_completion'];
        $scope = $quizSettings['required_course_scope'];
        $minReadSeconds = $quizSettings['min_course_read_seconds'];
        $sequential = $quizSettings['sequential_courses'];

        $resources = $formation->resources()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $progressByResource = $resources->isEmpty()
            ? collect()
            : CourseResourceProgress::query()
                ->where('user_id', $user->id)
                ->whereIn('course_resource_id', $resources->pluck('id'))
                ->get()
                ->keyBy('course_resource_id');

        $resourceStates = [];
        $totalCount = $resources->count();
        $completedCount = 0;
        $requiredTotalCount = 0;
        $requiredCompletedCount = 0;

        $previousRequiredCompleted = true;
        $blockingResourceTitle = null;

        foreach ($resources as $resource) {
            /** @var CourseResourceProgress|null $entry */
            $entry = $progressByResource->get($resource->id);
            $isCompleted = $entry !== null && $entry->completed_at !== null;
            if ($isCompleted) {
                $completedCount++;
            }

            $isRequired = $scope === 'all' || $resource->section === CourseResource::SECTION_COURSE;
            if ($isRequired) {
                $requiredTotalCount++;
                if ($isCompleted) {
                    $requiredCompletedCount++;
                }
            }

            // Un cours déjà terminé reste TOUJOURS déverrouillé pour révision libre.
            $isLocked = false;
            $lockMessage = null;
            if (! $isCompleted && $isRequired && $sequential && ! $previousRequiredCompleted) {
                $isLocked = true;
                $lockMessage = $blockingResourceTitle !== null
                    ? "Terminez d’abord « {$blockingResourceTitle} » pour débloquer ce cours."
                    : 'Terminez d’abord le cours précédent pour débloquer celui-ci.';
            }

            if ($isRequired && ! $isCompleted && $blockingResourceTitle === null) {
                $blockingResourceTitle = $resource->title;
            }
            if ($isRequired) {
                $previousRequiredCompleted = $previousRequiredCompleted && $isCompleted;
            }

            $effectiveMinSeconds = (! $isCompleted && $isRequired && $minReadSeconds > 0)
                ? $minReadSeconds
                : 0;

            $remainingSeconds = $effectiveMinSeconds;
            if ($effectiveMinSeconds > 0 && $entry?->started_at !== null) {
                $elapsed = max(0, now()->timestamp - $entry->started_at->timestamp);
                $remainingSeconds = max(0, $effectiveMinSeconds - $elapsed);
            }

            $resourceStates[$resource->id] = [
                'completed' => $isCompleted,
                'is_required' => $isRequired,
                'is_locked' => $isLocked,
                'lock_message' => $lockMessage,
                'min_read_seconds' => $effectiveMinSeconds,
                'started_at' => $entry?->started_at?->toIso8601String(),
                'remaining_read_seconds' => $remainingSeconds,
            ];
        }

        $percent = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;
        $requiredPercent = $requiredTotalCount > 0
            ? (int) round(($requiredCompletedCount / $requiredTotalCount) * 100)
            : 100;

        $quizUnlocked = true;
        $quizLockMessage = null;

        if ($requireCourseCompletion && $requiredTotalCount > 0 && $requiredCompletedCount < $requiredTotalCount) {
            $quizUnlocked = false;
            $quizLockMessage = "Terminez tous les cours obligatoires ({$requiredCompletedCount}/{$requiredTotalCount}) avant de passer le quiz.";
        }

        return [
            'settings' => [
                'require_course_completion' => $requireCourseCompletion,
                'required_course_scope' => $scope,
                'min_course_read_seconds' => $minReadSeconds,
                'sequential_courses' => $sequential,
            ],
            'resources' => $resources,
            'resource_states' => $resourceStates,
            'total_count' => $totalCount,
            'completed_count' => $completedCount,
            'percent' => $percent,
            'required_total_count' => $requiredTotalCount,
            'required_completed_count' => $requiredCompletedCount,
            'required_percent' => $requiredPercent,
            'quiz_unlocked' => $quizUnlocked,
            'quiz_lock_message' => $quizLockMessage,
        ];
    }
}
