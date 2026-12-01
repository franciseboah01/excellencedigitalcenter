<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\ClientMessage;
use App\Models\ClientNotification;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $selectedClientId = $request->integer('client_id') ?: null;
        $selectedClient = $selectedClientId !== null
            ? User::query()->whereKey($selectedClientId)->where('role', 'client')->first()
            : null;

        $threadMessages = $selectedClient !== null
            ? ClientMessage::query()
                ->where('user_id', $selectedClient->id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
            : collect();

        $conversationClientIds = ClientMessage::query()
            ->select('user_id')
            ->distinct()
            ->pluck('user_id');

        $conversations = User::query()
            ->whereIn('id', $conversationClientIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.announcements.index', [
            'activeTab' => $activeTab,
            'announcements' => Announcement::query()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'actualites_page')
                ->withQueryString(),
            'notifications' => ClientNotification::query()
                ->with('user:id,name,email')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'notifications_page')
                ->withQueryString(),
            'clients' => User::query()
                ->where('role', 'client')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'conversations' => $conversations,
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
            'notify_clients' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Le titre de l’actualité est obligatoire.',
            'type.required' => 'Sélectionnez un type d’actualité.',
            'body.required' => 'Le contenu est obligatoire.',
            'action_url.url' => 'Saisissez un lien valide commençant par http:// ou https://.',
        ]);

        $actionUrl = filled($validated['action_url'] ?? null) ? trim((string) $validated['action_url']) : null;

        $announcement = Announcement::create([
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'body' => trim($validated['body']),
            'action_url' => $actionUrl,
            'is_published' => true,
            'published_at' => now(),
        ]);

        if ((bool) ($validated['notify_clients'] ?? true)) {
            $dispatcher->notifyAll(
                $announcement->title,
                $announcement->body,
                'annonce',
                $actionUrl,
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
            'target' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'action_url' => ['nullable', 'url:http,https', 'max:2048'],
        ], [
            'target.required' => 'Choisissez un destinataire.',
            'title.required' => 'Le titre de la notification est obligatoire.',
            'body.required' => 'Le message est obligatoire.',
            'action_url.url' => 'Saisissez un lien valide commençant par http:// ou https://.',
        ]);

        $actionUrl = filled($validated['action_url'] ?? null) ? trim((string) $validated['action_url']) : null;

        if ($validated['target'] === 'all') {
            $dispatcher->notifyAll(
                trim($validated['title']),
                trim($validated['body']),
                'general',
                $actionUrl,
            );
        } else {
            $user = User::query()->whereKey((int) $validated['target'])->first();
            if (! $user) {
                return back()
                    ->withInput()
                    ->withErrors(['target' => 'Destinataire introuvable.']);
            }

            $dispatcher->notifyUser(
                $user,
                trim($validated['title']),
                trim($validated['body']),
                'general',
                $actionUrl,
            );
        }

        return redirect()
            ->route('admin.announcements.index', ['tab' => 'notifications'])
            ->with('success', 'La notification a été envoyée.');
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
            ->with('success', 'Le message a été envoyé au client.');
    }
}
