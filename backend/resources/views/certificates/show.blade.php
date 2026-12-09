<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=3">
    <title>Certificat · {{ $certificate->certificate_code }} · EDC</title>
    <style>
        @font-face {
            font-family: 'Alex Brush';
            src: url("{{ asset('fonts/AlexBrush-Regular.ttf') }}") format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @page {
            size: A4 landscape;
            margin: 0;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100%;
            font-family: "Georgia", "Times New Roman", serif;
            background: #0f172a;
            color: #102a5c;
        }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px 12px 24px;
            overflow-x: hidden;
        }
        body.embedded {
            height: 100vh;
            min-height: 100vh;
            padding: 6px;
            background: #0b1220;
            overflow: hidden;
        }
        .toolbar {
            width: min(1123px, 100%);
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
        }
        body.embedded .toolbar {
            display: none;
        }
        .toolbar-info {
            font-size: .92rem;
            font-weight: 600;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border: 0;
            border-radius: 10px;
            background: #0e4fd6;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-size: .92rem;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
        }
        .btn:hover { background: #1d4ed8; }
        .btn-accent {
            background: #ffd60a;
            color: #0b2458;
        }
        .btn-accent:hover {
            background: #f2c800;
            color: #0b2458;
        }
        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Bandeau & Relevé officiel de vérification pour recruteurs (masqués en ?embed=1) */
        .verified-banner {
            width: min(1123px, 100%);
            margin: 0 auto 14px;
            padding: 14px 18px;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.16), rgba(5, 150, 105, 0.1));
            border: 1px solid rgba(52, 211, 153, 0.45);
            color: #ecfdf5;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .verified-banner-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .verified-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #10b981;
            color: #ffffff;
            display: grid;
            place-items: center;
            font-weight: 900;
            font-size: 16px;
            flex-shrink: 0;
        }
        .verified-title {
            font-weight: 800;
            font-size: .96rem;
            color: #ffffff;
        }
        .verified-sub {
            font-size: .82rem;
            color: #a7f3d0;
        }
        .verified-code-pill {
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(167, 243, 208, 0.35);
            font-weight: 800;
            font-size: .84rem;
            letter-spacing: .04em;
            color: #ffffff;
        }
        body.embedded .verified-banner,
        body.embedded .transcript-panel {
            display: none !important;
        }

        .transcript-panel {
            width: min(1123px, 100%);
            margin: 22px auto 12px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 18px 46px rgba(0, 0, 0, 0.32);
            padding: 28px 32px;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #0f172a;
        }
        .transcript-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 2px solid #e2e8f0;
        }
        .transcript-eyebrow {
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #059669;
            margin-bottom: 4px;
        }
        .transcript-header h2 {
            margin: 0;
            font-size: 1.32rem;
            color: #0b2458;
        }
        .transcript-meta {
            margin: 6px 0 0;
            font-size: .9rem;
            color: #475569;
        }
        .transcript-kpis {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
            margin: 20px 0 24px;
        }
        .kpi-card {
            padding: 16px 18px;
            border-radius: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .kpi-card.highlight {
            background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%);
            border-color: #bfdbfe;
        }
        .kpi-label {
            font-size: .78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #64748b;
            margin-bottom: 6px;
        }
        .kpi-value {
            font-size: 1.45rem;
            font-weight: 900;
            color: #0b2458;
            line-height: 1.15;
        }
        .kpi-sub {
            margin-top: 5px;
            font-size: .82rem;
            font-weight: 600;
            color: #047857;
        }
        .transcript-section-title {
            margin: 22px 0 12px;
            font-size: 1.02rem;
            font-weight: 800;
            color: #0b2458;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .transcript-table-wrap {
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }
        .transcript-table {
            width: 100%;
            border-collapse: collapse;
            font-size: .9rem;
        }
        .transcript-table th {
            text-align: left;
            padding: 11px 14px;
            background: #f1f5f9;
            color: #334155;
            font-size: .78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 1px solid #e2e8f0;
        }
        .transcript-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #0f172a;
        }
        .transcript-table tr:last-child td {
            border-bottom: 0;
        }
        .status-pass {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            background: #ecfdf5;
            color: #047857;
            font-weight: 800;
            font-size: .78rem;
            white-space: nowrap;
        }
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 10px;
        }
        .course-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: .88rem;
        }
        .course-check {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #dcfce7;
            color: #15803d;
            display: grid;
            place-items: center;
            font-size: 12px;
            font-weight: 900;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .course-title {
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }
        .course-kind {
            font-size: .75rem;
            color: #64748b;
            margin-top: 2px;
        }
        .transcript-footer {
            margin-top: 22px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-size: .8rem;
            color: #64748b;
        }
        .transcript-footer code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: .78rem;
            color: #0b2458;
            word-break: break-all;
        }

        /* Conteneur redimensionné exactement au ratio A4 paysage (1123 × 794) */
        .stage {
            position: relative;
            width: 1123px;
            height: 794px;
            box-shadow: 0 22px 60px rgba(0, 0, 0, 0.45);
            background: #ffffff;
            overflow: hidden;
            flex-shrink: 0;
        }
        body.embedded .stage {
            box-shadow: none;
        }

        /* Feuille canonique A4 paysage 1123 × 794 : proportions identiques sur mobile, PC et PDF */
        .sheet {
            position: absolute;
            top: 0;
            left: 0;
            width: 1123px;
            height: 794px;
            transform-origin: top left;
            background: #ffffff url("{{ $settings['background_url'] ?? asset('images/certificate-bg.png') }}") center / 100% 100% no-repeat;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .layer {
            position: absolute;
            left: 0;
            right: 0;
            text-align: center;
        }

        /* Logo EDC en haut à gauche : carré arrondi bleu texte blanc | EXCELLENCE / DIGITAL CENTER / slogan */
        .edc-logo-lockup {
            position: absolute;
            top: 95px;
            left: 96px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: "Segoe UI", system-ui, sans-serif;
            text-align: left;
            z-index: 5;
        }
        .edc-badge {
            display: inline-grid;
            place-items: center;
            width: 46px;
            height: 46px;
            padding: 0;
            border-radius: 11px;
            background: linear-gradient(135deg, #1976f3 0%, #0b3ba8 100%);
            color: #ffffff;
            font-size: 16px;
            font-weight: 900;
            letter-spacing: .04em;
            line-height: 1;
            flex-shrink: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .edc-divider {
            width: 2px;
            height: 44px;
            background: linear-gradient(180deg, #a0712d, #d4af37, #a0712d);
            border-radius: 2px;
            flex-shrink: 0;
        }
        .edc-wordmark {
            display: flex;
            flex-direction: column;
            line-height: 1.08;
        }
        .edc-wordmark .line-1 {
            font-size: 14.5px;
            font-weight: 900;
            letter-spacing: .12em;
            color: #0b2458;
            text-transform: uppercase;
        }
        .edc-wordmark .line-2 {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: .16em;
            color: #0e4fd6;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .edc-wordmark .slogan {
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: .05em;
            color: #a0712d;
            margin-top: 3px;
        }

        /* Haut : titre sur une seule ligne descendu juste au-dessus de l'ornement */
        .top-block {
            top: 167px;
            padding: 0 90px;
        }
        .cert-title {
            font-size: 33px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #0b2458;
            margin: 0;
            line-height: 1.1;
            white-space: nowrap;
        }
        .cert-subtitle {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #a0712d;
            margin-top: 6px;
        }

        /* Zone centrale : "Décerné à" remonté de 1,5 cm (juste sous l'ornement) + nom ancré au-dessus du trait central */
        .presented-block {
            top: 282px;
            padding: 0 220px;
        }
        .learner-block {
            top: 302px;
            height: 112px;
            padding: 0 220px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .presented {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 13px;
            color: #475569;
            margin: 0;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .learner-name {
            font-family: 'Alex Brush', "Brush Script MT", cursive;
            font-size: 52px;
            font-weight: 400;
            color: #a0712d;
            margin: 0;
            line-height: 1.04;
            max-width: 100%;
            white-space: normal;
            overflow-wrap: break-word;
            text-wrap: balance;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .learner-name--long {
            font-size: 40px;
            line-height: 1.06;
        }

        /* Sous le trait central : formation + module + score */
        .formation-block {
            top: 448px;
            padding: 0 220px;
        }
        .formation-intro {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 13.5px;
            color: #334155;
            margin: 0 0 5px;
        }
        .formation-title {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 21px;
            font-weight: 800;
            color: #0e4fd6;
            margin: 0 0 5px;
            line-height: 1.2;
        }
        .formation-meta {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: 12.5px;
            color: #475569;
            margin: 0;
        }
        .formation-meta strong {
            color: #0b2458;
        }

        /* Bas gauche & droite : valeur juste AU-DESSUS du trait (653px), libellé juste EN DESSOUS (664px) */
        .sig-top-left,
        .sig-bottom-left {
            position: absolute;
            left: 216px;
            width: 248px;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .sig-top-right,
        .sig-bottom-right {
            position: absolute;
            left: 664px;
            width: 248px;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .sig-top-left,
        .sig-top-right {
            bottom: 150px;
        }
        .sig-bottom-left,
        .sig-bottom-right {
            top: 664px;
        }
        .sig-value {
            font-size: 12px;
            font-weight: 800;
            color: #0b2458;
            line-height: 1.25;
        }
        .sig-code {
            font-size: 15.5px;
            font-weight: 900;
            letter-spacing: .05em;
            color: #0b2458;
            line-height: 1.2;
            white-space: nowrap;
        }
        .sig-label {
            font-size: 11px;
            color: #475569;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
        }

        /* QR code discret dans l'espace blanc au-dessus de l'ornement inférieur droit */
        .qr-corner {
            position: absolute;
            right: 108px;
            bottom: 110px;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .qr-corner img {
            display: block;
            width: 58px;
            height: 58px;
            background: #ffffff;
            padding: 3px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin: 0 auto 2px;
        }
        .qr-corner span {
            display: block;
            font-size: 8.5px;
            color: #475569;
            font-weight: 700;
        }

        /* Impression / PDF : par défaut 1 seule page A4 Paysage (certificat seul),
           ou 2 pages propres (Certificat + Relevé) lorsque body.print-with-transcript est actif */
        @media print {
            html, body {
                width: 297mm !important;
                min-height: 0 !important;
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
            }
            body:not(.print-with-transcript) {
                height: 209mm !important;
                max-height: 209mm !important;
                overflow: hidden !important;
            }
            .toolbar,
            .verified-banner {
                display: none !important;
            }
            body:not(.print-with-transcript) .transcript-panel {
                display: none !important;
            }
            .stage {
                width: 297mm !important;
                height: 209mm !important;
                max-width: 297mm !important;
                max-height: 209mm !important;
                box-shadow: none !important;
                margin: 0 !important;
                overflow: hidden !important;
                page-break-before: avoid !important;
                page-break-after: avoid !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            body.print-with-transcript .stage {
                page-break-after: always !important;
                break-after: page !important;
            }
            .sheet {
                width: 1123px !important;
                height: 794px !important;
                transform: scale(0.996) !important;
                transform-origin: top left !important;
            }
            body.print-with-transcript .transcript-panel {
                display: block !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 12mm 14mm !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                page-break-before: always !important;
                break-before: page !important;
            }
        }
    </style>
</head>
<body class="{{ request()->boolean('embed') ? 'embedded' : '' }}">
    <div class="toolbar">
        <span class="toolbar-info">
            @if (! empty($isPreview))
                Aperçu certificat A4 Paysage (Super Admin) · {{ $settings['organization_name'] }}
            @else
                Certificat officiel A4 Paysage · {{ $settings['organization_name'] }} · {{ $certificate->certificate_code }}
            @endif
        </span>
        <div class="toolbar-actions">
            <button id="print-certificate-btn" class="btn" type="button">
                Imprimer / PDF (Certificat seul)
            </button>
            @if (empty($isPreview) && ! empty($transcript))
                <button id="print-full-btn" class="btn btn-accent" type="button">
                    Imprimer / PDF (Certificat + Relevé)
                </button>
            @endif
        </div>
    </div>

    @if (empty($isPreview) && ! empty($transcript))
        <div class="verified-banner" role="status">
            <div class="verified-banner-left">
                <div class="verified-icon" aria-hidden="true">✓</div>
                <div>
                    <div class="verified-title">Certificat authentique vérifié par {{ $settings['organization_name'] }}</div>
                    <div class="verified-sub">
                        Délivré le {{ $certificate->issued_at?->format('d/m/Y') }} · Relevé officiel des évaluations et cours validés ci-dessous
                    </div>
                </div>
            </div>
            <span class="verified-code-pill">{{ $certificate->certificate_code }}</span>
        </div>
    @endif

    <div id="cert-stage" class="stage">
        <article id="cert-sheet" class="sheet">
            <div class="edc-logo-lockup">
                <div class="edc-badge">{{ $settings['code_prefix'] }}</div>
                <div class="edc-divider"></div>
                <div class="edc-wordmark">
                    <span class="line-1">EXCELLENCE</span>
                    <span class="line-2">DIGITAL CENTER</span>
                    <span class="slogan">{{ $settings['tagline'] }}</span>
                </div>
            </div>

            <header class="layer top-block">
                <h1 class="cert-title">{{ $settings['title'] }}</h1>
                <div class="cert-subtitle">{{ $settings['eyebrow'] }}</div>
            </header>

            <div class="layer presented-block">
                <p class="presented">Décerné à</p>
            </div>
            <section class="layer learner-block">
                @php($learnerName = mb_convert_case((string) preg_replace('/\s+/', ' ', trim((string) ($certificate->user?->name ?? ''))), MB_CASE_TITLE, 'UTF-8'))
                <div class="learner-name {{ mb_strlen($learnerName) > 22 ? 'learner-name--long' : '' }}">{{ $learnerName }}</div>
            </section>

            <section class="layer formation-block">
                <p class="formation-intro">Pour avoir suivi et validé avec succès la formation</p>
                <div class="formation-title">{{ $certificate->formation?->title }}</div>
                <p class="formation-meta">
                    @if ($certificate->formation?->module?->name)
                        Module : <strong>{{ $certificate->formation->module->name }}</strong>
                    @endif
                    @if ($settings['show_score'] && ($displayScore ?? $certificate->quizAttempt?->score) !== null)
                        @if ($certificate->formation?->module?->name) · @endif
                        Score global : <strong>{{ $displayScore ?? $certificate->quizAttempt->score }}%</strong>
                    @endif
                </p>
            </section>

            <div class="sig-top-left">
                <div class="sig-code">{{ $certificate->certificate_code }}</div>
            </div>
            <div class="sig-bottom-left">
                <div class="sig-label">
                    {{ $certificate->issued_at?->format('d/m/Y') }}@if ($settings['city']) · {{ $settings['city'] }}@endif
                </div>
            </div>

            <div class="sig-top-right">
                <div class="sig-value">{{ $settings['signatory_name'] }}</div>
            </div>
            <div class="sig-bottom-right">
                <div class="sig-label">
                    {{ $settings['signatory_role'] ?: 'Direction pédagogique' }}
                </div>
            </div>

            <div class="qr-corner">
                <img
                    src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&amp;data={{ urlencode($verifyUrl) }}"
                    alt="QR code de vérification {{ $certificate->certificate_code }}"
                >
                <span>Vérifier</span>
            </div>
        </article>
    </div>

    @if (empty($isPreview) && ! empty($transcript))
        @php($verifiedLearnerName = mb_convert_case((string) preg_replace('/\s+/', ' ', trim((string) ($certificate->user?->name ?? ''))), MB_CASE_TITLE, 'UTF-8'))
        <section class="transcript-panel" aria-label="Relevé officiel de vérification et résultats">
            <div class="transcript-header">
                <div>
                    <div class="transcript-eyebrow">✓ Vérification officielle · {{ $settings['organization_name'] }}</div>
                    <h2>Relevé de résultats &amp; compétences validées</h2>
                    <p class="transcript-meta">
                        Titulaire : <strong>{{ $verifiedLearnerName }}</strong>
                        · Formation : <strong>{{ $certificate->formation?->title }}</strong>
                        @if ($certificate->formation?->module?->name)
                            · Module : <strong>{{ $certificate->formation->module->name }}</strong>
                        @endif
                        @if ($certificate->formation?->duration)
                            · Durée : <strong>{{ $certificate->formation->duration }}</strong>
                        @endif
                    </p>
                </div>
                <span class="status-pass">Certificat authentique · {{ $certificate->certificate_code }}</span>
            </div>

            <div class="transcript-kpis">
                <div class="kpi-card highlight">
                    <div class="kpi-label">Résultat global</div>
                    <div class="kpi-value">
                        @if ($transcript['show_score'] && $transcript['overall_score'] !== null)
                            {{ $transcript['overall_score'] }} %
                        @else
                            Validé
                        @endif
                    </div>
                    <div class="kpi-sub">
                        @if ($transcript['show_score'] && ! empty($transcript['mention']))
                            Mention : {{ $transcript['mention'] }}
                        @else
                            Évaluations réussies avec succès
                        @endif
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-label">Évaluations (Quiz)</div>
                    <div class="kpi-value">
                        {{ $transcript['quizzes_passed'] }} / {{ max(1, $transcript['quizzes_total']) }}
                    </div>
                    <div class="kpi-sub">Quiz officiels validés</div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-label">Parcours pédagogique</div>
                    <div class="kpi-value">
                        @if ($transcript['courses_total'] > 0)
                            {{ $transcript['courses_completed'] }} / {{ $transcript['courses_total'] }}
                        @else
                            Complet
                        @endif
                    </div>
                    <div class="kpi-sub">
                        @if ($transcript['courses_total'] > 0)
                            Chapitres &amp; ressources complétés
                        @else
                            Délivré le {{ $certificate->issued_at?->format('d/m/Y') }}
                        @endif
                    </div>
                </div>
            </div>

            @if (! empty($transcript['quizzes']))
                <h3 class="transcript-section-title">Détail des évaluations réussies</h3>
                <div class="transcript-table-wrap">
                    <table class="transcript-table">
                        <thead>
                            <tr>
                                <th>Évaluation</th>
                                @if ($transcript['show_score'])
                                    <th>Score obtenu</th>
                                    <th>Seuil requis</th>
                                @endif
                                <th>Date de réussite</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transcript['quizzes'] as $quizRow)
                                <tr>
                                    <td><strong>{{ $quizRow['title'] }}</strong></td>
                                    @if ($transcript['show_score'])
                                        <td>
                                            <strong>{{ $quizRow['score'] }} %</strong>
                                            @if ($quizRow['total_questions'] > 0)
                                                <span style="color:#64748b;font-size:.82rem;">({{ $quizRow['correct_count'] }}/{{ $quizRow['total_questions'] }})</span>
                                            @endif
                                        </td>
                                        <td>{{ $quizRow['passing_score'] }} %</td>
                                    @endif
                                    <td>{{ $quizRow['passed_at']?->format('d/m/Y') ?? $certificate->issued_at?->format('d/m/Y') }}</td>
                                    <td><span class="status-pass">✓ Réussi</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if (! empty($transcript['courses']))
                <h3 class="transcript-section-title">Programme &amp; chapitres validés par le titulaire</h3>
                <div class="courses-grid">
                    @foreach ($transcript['courses'] as $courseRow)
                        <div class="course-item">
                            <span class="course-check" aria-hidden="true">✓</span>
                            <div>
                                <div class="course-title">{{ $courseRow['title'] }}</div>
                                <div class="course-kind">
                                    {{ $courseRow['section_label'] }}@if ($courseRow['completed_at']) · Validé le {{ $courseRow['completed_at']->format('d/m/Y') }}@endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="transcript-footer">
                <span>Document vérifié en ligne auprès de {{ $settings['organization_name'] }} le {{ now()->format('d/m/Y') }}.</span>
                <span>Lien officiel : <code>{{ $verifyUrl }}</code></span>
            </div>
        </section>
    @endif

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const BASE_W = 1123;
            const BASE_H = 794;
            const stage = document.getElementById('cert-stage');
            const sheet = document.getElementById('cert-sheet');
            const isEmbedded = document.body.classList.contains('embedded');

            function fitCertificate() {
                if (!stage || !sheet) return;
                const availW = Math.max(240, window.innerWidth - (isEmbedded ? 12 : 24));
                const availH = isEmbedded
                    ? Math.max(180, window.innerHeight - 12)
                    : Math.max(220, window.innerHeight - 96);

                const scale = Math.min(1, availW / BASE_W, availH / BASE_H);
                stage.style.width = Math.floor(BASE_W * scale) + 'px';
                stage.style.height = Math.floor(BASE_H * scale) + 'px';
                sheet.style.transform = 'scale(' + scale + ')';
            }

            window.addEventListener('resize', fitCertificate);
            window.addEventListener('orientationchange', function () {
                setTimeout(fitCertificate, 150);
            });
            window.addEventListener('beforeprint', function () {
                if (stage && sheet) {
                    stage.style.width = '';
                    stage.style.height = '';
                    sheet.style.transform = '';
                }
            });
            window.addEventListener('afterprint', function () {
                document.body.classList.remove('print-with-transcript');
                fitCertificate();
            });
            fitCertificate();

            document.getElementById('print-certificate-btn')?.addEventListener('click', function () {
                document.body.classList.remove('print-with-transcript');
                window.print();
            });

            document.getElementById('print-full-btn')?.addEventListener('click', function () {
                document.body.classList.add('print-with-transcript');
                window.print();
            });
        })();
    </script>
</body>
</html>
