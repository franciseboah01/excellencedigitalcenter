@extends('admin.layout')

@php($editing = $post !== null)

@section('title', ($editing ? 'Modifier un article' : 'Nouvel article').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Modifier un article' : 'Nouvel article' }}</h1>
            <p class="muted">Rédigez un article publié sur la page Blog du site vitrine EDC.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.blog.index') }}">Retour</a>
    </div>

    <form class="card" method="post" action="{{ $editing ? route('admin.blog.update', $post) : route('admin.blog.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="field">
            <label for="title">Titre</label>
            <input id="title" name="title" value="{{ old('title', $post?->title) }}" required>
            @error('title')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="slug">Slug (laissez vide pour générer automatiquement)</label>
            <input id="slug" name="slug" value="{{ old('slug', $post?->slug) }}" placeholder="ex-conseils-bureautique">
            @error('slug')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="cover_image">URL image de couverture (facultatif)</label>
            <input id="cover_image" name="cover_image" type="url" value="{{ old('cover_image', $post?->cover_image) }}" placeholder="https://...">
            @error('cover_image')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="excerpt">Résumé court (facultatif)</label>
            <textarea id="excerpt" name="excerpt" style="min-height: 80px;">{{ old('excerpt', $post?->excerpt) }}</textarea>
            @error('excerpt')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="body">Contenu de l’article</label>
            <textarea id="body" name="body" style="min-height: 220px;" required>{{ old('body', $post?->body) }}</textarea>
            @error('body')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <input type="hidden" name="is_published" value="0">
            <label>
                <input type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', $post?->is_published ?? true))>
                Publier immédiatement sur le site public
            </label>
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.blog.index') }}">Annuler</a>
        </div>
    </form>
@endsection
