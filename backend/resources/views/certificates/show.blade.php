<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificat · {{ $certificate->certificate_code }} · EDC</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px 16px;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            background: #eef3fb;
            color: #0f172a;
        }
        .toolbar {
            max-width: 960px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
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
            font-size: .95rem;
        }
        .btn:hover { background: #0b3ba8; }
        .certificate {
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 18px;
            border: 8px solid #0e4fd6;
            box-shadow: 0 18px 48px rgba(11, 42, 107, 0.14);
            padding: 44px 48px;
            position: relative;
            overflow: hidden;
        }
        .certificate::before {
            content: "";
            position: absolute;
            inset: 10px;
            border: 2px solid #facc15;
            border-radius: 10px;
            pointer-events: none;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 28px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .mark {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: linear-gradient(135deg, #1976f3, #0b3ba8);
            color: #fff;
            font-weight: 900;
            font-size: 1.25rem;
            display: grid;
            place-items: center;
        }
        .brand-title { font-size: 1.25rem; font-weight: 800; color: #0b2a6b; line-height: 1.15; }
        .brand-sub { font-size: .85rem; color: #0e4fd6; font-weight: 700; }
        .verified-pill {
            padding: 6px 14px;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-weight: 700;
            font-size: .85rem;
        }
        .center { text-align: center; padding: 12px 0 24px; }
        .eyebrow {
            text-transform: uppercase;
            letter-spacing: .16em;
            color: #0e4fd6;
            font-weight: 800;
            font-size: .85rem;
            margin-bottom: 10px;
        }
        h1 {
            margin: 0 0 18px;
            font-size: clamp(1.7rem, 4vw, 2.5rem);
            color: #0b2a6b;
        }
        .presented { color: #475569; margin: 0 0 10px; font-size: 1rem; }
        .learner {
            font-size: clamp(1.5rem, 3.4vw, 2.2rem);
            font-weight: 900;
            color: #0f172a;
            margin: 0 0 18px;
            border-bottom: 3px solid #facc15;
            display: inline-block;
            padding: 0 18px 6px;
        }
        .formation {
            font-size: 1.25rem;
            font-weight: 800;
            color: #0e4fd6;
            margin: 8px 0 6px;
        }
        .meta { color: #475569; font-size: .95rem; margin: 0; }
        .footer {
            margin-top: 34px;
            padding-top: 22px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            flex-wrap: wrap;
        }
        .code-box { font-size: .88rem; color: #475569; line-height: 1.6; }
        .code-box strong { color: #0b2a6b; }
        .qr-box { text-align: center; font-size: .78rem; color: #64748b; }
        .qr-box img { display: block; width: 96px; height: 96px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px; background: #fff; margin: 0 auto 4px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .certificate { box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span style="color: #475569; font-weight: 600;">Certificat authentifié · {{ $settings['organization_name'] }}</span>
        <button id="print-certificate-btn" class="btn" type="button">Imprimer / Enregistrer en PDF</button>
    </div>

    <article class="certificate">
        <header class="header">
            <div class="brand">
                <div class="mark">{{ $settings['code_prefix'] }}</div>
                <div>
                    <div class="brand-title">{{ $settings['organization_name'] }}</div>
                    <div class="brand-sub">{{ $settings['tagline'] }}</div>
                </div>
            </div>
            <span class="verified-pill">Certificat vérifié ✓</span>
        </header>

        <section class="center">
            <div class="eyebrow">{{ $settings['eyebrow'] }}</div>
            <h1>{{ $settings['title'] }}</h1>
            <p class="presented">Décerné à</p>
            <div class="learner">{{ $certificate->user?->name }}</div>
            <p class="presented">Pour avoir suivi et validé avec succès la formation</p>
            <div class="formation">{{ $certificate->formation?->title }}</div>
            <p class="meta">
                @if ($certificate->formation?->module?->name)
                    Niveau / Module : <strong>{{ $certificate->formation->module->name }}</strong>
                @endif
                @if ($settings['show_score'] && $certificate->quizAttempt?->score !== null)
                    · Score obtenu : <strong>{{ $certificate->quizAttempt->score }}%</strong>
                @endif
            </p>
        </section>

        <footer class="footer">
            <div class="code-box">
                <div>Code unique : <strong>{{ $certificate->certificate_code }}</strong></div>
                <div>
                    Délivré le : <strong>{{ $certificate->issued_at?->format('d/m/Y') }}</strong>
                    @if ($settings['city'])
                        · {{ $settings['city'] }}
                    @endif
                </div>
                <div>
                    <strong>{{ $settings['signatory_name'] }}</strong>
                    @if ($settings['signatory_role'])
                        — {{ $settings['signatory_role'] }}
                    @endif
                </div>
            </div>
            <div class="qr-box">
                <img
                    src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&amp;data={{ urlencode($verifyUrl) }}"
                    alt="QR code de vérification du certificat {{ $certificate->certificate_code }}"
                >
                <span>Scanner pour vérifier</span>
            </div>
        </footer>
    </article>
    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('print-certificate-btn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>
