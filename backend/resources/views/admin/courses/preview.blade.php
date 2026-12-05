@extends('admin.layout')

@section('title', 'Aperçu vidéo · '.$resource->title.' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $resource->title }}</h1>
            <p class="muted">
                {{ $resource->formation?->title ?? 'Formation' }}
                @if ($resource->duration)
                    · Durée : {{ $resource->duration }}
                @endif
            </p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('admin.courses.edit', $resource) }}">Modifier</a>
            <a class="button secondary" href="{{ route('admin.courses.index', ['formation_id' => $resource->formation_id]) }}">Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 920px;">
        @if ($resource->youtubeEmbedUrl())
            <div style="position: relative; width: 100%; padding-bottom: 56.25%; background: #000; border-radius: 12px; overflow: hidden;">
                <iframe
                    src="{{ $resource->youtubeEmbedUrl() }}"
                    title="{{ $resource->title }}"
                    style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0;"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                    allowfullscreen
                ></iframe>
            </div>
            <p class="muted" style="margin-top: 12px; font-size: .88rem;">
                Lecteur sécurisé YouTube (<code>youtube-nocookie.com</code>) · Identifiant : <code>{{ $resource->video_id }}</code>
            </p>
        @elseif ($resource->video_provider === 'vimeo' && $resource->video_id)
            <p style="margin-top: 0;">
                Vidéo Vimeo enregistrée (identifiant : <code>{{ $resource->video_id }}</code>).
            </p>
            <a class="button" href="{{ $resource->videoCanonicalUrl() }}" target="_blank" rel="noopener noreferrer">
                Ouvrir la vidéo sur Vimeo
            </a>
        @else
            <p class="muted" style="margin: 0;">Aucune vidéo YouTube ou Vimeo n’est associée à cette ressource.</p>
        @endif

        @if ($resource->description)
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #2d2d46;">
                <p style="margin: 0; white-space: pre-line;">{{ $resource->description }}</p>
            </div>
        @endif

        @if ($resource->file_path)
            <div style="margin-top: 16px;">
                <a class="button secondary" href="{{ route('admin.courses.file', $resource) }}" target="_blank" rel="noopener noreferrer">
                    Télécharger le fichier associé
                </a>
            </div>
        @endif
    </div>
@endsection

