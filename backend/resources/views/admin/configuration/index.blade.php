@extends('admin.layout')

@section('title', 'Configuration · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Configuration</h1>
            <p class="muted">Paramètres généraux et coordonnées officielles affichés dans l’application mobile EDC.</p>
        </div>
    </div>

    <nav class="tabs" aria-label="Onglets de configuration">
        <a
            class="tab-link {{ $activeTab === 'contact' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'contact']) }}"
        >
            Contact
        </a>
    </nav>

    @if ($activeTab === 'contact')
        <section class="card">
            <h2 style="margin-top: 0;">Coordonnées de contact EDC</h2>
            <p class="muted" style="margin-top: 0;">
                Ces informations sont récupérées dynamiquement par l’application mobile (onglet Profil / Contact). Laissez un champ vide pour ne pas l’afficher.
            </p>

            <form method="post" action="{{ route('admin.configuration.contact.update') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="whatsapp">Numéro WhatsApp</label>
                    <input
                        id="whatsapp"
                        name="whatsapp"
                        value="{{ old('whatsapp', $contact['whatsapp']) }}"
                        placeholder="Ex. +225 07 48 74 61 40"
                    >
                    @error('whatsapp')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="phone">Numéro de téléphone (appel direct)</label>
                    <input
                        id="phone"
                        name="phone"
                        value="{{ old('phone', $contact['phone']) }}"
                        placeholder="Ex. +225 07 48 74 61 40"
                    >
                    @error('phone')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="email">Adresse e-mail de contact (facultatif)</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $contact['email']) }}"
                        placeholder="Ex. contact@excellencedc.com"
                    >
                    @error('email')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="address">Localisation / Adresse</label>
                    <input
                        id="address"
                        name="address"
                        value="{{ old('address', $contact['address']) }}"
                        placeholder="Ex. Sirasso, Korhogo, Côte d’Ivoire"
                    >
                    @error('address')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="actions">
                    <button type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    @endif
@endsection
