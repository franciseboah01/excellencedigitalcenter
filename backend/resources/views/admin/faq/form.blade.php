@extends('admin.layout')

@php($editing = $item !== null)

@section('title', ($editing ? 'Modifier une FAQ' : 'Nouvelle FAQ').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Modifier une question FAQ' : 'Ajouter une question FAQ' }}</h1>
            <p class="muted">Aidez vos visiteurs et apprenants à trouver rapidement une réponse.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.faq.index') }}">Retour</a>
    </div>

    <form class="card" method="post" action="{{ $editing ? route('admin.faq.update', $item) : route('admin.faq.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="category">Catégorie</label>
                <input id="category" name="category" value="{{ old('category', $item?->category ?? 'Général') }}" placeholder="Ex. Formations, Paiements, Certificats..." required>
                @error('category')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="sort_order">Ordre d’affichage</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item?->sort_order ?? 0) }}" required>
                @error('sort_order')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="field">
            <label for="question">Question</label>
            <input id="question" name="question" value="{{ old('question', $item?->question) }}" required>
            @error('question')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="answer">Réponse</label>
            <textarea id="answer" name="answer" style="min-height: 160px;" required>{{ old('answer', $item?->answer) }}</textarea>
            @error('answer')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <input type="hidden" name="is_active" value="0">
            <label>
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $item?->is_active ?? true))>
                Question visible sur le site public
            </label>
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.faq.index') }}">Annuler</a>
        </div>
    </form>
@endsection
