@extends('admin.layout')

@section('title', 'Actualités & Notifications · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Actualités &amp; Notifications</h1>
            <p class="muted">Publiez des actualités, envoyez des notifications ciblées et échangez par message avec les clients.</p>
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
            @if (($adminBadges['messages'] ?? 0) > 0)
                <span class="nav-badge" style="margin-left: 6px;">{{ $adminBadges['messages'] }}</span>
            @endif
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
                    <label for="announcement-expires">Date d’expiration dans l’app (facultatif — reste conservée en base)</label>
                    <input id="announcement-expires" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}">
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

        <form method="get" class="card" style="margin-bottom: 16px;">
            <input type="hidden" name="tab" value="actualites">
            <div class="grid" style="align-items: end;">
                <div>
                    <label for="filter-news-search">Rechercher</label>
                    <input id="filter-news-search" name="search" value="{{ $search ?? '' }}" placeholder="Titre de l’actualité...">
                </div>
                <div>
                    <label for="filter-news-type">Type</label>
                    <select id="filter-news-type" name="type">
                        <option value="">---------------</option>
                        <option value="actualite" @selected(($selectedType ?? '') === 'actualite')>Actualité</option>
                        <option value="offre" @selected(($selectedType ?? '') === 'offre')>Offre</option>
                        <option value="formation" @selected(($selectedType ?? '') === 'formation')>Formation</option>
                    </select>
                </div>
                <div>
                    <label for="filter-news-state">Expiration</label>
                    <select id="filter-news-state" name="state">
                        <option value="">---------------</option>
                        <option value="active" @selected(($selectedState ?? '') === 'active')>Active (visible dans l’app)</option>
                        <option value="expired" @selected(($selectedState ?? '') === 'expired')>Expirée (masquée de l’app)</option>
                    </select>
                </div>
                <div class="actions">
                    <button type="submit">Filtrer</button>
                    @if (($search ?? '') !== '' || ($selectedType ?? '') !== '' || ($selectedState ?? '') !== '')
                        <a class="button secondary" href="{{ route('admin.announcements.index', ['tab' => 'actualites']) }}">Réinitialiser</a>
                    @endif
                </div>
            </div>
        </form>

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
                            <td>
                                {{ ($item->published_at ?? $item->created_at)?->format('d/m/Y H:i') ?? '—' }}
                                @if ($item->expires_at)
                                    <div style="margin-top: 4px; font-size: .8rem;" class="{{ $item->expires_at->isPast() ? 'error' : 'muted' }}">
                                        {{ $item->expires_at->isPast() ? 'Expirée le ' : 'Expire le ' }}{{ $item->expires_at->format('d/m/Y H:i') }}
                                    </div>
                                @endif
                            </td>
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
                    <label for="notif-target-type">Filtre / Destinataires</label>
                    <select id="notif-target-type" name="target_type" required>
                        <option value="">---------------</option>
                        <option value="all" @selected(old('target_type') === 'all')>Tous les clients</option>
                        <option value="client" @selected(old('target_type') === 'client')>Un client spécifique</option>
                        <option value="formation" @selected(old('target_type') === 'formation')>Clients inscrits à une formation spécifique</option>
                        <option value="service" @selected(old('target_type') === 'service')>Clients ayant demandé un service spécifique</option>
                        <option value="approved_enrollments" @selected(old('target_type') === 'approved_enrollments')>Tous les clients ayant une inscription validée</option>
                        <option value="pending_enrollments" @selected(old('target_type') === 'pending_enrollments')>Tous les clients ayant une inscription en attente</option>
                        <option value="service_requesters" @selected(old('target_type') === 'service_requesters')>Tous les clients ayant soumis une demande de service</option>
                    </select>
                </div>

                <div class="field" id="target-client-group" style="display: none;">
                    <label for="notif-client-id">Choisir le client</label>
                    <select id="notif-client-id" name="client_id">
                        <option value="">---------------</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected((string) old('client_id') === (string) $client->id)>
                                {{ $client->name }} ({{ $client->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="target-formation-group" style="display: none;">
                    <div class="field">
                        <label for="notif-formation-id">Choisir la formation</label>
                        <select id="notif-formation-id" name="formation_id">
                            <option value="">---------------</option>
                            @foreach ($formations as $formation)
                                <option value="{{ $formation->id }}" @selected((string) old('formation_id') === (string) $formation->id)>
                                    {{ $formation->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="notif-enrollment-status">Statut d’inscription (facultatif)</label>
                        <select id="notif-enrollment-status" name="enrollment_status">
                            <option value="">---------------</option>
                            <option value="validee" @selected(old('enrollment_status') === 'validee')>Validées uniquement</option>
                            <option value="en_attente" @selected(old('enrollment_status') === 'en_attente')>En attente uniquement</option>
                        </select>
                    </div>
                </div>

                <div id="target-service-group" style="display: none;">
                    <div class="field">
                        <label for="notif-service-id">Choisir le service</label>
                        <select id="notif-service-id" name="service_id">
                            <option value="">---------------</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>
                                    {{ $service->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="notif-request-status">Statut de la demande (facultatif)</label>
                        <select id="notif-request-status" name="request_status">
                            <option value="">---------------</option>
                            <option value="en_attente" @selected(old('request_status') === 'en_attente')>En attente</option>
                            <option value="en_cours" @selected(old('request_status') === 'en_cours')>En cours</option>
                            <option value="termine" @selected(old('request_status') === 'termine')>Terminées</option>
                        </select>
                    </div>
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
                <div class="field">
                    <label for="notif-expires">Date d’expiration dans l’app (facultatif — reste conservée en base)</label>
                    <input id="notif-expires" name="expires_at" type="datetime-local" value="{{ old('expires_at') }}">
                </div>
                <button type="submit">Envoyer la notification</button>
            </form>
        </section>

        <script nonce="{{ $cspNonce ?? '' }}">
            (function () {
                const targetSelect = document.getElementById('notif-target-type');
                const clientGroup = document.getElementById('target-client-group');
                const formationGroup = document.getElementById('target-formation-group');
                const serviceGroup = document.getElementById('target-service-group');
                const clientInput = document.getElementById('notif-client-id');
                const formationInput = document.getElementById('notif-formation-id');
                const serviceInput = document.getElementById('notif-service-id');

                function syncTargetGroups() {
                    const value = targetSelect.value;
                    clientGroup.style.display = value === 'client' ? 'block' : 'none';
                    formationGroup.style.display = value === 'formation' ? 'block' : 'none';
                    serviceGroup.style.display = value === 'service' ? 'block' : 'none';

                    clientInput.required = value === 'client';
                    formationInput.required = value === 'formation';
                    serviceInput.required = value === 'service';
                }

                targetSelect.addEventListener('change', syncTargetGroups);
                syncTargetGroups();
            })();
        </script>

        <form method="get" class="card" style="margin-bottom: 16px;">
            <input type="hidden" name="tab" value="notifications">
            <div class="grid" style="align-items: end;">
                <div>
                    <label for="filter-notif-search">Rechercher</label>
                    <input id="filter-notif-search" name="search" value="{{ $search ?? '' }}" placeholder="Titre ou client...">
                </div>
                <div>
                    <label for="filter-notif-type">Catégorie</label>
                    <select id="filter-notif-type" name="type">
                        <option value="">---------------</option>
                        <option value="general" @selected(($selectedType ?? '') === 'general')>Général</option>
                        <option value="formation" @selected(($selectedType ?? '') === 'formation')>Formation</option>
                        <option value="service" @selected(($selectedType ?? '') === 'service')>Service</option>
                        <option value="paiement" @selected(($selectedType ?? '') === 'paiement')>Paiement</option>
                        <option value="demande" @selected(($selectedType ?? '') === 'demande')>Demande</option>
                        <option value="inscription" @selected(($selectedType ?? '') === 'inscription')>Inscription</option>
                    </select>
                </div>
                <div>
                    <label for="filter-notif-state">Expiration</label>
                    <select id="filter-notif-state" name="state">
                        <option value="">---------------</option>
                        <option value="active" @selected(($selectedState ?? '') === 'active')>Active</option>
                        <option value="expired" @selected(($selectedState ?? '') === 'expired')>Expirée</option>
                    </select>
                </div>
                <div class="actions">
                    <button type="submit">Filtrer</button>
                    @if (($search ?? '') !== '' || ($selectedType ?? '') !== '' || ($selectedState ?? '') !== '')
                        <a class="button secondary" href="{{ route('admin.announcements.index', ['tab' => 'notifications']) }}">Réinitialiser</a>
                    @endif
                </div>
            </div>
        </form>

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
        <style nonce="{{ $cspNonce ?? '' }}">
            .admin-chat-shell {
                padding: 0;
                overflow: hidden;
                display: grid;
                grid-template-columns: minmax(240px, 300px) 1fr;
                min-height: 540px;
            }
            .admin-chat-sidebar {
                border-right: 1px solid #34344d;
                display: flex;
                flex-direction: column;
                background: #161629;
                min-width: 0;
            }
            .admin-chat-main {
                display: flex;
                flex-direction: column;
                min-width: 0;
                background: #10101d;
            }
            .admin-chat-back { display: none; }
            @media (max-width: 780px) {
                .admin-chat-shell {
                    grid-template-columns: 1fr;
                    min-height: 460px;
                }
                .admin-chat-sidebar {
                    border-right: 0;
                    border-bottom: 1px solid #34344d;
                }
                .admin-chat-shell.has-active-pane .admin-chat-sidebar {
                    display: none;
                }
                .admin-chat-shell:not(.has-active-pane) .admin-chat-main {
                    display: none;
                }
                .admin-chat-back {
                    display: inline-flex;
                    align-items: center;
                }
            }
        </style>
        <div class="card admin-chat-shell {{ ($selectedClient || $isNewMessage) ? 'has-active-pane' : '' }}">
            {{-- Liste des conversations façon WhatsApp --}}
            <div class="admin-chat-sidebar">
                <div style="padding: 16px; border-bottom: 1px solid #34344d; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <strong style="font-size: 1.02rem;">Discussions</strong>
                    <a
                        class="button"
                        style="padding: 7px 11px; font-size: .85rem;"
                        href="{{ route('admin.announcements.index', ['tab' => 'messages', 'new' => 1]) }}"
                    >
                        + Nouveau
                    </a>
                </div>

                <div style="flex: 1; overflow-y: auto; padding: 8px;">
                    @forelse ($conversations as $convClient)
                        @php($lastMsg = $latestMessages->get($convClient->id))
                        @php($isCurrent = $selectedClient?->id === $convClient->id)
                        <a
                            href="{{ route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $convClient->id]) }}"
                            style="display: flex; align-items: center; gap: 11px; padding: 11px 12px; border-radius: 10px; margin-bottom: 4px; background: {{ $isCurrent ? '#6c63ff' : 'transparent' }}; color: #fff;"
                        >
                            <span style="width: 38px; height: 38px; border-radius: 50%; background: {{ $isCurrent ? 'rgba(255,255,255,0.22)' : '#2d2d4e' }}; display: grid; place-items: center; font-weight: 700; flex-shrink: 0;">
                                {{ mb_strtoupper(mb_substr($convClient->name, 0, 1)) }}
                            </span>
                            <span style="min-width: 0; flex: 1;">
                                <span style="display: flex; justify-content: space-between; gap: 6px; align-items: baseline;">
                                    <strong style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $convClient->name }}</strong>
                                    @if ($lastMsg?->created_at)
                                        <span style="font-size: .72rem; opacity: .75; flex-shrink: 0;">{{ $lastMsg->created_at->format('d/m H:i') }}</span>
                                    @endif
                                </span>
                                <span style="display: block; font-size: .82rem; opacity: .82; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                                    {{ $lastMsg ? ($lastMsg->is_from_admin ? 'Vous : ' : '').\Illuminate\Support\Str::limit($lastMsg->body, 42) : $convClient->email }}
                                </span>
                            </span>
                        </a>
                    @empty
                        <p class="muted" style="padding: 16px; margin: 0; font-size: .9rem;">
                            Aucune discussion pour le moment. Cliquez sur <strong>+ Nouveau</strong> pour écrire à un client.
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Zone de conversation active OU Nouveau message --}}
            <div class="admin-chat-main">
                @if ($selectedClient)
                    <div style="padding: 14px 18px; background: #1a1a2e; border-bottom: 1px solid #34344d; display: flex; align-items: center; gap: 12px;">
                        <a
                            href="{{ route('admin.announcements.index', ['tab' => 'messages']) }}"
                            class="button secondary admin-chat-back"
                            style="padding: 6px 10px; font-size: .82rem;"
                        >
                            ← Discussions
                        </a>
                        <span style="width: 40px; height: 40px; border-radius: 50%; background: #6c63ff; display: grid; place-items: center; font-weight: 800; color: #fff; flex-shrink: 0;">
                            {{ mb_strtoupper(mb_substr($selectedClient->name, 0, 1)) }}
                        </span>
                        <div>
                            <div style="font-weight: 700;">{{ $selectedClient->name }}</div>
                            <div class="muted" style="font-size: .83rem;">{{ $selectedClient->email }}</div>
                        </div>
                    </div>

                    <div id="admin-chat-scroll" style="flex: 1; padding: 18px; display: flex; flex-direction: column; gap: 10px; overflow-y: auto; max-height: 410px;">
                        @forelse ($threadMessages as $msg)
                            <div style="align-self: {{ $msg->is_from_admin ? 'flex-end' : 'flex-start' }}; max-width: 78%; padding: 10px 14px; border-radius: {{ $msg->is_from_admin ? '14px 14px 4px 14px' : '14px 14px 14px 4px' }}; background: {{ $msg->is_from_admin ? '#6c63ff' : '#24243e' }}; color: #fff;">
                                <div style="white-space: pre-wrap; line-height: 1.45;">{{ $msg->body }}</div>
                                <div style="font-size: .72rem; opacity: .75; margin-top: 5px; text-align: right;">
                                    {{ $msg->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        @empty
                            <p class="muted" style="margin: auto; text-align: center;">Démarrez la conversation avec {{ $selectedClient->name }}.</p>
                        @endforelse
                    </div>

                    <form method="post" action="{{ route('admin.announcements.messages.send') }}" style="padding: 12px 16px; background: #1a1a2e; border-top: 1px solid #34344d; display: flex; gap: 10px; align-items: flex-end;">
                        @csrf
                        <input type="hidden" name="client_id" value="{{ $selectedClient->id }}">
                        <textarea
                            name="body"
                            rows="1"
                            required
                            placeholder="Tapez votre message..."
                            style="min-height: 44px; max-height: 120px; flex: 1; resize: vertical;"
                        >{{ old('body') }}</textarea>
                        <button type="submit" style="height: 44px; padding: 0 18px;">Envoyer</button>
                    </form>

                    <script nonce="{{ $cspNonce ?? '' }}">
                        (function () {
                            const scrollBox = document.getElementById('admin-chat-scroll');
                            if (scrollBox) {
                                scrollBox.scrollTop = scrollBox.scrollHeight;
                            }
                        })();
                    </script>
                @elseif ($isNewMessage)
                    <div style="padding: 22px;">
                        <h2 style="margin-top: 0;">Nouveau message</h2>
                        <p class="muted">Choisissez un client pour démarrer une nouvelle conversation.</p>
                        <form method="post" action="{{ route('admin.announcements.messages.send') }}">
                            @csrf
                            <div class="field">
                                <label for="new-message-client">Client</label>
                                <select id="new-message-client" name="client_id" required>
                                    <option value="">---------------</option>
                                    @foreach ($clients as $client)
                                        <option value="{{ $client->id }}" @selected((string) old('client_id') === (string) $client->id)>
                                            {{ $client->name }} ({{ $client->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="new-message-body">Message</label>
                                <textarea id="new-message-body" name="body" required placeholder="Écrivez votre message...">{{ old('body') }}</textarea>
                            </div>
                            <div class="actions">
                                <button type="submit">Envoyer</button>
                                <a class="button secondary" href="{{ route('admin.announcements.index', ['tab' => 'messages']) }}">Annuler</a>
                            </div>
                        </form>
                    </div>
                @else
                    <div style="margin: auto; text-align: center; padding: 32px; max-width: 380px;">
                        <h2 style="margin-top: 0;">Messagerie EDC</h2>
                        <p class="muted">Sélectionnez une discussion à gauche pour répondre à un client, ou démarrez un nouvel échange.</p>
                        <a class="button" href="{{ route('admin.announcements.index', ['tab' => 'messages', 'new' => 1]) }}">
                            + Nouveau message
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection
