@extends('admin.layout')

@section('title', 'Configuration · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Configuration</h1>
            <p class="muted">Paramètres centralisés de contact, d’évaluation (quiz) et de génération des certificats EDC.</p>
        </div>
    </div>

    <nav class="tabs" aria-label="Onglets de configuration">
        <a
            class="tab-link {{ $activeTab === 'contact' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'contact']) }}"
        >
            Contact
        </a>
        <a
            class="tab-link {{ $activeTab === 'paiement' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'paiement']) }}"
        >
            Paiement
        </a>
        <a
            class="tab-link {{ $activeTab === 'quiz' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'quiz']) }}"
        >
            Quiz
        </a>
        <a
            class="tab-link {{ $activeTab === 'certificat' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'certificat']) }}"
        >
            Certificat
        </a>
        <a
            class="tab-link {{ $activeTab === 'securite' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'securite']) }}"
        >
            Sécurité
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
    @elseif ($activeTab === 'paiement')
        <section class="card">
            <h2 style="margin-top: 0;">Paramètres de paiement (Lien Wave &amp; frais)</h2>
            <p class="muted" style="margin-top: 0;">
                Configurez le lien de paiement qui ouvre l’application de paiement avec le montant pré-rempli (<code>?amount=...</code>) ainsi que les frais de transaction à la charge du client (arrondis au multiple de 5 FCFA supérieur).
            </p>

            <form method="post" action="{{ route('admin.configuration.payment.update') }}">
                @csrf
                @method('PUT')

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="provider_name">Moyen de paiement</label>
                        <input
                            id="provider_name"
                            name="provider_name"
                            value="{{ old('provider_name', $payment['provider_name']) }}"
                            placeholder="Ex. Wave"
                            required
                        >
                        @error('provider_name')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="fee_percent">Frais de transaction client (%)</label>
                        <input
                            id="fee_percent"
                            name="fee_percent"
                            type="number"
                            step="0.1"
                            min="0"
                            max="50"
                            value="{{ old('fee_percent', $payment['fee_percent']) }}"
                            required
                        >
                        @error('fee_percent')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="base_url">Lien de paiement de base (sans <code>?amount=...</code>)</label>
                    <input
                        id="base_url"
                        name="base_url"
                        type="url"
                        value="{{ old('base_url', $payment['base_url']) }}"
                        placeholder="Ex. https://pay.wave.com/m/M_.../c/ci/"
                    >
                    @error('base_url')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="instructions">Instructions affichées au client (facultatif)</label>
                    <textarea id="instructions" name="instructions" placeholder="Ex. Effectuez le paiement sur Wave puis envoyez la capture d’écran du reçu ici.">{{ old('instructions', $payment['instructions']) }}</textarea>
                    @error('instructions')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="actions">
                    <button type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    @elseif ($activeTab === 'quiz')
        <section class="card">
            <h2 style="margin-top: 0;">Paramètres des quiz</h2>
            <p class="muted" style="margin-top: 0;">
                Définissez les valeurs par défaut lors de la création d’un quiz ainsi que les règles de tentatives appliquées côté serveur.
            </p>

            <form method="post" action="{{ route('admin.configuration.quiz.update') }}">
                @csrf
                @method('PUT')

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="default_duration_minutes">Durée par défaut (minutes)</label>
                        <input
                            id="default_duration_minutes"
                            name="default_duration_minutes"
                            type="number"
                            min="1"
                            max="180"
                            value="{{ old('default_duration_minutes', $quiz['default_duration_minutes']) }}"
                            required
                        >
                        @error('default_duration_minutes')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="default_passing_score">Score minimal de réussite par défaut (%)</label>
                        <input
                            id="default_passing_score"
                            name="default_passing_score"
                            type="number"
                            min="1"
                            max="100"
                            value="{{ old('default_passing_score', $quiz['default_passing_score']) }}"
                            required
                        >
                        @error('default_passing_score')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="max_attempts">Nombre maximal de tentatives (0 = illimité)</label>
                        <input
                            id="max_attempts"
                            name="max_attempts"
                            type="number"
                            min="0"
                            max="100"
                            value="{{ old('max_attempts', $quiz['max_attempts']) }}"
                            required
                        >
                        @error('max_attempts')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="cooldown_minutes">Délai avant nouvelle tentative après échec (minutes, 0 = aucun)</label>
                        <input
                            id="cooldown_minutes"
                            name="cooldown_minutes"
                            type="number"
                            min="0"
                            max="10080"
                            value="{{ old('cooldown_minutes', $quiz['cooldown_minutes']) }}"
                            required
                        >
                        @error('cooldown_minutes')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="actions">
                    <button type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    @elseif ($activeTab === 'certificat')
        <section class="card">
            <h2 style="margin-top: 0;">Paramètres des certificats</h2>
            <p class="muted" style="margin-top: 0;">
                Personnalisez les mentions officielles, le préfixe de numérotation, le signataire et les règles de délivrance des certificats EDC.
            </p>

            <form method="post" action="{{ route('admin.configuration.certificate.update') }}">
                @csrf
                @method('PUT')

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="code_prefix">Préfixe des codes certificats</label>
                        <input
                            id="code_prefix"
                            name="code_prefix"
                            value="{{ old('code_prefix', $certificate['code_prefix']) }}"
                            placeholder="Ex. EDC"
                            required
                        >
                        @error('code_prefix')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="organization_name">Nom de l’organisme</label>
                        <input
                            id="organization_name"
                            name="organization_name"
                            value="{{ old('organization_name', $certificate['organization_name']) }}"
                            required
                        >
                        @error('organization_name')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="tagline">Devise / Slogan</label>
                        <input
                            id="tagline"
                            name="tagline"
                            value="{{ old('tagline', $certificate['tagline']) }}"
                            required
                        >
                        @error('tagline')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="eyebrow">Mention officielle (sur-titre)</label>
                        <input
                            id="eyebrow"
                            name="eyebrow"
                            value="{{ old('eyebrow', $certificate['eyebrow']) }}"
                            required
                        >
                        @error('eyebrow')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="title">Titre principal du certificat</label>
                    <input
                        id="title"
                        name="title"
                        value="{{ old('title', $certificate['title']) }}"
                        required
                    >
                    @error('title')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="signatory_name">Nom du signataire / Direction</label>
                        <input
                            id="signatory_name"
                            name="signatory_name"
                            value="{{ old('signatory_name', $certificate['signatory_name']) }}"
                            required
                        >
                        @error('signatory_name')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="signatory_role">Fonction du signataire (facultatif)</label>
                        <input
                            id="signatory_role"
                            name="signatory_role"
                            value="{{ old('signatory_role', $certificate['signatory_role']) }}"
                            placeholder="Ex. Directeur Général"
                        >
                        @error('signatory_role')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="city">Lieu / Ville de délivrance (facultatif)</label>
                    <input
                        id="city"
                        name="city"
                        value="{{ old('city', $certificate['city']) }}"
                        placeholder="Ex. Korhogo, Côte d’Ivoire"
                    >
                    @error('city')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <input type="hidden" name="auto_issue" value="0">
                    <label>
                        <input type="checkbox" name="auto_issue" value="1" @checked((bool) old('auto_issue', $certificate['auto_issue']))>
                        Délivrer automatiquement le certificat dès qu’un apprenant réussit le quiz
                    </label>
                </div>

                <div class="field">
                    <input type="hidden" name="show_score" value="0">
                    <label>
                        <input type="checkbox" name="show_score" value="1" @checked((bool) old('show_score', $certificate['show_score']))>
                        Afficher le score obtenu sur le certificat officiel
                    </label>
                </div>

                <div class="actions">
                    <button type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    @elseif ($activeTab === 'securite')
        <section class="card">
            <h2 style="margin-top: 0;">Validation des inscriptions (avec ou sans code)</h2>
            <p class="muted" style="margin-top: 0;">
                Choisissez si les nouveaux comptes créés dans l’application mobile doivent confirmer leur adresse e-mail avec un code à 6 chiffres ou être validés automatiquement sans code.
            </p>

            <form method="post" action="{{ route('admin.configuration.security.update') }}">
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="require-email-verification">Mode de validation à l’inscription</label>
                    <select id="require-email-verification" name="require_email_verification" required>
                        <option value="1" @selected((bool) old('require_email_verification', $auth['require_email_verification']))>
                            Avec code de vérification par e-mail (recommandé)
                        </option>
                        <option value="0" @selected(! (bool) old('require_email_verification', $auth['require_email_verification']))>
                            Sans code — validation automatique immédiate
                        </option>
                    </select>
                </div>

                <div class="field">
                    <label for="min-app-version">Version minimale requise de l’application mobile (ex. 1.0.0)</label>
                    <input
                        id="min-app-version"
                        name="min_app_version"
                        value="{{ old('min_app_version', $auth['min_app_version'] ?? '1.0.0') }}"
                        placeholder="1.0.0"
                    >
                    @error('min_app_version')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="update-url">URL de mise à jour de l’application mobile (HTTPS)</label>
                    <input
                        id="update-url"
                        name="update_url"
                        type="url"
                        value="{{ old('update_url', $auth['update_url'] ?? '') }}"
                        placeholder="https://excellencedc.alwaysdata.net/telecharger"
                    >
                    @error('update_url')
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
