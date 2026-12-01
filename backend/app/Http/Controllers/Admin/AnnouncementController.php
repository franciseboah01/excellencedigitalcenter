<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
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
        if (! in_array($activeTab, ['actualites', 'notifications'], true)) {
            $activeTab = 'actualites';
        }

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
            'notify_clients' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Le titre de l’actualité est obligatoire.',
            'type.required' => 'Sélectionnez un type d’actualité.',
            'body.required' => 'Le contenu est obligatoire.',
        ]);

        $announcement = Announcement::create([
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'body' => trim($validated['body']),
            'is_published' => true,
            'published_at' => now(),
        ]);

        if ((bool) ($validated['notify_clients'] ?? true)) {
            $dispatcher->notifyAll(
                $announcement->title,
                $announcement->body,
                'annonce',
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
        ], [
            'target.required' => 'Choisissez un destinataire.',
            'title.required' => 'Le titre de la notification est obligatoire.',
            'body.required' => 'Le message est obligatoire.',
        ]);

        if ($validated['target'] === 'all') {
            $dispatcher->notifyAll(
                trim($validated['title']),
                trim($validated['body']),
                'general',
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
            );
        }

        return redirect()
            ->route('admin.announcements.index', ['tab' => 'notifications'])
            ->with('success', 'La notification a été envoyée.');
    }
}
