<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
            padding: 18px 14px 28px;
        }
        body.embedded {
            padding: 0;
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

        /* Conteneur responsive maintenant exactement le ratio A4 paysage (297 / 210) */
        .stage {
            width: min(1123px, 100vw - 28px);
            aspect-ratio: 297 / 210;
            position: relative;
            box-shadow: 0 22px 60px rgba(0, 0, 0, 0.45);
            background: #ffffff;
            overflow: hidden;
        }
        body.embedded .stage {
            width: min(100vw, calc(100vh * 297 / 210));
            height: auto;
            max-height: 100vh;
            box-shadow: none;
        }

        /* Feuille A4 paysage interne à coordonnées fixes (1123 × 794) redimensionnée par CSS container/scale */
        .sheet {
            position: relative;
            width: 100%;
            height: 100%;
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

        /* Logo EDC en haut à gauche : badge bleu texte blanc | EXCELLENCE / DIGITAL CENTER / slogan */
        .edc-logo-lockup {
            position: absolute;
            top: 8.8%;
            left: 8.8%;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: "Segoe UI", system-ui, sans-serif;
            text-align: left;
            z-index: 5;
        }
        .edc-badge {
            display: inline-grid;
            place-items: center;
            padding: clamp(5px, 0.7vw, 8px) clamp(8px, 1vw, 12px);
            border-radius: clamp(6px, 0.8vw, 10px);
            background: linear-gradient(135deg, #1976f3 0%, #0b3ba8 100%);
            color: #ffffff;
            font-size: clamp(11px, 1.45vw, 17px);
            font-weight: 900;
            letter-spacing: .06em;
            line-height: 1;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .edc-divider {
            width: 2px;
            height: clamp(24px, 3.2vw, 38px);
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
            font-size: clamp(9.5px, 1.25vw, 14.5px);
            font-weight: 900;
            letter-spacing: .12em;
            color: #0b2458;
            text-transform: uppercase;
        }
        .edc-wordmark .line-2 {
            font-size: clamp(7px, 0.9vw, 10.5px);
            font-weight: 800;
            letter-spacing: .16em;
            color: #0e4fd6;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .edc-wordmark .slogan {
            font-size: clamp(6px, 0.74vw, 8.5px);
            font-weight: 700;
            letter-spacing: .05em;
            color: #a0712d;
            margin-top: 2px;
        }

        /* Haut : titre au-dessus de l'ornement */
        .top-block {
            top: 13.5%;
            padding: 0 24%;
        }
        .cert-title {
            font-size: clamp(16px, 2.9vw, 34px);
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #0b2458;
            margin: 0;
            line-height: 1.1;
        }
        .cert-subtitle {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(8px, 1.05vw, 12.5px);
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #a0712d;
            margin-top: 5px;
        }

        /* Zone centrale : décerné à + nom au-dessus du trait central */
        .learner-block {
            top: 37%;
            padding: 0 24%;
        }
        .presented {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(9px, 1.15vw, 14px);
            color: #475569;
            margin: 0 0 6px;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .learner-name {
            font-family: 'Alex Brush', "Brush Script MT", cursive;
            font-size: clamp(24px, 4.5vw, 54px);
            font-weight: 400;
            color: #a0712d;
            margin: 0;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Sous le trait central : formation + module + score */
        .formation-block {
            top: 56.5%;
            padding: 0 20%;
        }
        .formation-intro {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(9px, 1.15vw, 13.5px);
            color: #334155;
            margin: 0 0 4px;
        }
        .formation-title {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(13px, 1.9vw, 22px);
            font-weight: 800;
            color: #0e4fd6;
            margin: 0 0 4px;
            line-height: 1.2;
        }
        .formation-meta {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(8.5px, 1.05vw, 12.5px);
            color: #475569;
            margin: 0;
        }
        .formation-meta strong {
            color: #0b2458;
        }

        /* Bas gauche & droite : valeur juste AU-DESSUS du trait (82.3%), libellé juste EN DESSOUS (83.6%) */
        .sig-top-left,
        .sig-bottom-left {
            position: absolute;
            left: 19.3%;
            width: 22%;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .sig-top-right,
        .sig-bottom-right {
            position: absolute;
            left: 59.2%;
            width: 22%;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .sig-top-left,
        .sig-top-right {
            bottom: 19%;
        }
        .sig-bottom-left,
        .sig-bottom-right {
            top: 83.6%;
        }
        .sig-value {
            font-size: clamp(8.5px, 1.05vw, 12.5px);
            font-weight: 800;
            color: #0b2458;
            line-height: 1.25;
        }
        .sig-label {
            font-size: clamp(7.5px, 0.88vw, 10.5px);
            color: #475569;
            font-weight: 600;
            line-height: 1.3;
        }

        /* QR code discret dans l'espace blanc au-dessus de l'ornement inférieur droit */
        .qr-corner {
            position: absolute;
            right: 9.6%;
            bottom: 13.8%;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .qr-corner img {
            display: block;
            width: clamp(38px, 5.2vw, 58px);
            height: clamp(38px, 5.2vw, 58px);
            background: #ffffff;
            padding: 3px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin: 0 auto 2px;
        }
        .qr-corner span {
            display: block;
            font-size: clamp(6.5px, 0.72vw, 8.5px);
            color: #475569;
            font-weight: 700;
        }

        @media print {
            html, body {
                width: 297mm;
                height: 210mm;
                background: #ffffff;
                padding: 0;
                margin: 0;
                display: block;
            }
            .toolbar {
                display: none !important;
            }
            .stage {
                width: 297mm;
                height: 210mm;
                box-shadow: none;
                margin: 0;
            }
            .edc-badge { font-size: 16px; padding: 7px 11px; border-radius: 9px; }
            .edc-divider { height: 36px; }
            .edc-wordmark .line-1 { font-size: 14px; }
            .edc-wordmark .line-2 { font-size: 10px; }
            .edc-wordmark .slogan { font-size: 8.5px; }
            .cert-title { font-size: 33px; }
            .cert-subtitle { font-size: 12px; }
            .presented { font-size: 13px; }
            .learner-name { font-size: 52px; }
            .formation-intro { font-size: 13px; }
            .formation-title { font-size: 21px; }
            .formation-meta { font-size: 12px; }
            .sig-value { font-size: 11.5px; }
            .sig-label { font-size: 10px; }
            .qr-corner img { width: 56px; height: 56px; }
            .qr-corner span { font-size: 8px; }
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
        <button id="print-certificate-btn" class="btn" type="button">
            Imprimer / Enregistrer en PDF (A4 Paysage)
        </button>
    </div>

    <div class="stage">
        <article class="sheet">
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

            <section class="layer learner-block">
                <p class="presented">Décerné à</p>
                <div class="learner-name">{{ $certificate->user?->name }}</div>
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
                <div class="sig-value">
                    {{ $certificate->issued_at?->format('d/m/Y') }}
                    @if ($settings['city'])
                        · {{ $settings['city'] }}
                    @endif
                </div>
            </div>
            <div class="sig-bottom-left">
                <div class="sig-label">
                    Date de délivrance<br>
                    <strong>{{ $certificate->certificate_code }}</strong>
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

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('print-certificate-btn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
