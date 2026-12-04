@extends('admin.layout')

@php($editing = $session !== null)

@section('title', ($editing ? 'Modifier une visioconférence' : 'Planifier une visioconférence').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Modifier une visioconférence' : 'Planifier une visioconférence' }}</h1>
            <p class="muted">Les apprenants ayant effectué un premier paiement validé recevront l’accès à cette séance dans l’app mobile.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.video-sessions.index') }}">Retour</a>
    </div>

    <form class="card" method="post" action="{{ $editing ? route('admin.video-sessions.update', $session) : route('admin.video-sessions.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="field">
            <label for="formation_id">Formation</label>
            @php($selectedFormation = (string) old('formation_id', $session?->formation_id ?? $defaultFormationId ?? ''))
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
            <label for="title">Titre de la séance</label>
            <input id="title" name="title" value="{{ old('title', $session?->title) }}" placeholder="Ex. Séance live #1 — Prise en main Excel" required>
            @error('title')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="platform">Plateforme</label>
                @php($selectedPlatform = old('platform', $session?->platform ?? 'google_meet'))
                <select id="platform" name="platform" required>
                    <option value="">---------------</option>
                    @foreach ($platforms as $value => $label)
                        <option value="{{ $value }}" @selected($selectedPlatform === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('platform')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="scheduled_at">Date et heure</label>
                <input
                    id="scheduled_at"
                    name="scheduled_at"
                    type="datetime-local"
                    value="{{ old('scheduled_at', $session?->scheduled_at?->format('Y-m-d\TH:i')) }}"
                    required
                >
                @error('scheduled_at')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="duration_minutes">Durée (minutes)</label>
                <input
                    id="duration_minutes"
                    name="duration_minutes"
                    type="number"
                    min="10"
                    max="600"
                    value="{{ old('duration_minutes', $session?->duration_minutes ?? 60) }}"
                    required
                >
                @error('duration_minutes')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="field">
            <label for="meeting_url">Lien de la réunion (Google Meet, Zoom, Jitsi...)</label>
            <input
                id="meeting_url"
                name="meeting_url"
                type="url"
                value="{{ old('meeting_url', $session?->meeting_url) }}"
                placeholder="https://meet.google.com/xxx-xxxx-xxx"
                required
            >
            @error('meeting_url')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="description">Description / ordre du jour (facultatif)</label>
            <textarea id="description" name="description">{{ old('description', $session?->description) }}</textarea>
            @error('description')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <input type="hidden" name="is_active" value="0">
            <label>
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $session?->is_active ?? true))>
                Séance active (visible dans l’application mobile)
            </label>
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.video-sessions.index') }}">Annuler</a>
        </div>
    </form>
@endsection
