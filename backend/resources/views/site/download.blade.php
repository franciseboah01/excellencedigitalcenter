@extends('site.layout')

@section('title', 'Télécharger l’application · Excellence Digital Center')

@section('content')
    <section class="hero">
        <div class="container" style="max-width: 820px;">
            <span class="pill">Application mobile officielle EDC</span>
            <h1>Apprenez et gérez vos services EDC partout depuis votre smartphone</h1>
            <p>
                Accédez à vos cours, quiz, visioconférences, certificats officiels, paiements et messagerie directe avec l’équipe EDC.
            </p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                @if (is_file(public_path('downloads/EDC-App.apk')))
                    <a class="btn yellow" href="{{ asset('downloads/EDC-App.apk') }}" download="EDC-App.apk">Télécharger EDC-App.apk</a>
                @elseif (is_file(public_path('downloads/edc-mobile.apk')))
                    <a class="btn yellow" href="{{ asset('downloads/edc-mobile.apk') }}" download="EDC-App.apk">Télécharger EDC-App.apk</a>
                @else
                    <a class="btn yellow" href="{{ route('site.contact') }}">Demander le lien de téléchargement</a>
                @endif
                <a class="btn outline" href="{{ route('site.formations') }}">Voir les formations</a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container" style="max-width: 820px;">
            <h2 style="color:var(--deep);margin-top:0;">Comment démarrer en 3 étapes</h2>
            <div class="grid">
                <div class="card">
                    <span class="tag">Étape 1</span>
                    <h3>Installez l’application</h3>
                    <p class="muted">Téléchargez l’application EDC sur votre téléphone Android et créez votre compte en quelques secondes.</p>
                </div>
                <div class="card">
                    <span class="tag">Étape 2</span>
                    <h3>Choisissez une formation ou un service</h3>
                    <p class="muted">Parcourez le catalogue, envoyez votre demande et réglez en une ou plusieurs tranches via Wave.</p>
                </div>
                <div class="card">
                    <span class="tag">Étape 3</span>
                    <h3>Suivez vos cours &amp; obtenez votre certificat</h3>
                    <p class="muted">Accédez aux ressources et visioconférences dès le 1er paiement validé, puis décrochez votre certificat officiel.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
