@extends('admin.layout')

@section('title', 'Export des données · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Export des données</h1>
            <p class="muted">Téléchargez tout type de données EDC au format CSV (compatible Microsoft Excel avec accents UTF-8).</p>
        </div>
    </div>

    <form method="post" action="{{ route('admin.exports.download') }}" class="card" style="margin-bottom: 20px;">
        @csrf

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="export-dataset">Type de données à exporter</label>
                <select id="export-dataset" name="dataset" required>
                    <option value="">---------------</option>
                    @foreach ($datasets as $key => $label)
                        <option value="{{ $key }}" @selected(old('dataset') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('dataset')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="export-formation">Formation (facultatif)</label>
                <select id="export-formation" name="formation_id">
                    <option value="">---------------</option>
                    @foreach ($formations as $formation)
                        <option value="{{ $formation->id }}">{{ $formation->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="export-from">Du (facultatif)</label>
                <input id="export-from" name="from" type="date" value="{{ old('from') }}">
            </div>
            <div>
                <label for="export-to">Au (facultatif)</label>
                <input id="export-to" name="to" type="date" value="{{ old('to') }}">
            </div>
        </div>

        <div class="actions">
            <button type="submit">Télécharger le fichier CSV (Excel)</button>
        </div>
    </form>

    <div class="grid">
        @foreach ($datasets as $key => $label)
            <form method="post" action="{{ route('admin.exports.download') }}" class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
                @csrf
                <input type="hidden" name="dataset" value="{{ $key }}">
                <div>
                    <strong>{{ $label }}</strong>
                    <p class="muted" style="margin:6px 0 0;font-size:.86rem;">Export complet instantané au format CSV Excel.</p>
                </div>
                <button type="submit" class="secondary">Exporter</button>
            </form>
        @endforeach
    </div>
@endsection
