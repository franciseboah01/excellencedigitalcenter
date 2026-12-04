@extends('admin.layout')

@php($editing = $banner !== null)
@section('title', ($editing ? 'Modifier la bannière' : 'Nouvelle bannière').' · Administration EDC')

@section('content')
    <h1>{{ $editing ? 'Modifier la bannière' : 'Nouvelle bannière d’accueil' }}</h1>

    <form
        class="card"
        method="post"
        enctype="multipart/form-data"
        action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
    >
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="field">
            <label for="title">Titre affiché sur la bannière</label>
            <input id="title" name="title" value="{{ old('title', $banner?->title) }}" placeholder="Ex. -25% sur la formation Développement Web !" required>
            @error('title')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
            <label for="subtitle">Sous-titre / accroche (facultatif)</label>
            <input id="subtitle" name="subtitle" value="{{ old('subtitle', $banner?->subtitle) }}" placeholder="Ex. Offre valable jusqu’à dimanche minuit.">
            @error('subtitle')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="cta_label">Texte du bouton</label>
                <input id="cta_label" name="cta_label" value="{{ old('cta_label', $banner?->cta_label ?? 'Profiter de l’offre') }}" placeholder="Ex. Voir la formation">
                @error('cta_label')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="sort_order">Ordre de défilement (0 = en premier)</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $banner?->sort_order ?? 0) }}" required>
                @error('sort_order')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="field">
            <label for="image">Image de fond (JPG, PNG, WebP — max 4 Mo, facultatif)</label>
            @php($currentUrl = $banner?->imageUrl())
            <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start;">
                <div style="width: 260px; height: 120px; border-radius: 14px; overflow: hidden; border: 1px solid #34344d; background: linear-gradient(135deg, #003380, #0052cc); display: grid; place-items: center; flex-shrink: 0;">
                    <img
                        id="preview-banner-image"
                        src="{{ $currentUrl ?? '' }}"
                        alt="Aperçu bannière"
                        style="width: 100%; height: 100%; object-fit: cover; {{ $currentUrl ? '' : 'display: none;' }}"
                    >
                    <span id="preview-banner-image-empty" style="color: rgba(255,255,255,.85); font-size: .85rem; padding: 8px; text-align: center; {{ $currentUrl ? 'display: none;' : '' }}">
                        Dégradé bleu EDC par défaut
                    </span>
                </div>
                <div style="flex: 1; min-width: 220px;">
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview="preview-banner-image">
                    <p class="muted" style="margin: 6px 0 0; font-size: .84rem;">Format panoramique recommandé (ex. 1200×520 px). Un léger voile sombre est appliqué pour garder le texte lisible.</p>
                    @if ($editing && $currentUrl)
                        <label style="font-weight: 400; margin-top: 8px; display: inline-flex; align-items: center; gap: 6px;">
                            <input type="checkbox" name="remove_image" value="1" style="width: auto; margin: 0;">
                            Supprimer l’image actuelle
                        </label>
                    @endif
                </div>
            </div>
            @error('image')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="card" style="background: #10101d; margin-bottom: 18px;">
            <strong style="display: block; margin-bottom: 10px;">Destination au clic (aucun lien à copier-coller)</strong>

            @php($selectedTarget = old('target_type', $banner?->target_type ?? 'formation'))
            <div class="field">
                <label for="target_type">Ouvrir au clic :</label>
                <select id="target_type" name="target_type" required>
                    @foreach ($targetLabels as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected($selectedTarget === $typeKey)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
                @error('target_type')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field" id="target-formation-box">
                <label for="formation_id">Choisir la formation ciblée</label>
                <select id="formation_id" name="formation_id">
                    <option value="">-- Sélectionner une formation --</option>
                    @foreach ($formations as $formation)
                        <option value="{{ $formation->id }}" @selected((string) old('formation_id', $banner?->formation_id) === (string) $formation->id)>
                            {{ $formation->title }} ({{ number_format($formation->price, 0, ',', ' ') }} FCFA)
                        </option>
                    @endforeach
                </select>
                @error('formation_id')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field" id="target-service-box">
                <label for="service_id">Choisir le service ciblé</label>
                <select id="service_id" name="service_id">
                    <option value="">-- Sélectionner un service --</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected((string) old('service_id', $banner?->service_id) === (string) $service->id)>
                            {{ $service->title }} ({{ $service->price !== null ? number_format($service->price, 0, ',', ' ').' FCFA' : 'Sur devis' }})
                        </option>
                    @endforeach
                </select>
                @error('service_id')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="field" id="target-url-box">
                <label for="action_url">Lien externe (https://...)</label>
                <input id="action_url" name="action_url" type="url" value="{{ old('action_url', $banner?->action_url) }}" placeholder="https://...">
                @error('action_url')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="card" style="background: #10101d; margin-bottom: 18px;">
            <strong style="display: block; margin-bottom: 6px;">Offre promotionnelle (facultatif)</strong>
            <p class="muted" style="margin: 0 0 12px; font-size: .85rem;">
                La réduction s’applique automatiquement sur le coût de la formation ou du service ciblé pendant la période définie (uniquement pour les clients n’ayant pas encore effectué de paiement avant la promo).
            </p>
            <div class="grid">
                <div>
                    <label for="discount_percent">Réduction en % (1 à 95, vide si pas de promo)</label>
                    <input id="discount_percent" name="discount_percent" type="number" min="1" max="95" value="{{ old('discount_percent', $banner?->discount_percent) }}" placeholder="Ex. 25">
                    @error('discount_percent')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="starts_at">Début de la promo / bannière</label>
                    <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $banner?->starts_at?->format('Y-m-d\TH:i')) }}">
                    @error('starts_at')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="ends_at">Fin de la promo / bannière</label>
                    <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $banner?->ends_at?->format('Y-m-d\TH:i')) }}">
                    @error('ends_at')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="field">
            <input type="hidden" name="is_active" value="0">
            <label>
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $banner?->is_active ?? true))>
                Bannière active
            </label>
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.banners.index') }}">Annuler</a>
        </div>
    </form>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const typeSelect = document.getElementById('target_type');
            const formationBox = document.getElementById('target-formation-box');
            const serviceBox = document.getElementById('target-service-box');
            const urlBox = document.getElementById('target-url-box');

            function syncTargetBoxes() {
                const value = typeSelect ? typeSelect.value : 'formation';
                if (formationBox) formationBox.style.display = value === 'formation' ? '' : 'none';
                if (serviceBox) serviceBox.style.display = value === 'service' ? '' : 'none';
                if (urlBox) urlBox.style.display = value === 'url' ? '' : 'none';
            }

            if (typeSelect) {
                typeSelect.addEventListener('change', syncTargetBoxes);
                syncTargetBoxes();
            }
        })();
    </script>
@endsection
