@extends('admin.layout')

@section('title', 'Blog · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Blog EDC</h1>
            <p class="muted">Publiez des articles et conseils sur le site vitrine public.</p>
        </div>
        <a class="button" href="{{ route('admin.blog.create') }}">Ajouter</a>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="filter-blog-search">Rechercher</label>
                <input id="filter-blog-search" name="search" value="{{ $search }}" placeholder="Titre de l’article...">
            </div>
            <div>
                <label for="filter-blog-status">Statut</label>
                <select id="filter-blog-status" name="status">
                    <option value="">---------------</option>
                    <option value="published" @selected($selectedStatus === 'published')>Publié</option>
                    <option value="draft" @selected($selectedStatus === 'draft')>Brouillon</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($search !== '' || $selectedStatus !== '')
                    <a class="button secondary" href="{{ route('admin.blog.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    @if ($posts->isEmpty())
        <div class="card">Aucun article enregistré pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Slug</th>
                        <th>État</th>
                        <th>Publication</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($posts as $post)
                        <tr>
                            <td><strong>{{ $post->title }}</strong></td>
                            <td class="muted"><code>{{ $post->slug }}</code></td>
                            <td>
                                <span class="badge {{ $post->is_published ? 'active' : 'inactive' }}">
                                    {{ $post->is_published ? 'Publié' : 'Brouillon' }}
                                </span>
                            </td>
                            <td>{{ $post->published_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                <div class="actions">
                                    @if ($post->is_published)
                                        <a class="button secondary" href="{{ route('site.blog.show', $post->slug) }}" target="_blank" rel="noopener">Voir</a>
                                    @endif
                                    <a class="button secondary" href="{{ route('admin.blog.edit', $post) }}">Modifier</a>
                                    <form
                                        method="post"
                                        action="{{ route('admin.blog.destroy', $post) }}"
                                        class="inline"
                                        data-confirm="Voulez-vous vraiment supprimer cet article ?"
                                        data-confirm-title="Supprimer l’article ?"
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
        <div class="pagination">{{ $posts->links() }}</div>
    @endif
@endsection
