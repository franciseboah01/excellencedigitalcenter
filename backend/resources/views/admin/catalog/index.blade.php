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
