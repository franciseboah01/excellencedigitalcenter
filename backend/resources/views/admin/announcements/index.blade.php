@extends('admin.layout')

@section('title', 'Actualités & Notifications · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Actualités &amp; Notifications</h1>
            <p class="muted">Publiez des actualités, envoyez des notifications et échangez par message avec les clients.</p>
        </div>
    </div>

    <nav class="tabs" aria-label="Onglets actualités, notifications et messages">
        <a
            class="tab-link {{ $activeTab === 'actualites' ? 'active' : '' }}"
            href="{{ route('admin.announcements.index', ['tab' => 'actualites']) }}"
        >
            Actualités
        </a>
        <a
            class="tab-link {{ $activeTab === 'notifications' ? 'active' : '' }}"
            href="{{ route('admin.announcements.index', ['tab' => 'notifications']) }}"
        >
            Notifications
        </a>
        <a
            class="tab-link {{ $activeTab === 'messages' ? 'active' : '' }}"
            href="{{ route('admin.announcements.index', ['tab' => 'messages']) }}"
        >
            Messages
        </a>
    </nav>

    @if ($activeTab === 'actualites')
        <section class="card" style="margin-bottom: 20px;">
            <h2 style="margin-top: 0;">Publier une actualité</h2>
            <form method="post" action="{{ route('admin.announcements.store') }}">
                @csrf
                <div class="field">
                    <label for="announcement-title">Titre</label>
                    <input id="announcement-title" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="field">
                    <label for="announcement-type">Type</label>
                    <select id="announcement-type" name="type" required>
                        <option value="">---------------</option>
                        <option value="actualite" @selected(old('type') === 'actualite')>Actualité</option>
                        <option value="webinaire" @selected(old('type') === 'webinaire')>Webinaire / Événement</option>
                        <option value="offre" @selected(old('type') === 'offre')>Offre spéciale</option>
                    </select>
                </div>
                <div class="field">
                    <label for="announcement-body">Contenu</label>
                    <textarea id="announcement-body" name="body" required>{{ old('body') }}</textarea>
                </div>
                <div class="field">
                    <label for="announcement-url">Lien cliquable (facultatif, ex. lien webinaire)</label>
                    <input id="announcement-url" name="action_url" type="url" value="{{ old('action_url') }}" placeholder="https://...">
                </div>
                <div class="field">
                    <input type="hidden" name="notify_clients" value="0">
                    <label>
                        <input type="checkbox" name="notify_clients" value="1" checked>
                        Envoyer également une notification à tous les clients
                    </label>
                </div>
                <button type="submit">Publier l’actualité</button>
            </form>
        </section>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Type</th>
                        <th>Contenu</th>
                        <th>Lien</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $item)
                        <tr>
                            <td><strong>{{ $item->title }}</strong></td>
                            <td><span class="badge">{{ ucfirst($item->type) }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($item->body, 110) }}</td>
                            <td>
                                @if ($item->action_url)
                                    <a href="{{ $item->action_url }}" target="_blank" rel="noopener noreferrer">Ouvrir</a>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>{{ ($item->published_at ?? $item->created_at)?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                <form
                                    method="post"
                                    action="{{ route('admin.announcements.destroy', $item) }}"
                                    class="inline"
                                    data-confirm="Voulez-vous vraiment supprimer cette actualité ?"
                                    data-confirm-title="Supprimer l’actualité ?"
                                    data-confirm-button="Supprimer"
                                    data-confirm-variant="danger"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="danger" type="submit">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Aucune actualité publiée pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $announcements->links() }}</div>
    @elseif ($activeTab === 'notifications')
        <section class="card" style="margin-bottom: 20px;">
            <h2 style="margin-top: 0;">Envoyer une notification</h2>
            <form method="post" action="{{ route('admin.announcements.notifications.send') }}">
                @csrf
                <div class="field">
                    <label for="notif-target">Destinataire</label>
                    <select id="notif-target" name="target" required>
                        <option value="">---------------</option>
                        <option value="all" @selected(old('target') === 'all')>Tous les clients</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected((string) old('target') === (string) $client->id)>
                                {{ $client->name }} ({{ $client->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="notif-title">Titre</label>
                    <input id="notif-title" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="field">
                    <label for="notif-body">Message</label>
                    <textarea id="notif-body" name="body" required>{{ old('body') }}</textarea>
                </div>
                <div class="field">
                    <label for="notif-url">Lien cliquable (facultatif, ex. lien webinaire)</label>
                    <input id="notif-url" name="action_url" type="url" value="{{ old('action_url') }}" placeholder="https://...">
                </div>
                <button type="submit">Envoyer la notification</button>
            </form>
        </section>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Destinataire</th>
                        <th>Catégorie</th>
                        <th>Titre</th>
                        <th>Message</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notif)
                        <tr>
                            <td>{{ $notif->user ? $notif->user->name.' ('.$notif->user->email.')' : 'Tous les clients' }}</td>
                            <td><span class="badge">{{ ucfirst($notif->category) }}</span></td>
                            <td><strong>{{ $notif->title }}</strong></td>
                            <td>{{ \Illuminate\Support\Str::limit($notif->body, 120) }}</td>
                            <td>{{ $notif->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Aucune notification envoyée pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $notifications->links() }}</div>
    @else
        <div class="grid" style="grid-template-columns: minmax(240px, 310px) 1fr; align-items: start;">
            <section class="card">
                <h2 style="margin-top: 0;">Conversations</h2>
                @if ($conversations->isEmpty())
                    <p class="muted">Aucune discussion pour le moment. Sélectionnez un client à droite pour démarrer un échange.</p>
                @else
                    <div class="sidebar-nav">
                        @foreach ($conversations as $convClient)
                            <a
                                class="sidebar-link {{ $selectedClient?->id === $convClient->id ? 'current' : '' }}"
                                href="{{ route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $convClient->id]) }}"
                            >
                                <strong>{{ $convClient->name }}</strong><br>
                                <span style="font-size: .82rem; opacity: .8;">{{ $convClient->email }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card">
                <h2 style="margin-top: 0;">
                    {{ $selectedClient ? 'Discussion avec '.$selectedClient->name : 'Écrire à un client' }}
                </h2>

                @if ($selectedClient)
                    <div style="display: flex; flex-direction: column; gap: 10px; max-height: 360px; overflow-y: auto; margin-bottom: 18px; padding: 12px; background: #10101d; border-radius: 10px; border: 1px solid #34344d;">
                        @forelse ($threadMessages as $msg)
                            <div style="align-self: {{ $msg->is_from_admin ? 'flex-end' : 'flex-start' }}; max-width: 82%; padding: 10px 14px; border-radius: 12px; background: {{ $msg->is_from_admin ? '#6c63ff' : '#262642' }}; color: #fff;">
                                <div style="white-space: pre-wrap;">{{ $msg->body }}</div>
                                <div style="font-size: .75rem; opacity: .75; margin-top: 4px;">
                                    {{ $msg->is_from_admin ? 'EDC' : $selectedClient->name }} · {{ $msg->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        @empty
                            <p class="muted" style="margin: 0;">Aucun message dans cette conversation.</p>
                        @endforelse
                    </div>
                @endif

                <form method="post" action="{{ route('admin.announcements.messages.send') }}">
                    @csrf
                    <div class="field">
                        <label for="message-client">Client</label>
                        <select id="message-client" name="client_id" required>
                            <option value="">---------------</option>
                            @foreach ($clients as $client)
                                <option
                                    value="{{ $client->id }}"
                                    @selected((int) old('client_id', $selectedClient?->id) === $client->id)
                                >
                                    {{ $client->name }} ({{ $client->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="message-body">Message</label>
                        <textarea id="message-body" name="body" required placeholder="Écrivez votre réponse ou votre message...">{{ old('body') }}</textarea>
                    </div>
                    <button type="submit">Envoyer le message</button>
                </form>
            </section>
        </div>
    @endif
@endsection
