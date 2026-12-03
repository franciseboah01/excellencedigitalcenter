@extends('site.layout')

@section('title', 'Contact · Excellence Digital Center')

@section('content')
    <section class="section">
        <div class="container" style="max-width: 900px;">
            <h1 style="margin-top:0;color:var(--deep);">Contactez Excellence Digital Center</h1>
            <p class="muted" style="margin-bottom:24px;">Notre équipe est disponible pour répondre à toutes vos questions sur nos formations et services.</p>

            <div class="grid">
                @if (! empty($contact['whatsapp']))
                    @php($waDigits = preg_replace('/\D+/', '', $contact['whatsapp']))
                    <div class="card">
                        <span class="tag">WhatsApp</span>
                        <h3>{{ $contact['whatsapp'] }}</h3>
                        <p class="muted">Réponse rapide par message WhatsApp.</p>
                        <a class="btn" href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">Discuter sur WhatsApp</a>
                    </div>
                @endif

                @if (! empty($contact['phone']))
                    <div class="card">
                        <span class="tag">Téléphone</span>
                        <h3>{{ $contact['phone'] }}</h3>
                        <p class="muted">Appelez-nous directement.</p>
                        <a class="btn outline" href="tel:{{ $contact['phone'] }}">Appeler</a>
                    </div>
                @endif

                @if (! empty($contact['email']))
                    <div class="card">
                        <span class="tag">E-mail</span>
                        <h3>{{ $contact['email'] }}</h3>
                        <p class="muted">Pour vos demandes détaillées et partenariats.</p>
                        <a class="btn outline" href="mailto:{{ $contact['email'] }}">Envoyer un e-mail</a>
                    </div>
                @endif

                @if (! empty($contact['address']))
                    <div class="card">
                        <span class="tag">Adresse</span>
                        <h3>{{ $contact['address'] }}</h3>
                        <p class="muted">Venez nous rencontrer au centre.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
