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

        /* Impression / PDF : verrouillé strictement sur 1 seule page A4 Paysage (zéro page blanche) */
        @media print {
            html, body {
                width: 297mm !important;
                height: 209mm !important;
                min-height: 0 !important;
                max-height: 209mm !important;
                overflow: hidden !important;
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
            }
            .toolbar {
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
            .sheet {
                width: 1123px !important;
                height: 794px !important;
                transform: scale(0.996) !important;
                transform-origin: top left !important;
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
        <button id="print-certificate-btn" class="btn" type="button">
            Imprimer / Enregistrer en PDF (A4 Paysage)
        </button>
    </div>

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
            window.addEventListener('afterprint', fitCertificate);
            fitCertificate();

            document.getElementById('print-certificate-btn')?.addEventListener('click', function () {
                window.print();
            });
        })();
    </script>
</body>
</html>
