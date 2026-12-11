@extends('site.layout')

@php($waDigits = ! empty($contact['whatsapp']) ? preg_replace('/\D+/', '', $contact['whatsapp']) : null)

@section('title', 'Télécharger l’application mobile EDC · Excellence Digital Center')

@section('content')
    <section class="hero">
        <div class="container" style="max-width: 880px;">
            <span class="pill">Application mobile officielle Android · Gratuite</span>
            <h1>Ton centre de formation et tes services digitaux, directement dans ta poche</h1>
            <p>
                Accède à tes cours, vidéos, quiz, visioconférences, certificats officiels QR Code, paiements sécurisés en tranches (Mobile Money &amp; Carte bancaire) et messagerie directe avec ton formateur.
            </p>
            <div class="hero-actions">
                @if (is_file(public_path('downloads/EDC-App.apk')))
                    <a class="btn yellow" href="{{ asset('downloads/EDC-App.apk') }}" download="EDC-App.apk">📱 Télécharger EDC-App.apk (Gratuit)</a>
                @elseif (is_file(public_path('downloads/edc-mobile.apk')))
                    <a class="btn yellow" href="{{ asset('downloads/edc-mobile.apk') }}" download="EDC-App.apk">📱 Télécharger EDC-App.apk (Gratuit)</a>
                @else
                    <a class="btn yellow" href="{{ route('site.contact') }}">Demander le lien de téléchargement</a>
                @endif
                @if (! empty($waDigits))
                    <a
                        class="btn whatsapp"
                        href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Bonjour EDC, j’ai besoin d’un petit coup de main pour installer l’application mobile EDC.') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        💬 Besoin d’aide pour installer ?
                    </a>
                @endif
                <a class="btn ghost-light" href="{{ route('site.formations') }}">Voir les formations</a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container" style="max-width: 960px;">
            <h2 style="color:var(--deep);margin-top:0;margin-bottom:8px;">Comment installer l’application en 30 secondes (sans stress)</h2>
            <p class="muted" style="margin:0 0 22px;">
                L’application officielle EDC est téléchargée directement depuis notre serveur sécurisé HTTPS. Voici comment l’installer facilement sur Android :
            </p>
            <div class="grid">
                <article class="card">
                    <span class="tag">Étape 1</span>
                    <h3>Téléchargez EDC-App.apk</h3>
                    <p class="muted" style="margin:0;">
                        Cliquez sur le bouton jaune ci-dessus. Si votre téléphone affiche un message habituel sur les fichiers téléchargés hors Play Store, cliquez simplement sur « Télécharger quand même » — c’est notre application officielle sécurisée.
                    </p>
                </article>
                <article class="card">
                    <span class="tag">Étape 2</span>
                    <h3>Autorisez l’installation</h3>
                    <p class="muted" style="margin:0;">
                        Ouvrez le fichier téléchargé. Si Android vous le demande, activez « Autoriser cette source » dans vos paramètres puis appuyez sur Installer.
                    </p>
                </article>
                <article class="card">
                    <span class="tag">Étape 3</span>
                    <h3>Créez votre compte &amp; démarrez</h3>
                    <p class="muted" style="margin:0;">
                        Inscrivez-vous en quelques secondes, choisissez votre formation ou service, réglez en une ou plusieurs tranches par paiement sécurisé (Mobile Money ou Carte bancaire), et accédez immédiatement à vos cours !
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="section" style="background:#fff;border-top:1px solid var(--border);">
        <div class="container" style="max-width: 960px;">
            <h2 style="color:var(--deep);margin-top:0;margin-bottom:20px;">Ce que vous débloquez dans l’app</h2>
            <div class="grid">
                <article class="card">
                    <h3>Paiement flexible</h3>
                    <p class="muted" style="margin:0;">Réglez en tranches par Mobile Money ou Carte bancaire — cours ouverts dès le 1er versement.</p>
                </article>
                <article class="card">
                    <h3>Suivi humain réel</h3>
                    <p class="muted" style="margin:0;">Visioconférences et messagerie directe avec l’équipe et vos formateurs.</p>
                </article>
                <article class="card">
                    <h3>Certificat vérifiable</h3>
                    <p class="muted" style="margin:0;">Téléchargez et partagez votre certificat officiel avec QR Code.</p>
                </article>
                <article class="card">
                    <h3>Mises à jour intégrées</h3>
                    <p class="muted" style="margin:0;">L’application se met à jour automatiquement en un clic.</p>
                </article>
            </div>
        </div>
    </section>
@endsection
