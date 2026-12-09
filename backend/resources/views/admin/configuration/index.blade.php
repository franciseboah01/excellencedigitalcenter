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
        <a
            class="tab-link {{ $activeTab === 'maintenance' ? 'active' : '' }}"
            href="{{ route('admin.configuration.index', ['tab' => 'maintenance']) }}"
        >
            Nettoyage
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

                <hr style="border: 0; border-top: 1px solid var(--border); margin: 22px 0;">
                <h3 style="margin: 0 0 8px;">Paiement en ligne automatique — Chariow (Mobile Money &amp; Carte)</h3>
                <p class="muted" style="margin: 0 0 14px; font-size: .9rem;">
                    Permet la validation automatique des paiements via Pulse (webhook HMAC-SHA256) :
                    paiements intégraux via l’API Checkout (<code>chariow_product_id</code> sur chaque formation) <strong>et</strong> paiements partiels libres via un lien produit Chariow « Prix libre ».
                </p>

                <div class="field">
                    <input type="hidden" name="chariow_enabled" value="0">
                    <label>
                        <input type="checkbox" name="chariow_enabled" value="1" @checked((bool) old('chariow_enabled', $payment['chariow_enabled']))>
                        Activer le paiement en ligne Chariow dans l’application mobile
                    </label>
                </div>

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="chariow_flexible_url">Lien produit Chariow « Prix libre » (paiements partiels &amp; services)</label>
                        <input
                            id="chariow_flexible_url"
                            name="chariow_flexible_url"
                            type="url"
                            value="{{ old('chariow_flexible_url', $payment['chariow_flexible_url']) }}"
                            placeholder="https://votre-boutique.mychariow.shop/paiement-edc"
                        >
                        @error('chariow_flexible_url')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="chariow_flexible_product_id">ID produit Chariow « Prix libre » (facultatif)</label>
                        <input
                            id="chariow_flexible_product_id"
                            name="chariow_flexible_product_id"
                            value="{{ old('chariow_flexible_product_id', $payment['chariow_flexible_product_id']) }}"
                            placeholder="Ex. prd_..."
                        >
                        @error('chariow_flexible_product_id')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="chariow_min_amount">Montant minimum Chariow (FCFA — en dessous, bascule automatique sur Wave)</label>
                    <input
                        id="chariow_min_amount"
                        name="chariow_min_amount"
                        type="number"
                        min="0"
                        max="1000000"
                        value="{{ old('chariow_min_amount', $payment['chariow_min_amount']) }}"
                    >
                    <div class="muted" style="font-size: .82rem; margin-top: 4px;">
                        Ex. <strong>5000</strong> : pour tout service ou solde restant inférieur à 5 000 FCFA, l’application masque Chariow et propose directement Wave. (0 = aucun seuil).
                    </div>
                    @error('chariow_min_amount')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <hr style="border: 0; border-top: 1px solid var(--border); margin: 22px 0;">
                <h3 style="margin: 0 0 8px;">Expiration automatique des inscriptions non payées</h3>

                <div class="field">
                    <label for="unpaid_enrollment_expiry_days">Délai avant suppression automatique des inscriptions non payées (jours)</label>
                    <input
                        id="unpaid_enrollment_expiry_days"
                        name="unpaid_enrollment_expiry_days"
                        type="number"
                        min="0"
                        max="365"
                        value="{{ old('unpaid_enrollment_expiry_days', $payment['unpaid_enrollment_expiry_days']) }}"
                    >
                    <div class="muted" style="font-size: .82rem; margin-top: 4px;">
                        Ex. <strong>3</strong> : toute inscription restée à 0 FCFA (sans paiement validé ni preuve en vérification) est automatiquement retirée après 3 jours. Le client pourra se réinscrire à tout moment. (0 = désactivé).
                    </div>
                    @error('unpaid_enrollment_expiry_days')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div style="padding: 12px 14px; border-radius: 10px; background: rgba(59, 130, 246, 0.08); border: 1px solid rgba(59, 130, 246, 0.25); margin-bottom: 18px; font-size: .88rem; line-height: 1.6;">
                    <div>
                        Clé API serveur (<code>CHARIOW_API_KEY</code>) :
                        <strong style="color: {{ $chariowEnv['has_api_key'] ? '#4ade80' : '#f87171' }};">
                            {{ $chariowEnv['has_api_key'] ? 'Configurée ✓' : 'Non configurée (.env)' }}
                        </strong>
                    </div>
                    <div>
                        Secret Webhook Pulse (<code>CHARIOW_WEBHOOK_SECRET</code>) :
                        <strong style="color: {{ $chariowEnv['has_webhook_secret'] ? '#4ade80' : '#f87171' }};">
                            {{ $chariowEnv['has_webhook_secret'] ? 'Configuré ✓' : 'Non configuré (.env)' }}
                        </strong>
                    </div>
                    <div>
                        URL Pulse à renseigner dans Chariow (événement <em>Successful Sale</em>) :
                        <code>{{ $chariowEnv['webhook_url'] }}</code>
                    </div>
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

                <hr style="border: 0; border-top: 1px solid var(--border); margin: 20px 0;">
                <h3 style="margin: 0 0 8px;">Lecture obligatoire des cours (Anti-triche)</h3>
                <p class="muted" style="margin: 0 0 14px; font-size: .9rem;">
                    Empêche les apprenants de passer le quiz sans avoir lu leurs cours. Une fois terminé, un cours reste toujours accessible librement pour révision.
                </p>

                <div class="field">
                    <input type="hidden" name="require_course_completion" value="0">
                    <label>
                        <input type="checkbox" name="require_course_completion" value="1" @checked((bool) old('require_course_completion', $quiz['require_course_completion']))>
                        Exiger la lecture complète des cours avant d’autoriser l’accès au quiz
                    </label>
                </div>

                <div class="field">
                    <input type="hidden" name="sequential_courses" value="0">
                    <label>
                        <input type="checkbox" name="sequential_courses" value="1" @checked((bool) old('sequential_courses', $quiz['sequential_courses']))>
                        Déblocage progressif : chaque cours doit être terminé pour débloquer le suivant
                    </label>
                </div>

                <div class="grid" style="margin-bottom: 16px;">
                    <div>
                        <label for="required_course_scope">Ressources obligatoires avant le quiz</label>
                        <select id="required_course_scope" name="required_course_scope">
                            <option value="cours" @selected(old('required_course_scope', $quiz['required_course_scope']) === 'cours')>
                                Uniquement les chapitres de l’onglet « Cours » (recommandé)
                            </option>
                            <option value="all" @selected(old('required_course_scope', $quiz['required_course_scope']) === 'all')>
                                Toutes les ressources actives (Cours, Fichiers, Vidéos, Exercices)
                            </option>
                        </select>
                        @error('required_course_scope')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div>
                        <label for="min_course_read_seconds">Temps minimal de lecture par cours (secondes)</label>
                        <input
                            id="min_course_read_seconds"
                            name="min_course_read_seconds"
                            type="number"
                            min="0"
                            max="600"
                            value="{{ old('min_course_read_seconds', $quiz['min_course_read_seconds']) }}"
                            required
                        >
                        <div class="muted" style="font-size: .82rem; margin-top: 4px;">
                            Ex. 60 = 1 min · 120 = 2 min · <strong>180 = 3 min</strong> (0 = pas de chrono, max 600 s).
                        </div>
                        @error('min_course_read_seconds')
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

            <form method="post" action="{{ route('admin.configuration.certificate.update') }}" enctype="multipart/form-data">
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
                    <label for="background_image">Modèle de certificat vierge (image A4 paysage — PNG, JPG ou WebP, max 5 Mo)</label>
                    <input
                        id="background_image"
                        name="background_image"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                    >
                    <div class="muted" style="font-size: .85rem; margin-top: 6px;">
                        Format recommandé : <strong>A4 paysage</strong> (ratio 297 × 210 mm, ex. 1754 × 1240 px).
                        @if (! empty($certificate['background_path']))
                            Un modèle personnalisé est actuellement actif.
                        @else
                            Modèle EDC par défaut actuellement actif.
                        @endif
                    </div>
                    @error('background_image')
                        <div class="error">{{ $message }}</div>
                    @enderror
                    @if (! empty($certificate['background_path']))
                        <label style="margin-top: 8px; display: inline-flex; align-items: center; gap: 8px; font-weight: 500;">
                            <input type="checkbox" name="remove_background_image" value="1">
                            Supprimer le modèle personnalisé et revenir au modèle EDC par défaut
                        </label>
                    @endif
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

                <div class="actions" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <button type="submit">Enregistrer</button>
                    <a
                        href="{{ route('admin.configuration.certificate.preview') }}"
                        target="_blank"
                        rel="noopener"
                        class="btn secondary"
                    >
                        Ouvrir l’aperçu plein écran / PDF
                    </a>
                </div>
            </form>
        </section>

        @include('admin.configuration._certificate_preview')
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
                    <label for="latest-app-version">Dernière version publiée de l’application mobile (mise à jour facultative)</label>
                    <input
                        id="latest-app-version"
                        name="latest_app_version"
                        value="{{ old('latest_app_version', $auth['latest_app_version'] ?? '1.0.0') }}"
                        placeholder="1.0.0"
                    >
                    @error('latest_app_version')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field">
                    <label for="min-app-version">Version minimale requise (mise à jour obligatoire / bloquante)</label>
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
    @elseif ($activeTab === 'maintenance')
        <section class="card">
            <h2 style="margin-top: 0;">Nettoyage de comptes de test &amp; données liées</h2>
            <p class="muted" style="margin-top: 0;">
                Permet de supprimer définitivement des comptes clients de test même s’ils possèdent des formations, demandes ou paiements en cours ou en attente.
                <strong>Chaque suppression est intégralement tracée dans le journal d’audit.</strong>
                Les comptes Administrateurs, Formateurs et Super Admin sont automatiquement protégés.
            </p>

            @if ($errors->any())
                <div class="error" style="margin-bottom: 14px;">{{ $errors->first() }}</div>
            @endif

            @if ($clientAccounts->isEmpty())
                <p class="muted">Aucun compte client trouvé.</p>
            @else
                <form
                    method="post"
                    action="{{ route('admin.configuration.maintenance.purge-accounts') }}"
                    data-confirm="Confirmez-vous l’exécution irréversible des actions de nettoyage cochées sur les comptes sélectionnés ? Une trace complète sera enregistrée dans le journal d’audit."
                    data-confirm-title="Exécuter le nettoyage ?"
                    data-confirm-button="Supprimer définitivement"
                    data-confirm-variant="danger"
                >
                    @csrf

                    <div class="field" style="background: rgba(239, 68, 68, .08); border: 1px solid rgba(239, 68, 68, .3); border-radius: 10px; padding: 14px; margin-bottom: 18px;">
                        <label style="margin-bottom: 10px; color: #fca5a5;">1. Cochez les actions à exécuter :</label>
                        <div style="display: grid; gap: 8px;">
                            <label style="font-weight: 400; display: flex; align-items: center; gap: 8px; margin: 0;">
                                <input type="checkbox" name="actions[]" value="delete_payments" checked style="width: auto; margin: 0;">
                                Supprimer les paiements (en attente, refusés, validés) et leurs captures privées
                            </label>
                            <label style="font-weight: 400; display: flex; align-items: center; gap: 8px; margin: 0;">
                                <input type="checkbox" name="actions[]" value="delete_enrollments" checked style="width: auto; margin: 0;">
                                Supprimer les inscriptions aux formations, progressions, quiz et certificats
                            </label>
                            <label style="font-weight: 400; display: flex; align-items: center; gap: 8px; margin: 0;">
                                <input type="checkbox" name="actions[]" value="delete_service_requests" checked style="width: auto; margin: 0;">
                                Supprimer les demandes de services et leurs pièces jointes
                            </label>
                            <label style="font-weight: 600; display: flex; align-items: center; gap: 8px; margin: 0; color: #fca5a5;">
                                <input type="checkbox" name="actions[]" value="delete_account" checked style="width: auto; margin: 0;">
                                Supprimer définitivement le(s) compte(s) utilisateur(s) sélectionné(s)
                            </label>
                        </div>
                    </div>

                    <div class="field">
                        <label>2. Sélectionnez le(s) compte(s) client(s) à nettoyer :</label>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="width: 36px;">Choix</th>
                                        <th>Client</th>
                                        <th>Formations</th>
                                        <th>Demandes</th>
                                        <th>Paiements</th>
                                        <th>État</th>
                                        <th>Créé le</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($clientAccounts as $client)
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="user_ids[]" value="{{ $client->id }}" style="width: auto; margin: 0;">
                                            </td>
                                            <td>
                                                <strong>{{ $client->name }}</strong><br>
                                                <span class="muted">{{ $client->email }}</span>
                                            </td>
                                            <td>{{ $client->formation_enrollments_count }}</td>
                                            <td>{{ $client->service_requests_count }}</td>
                                            <td>{{ $client->payments_count }}</td>
                                            <td>
                                                @if ($client->anonymized_at)
                                                    <span class="badge inactive">Anonymisé</span>
                                                @elseif ($client->is_active)
                                                    <span class="badge active">Actif</span>
                                                @else
                                                    <span class="badge inactive">Suspendu</span>
                                                @endif
                                            </td>
                                            <td>{{ $client->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="actions" style="margin-top: 16px;">
                        <button type="submit" class="danger">Exécuter les suppressions cochées</button>
                    </div>
                </form>
            @endif
        </section>
    @endif
@endsection
