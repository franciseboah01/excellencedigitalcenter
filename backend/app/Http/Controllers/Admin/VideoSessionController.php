<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\VideoSession;
use App\Services\NotificationDispatcher;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VideoSessionController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $formationId = $request->integer('formation_id') ?: null;
        $state = $request->string('state')->trim()->toString();
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        $sessions = VideoSession::query()
            ->with('formation:id,title')
            ->when($assignedIds !== null, fn ($q) => $q->whereIn('formation_id', $assignedIds))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', SqlSearch::containsPattern($search)))
            ->when($formationId !== null, fn ($q) => $q->where('formation_id', $formationId))
            ->when($state === 'upcoming', fn ($q) => $q->where('is_active', true)->where('scheduled_at', '>=', now()->subHour()))
            ->when($state === 'past', fn ($q) => $q->where('scheduled_at', '<', now()->subHour()))
            ->when($state === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.video-sessions.index', [
            'sessions' => $sessions,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'platforms' => VideoSession::PLATFORM_LABELS,
            'search' => $search,
            'selectedFormationId' => $formationId,
            'selectedState' => $state,
        ]);
    }

    public function create(Request $request): View
    {
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        return view('admin.video-sessions.form', [
            'session' => null,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'platforms' => VideoSession::PLATFORM_LABELS,
            'defaultFormationId' => $request->integer('formation_id') ?: null,
        ]);
    }

    public function store(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $this->validateSession($request);
        $this->authorizeFormation($request, (int) $validated['formation_id']);

        $session = VideoSession::create([
            'formation_id' => (int) $validated['formation_id'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'platform' => $validated['platform'],
            'meeting_url' => trim($validated['meeting_url']),
            'scheduled_at' => Carbon::parse($validated['scheduled_at']),
            'duration_minutes' => (int) $validated['duration_minutes'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        if ($session->is_active) {
            $session->loadMissing('formation');
            $formattedDate = $session->scheduled_at->format('d/m/Y à H:i');
            $formationTitle = $session->formation?->title ?? 'votre formation';

            $enrollments = FormationEnrollment::query()
                ->where('formation_id', $session->formation_id)
                ->where('status', FormationEnrollment::STATUS_APPROVED)
                ->with(['user', 'formation.module', 'payments' => fn ($q) => $q->successful()])
                ->get();

            foreach ($enrollments as $enrollment) {
                if ($enrollment->user !== null && $enrollment->accessAssessment()['granted']) {
                    $dispatcher->notifyUser(
                        $enrollment->user,
                        'Nouvelle séance visio programmée',
                        "« {$session->title} » ({$formationTitle}) le {$formattedDate}.",
                        'formation',
                        $session->meeting_url,
                    );
                }
            }
        }

        AuditLog::record(
            $request,
            'video_session.created',
            AuditLog::CATEGORY_OPERATION,
            "Création de la séance visio « {$session->title} » ({$session->scheduled_at->format('d/m/Y H:i')}).",
            $session,
        );

        return redirect()
            ->route(
                $request->boolean('stay') ? 'admin.video-sessions.create' : 'admin.video-sessions.index',
                $request->boolean('stay') ? ['formation_id' => $validated['formation_id']] : [],
            )
            ->with('success', 'La séance de visioconférence a été créée.');
    }

    public function edit(Request $request, VideoSession $videoSession): View
    {
        $this->authorizeFormation($request, (int) $videoSession->formation_id);
        $assignedIds = $request->user()->isInstructor() ? $request->user()->assignedFormationIds() : null;

        return view('admin.video-sessions.form', [
            'session' => $videoSession,
            'formations' => Formation::query()
                ->when($assignedIds !== null, fn ($q) => $q->whereIn('id', $assignedIds))
                ->orderBy('title')
                ->get(['id', 'title']),
            'platforms' => VideoSession::PLATFORM_LABELS,
            'defaultFormationId' => $videoSession->formation_id,
        ]);
    }

    public function update(Request $request, VideoSession $videoSession): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $videoSession->formation_id);
        $validated = $this->validateSession($request);
        $this->authorizeFormation($request, (int) $validated['formation_id']);

        $videoSession->update([
            'formation_id' => (int) $validated['formation_id'],
            'title' => trim($validated['title']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'platform' => $validated['platform'],
            'meeting_url' => trim($validated['meeting_url']),
            'scheduled_at' => Carbon::parse($validated['scheduled_at']),
            'duration_minutes' => (int) $validated['duration_minutes'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        AuditLog::record(
            $request,
            'video_session.updated',
            AuditLog::CATEGORY_OPERATION,
            "Mise à jour de la séance visio « {$videoSession->title} ».",
            $videoSession,
        );

        return redirect()
            ->route('admin.video-sessions.index')
            ->with('success', 'La séance de visioconférence a été mise à jour.');
    }

    public function destroy(Request $request, VideoSession $videoSession): RedirectResponse
    {
        $this->authorizeFormation($request, (int) $videoSession->formation_id);
        $title = $videoSession->title;
        $videoSession->delete();

        AuditLog::record(
            $request,
            'video_session.deleted',
            AuditLog::CATEGORY_OPERATION,
            "Suppression de la séance visio « {$title} ».",
        );

        return redirect()
            ->route('admin.video-sessions.index')
            ->with('success', 'La séance de visioconférence a été supprimée.');
    }

    private function authorizeFormation(Request $request, int $formationId): void
    {
        if ($request->user()->isInstructor() && ! in_array($formationId, $request->user()->assignedFormationIds(), true)) {
            abort(403, 'Cette formation ne vous est pas assignée.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSession(Request $request): array
    {
        return $request->validate([
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'platform' => ['required', Rule::in(array_keys(VideoSession::PLATFORM_LABELS))],
            'meeting_url' => ['required', 'url:http,https', 'max:2048'],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:600'],
            'is_active' => ['required', 'boolean'],
        ], [
            'formation_id.required' => 'Sélectionnez une formation.',
            'title.required' => 'Indiquez le titre de la séance.',
            'meeting_url.required' => 'Indiquez le lien de la visioconférence.',
            'meeting_url.url' => 'Saisissez un lien valide commençant par https://.',
            'scheduled_at.required' => 'Indiquez la date et l’heure de la séance.',
        ]);
    }
}
