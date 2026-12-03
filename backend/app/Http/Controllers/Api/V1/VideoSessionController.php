<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FormationEnrollment;
use App\Models\VideoSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoSessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $formationFilter = $request->integer('formation_id') ?: null;

        $accessibleFormationIds = FormationEnrollment::query()
            ->where('user_id', $user->id)
            ->where('status', FormationEnrollment::STATUS_APPROVED)
            ->with(['formation.module', 'payments' => fn ($q) => $q->successful()])
            ->get()
            ->filter(fn (FormationEnrollment $enrollment): bool => $enrollment->accessAssessment()['granted'])
            ->pluck('formation_id')
            ->unique()
            ->values()
            ->all();

        if ($accessibleFormationIds === []) {
            return response()->json(['data' => []]);
        }

        $sessions = VideoSession::query()
            ->whereIn('formation_id', $accessibleFormationIds)
            ->where('is_active', true)
            ->when($formationFilter !== null, fn ($q) => $q->where('formation_id', $formationFilter))
            ->with('formation:id,title')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->map(fn (VideoSession $session): array => [
                'id' => $session->id,
                'formation_id' => $session->formation_id,
                'formation_title' => $session->formation?->title ?? 'Formation EDC',
                'title' => $session->title,
                'description' => $session->description,
                'platform' => $session->platform,
                'platform_label' => $session->platformLabel(),
                'meeting_url' => $session->meeting_url,
                'scheduled_at' => $session->scheduled_at?->toIso8601String(),
                'duration_minutes' => $session->duration_minutes,
                'is_live' => $session->isLive(),
                'is_past' => $session->isPast(),
            ]);

        return response()->json(['data' => $sessions]);
    }
}
