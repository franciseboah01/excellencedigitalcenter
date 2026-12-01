@extends('admin.layout')

@section('title', $title.' · Administration EDC')

@section('content')
    <h1>{{ $title }}</h1>
    @php($editing = $item !== null)
    <form class="card" method="post" action="{{ $editing ? route($routePrefix.'.update', $item) : route($routePrefix.'.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        @foreach ($fields as $field)
            @php($value = old($field['name'], data_get($item, $field['name'], $field['default'] ?? '')))
            <div class="field">
                @if (($field['type'] ?? 'text') === 'checkbox')
                    <input type="hidden" name="{{ $field['name'] }}" value="0">
                    <label>
                        <input type="checkbox" name="{{ $field['name'] }}" value="1" @checked((bool) $value)>
                        {{ $field['label'] }}
                    </label>
                @else
                    <label for="{{ $field['name'] }}">{{ $field['label'] }}</label>
                    @if (($field['type'] ?? 'text') === 'textarea')
                        <textarea id="{{ $field['name'] }}" name="{{ $field['name'] }}" @required($field['required'] ?? false)>{{ $value }}</textarea>
                    @elseif (($field['type'] ?? 'text') === 'select')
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
                            type="{{ $field['type'] ?? 'text' }}"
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
            <a class="button secondary" href="{{ route($routePrefix.'.index') }}">Annuler</a>
        </div>
    </form>
@endsection
