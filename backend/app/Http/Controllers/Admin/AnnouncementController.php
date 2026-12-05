<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\ClientMessage;
use App\Models\ClientNotification;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Support\SqlSearch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'actualites');
        if (! in_array($activeTab, ['actualites', 'notifications', 'messages'], true)) {
            $activeTab = 'actualites';
        }

        $isNewMessage = $request->boolean('new');
        $selectedClientId = $isNewMessage ? null : ($request->integer('client_id') ?: null);
        $selectedClient = $selectedClientId !== null
            ? User::query()->whereKey($selectedClientId)->where('role', 'client')->first()
            : null;

        if ($activeTab === 'messages' && $selectedClient !== null) {
            ClientMessage::query()
                ->where('user_id', $selectedClient->id)
                ->where('is_from_admin', false)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $threadMessages = $selectedClient !== null
            ? ClientMessage::query()
                ->where('user_id', $selectedClient->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
            : collect();

        $latestMessagePerClient = ClientMessage::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        $conversations = User::query()
            ->whereIn('id', $latestMessagePerClient->keys())
            ->get(['id', 'name', 'email'])
            ->sortByDesc(fn (User $client) => $latestMessagePerClient->get($client->id)?->created_at?->getTimestamp() ?? 0)
            ->values();

        $search = $request->string('search')->trim()->toString();
        $announcementType = $request->string('type')->trim()->toString();
        $announcementState = $request->string('state')->trim()->toString();

        return view('admin.announcements.index', [
            'activeTab' => $activeTab,
            'isNewMessage' => $isNewMessage,
            'search' => $search,
            'selectedType' => $announcementType,
            'selectedState' => $announcementState,
            'announcements' => Announcement::query()
                ->when($search !== '', fn ($q) => $q->where('title', 'like', SqlSearch::containsPattern($search)))
                ->when($announcementType !== '', fn ($q) => $q->where('type', $announcementType))
                ->when($announcementState === 'active', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('expires_at')->orWhere('expires_at', '>', now())))
                ->when($announcementState === 'expired', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'actualites_page')
                ->withQueryString(),
            'notifications' => ClientNotification::query()
                ->with('user:id,name,email')
                ->when($activeTab === 'notifications' && $search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('title', 'like', SqlSearch::containsPattern($search))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', SqlSearch::containsPattern($search))->orWhere('email', 'like', SqlSearch::containsPattern($search)));
                    });
                })
                ->when($activeTab === 'notifications' && $announcementType !== '', fn ($q) => $q->where('category', $announcementType))
                ->when($activeTab === 'notifications' && $announcementState === 'active', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('expires_at')->orWhere('expires_at', '>', now())))
                ->when($activeTab === 'notifications' && $announcementState === 'expired', fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', now()))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'notifications_page')
                ->withQueryString(),
            'clients' => User::query()
                ->where('role', 'client')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'formations' => Formation::query()
                ->orderBy('title')
                ->get(['id', 'title']),
            'services' => Service::query()
                ->orderBy('title')
                ->get(['id', 'title']),
            'conversations' => $conversations,
            'latestMessages' => $latestMessagePerClient,
            'selectedClient' => $selectedClient,
            'threadMessages' => $threadMessages,
        ]);
    }

    public function storeAnnouncement(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in([
                Announcement::TYPE_NEWS,
                Announcement::TYPE_WEBINAR,
                Announcement::TYPE_OFFER,
            ])],
            'body' => ['required', 'string', 'max:5000'],
            'action_url' => ['nullable', 'url:http,https', 'max:2048'],
            'expires_at' => ['nullable', 'date'],
            'notify_clients' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Le titre de l’actualité est obligatoire.',
            'type.required' => 'Sélectionnez un type d’actualité.',
            'body.required' => 'Le contenu est obligatoire.',
            'action_url.url' => 'Saisissez un lien valide commençant par http:// ou https://.',
        ]);

        $actionUrl = filled($validated['action_url'] ?? null) ? trim((string) $validated['action_url']) : null;
        $expiresAt = filled($validated['expires_at'] ?? null) ? Carbon::parse((string) $validated['expires_at']) : null;

        $announcement = Announcement::create([
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'body' => trim($validated['body']),
            'action_url' => $actionUrl,
            'is_published' => true,
            'published_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        if ((bool) ($validated['notify_clients'] ?? true)) {
            $dispatcher->notifyAll(
                $announcement->title,
                $announcement->body,
                'annonce',
                $actionUrl,
                $expiresAt,
            );
        }

        return redirect()
            ->route('admin.announcements.index', ['tab' => 'actualites'])
            ->with('success', 'L’actualité a été publiée.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()
            ->route('admin.announcements.index', ['tab' => 'actualites'])
            ->with('success', 'L’actualité a été supprimée.');
    }

    public function sendNotification(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', Rule::in([
                'all',
                'client',
                'formation',
                'service',
                'approved_enrollments',
                'pending_enrollments',
                'service_requesters',
            ])],
            'client_id' => ['nullable', 'integer', 'exists:users,id'],
            'formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'enrollment_status' => ['nullable', Rule::in([
                '',
                FormationEnrollment::STATUS_PENDING,
                FormationEnrollment::STATUS_APPROVED,
            ])],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'request_status' => ['nullable', Rule::in([
                '',
                ServiceRequest::STATUS_PENDING,
                ServiceRequest::STATUS_IN_PROGRESS,
                ServiceRequest::STATUS_COMPLETED,
            ])],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'action_url' => ['nullable', 'url:http,https', 'max:2048'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'target_type.required' => 'Choisissez une cible pour cette notification.',
            'title.required' => 'Le titre de la notification est obligatoire.',
            'body.required' => 'Le message est obligatoire.',
            'action_url.url' => 'Saisissez un lien valide commençant par http:// ou https://.',
        ]);

        $title = trim($validated['title']);
        $body = trim($validated['body']);
        $actionUrl = filled($validated['action_url'] ?? null) ? trim((string) $validated['action_url']) : null;
        $expiresAt = filled($validated['expires_at'] ?? null) ? Carbon::parse((string) $validated['expires_at']) : null;
        $targetType = $validated['target_type'];

        if ($targetType === 'all') {
            $dispatcher->notifyAll($title, $body, 'general', $actionUrl, $expiresAt, manualAdmin: true);

            return redirect()
                ->route('admin.announcements.index', ['tab' => 'notifications'])
                ->with('success', 'La notification a été envoyée à tous les clients.');
        }

        $recipients = match ($targetType) {
            'client' => $this->resolveSingleClient($validated['client_id'] ?? null),
            'formation' => $this->resolveFormationClients(
                $validated['formation_id'] ?? null,
                $validated['enrollment_status'] ?? null,
            ),
            'service' => $this->resolveServiceClients(
                $validated['service_id'] ?? null,
                $validated['request_status'] ?? null,
            ),
            'approved_enrollments' => User::query()
                ->where('role', 'client')
                ->whereHas('formationEnrollments', fn ($q) => $q->where('status', FormationEnrollment::STATUS_APPROVED))
                ->get(),
            'pending_enrollments' => User::query()
                ->where('role', 'client')
                ->whereHas('formationEnrollments', fn ($q) => $q->where('status', FormationEnrollment::STATUS_PENDING))
                ->get(),
            'service_requesters' => User::query()
                ->where('role', 'client')
                ->whereHas('serviceRequests')
                ->get(),
            default => collect(),
        };

        if ($recipients === null) {
            return back()
                ->withInput()
                ->withErrors(['target_type' => 'Sélectionnez l’élément précis correspondant à votre filtre.']);
        }

        if ($recipients->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['target_type' => 'Aucun client ne correspond à ce filtre pour le moment.']);
        }

        $category = match ($targetType) {
            'formation', 'approved_enrollments', 'pending_enrollments' => 'formation',
            'service', 'service_requesters' => 'service',
            default => 'general',
        };

        foreach ($recipients as $recipient) {
            $dispatcher->notifyUser($recipient, $title, $body, $category, $actionUrl, $expiresAt, manualAdmin: true);
        }

        $count = $recipients->count();

        return redirect()
            ->route('admin.announcements.index', ['tab' => 'notifications'])
            ->with('success', "La notification a été envoyée à {$count} client(s).");
    }

    public function sendMessage(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:users,id'],
            'body' => ['required', 'string', 'min:1', 'max:2000'],
        ], [
            'client_id.required' => 'Sélectionnez un client.',
            'body.required' => 'Saisissez un message.',
        ]);

        $client = User::query()->whereKey((int) $validated['client_id'])->where('role', 'client')->first();
        if (! $client) {
            return back()
                ->withInput()
                ->withErrors(['client_id' => 'Client introuvable.']);
        }

        $body = trim($validated['body']);

        ClientMessage::create([
            'user_id' => $client->id,
            'sender_id' => $request->user()->id,
            'is_from_admin' => true,
            'body' => $body,
        ]);

        $dispatcher->notifyUser(
            $client,
            'Nouveau message d’EDC',
            $body,
            'message',
        );

        return redirect()
            ->route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $client->id])
            ->with('success', 'Le message a été envoyé.');
    }

    /**
     * @return Collection<int, User>|null
     */
    private function resolveSingleClient(mixed $clientId)
    {
        if (! $clientId) {
            return null;
        }

        return User::query()->whereKey((int) $clientId)->get();
    }

    /**
     * @return Collection<int, User>|null
     */
    private function resolveFormationClients(mixed $formationId, ?string $status)
    {
        if (! $formationId) {
            return null;
        }

        return User::query()
            ->where('role', 'client')
            ->whereHas('formationEnrollments', function ($query) use ($formationId, $status): void {
                $query->where('formation_id', (int) $formationId);
                if ($status !== null && $status !== '') {
                    $query->where('status', $status);
                }
            })
            ->get();
    }

    /**
     * @return Collection<int, User>|null
     */
    private function resolveServiceClients(mixed $serviceId, ?string $status)
    {
        if (! $serviceId) {
            return null;
        }

        return User::query()
            ->where('role', 'client')
            ->whereHas('serviceRequests', function ($query) use ($serviceId, $status): void {
                $query->where('service_id', (int) $serviceId);
                if ($status !== null && $status !== '') {
                    $query->where('status', $status);
                }
            })
            ->get();
    }
}
