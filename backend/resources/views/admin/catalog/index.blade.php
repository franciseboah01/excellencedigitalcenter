@extends('admin.layout')

@section('title', $title.' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $title }}</h1>
            <p class="muted">Gestion du catalogue EDC.</p>
        </div>
        <a class="button" href="{{ route($routePrefix.'.create') }}">Ajouter</a>
    </div>

    @if (! empty($filters))
        <form method="get" class="card" style="margin-bottom: 18px;">
            <div class="grid" style="align-items: end;">
                @foreach ($filters as $filter)
                    <div>
                        <label for="filter-{{ $filter['name'] }}">{{ $filter['label'] }}</label>
                        @if (($filter['type'] ?? 'text') === 'select')
                            <select id="filter-{{ $filter['name'] }}" name="{{ $filter['name'] }}">
                                <option value="">---------------</option>
                                @foreach ($filter['options'] as $optValue => $optLabel)
                                    <option value="{{ $optValue }}" @selected((string) ($filter['value'] ?? '') === (string) $optValue)>
                                        {{ $optLabel }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input
                                id="filter-{{ $filter['name'] }}"
                                name="{{ $filter['name'] }}"
                                value="{{ $filter['value'] ?? '' }}"
                                placeholder="{{ $filter['placeholder'] ?? 'Rechercher...' }}"
                            >
                        @endif
                    </div>
                @endforeach
                <div class="actions">
                    <button type="submit">Filtrer</button>
                    @if ($hasActiveFilters ?? false)
                        <a class="button secondary" href="{{ route($routePrefix.'.index') }}">Réinitialiser</a>
                    @endif
                </div>
            </div>
        </form>
    @endif

    @if ($items->isEmpty())
        <div class="card">Aucun élément enregistré.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th>{{ $column['label'] }}</th>
                        @endforeach
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            @foreach ($columns as $column)
                                @php($value = data_get($item, $column['field']))
                                <td>
                                    @if (($column['format'] ?? null) === 'status')
                                        <span class="badge {{ $value ? 'active' : 'inactive' }}">
                                            {{ $value ? 'Actif' : 'Inactif' }}
                                        </span>
                                    @elseif (($column['format'] ?? null) === 'image')
                                        @php($thumbUrl = is_string($value) && trim($value) !== '' ? (str_starts_with(trim($value), 'http') ? trim($value) : (str_contains(trim($value), '/') ? \Illuminate\Support\Facades\Storage::disk('public')->url(trim($value)) : null)) : null)
                                        @if ($thumbUrl)
                                            <img src="{{ $thumbUrl }}" alt="Aperçu" style="width: 64px; height: 42px; object-fit: cover; border-radius: 8px; border: 1px solid #34344d; display: block;">
                                        @else
                                            <span class="muted">—</span>
                                        @endif
                                    @else
                                        {{ $value ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route($routePrefix.'.edit', $item) }}">Modifier</a>
                                    <form
                                        method="post"
                                        action="{{ route($routePrefix.'.destroy', $item) }}"
                                        class="inline"
                                        data-confirm="Voulez-vous vraiment supprimer cet élément ? Cette action est irréversible."
                                        data-confirm-title="Supprimer cet élément ?"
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
        <div class="pagination">{{ $items->links() }}</div>
    @endif
@endsection
