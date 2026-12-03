@extends('admin.layout')

@section('title', 'FAQ · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Foire aux questions (FAQ)</h1>
            <p class="muted">Gérez les questions fréquentes affichées sur le site vitrine EDC.</p>
        </div>
        <a class="button" href="{{ route('admin.faq.create') }}">Ajouter</a>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="filter-faq-search">Rechercher</label>
                <input id="filter-faq-search" name="search" value="{{ $search }}" placeholder="Mot-clé...">
            </div>
            <div>
                <label for="filter-faq-category">Catégorie</label>
                <select id="filter-faq-category" name="category">
                    <option value="">---------------</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-faq-status">État</label>
                <select id="filter-faq-status" name="status">
                    <option value="">---------------</option>
                    <option value="active" @selected($selectedStatus === 'active')>Actif</option>
                    <option value="inactive" @selected($selectedStatus === 'inactive')>Inactif</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($search !== '' || $selectedCategory !== '' || $selectedStatus !== '')
                    <a class="button secondary" href="{{ route('admin.faq.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    @if ($items->isEmpty())
        <div class="card">Aucune question FAQ enregistrée pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Ordre</th>
                        <th>Catégorie</th>
                        <th>Question</th>
                        <th>État</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item->sort_order }}</td>
                            <td><span class="badge">{{ $item->category }}</span></td>
                            <td>
                                <strong>{{ $item->question }}</strong>
                                <div class="muted" style="font-size: .85rem; margin-top: 3px;">
                                    {{ \Illuminate\Support\Str::limit($item->answer, 100) }}
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $item->is_active ? 'active' : 'inactive' }}">
                                    {{ $item->is_active ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="button secondary" href="{{ route('admin.faq.edit', $item) }}">Modifier</a>
                                    <form
                                        method="post"
                                        action="{{ route('admin.faq.destroy', $item) }}"
                                        class="inline"
                                        data-confirm="Voulez-vous vraiment supprimer cette question FAQ ?"
                                        data-confirm-title="Supprimer la question ?"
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
