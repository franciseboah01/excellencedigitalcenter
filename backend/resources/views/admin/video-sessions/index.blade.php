@extends('admin.layout')

@section('title', 'Visioconférences · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Visioconférences</h1>
            <p class="muted">Planifiez les séances en direct (Google Meet, Zoom, Jitsi) pour vos formations.</p>
        </div>
        <a class="button" href="{{ route('admin.video-sessions.create', $selectedFormationId ? ['formation_id' => $selectedFormationId] : []) }}">
            Ajouter
        </a>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="filter-visio-search">Rechercher</label>
                <input id="filter-visio-search" name="search" value="{{ $search }}" placeholder="Titre de la séance...">
            </div>
            <div>
                <label for="filter-visio-formation">Formation</label>
                <select id="filter-visio-formation" name="formation_id">
                    <option value="">---------------</option>
                    @foreach ($formations as $formation)
                        <option value="{{ $formation->id }}" @selected($selectedFormationId === $formation->id)>
                            {{ $formation->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-visio-state">Statut</label>
                <select id="filter-visio-state" name="state">
                    <option value="">---------------</option>
                    <option value="upcoming" @selected($selectedState === 'upcoming')>À venir / En cours</option>
                    <option value="past" @selected($selectedState === 'past')>Terminées</option>
                    <option value="inactive" @selected($selectedState === 'inactive')>Inactives</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($search !== '' || $selectedFormationId !== null || $selectedState !== '')
                    <a class="button secondary" href="{{ route('admin.video-sessions.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    @if ($sessions->isEmpty())
        <div class="card">Aucune séance de visioconférence planifiée pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; heure</th>
                        <th>Formation</th>
                        <th>Séance</th>
                        <th>Plateforme</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sessions as $session)
                        <tr>
                            <td style="white-space: nowrap;">
                                <strong>{{ $session->scheduled_at?->format('d/m/Y H:i') ?? '—' }}</strong><br>
                                <span class="muted" style="font-size: .82rem;">{{ $session->duration_minutes }} min</span>
                            </td>
                            <td>{{ $session->formation?->title ?? '—' }}</td>
                            <td>
                                <strong>{{ $session->title }}</strong>
                                @if ($session->description)
                                    <div class="muted" style="font-size: .85rem; margin-top: 3px;">
                                        {{ \Illuminate\Support\Str::limit($session->description, 90) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge">{{ $session->platformLabel() }}</span><br>
                                <a href="{{ $session->meeting_url }}" target="_blank" rel="noopener noreferrer" style="font-size: .82rem;">Ouvrir le lien</a>
                            </td>
                            <td>
                                @if (! $session->is_active)
                                    <span class="badge inactive">Inactive</span>
                                @elseif ($session->isLive())
                                    <span class="badge active">En direct</span>
                                @elseif ($session->isPast())
                                    <span class="badge">Terminée</span>
                                @else
                                    <span class="badge active">À venir</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route('admin.video-sessions.edit', $session) }}">Modifier</a>
                                    <form
                                        method="post"
                                        action="{{ route('admin.video-sessions.destroy', $session) }}"
                                        class="inline"
                                        data-confirm="Voulez-vous vraiment supprimer cette séance de visioconférence ?"
                                        data-confirm-title="Supprimer la séance ?"
                                        data-confirm-button="Supprimer"
                                        data-confirm-variant="danger"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="danger" type="submit">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $sessions->links() }}</div>
    @endif
@endsection
