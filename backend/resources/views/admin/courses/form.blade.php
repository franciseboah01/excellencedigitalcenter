@extends('admin.layout')

@php($editing = $resource !== null)

@section('title', ($editing ? 'Modifier une ressource' : 'Ajouter une ressource').' · Administration EDC')

@section('content')
    <style nonce="{{ $cspNonce ?? '' }}">
        .edc-word-shell {
            border: 1px solid #34344d;
            border-radius: 14px;
            overflow: hidden;
            background: #141425;
            margin-top: 8px;
        }
        .edc-word-shell.fullscreen {
            position: fixed;
            inset: 14px;
            z-index: 999;
            margin: 0;
            display: flex;
            flex-direction: column;
            box-shadow: 0 24px 80px rgba(0, 0, 0, .75);
        }
        .edc-word-tabs {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            padding: 8px 12px 0;
            background: #1c1c34;
            border-bottom: 1px solid #34344d;
        }
        .edc-word-tab-list {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }
        .edc-word-tab {
            background: transparent;
            color: #c9c6e8;
            border: 1px solid transparent;
            border-bottom: 0;
            border-radius: 8px 8px 0 0;
            padding: 8px 14px;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
        }
        .edc-word-tab:hover { background: #262642; color: #fff; }
        .edc-word-tab.active {
            background: #141425;
            color: #fff;
            border-color: #34344d;
            margin-bottom: -1px;
        }
        .edc-word-stats {
            font-size: .8rem;
            color: #aaa9bd;
            padding: 0 6px 8px;
        }
        .edc-word-ribbon {
            display: none;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            padding: 10px 12px;
            background: #141425;
            border-bottom: 1px solid #34344d;
        }
        .edc-word-ribbon.active { display: flex; }
        .edc-ribbon-group {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding-right: 8px;
            margin-right: 4px;
            border-right: 1px solid #2d2d46;
        }
        .edc-ribbon-group:last-child { border-right: 0; margin-right: 0; }
        .edc-tb-btn {
            background: #23233d;
            color: #f3f4f6;
            border: 1px solid #383856;
            border-radius: 6px;
            padding: 6px 9px;
            font-size: .83rem;
            font-weight: 600;
            cursor: pointer;
            line-height: 1.1;
        }
        .edc-tb-btn:hover { background: #34345a; border-color: #6c63ff; }
        .edc-tb-btn.active { background: #6c63ff; border-color: #6c63ff; color: #fff; }
        .edc-tb-select {
            width: auto;
            padding: 5px 8px;
            font-size: .83rem;
            background: #23233d;
            border: 1px solid #383856;
            border-radius: 6px;
            color: #f3f4f6;
        }
        .edc-swatch {
            width: 22px;
            height: 22px;
            border-radius: 5px;
            border: 1px solid rgba(255, 255, 255, .35);
            padding: 0;
            cursor: pointer;
        }
        .edc-word-stage {
            background: #0d0d1a;
            padding: 20px;
            overflow-y: auto;
            flex: 1;
        }
        .edc-word-page {
            max-width: 820px;
            min-height: 420px;
            margin: 0 auto;
            padding: 28px 32px;
            background: #ffffff;
            color: #0f172a;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .35);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: 15px;
            line-height: 1.65;
            outline: none;
            transition: max-width .2s ease;
        }
        .edc-word-page.mobile-preview {
            max-width: 390px;
            padding: 18px 16px;
            border: 4px solid #34344d;
            border-radius: 24px;
        }
        .edc-word-page h1 { font-size: 1.7rem; color: #003380; margin: .8em 0 .4em; line-height: 1.25; }
        .edc-word-page h2 { font-size: 1.35rem; color: #0052cc; margin: .8em 0 .35em; line-height: 1.3; }
        .edc-word-page h3 { font-size: 1.12rem; color: #0f172a; margin: .7em 0 .3em; }
        .edc-word-page p { margin: 0 0 .75em; }
        .edc-word-page ul, .edc-word-page ol { padding-left: 24px; margin: 0 0 .85em; }
        .edc-word-page blockquote {
            margin: 12px 0;
            padding: 12px 16px;
            background: #eff6ff;
            border-left: 4px solid #0052cc;
            border-radius: 0 8px 8px 0;
            color: #0f172a;
        }
        .edc-word-page pre {
            margin: 12px 0;
            padding: 14px 16px;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 10px;
            overflow-x: auto;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 13.5px;
            line-height: 1.5;
        }
        .edc-word-page code {
            background: #e2e8f0;
            color: #0f172a;
            padding: 2px 6px;
            border-radius: 5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: .9em;
        }
        .edc-word-page pre code { background: transparent; color: inherit; padding: 0; }
        .edc-word-page table {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0;
            font-size: 14px;
        }
        .edc-word-page th, .edc-word-page td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
            color: #0f172a;
        }
        .edc-word-page th { background: #eff6ff; color: #003380; font-weight: 700; }
        .edc-word-page img { max-width: 100%; height: auto; border-radius: 10px; margin: 10px 0; display: block; }
        .edc-word-page a { color: #0052cc; text-decoration: underline; }
        .edc-word-page mark { background: #fff176; color: #0f172a; padding: 0 3px; border-radius: 3px; }
        .edc-html-source {
            width: 100%;
            min-height: 420px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 13px;
            background: #0b1020;
            color: #e2e8f0;
            border: 1px solid #34344d;
            border-radius: 10px;
            padding: 14px;
            display: none;
        }
        .edc-word-status {
            padding: 6px 12px;
            font-size: .8rem;
            color: #aaa9bd;
            background: #141425;
            border-top: 1px solid #2d2d46;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
    </style>

    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Modifier une ressource pédagogique' : 'Ajouter une ressource pédagogique' }}</h1>
            <p class="muted">Ajoutez un cours complet (éditeur riche), une leçon, un support PDF ou un exercice rattaché à une formation.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.courses.index') }}">Retour</a>
    </div>

    <form
        id="course-resource-form"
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
            <input id="title" name="title" value="{{ old('title', $resource?->title) }}" placeholder="Ex. Chapitre 1 : Introduction au HTML & CSS" required>
            @error('title')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field" id="course-editor-wrapper" style="{{ in_array($selectedSection, ['cours', 'exercice'], true) ? '' : 'display: none;' }}">
            <label id="course-editor-label">Contenu du cours (éditeur façon Word — lisible directement dans l’application mobile)</label>
            <textarea id="content_html" name="content_html" hidden>{{ old('content_html', $resource?->content_html) }}</textarea>

            <div class="edc-word-shell" id="edc-word-shell">
                <div class="edc-word-tabs">
                    <div class="edc-word-tab-list" role="tablist">
                        <button type="button" class="edc-word-tab active" data-ribbon-tab="accueil">Accueil</button>
                        <button type="button" class="edc-word-tab" data-ribbon-tab="insertion">Insertion</button>
                        <button type="button" class="edc-word-tab" data-ribbon-tab="affichage">Affichage</button>
                    </div>
                    <div class="edc-word-stats" id="edc-word-stats">0 mot · ~1 min de lecture</div>
                </div>

                {{-- Onglet Accueil --}}
                <div class="edc-word-ribbon active" data-ribbon-panel="accueil">
                    <div class="edc-ribbon-group">
                        <select class="edc-tb-select" id="edc-block-format" data-no-sort title="Style de paragraphe">
                            <option value="P">Paragraphe</option>
                            <option value="H1">Titre 1 (H1)</option>
                            <option value="H2">Sous-titre (H2)</option>
                            <option value="H3">Section (H3)</option>
                        </select>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" data-cmd="bold" title="Gras (Ctrl+B)"><strong>G</strong></button>
                        <button type="button" class="edc-tb-btn" data-cmd="italic" title="Italique (Ctrl+I)"><em>I</em></button>
                        <button type="button" class="edc-tb-btn" data-cmd="underline" title="Souligné (Ctrl+U)"><u>S</u></button>
                        <button type="button" class="edc-tb-btn" data-cmd="strikeThrough" title="Barré"><s>ab</s></button>
                    </div>
                    <div class="edc-ribbon-group" title="Couleur du texte">
                        <span class="muted" style="font-size: .78rem;">Texte :</span>
                        <button type="button" class="edc-swatch" data-forecolor="#0f172a" style="background:#0f172a;" title="Noir"></button>
                        <button type="button" class="edc-swatch" data-forecolor="#0052cc" style="background:#0052cc;" title="Bleu EDC"></button>
                        <button type="button" class="edc-swatch" data-forecolor="#003380" style="background:#003380;" title="Bleu foncé EDC"></button>
                        <button type="button" class="edc-swatch" data-forecolor="#dc2626" style="background:#dc2626;" title="Rouge"></button>
                        <button type="button" class="edc-swatch" data-forecolor="#059669" style="background:#059669;" title="Vert"></button>
                        <button type="button" class="edc-swatch" data-forecolor="#d97706" style="background:#d97706;" title="Orange"></button>
                    </div>
                    <div class="edc-ribbon-group" title="Surlignage">
                        <span class="muted" style="font-size: .78rem;">Surligner :</span>
                        <button type="button" class="edc-swatch" data-hilite="#fff176" style="background:#fff176;" title="Jaune"></button>
                        <button type="button" class="edc-swatch" data-hilite="#bbf7d0" style="background:#bbf7d0;" title="Vert clair"></button>
                        <button type="button" class="edc-swatch" data-hilite="#bfdbfe" style="background:#bfdbfe;" title="Bleu clair"></button>
                        <button type="button" class="edc-swatch" data-hilite="#fbcfe8" style="background:#fbcfe8;" title="Rose clair"></button>
                        <button type="button" class="edc-tb-btn" data-hilite="transparent" title="Retirer le surlignage">✕</button>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" data-cmd="justifyLeft" title="Aligner à gauche">⇤</button>
                        <button type="button" class="edc-tb-btn" data-cmd="justifyCenter" title="Centrer">↔</button>
                        <button type="button" class="edc-tb-btn" data-cmd="justifyRight" title="Aligner à droite">⇥</button>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" data-cmd="insertUnorderedList" title="Liste à puces">• Liste</button>
                        <button type="button" class="edc-tb-btn" data-cmd="insertOrderedList" title="Liste numérotée">1. Liste</button>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" data-cmd="undo" title="Annuler">↶</button>
                        <button type="button" class="edc-tb-btn" data-cmd="redo" title="Rétablir">↷</button>
                        <button type="button" class="edc-tb-btn" data-cmd="removeFormat" title="Effacer la mise en forme">Nettoyer</button>
                    </div>
                </div>

                {{-- Onglet Insertion --}}
                <div class="edc-word-ribbon" data-ribbon-panel="insertion">
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" id="edc-insert-table">▦ Tableau</button>
                        <button type="button" class="edc-tb-btn" id="edc-add-row" title="Ajouter une ligne au tableau sélectionné">+ Ligne</button>
                        <button type="button" class="edc-tb-btn" id="edc-add-col" title="Ajouter une colonne au tableau sélectionné">+ Colonne</button>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" id="edc-insert-image">🖼 Image / Capture</button>
                        <input type="file" id="edc-image-file" accept="image/jpeg,image/png,image/webp" hidden>
                        <button type="button" class="edc-tb-btn" id="edc-insert-link">🔗 Lien</button>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" id="edc-insert-code-block">&lt;/&gt; Bloc de code</button>
                        <button type="button" class="edc-tb-btn" id="edc-insert-inline-code">`code` en ligne</button>
                    </div>
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" id="edc-insert-callout">💡 Encadré À retenir</button>
                        <button type="button" class="edc-tb-btn" id="edc-insert-hr">— Séparateur</button>
                    </div>
                </div>

                {{-- Onglet Affichage --}}
                <div class="edc-word-ribbon" data-ribbon-panel="affichage">
                    <div class="edc-ribbon-group">
                        <button type="button" class="edc-tb-btn" id="edc-toggle-fullscreen">⛶ Plein écran</button>
                        <button type="button" class="edc-tb-btn" id="edc-toggle-mobile">📱 Aperçu mobile (390 px)</button>
                        <button type="button" class="edc-tb-btn" id="edc-toggle-html">&lt;/&gt; Code source HTML</button>
                    </div>
                </div>

                <div class="edc-word-stage">
                    <div
                        id="edc-word-surface"
                        class="edc-word-page"
                        contenteditable="true"
                        spellcheck="true"
                    >{!! old('content_html', $resource?->content_html ?? '') !!}</div>
                    <textarea id="edc-html-source" class="edc-html-source" spellcheck="false"></textarea>
                </div>

                <div class="edc-word-status">
                    <span id="edc-editor-feedback">Astuce : utilisez l’onglet Insertion pour ajouter des blocs de code, tableaux, captures d’écran et liens.</span>
                    <span>Formats pris en charge sur mobile : Titres, Gras, Couleurs, Surlignage, Code, Tableaux, Images, Liens</span>
                </div>
            </div>
            @error('content_html')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field" id="field-description">
            <label for="description" id="label-description">Description / Résumé court (facultatif)</label>
            <textarea id="description" name="description">{{ old('description', $resource?->description) }}</textarea>
            @error('description')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field" id="field-duration">
            <label for="duration" id="label-duration">Durée estimée (facultatif)</label>
            <input id="duration" name="duration" value="{{ old('duration', $resource?->duration) }}" placeholder="Ex. 15 min">
            @error('duration')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field" id="field-video-url" style="{{ in_array($selectedSection, ['lecon', 'cours'], true) ? '' : 'display: none;' }}">
            <label for="video_url" id="label-video-url">Lien vidéo YouTube ou Vimeo (facultatif — à la place d’un fichier)</label>
            <input
                id="video_url"
                name="video_url"
                type="url"
                value="{{ old('video_url', $resource?->videoCanonicalUrl()) }}"
                placeholder="https://www.youtube.com/watch?v=... ou https://vimeo.com/..."
            >
            <div class="muted" style="font-size: .82rem; margin-top: 4px;">
                Seul l’identifiant de la vidéo est enregistré et communiqué aux apprenants ayant accès au cours.
            </div>
            @error('video_url')
                <div class="error">{{ $message }}</div>
            @enderror
            @if ($editing && $resource->youtubeEmbedUrl())
                <div style="margin-top: 12px; max-width: 560px;">
                    <div style="position: relative; width: 100%; padding-bottom: 56.25%; background: #000; border-radius: 10px; overflow: hidden;">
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
                </div>
            @endif
        </div>

        <div class="field" id="field-resource-url">
            <label for="resource_url" id="label-resource-url">Lien externe (facultatif)</label>
            <input id="resource_url" name="resource_url" type="url" value="{{ old('resource_url', $resource?->resource_url) }}" placeholder="https://...">
            @error('resource_url')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field" id="field-file">
            <label for="file" id="label-file">Support téléchargeable (PDF, Word, PowerPoint, Excel, ZIP — max 10 Mo)</label>
            @if ($editing && $resource->file_path)
                <p style="margin: 0 0 8px;">
                    Fichier actuel : <a href="{{ route('admin.courses.file', $resource) }}" target="_blank" rel="noopener noreferrer">Télécharger le fichier actuel</a>
                </p>
                <label style="font-weight: 400; margin-bottom: 10px;">
                    <input type="checkbox" name="remove_file" value="1">
                    Supprimer le fichier actuel
                </label>
            @endif
            <input id="file" name="file" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.mp4,.webm,.mov">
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

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const sectionSelect = document.getElementById('section');
            const wrapper = document.getElementById('course-editor-wrapper');
            const shell = document.getElementById('edc-word-shell');
            const surface = document.getElementById('edc-word-surface');
            const htmlSource = document.getElementById('edc-html-source');
            const hiddenField = document.getElementById('content_html');
            const statsEl = document.getElementById('edc-word-stats');
            const feedbackEl = document.getElementById('edc-editor-feedback');
            const form = document.getElementById('course-resource-form');
            const uploadUrl = @json(route('admin.courses.upload-image'));
            const csrfToken = @json(csrf_token());

            let htmlMode = false;
            let savedRange = null;

            function syncSectionVisibility() {
                const sec = sectionSelect.value;
                const editorLabel = document.getElementById('course-editor-label');
                const descField = document.getElementById('field-description');
                const descLabel = document.getElementById('label-description');
                const durationField = document.getElementById('field-duration');
                const durationLabel = document.getElementById('label-duration');
                const videoUrlField = document.getElementById('field-video-url');
                const videoUrlLabel = document.getElementById('label-video-url');
                const urlField = document.getElementById('field-resource-url');
                const urlLabel = document.getElementById('label-resource-url');
                const fileField = document.getElementById('field-file');
                const fileLabel = document.getElementById('label-file');

                const showEditor = sec === 'cours' || sec === 'exercice';
                wrapper.style.display = showEditor ? '' : 'none';
                if (editorLabel) {
                    editorLabel.textContent = sec === 'exercice'
                        ? 'Énoncé / Consignes de l’exercice (éditeur façon Word — code, tableaux, captures)'
                        : 'Contenu du cours (éditeur façon Word — lisible directement dans l’application mobile)';
                }

                // Adapter les champs affichés selon le type sélectionné
                if (sec === 'cours') {
                    descField.style.display = '';
                    descLabel.textContent = 'Résumé court du cours (facultatif)';
                    durationField.style.display = '';
                    durationLabel.textContent = 'Temps de lecture estimé (facultatif)';
                    videoUrlField.style.display = '';
                    if (videoUrlLabel) {
                        videoUrlLabel.textContent = 'Lien vidéo YouTube ou Vimeo associé au cours (facultatif)';
                    }
                    urlField.style.display = 'none';
                    fileField.style.display = 'none';
                } else if (sec === 'lecon') {
                    descField.style.display = '';
                    descLabel.textContent = 'Description de la vidéo (facultatif)';
                    durationField.style.display = '';
                    durationLabel.textContent = 'Durée de la vidéo (facultatif)';
                    videoUrlField.style.display = '';
                    if (videoUrlLabel) {
                        videoUrlLabel.textContent = 'Lien vidéo YouTube ou Vimeo (facultatif — à la place d’un fichier)';
                    }
                    urlField.style.display = 'none';
                    fileField.style.display = '';
                    fileLabel.textContent = 'Fichier vidéo ou support complémentaire (facultatif — MP4, WebM, MOV, PDF… max 10 Mo)';
                } else if (sec === 'ressource') {
                    descField.style.display = '';
                    descLabel.textContent = 'Description de la fiche / du support (facultatif)';
                    durationField.style.display = 'none';
                    videoUrlField.style.display = 'none';
                    urlField.style.display = '';
                    urlLabel.textContent = 'Lien externe vers le support (facultatif)';
                    fileField.style.display = '';
                    fileLabel.textContent = 'Fiche / Support à télécharger (PDF, Word, PowerPoint, Excel, ZIP — max 10 Mo)';
                } else if (sec === 'exercice') {
                    descField.style.display = '';
                    descLabel.textContent = 'Résumé court de l’exercice (facultatif)';
                    durationField.style.display = '';
                    durationLabel.textContent = 'Durée estimée de l’exercice (facultatif)';
                    videoUrlField.style.display = 'none';
                    urlField.style.display = '';
                    urlLabel.textContent = 'Lien complémentaire pour l’exercice (facultatif)';
                    fileField.style.display = '';
                    fileLabel.textContent = 'Fichier d’exercice à télécharger (PDF, ZIP… — facultatif)';
                } else {
                    descField.style.display = '';
                    durationField.style.display = '';
                    videoUrlField.style.display = 'none';
                    urlField.style.display = '';
                    fileField.style.display = '';
                }
            }
            sectionSelect.addEventListener('change', syncSectionVisibility);
            syncSectionVisibility();

            function saveSelection() {
                const sel = window.getSelection();
                if (sel && sel.rangeCount > 0 && surface.contains(sel.anchorNode)) {
                    savedRange = sel.getRangeAt(0).cloneRange();
                }
            }

            function restoreSelection() {
                surface.focus();
                if (savedRange) {
                    const sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(savedRange);
                }
            }

            surface.addEventListener('keyup', saveSelection);
            surface.addEventListener('mouseup', saveSelection);

            function syncToHidden() {
                hiddenField.value = htmlMode ? htmlSource.value : surface.innerHTML;
                const text = (surface.innerText || '').trim();
                const words = text === '' ? 0 : text.split(/\s+/).length;
                const mins = Math.max(1, Math.round(words / 180));
                statsEl.textContent = `${words} mot${words > 1 ? 's' : ''} · ~${mins} min de lecture`;
            }

            surface.addEventListener('input', syncToHidden);
            htmlSource.addEventListener('input', syncToHidden);
            form.addEventListener('submit', function () {
                if (htmlMode) {
                    surface.innerHTML = htmlSource.value;
                }
                syncToHidden();
            });
            syncToHidden();

            // Onglets du ruban façon Word
            document.querySelectorAll('[data-ribbon-tab]').forEach((tabBtn) => {
                tabBtn.addEventListener('click', () => {
                    const target = tabBtn.dataset.ribbonTab;
                    document.querySelectorAll('[data-ribbon-tab]').forEach((b) => b.classList.toggle('active', b === tabBtn));
                    document.querySelectorAll('[data-ribbon-panel]').forEach((p) => {
                        p.classList.toggle('active', p.dataset.ribbonPanel === target);
                    });
                });
            });

            // Commandes de mise en forme (Accueil)
            document.querySelectorAll('[data-cmd]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (htmlMode) return;
                    restoreSelection();
                    document.execCommand(btn.dataset.cmd, false, null);
                    syncToHidden();
                });
            });

            document.getElementById('edc-block-format').addEventListener('change', (e) => {
                if (htmlMode) return;
                restoreSelection();
                document.execCommand('formatBlock', false, e.target.value);
                syncToHidden();
            });

            document.querySelectorAll('[data-forecolor]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (htmlMode) return;
                    restoreSelection();
                    document.execCommand('foreColor', false, btn.dataset.forecolor);
                    syncToHidden();
                });
            });

            document.querySelectorAll('[data-hilite]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (htmlMode) return;
                    restoreSelection();
                    document.execCommand('hiliteColor', false, btn.dataset.hilite);
                    syncToHidden();
                });
            });

            function insertHtmlAtCursor(html) {
                if (htmlMode) {
                    htmlSource.value += '\n' + html;
                    syncToHidden();
                    return;
                }
                restoreSelection();
                document.execCommand('insertHTML', false, html);
                syncToHidden();
            }

            // Insertion : Tableau
            document.getElementById('edc-insert-table').addEventListener('click', () => {
                const rows = parseInt(prompt('Nombre de lignes (ex. 3) :', '3') || '0', 10);
                const cols = parseInt(prompt('Nombre de colonnes (ex. 3) :', '3') || '0', 10);
                if (!rows || !cols || rows < 1 || cols < 1 || rows > 30 || cols > 12) return;

                let html = '<table><thead><tr>';
                for (let c = 1; c <= cols; c++) html += `<th>Colonne ${c}</th>`;
                html += '</tr></thead><tbody>';
                for (let r = 1; r < rows; r++) {
                    html += '<tr>';
                    for (let c = 1; c <= cols; c++) html += '<td>...</td>';
                    html += '</tr>';
                }
                html += '</tbody></table><p><br></p>';
                insertHtmlAtCursor(html);
            });

            function findSelectedTable() {
                const sel = window.getSelection();
                let node = sel && sel.anchorNode ? sel.anchorNode : null;
                while (node && node !== surface) {
                    if (node.nodeName === 'TABLE') return node;
                    node = node.parentNode;
                }
                return null;
            }

            document.getElementById('edc-add-row').addEventListener('click', () => {
                const table = findSelectedTable();
                if (!table) {
                    feedbackEl.textContent = 'Placez le curseur dans un tableau pour ajouter une ligne.';
                    return;
                }
                const tbody = table.querySelector('tbody') || table;
                const colCount = table.rows[0]?.cells.length || 2;
                const tr = document.createElement('tr');
                for (let i = 0; i < colCount; i++) {
                    const td = document.createElement('td');
                    td.textContent = '...';
                    tr.appendChild(td);
                }
                tbody.appendChild(tr);
                syncToHidden();
            });

            document.getElementById('edc-add-col').addEventListener('click', () => {
                const table = findSelectedTable();
                if (!table) {
                    feedbackEl.textContent = 'Placez le curseur dans un tableau pour ajouter une colonne.';
                    return;
                }
                Array.from(table.rows).forEach((row, idx) => {
                    const cell = document.createElement(idx === 0 ? 'th' : 'td');
                    cell.textContent = idx === 0 ? 'Colonne' : '...';
                    row.appendChild(cell);
                });
                syncToHidden();
            });

            // Insertion : Image / Capture (upload WebP)
            const imageInput = document.getElementById('edc-image-file');
            document.getElementById('edc-insert-image').addEventListener('click', () => {
                saveSelection();
                imageInput.value = '';
                imageInput.click();
            });

            imageInput.addEventListener('change', async () => {
                const file = imageInput.files && imageInput.files[0];
                if (!file) return;
                feedbackEl.textContent = 'Téléversement et compression WebP de l’image...';

                const data = new FormData();
                data.append('image', file);

                try {
                    const res = await fetch(uploadUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: data,
                    });
                    const json = await res.json();
                    if (!res.ok || !json.url) {
                        feedbackEl.textContent = json.message || 'Échec du téléversement de l’image.';
                        return;
                    }
                    const alt = (file.name || 'Illustration').replace(/"/g, '');
                    insertHtmlAtCursor(`<p><img src="${json.url}" alt="${alt}"></p><p><br></p>`);
                    feedbackEl.textContent = 'Image ajoutée et optimisée en WebP.';
                } catch (err) {
                    feedbackEl.textContent = 'Erreur réseau pendant l’envoi de l’image.';
                }
            });

            // Insertion : Lien
            document.getElementById('edc-insert-link').addEventListener('click', () => {
                saveSelection();
                const url = prompt('Adresse du lien (https://...) :', 'https://');
                if (!url || !/^https?:\/\//i.test(url.trim())) return;
                const sel = window.getSelection();
                const selectedText = sel && sel.toString().trim() ? sel.toString().trim() : prompt('Texte du lien :', url.trim());
                if (!selectedText) return;
                const safeText = selectedText.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                insertHtmlAtCursor(`<a href="${url.trim()}" target="_blank" rel="noopener noreferrer">${safeText}</a>`);
            });

            // Insertion : Bloc de code & code en ligne
            document.getElementById('edc-insert-code-block').addEventListener('click', () => {
                insertHtmlAtCursor('<pre><code>// Écrivez votre code ici\n</code></pre><p><br></p>');
            });

            document.getElementById('edc-insert-inline-code').addEventListener('click', () => {
                const sel = window.getSelection();
                const txt = sel && sel.toString().trim() ? sel.toString() : 'code';
                const safe = txt.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                insertHtmlAtCursor(`<code>${safe}</code>&nbsp;`);
            });

            // Insertion : Encadré & Séparateur
            document.getElementById('edc-insert-callout').addEventListener('click', () => {
                insertHtmlAtCursor('<blockquote><strong>À retenir :</strong> Saisissez votre remarque importante ici.</blockquote><p><br></p>');
            });

            document.getElementById('edc-insert-hr').addEventListener('click', () => {
                insertHtmlAtCursor('<hr><p><br></p>');
            });

            // Affichage : Plein écran, Aperçu mobile, Code HTML
            document.getElementById('edc-toggle-fullscreen').addEventListener('click', (e) => {
                const active = shell.classList.toggle('fullscreen');
                e.currentTarget.classList.toggle('active', active);
            });

            document.getElementById('edc-toggle-mobile').addEventListener('click', (e) => {
                const active = surface.classList.toggle('mobile-preview');
                e.currentTarget.classList.toggle('active', active);
            });

            document.getElementById('edc-toggle-html').addEventListener('click', (e) => {
                htmlMode = !htmlMode;
                e.currentTarget.classList.toggle('active', htmlMode);
                if (htmlMode) {
                    htmlSource.value = surface.innerHTML;
                    surface.style.display = 'none';
                    htmlSource.style.display = 'block';
                } else {
                    surface.innerHTML = htmlSource.value;
                    htmlSource.style.display = 'none';
                    surface.style.display = 'block';
                }
                syncToHidden();
            });
        })();
    </script>
@endsection
