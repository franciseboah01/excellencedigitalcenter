@extends('admin.layout')

@section('title', 'Cours & Ressources · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Cours &amp; Ressources</h1>
            <p class="muted">Gérez les leçons, supports PDF, vidéos et exercices protégés de chaque formation.</p>
        </div>
        <a class="button" href="{{ route('admin.courses.create', $selectedFormationId ? ['formation_id' => $selectedFormationId] : []) }}">
            Ajouter
        </a>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="filter-course-search">Rechercher</label>
                <input id="filter-course-search" name="search" value="{{ $search ?? '' }}" placeholder="Titre de la ressource...">
            </div>
            <div>
                <label for="filter-formation">Formation</label>
                <select id="filter-formation" name="formation_id">
                    <option value="">---------------</option>
                    @foreach ($formations as $formation)
                        <option value="{{ $formation->id }}" @selected($selectedFormationId === $formation->id)>
                            {{ $formation->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-section">Section</label>
                <select id="filter-section" name="section">
                    <option value="">---------------</option>
                    @foreach ($sectionLabels as $value => $label)
                        <option value="{{ $value }}" @selected(($selectedSection ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-course-status">État</label>
                <select id="filter-course-status" name="status">
                    <option value="">---------------</option>
                    <option value="active" @selected(($selectedStatus ?? '') === 'active')>Actif</option>
                    <option value="inactive" @selected(($selectedStatus ?? '') === 'inactive')>Inactif</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($selectedFormationId !== null || ($selectedSection ?? '') !== '' || ($selectedStatus ?? '') !== '' || ($search ?? '') !== '')
                    <a class="button secondary" href="{{ route('admin.courses.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    @if ($resources->isEmpty())
        <div class="card">Aucune ressource pédagogique enregistrée pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Formation</th>
                        <th>Section</th>
                        <th>Titre</th>
                        <th>Durée</th>
                        <th>Support</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($resources as $item)
                        <tr>
                            <td>{{ $item->formation?->title ?? '—' }}</td>
                            <td><span class="badge">{{ $sectionLabels[$item->section] ?? $item->section }}</span></td>
                            <td>
                                <strong>{{ $item->title }}</strong>
                                @if ($item->description)
                                    <div class="muted" style="font-size: .85rem; margin-top: 3px;">
                                        {{ \Illuminate\Support\Str::limit($item->description, 90) }}
                                    </div>
                                @endif
                            </td>
                            <td>{{ $item->duration ?? '—' }}</td>
                            <td>
                                <div class="actions">
                                    @if ($item->hasVideo())
                                        <a href="{{ route('admin.courses.preview', $item) }}">
                                            Lire la vidéo ({{ ucfirst($item->video_provider) }})
                                        </a>
                                    @endif
                                    @if ($item->file_path)
                                        <a href="{{ route('admin.courses.file', $item) }}" target="_blank" rel="noopener noreferrer">Fichier</a>
                                    @endif
                                    @if ($item->resource_url)
                                        <a href="{{ $item->resource_url }}" target="_blank" rel="noopener noreferrer">Lien</a>
                                    @endif
                                    @if (! $item->hasVideo() && ! $item->file_path && ! $item->resource_url)
                                        <span class="muted">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $item->is_active ? 'active' : 'inactive' }}">
                                    {{ $item->is_active ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route('admin.courses.edit', $item) }}">Modifier</a>
                                    <form
                                        method="post"
                                        action="{{ route('admin.courses.destroy', $item) }}"
                                        class="inline"
                                        data-confirm="Voulez-vous vraiment supprimer cette ressource pédagogique ? Cette action est irréversible."
                                        data-confirm-title="Supprimer la ressource ?"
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
        <div class="pagination">{{ $resources->links() }}</div>
    @endif
@endsection
