@extends('admin.layout')

@section('title', $title.' · Administration EDC')

@section('content')
    <h1>{{ $title }}</h1>
    @php($editing = $item !== null)
    <form class="card" method="post" enctype="multipart/form-data" action="{{ $editing ? route($routePrefix.'.update', $item) : route($routePrefix.'.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        @foreach ($fields as $field)
            @php($fieldType = $field['type'] ?? 'text')
            @php($value = old($field['name'], data_get($item, $field['name'], $field['default'] ?? '')))
            <div class="field">
                @if ($fieldType === 'checkbox')
                    <input type="hidden" name="{{ $field['name'] }}" value="0">
                    <label>
                        <input type="checkbox" name="{{ $field['name'] }}" value="1" @checked((bool) $value)>
                        {{ $field['label'] }}
                    </label>
                @elseif ($fieldType === 'image')
                    <label for="{{ $field['name'] }}">{{ $field['label'] }}</label>
                    @php($previewId = 'preview-'.$field['name'])
                    @php($currentUrl = $field['current_url'] ?? null)
                    <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; margin-bottom: 10px;">
                        <div style="width: 220px; height: 124px; border-radius: 12px; overflow: hidden; border: 1px solid #34344d; background: #10101d; display: grid; place-items: center; flex-shrink: 0;">
                            <img
                                id="{{ $previewId }}"
                                src="{{ $currentUrl ?? '' }}"
                                alt="Aperçu"
                                style="width: 100%; height: 100%; object-fit: cover; {{ $currentUrl ? '' : 'display: none;' }}"
                            >
                            <span id="{{ $previewId }}-empty" class="muted" style="font-size: .85rem; padding: 8px; text-align: center; {{ $currentUrl ? 'display: none;' : '' }}">
                                Aucune image
                            </span>
                        </div>
                        <div style="flex: 1; min-width: 220px;">
                            <input
                                id="{{ $field['name'] }}"
                                name="{{ $field['name'] }}"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                data-image-preview="{{ $previewId }}"
                            >
                            <p class="muted" style="margin: 6px 0 0; font-size: .85rem;">
                                Format recommandé : 16:9 (ex. 1200×675 px). Cadrage automatique dans l’application mobile.
                            </p>
                            @if ($editing && $currentUrl)
                                <label style="font-weight: 400; margin-top: 10px; display: inline-flex; align-items: center; gap: 6px;">
                                    <input type="checkbox" name="remove_image" value="1" style="width: auto; margin: 0;">
                                    Supprimer l’image actuelle
                                </label>
                            @endif
                        </div>
                    </div>
                @else
                    <label for="{{ $field['name'] }}">{{ $field['label'] }}</label>
                    @if ($fieldType === 'textarea')
                        <textarea id="{{ $field['name'] }}" name="{{ $field['name'] }}" @required($field['required'] ?? false)>{{ $value }}</textarea>
                    @elseif ($fieldType === 'select')
                        <select id="{{ $field['name'] }}" name="{{ $field['name'] }}" @required($field['required'] ?? false)>
                            <option value="">---------------</option>
                            @foreach ($field['options'] as $optionValue => $optionLabel)
                                <option value="{{ $optionValue }}" @selected((string) $value !== '' && (string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    @else
                        <input
                            id="{{ $field['name'] }}"
                            name="{{ $field['name'] }}"
                            type="{{ $fieldType }}"
                            value="{{ $value }}"
                            @required($field['required'] ?? false)
                            @if (isset($field['min'])) min="{{ $field['min'] }}" @endif
                            @if (isset($field['max'])) max="{{ $field['max'] }}" @endif
                        >
                    @endif
                @endif
                @error($field['name'])
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>
        @endforeach

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route($routePrefix.'.index') }}">Annuler</a>
        </div>
    </form>
@endsection
