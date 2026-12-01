@extends('admin.layout')

@section('title', 'Actualités & Notifications · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Actualités & Notifications</h1>
            <p class="muted">Publiez des actualités visibles dans l’application mobile et envoyez des notifications aux clients.</p>
        </div>
    </div>

    <nav class="tabs" aria-label="Onglets actualités et notifications">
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
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $item)
                        <tr>
                            <td><strong>{{ $item->title }}</strong></td>
                            <td><span class="badge">{{ ucfirst($item->type) }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($item->body, 120) }}</td>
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
                        <tr><td colspan="5">Aucune actualité publiée pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $announcements->links() }}</div>
    @else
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
    @endif
@endsection
