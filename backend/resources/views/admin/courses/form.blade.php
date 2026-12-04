@extends('admin.layout')

@php($editing = $resource !== null)

@section('title', ($editing ? 'Modifier une ressource' : 'Ajouter une ressource').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Modifier une ressource pédagogique' : 'Ajouter une ressource pédagogique' }}</h1>
            <p class="muted">Ajoutez une leçon, un support PDF ou un exercice rattaché à une formation.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.courses.index') }}">Retour</a>
    </div>

    <form
        class="card"
        method="post"
        enctype="multipart/form-data"
        action="{{ $editing ? route('admin.courses.update', $resource) : route('admin.courses.store') }}"
    >
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="field">
            <label for="formation_id">Formation</label>
            @php($selectedFormation = (string) old('formation_id', $resource?->formation_id ?? $defaultFormationId ?? ''))
            <select id="formation_id" name="formation_id" required>
                <option value="">---------------</option>
                @foreach ($formations as $formation)
                    <option value="{{ $formation->id }}" @selected($selectedFormation === (string) $formation->id)>
                        {{ $formation->title }}
                    </option>
                @endforeach
            </select>
            @error('formation_id')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="section">Section</label>
            @php($selectedSection = (string) old('section', $resource?->section ?? ''))
            <select id="section" name="section" required>
                <option value="">---------------</option>
                @foreach ($sectionLabels as $value => $label)
                    <option value="{{ $value }}" @selected($selectedSection === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('section')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="title">Titre</label>
            <input id="title" name="title" value="{{ old('title', $resource?->title) }}" placeholder="Ex. Leçon 1 : Découvrir Word" required>
            @error('title')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="description">Description / Consignes (facultatif)</label>
            <textarea id="description" name="description">{{ old('description', $resource?->description) }}</textarea>
            @error('description')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="duration">Durée estimée (facultatif)</label>
            <input id="duration" name="duration" value="{{ old('duration', $resource?->duration) }}" placeholder="Ex. 15 min">
            @error('duration')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="resource_url">Lien vidéo ou externe (facultatif)</label>
            <input id="resource_url" name="resource_url" type="url" value="{{ old('resource_url', $resource?->resource_url) }}" placeholder="https://...">
            @error('resource_url')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="file">Support téléchargeable (PDF, Word, PowerPoint, Excel, ZIP — max 10 Mo)</label>
            @if ($editing && $resource->file_path)
                <p style="margin: 0 0 8px;">
                    Fichier actuel : <a href="{{ route('admin.courses.file', $resource) }}" target="_blank" rel="noopener noreferrer">Télécharger le fichier actuel</a>
                </p>
                <label style="font-weight: 400; margin-bottom: 10px;">
                    <input type="checkbox" name="remove_file" value="1">
                    Supprimer le fichier actuel
                </label>
            @endif
            <input id="file" name="file" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip">
            @error('file')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="sort_order">Ordre d’affichage</label>
            <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $resource?->sort_order ?? 0) }}" required>
            @error('sort_order')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <input type="hidden" name="is_active" value="0">
            <label>
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $resource?->is_active ?? true))>
                Ressource active (visible pour les apprenants autorisés)
            </label>
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.courses.index') }}">Annuler</a>
        </div>
    </form>
@endsection
