<section class="card" style="margin-top: 18px;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px;">
        <div>
            <h2 style="margin: 0;">Aperçu en direct (A4 Paysage)</h2>
            <p class="muted" style="margin: 4px 0 0;">
                Exemple de rendu généré avec le compte Super Admin (<strong>{{ $previewUser?->name ?? 'Super Admin' }}</strong>). Modifiez un champ ou sélectionnez un fond vierge pour voir le rendu instantanément.
            </p>
        </div>
    </div>

    <style>
        @font-face {
            font-family: 'Alex Brush';
            src: url("{{ asset('fonts/AlexBrush-Regular.ttf') }}") format('truetype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        .cert-preview-stage {
            width: 100%;
            max-width: 920px;
            margin: 0 auto;
            aspect-ratio: 297 / 210;
            position: relative;
            background: #ffffff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35);
            font-family: "Georgia", "Times New Roman", serif;
            color: #102a5c;
        }
        .cert-preview-sheet {
            position: relative;
            width: 100%;
            height: 100%;
            background-color: #ffffff;
            background-position: center;
            background-size: 100% 100%;
            background-repeat: no-repeat;
        }
        .cert-preview-layer {
            position: absolute;
            left: 0;
            right: 0;
            text-align: center;
        }
        .cert-preview-logo {
            position: absolute;
            top: 12%;
            left: 8.6%;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-family: "Segoe UI", system-ui, sans-serif;
            text-align: left;
            z-index: 5;
        }
        .cert-preview-badge {
            display: inline-grid;
            place-items: center;
            width: clamp(28px, 3.8vw, 40px);
            height: clamp(28px, 3.8vw, 40px);
            padding: 0;
            border-radius: clamp(6px, 0.8vw, 10px);
            background: linear-gradient(135deg, #1976f3 0%, #0b3ba8 100%);
            color: #ffffff;
            font-size: clamp(9px, 1.25vw, 14px);
            font-weight: 900;
            letter-spacing: .04em;
            line-height: 1;
            flex-shrink: 0;
        }
        .cert-preview-divider {
            width: 2px;
            height: clamp(24px, 3.2vw, 36px);
            background: linear-gradient(180deg, #a0712d, #d4af37, #a0712d);
            border-radius: 2px;
            flex-shrink: 0;
        }
        .cert-preview-wordmark {
            display: flex;
            flex-direction: column;
            line-height: 1.08;
        }
        .cert-preview-wordmark .l1 {
            font-size: clamp(8px, 1.05vw, 12px);
            font-weight: 900;
            letter-spacing: .12em;
            color: #0b2458;
            text-transform: uppercase;
        }
        .cert-preview-wordmark .l2 {
            font-size: clamp(6px, 0.78vw, 9px);
            font-weight: 800;
            letter-spacing: .16em;
            color: #0e4fd6;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .cert-preview-wordmark .sl {
            font-size: clamp(5.5px, 0.64vw, 7.5px);
            font-weight: 700;
            letter-spacing: .05em;
            color: #a0712d;
            margin-top: 2px;
        }
        .cert-preview-top { top: 21%; padding: 0 8%; }
        .cert-preview-title {
            font-size: clamp(13px, 2.3vw, 28px);
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #0b2458;
            margin: 0;
            line-height: 1.1;
            white-space: nowrap;
        }
        .cert-preview-sub {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(7px, 0.88vw, 10.5px);
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #a0712d;
            margin-top: 4px;
        }
        .cert-preview-presented-block {
            top: 35.5%;
            padding: 0 20%;
        }
        .cert-preview-learner-block {
            top: 38%;
            height: 14%;
            padding: 0 20%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .cert-preview-presented {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(7.5px, 0.95vw, 11.5px);
            color: #475569;
            margin: 0;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .cert-preview-learner {
            font-family: 'Alex Brush', "Brush Script MT", cursive;
            font-size: clamp(18px, 3.6vw, 44px);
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
        .cert-preview-learner--long {
            font-size: clamp(15px, 2.8vw, 34px);
            line-height: 1.06;
        }
        .cert-preview-formation-block { top: 56.5%; padding: 0 20%; }
        .cert-preview-intro {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(7.5px, 0.95vw, 11.5px);
            color: #334155;
            margin: 0 0 3px;
        }
        .cert-preview-formation {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(10px, 1.55vw, 18px);
            font-weight: 800;
            color: #0e4fd6;
            margin: 0 0 3px;
            line-height: 1.2;
        }
        .cert-preview-meta {
            font-family: "Segoe UI", system-ui, sans-serif;
            font-size: clamp(7px, 0.88vw, 10.5px);
            color: #475569;
            margin: 0;
        }
        .cert-preview-sig-top-left,
        .cert-preview-sig-bottom-left {
            position: absolute;
            left: 19.3%;
            width: 22%;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .cert-preview-sig-top-right,
        .cert-preview-sig-bottom-right {
            position: absolute;
            left: 59.2%;
            width: 22%;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .cert-preview-sig-top-left,
        .cert-preview-sig-top-right { bottom: 19%; }
        .cert-preview-sig-bottom-left,
        .cert-preview-sig-bottom-right { top: 83.6%; }
        .cert-preview-sig-val {
            font-size: clamp(7px, 0.88vw, 10.5px);
            font-weight: 800;
            color: #0b2458;
            line-height: 1.25;
        }
        .cert-preview-sig-code {
            font-size: clamp(8.5px, 1.2vw, 13.5px);
            font-weight: 900;
            letter-spacing: .05em;
            color: #0b2458;
            line-height: 1.2;
            white-space: nowrap;
        }
        .cert-preview-sig-lbl {
            font-size: clamp(6.5px, 0.8vw, 9.5px);
            color: #475569;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
        }
        .cert-preview-qr {
            position: absolute;
            right: 9.6%;
            bottom: 13.8%;
            text-align: center;
            font-family: "Segoe UI", system-ui, sans-serif;
        }
        .cert-preview-qr-box {
            width: clamp(30px, 4.4vw, 50px);
            height: clamp(30px, 4.4vw, 50px);
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            background: #ffffff;
            display: grid;
            place-items: center;
            font-size: 9px;
            font-weight: 800;
            color: #0b2458;
            margin: 0 auto 2px;
        }
        .cert-preview-qr span {
            display: block;
            font-size: clamp(5.5px, 0.62vw, 7.5px);
            color: #475569;
            font-weight: 700;
        }
    </style>

    <div class="cert-preview-stage">
        <div
            id="cert-preview-sheet"
            class="cert-preview-sheet"
            style="background-image: url('{{ $certificate['background_url'] }}');"
        >
            <div class="cert-preview-logo">
                <div id="pv-badge" class="cert-preview-badge">{{ $certificate['code_prefix'] }}</div>
                <div class="cert-preview-divider"></div>
                <div class="cert-preview-wordmark">
                    <span class="l1">EXCELLENCE</span>
                    <span class="l2">DIGITAL CENTER</span>
                    <span id="pv-tagline" class="sl">{{ $certificate['tagline'] }}</span>
                </div>
            </div>

            <div class="cert-preview-layer cert-preview-top">
                <div id="pv-title" class="cert-preview-title">{{ $certificate['title'] }}</div>
                <div id="pv-eyebrow" class="cert-preview-sub">{{ $certificate['eyebrow'] }}</div>
            </div>

            <div class="cert-preview-layer cert-preview-presented-block">
                <div class="cert-preview-presented">Décerné à</div>
            </div>
            <div class="cert-preview-layer cert-preview-learner-block">
                @php($previewLearnerName = mb_convert_case((string) preg_replace('/\s+/', ' ', trim((string) ($previewUser?->name ?? 'Super Admin'))), MB_CASE_TITLE, 'UTF-8'))
                <div class="cert-preview-learner {{ mb_strlen($previewLearnerName) > 22 ? 'cert-preview-learner--long' : '' }}">{{ $previewLearnerName }}</div>
            </div>

            <div class="cert-preview-layer cert-preview-formation-block">
                <div class="cert-preview-intro">Pour avoir suivi et validé avec succès la formation</div>
                <div class="cert-preview-formation">Bureautique — Niveau Débutant (Word, Excel et PowerPoint)</div>
                <div class="cert-preview-meta">
                    Module : <strong>Bureautique</strong>
                    <span id="pv-score-wrap" @if (! $certificate['show_score']) style="display:none;" @endif>
                        · Score global : <strong>85%</strong>
                    </span>
                </div>
            </div>

            <div class="cert-preview-sig-top-left">
                <div id="pv-code" class="cert-preview-sig-code">{{ $certificate['code_prefix'] }}-{{ date('Y') }}-APERCU</div>
            </div>
            <div class="cert-preview-sig-bottom-left">
                <div id="pv-date-city" class="cert-preview-sig-lbl">
                    {{ date('d/m/Y') }}@if (! empty($certificate['city'])) · {{ $certificate['city'] }}@endif
                </div>
            </div>

            <div class="cert-preview-sig-top-right">
                <div id="pv-sig-name" class="cert-preview-sig-val">{{ $certificate['signatory_name'] }}</div>
            </div>
            <div class="cert-preview-sig-bottom-right">
                <div id="pv-sig-role" class="cert-preview-sig-lbl">{{ $certificate['signatory_role'] ?: 'Direction pédagogique' }}</div>
            </div>

            <div class="cert-preview-qr">
                <div class="cert-preview-qr-box">QR</div>
                <span>Vérifier</span>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const sheet = document.getElementById('cert-preview-sheet');
            const fileInput = document.getElementById('background_image');
            const orgInput = document.getElementById('organization_name');
            const taglineInput = document.getElementById('tagline');
            const titleInput = document.getElementById('title');
            const eyebrowInput = document.getElementById('eyebrow');
            const prefixInput = document.getElementById('code_prefix');
            const sigNameInput = document.getElementById('signatory_name');
            const sigRoleInput = document.getElementById('signatory_role');
            const cityInput = document.getElementById('city');
            const showScoreInput = document.querySelector('input[type="checkbox"][name="show_score"]');
            const today = "{{ date('d/m/Y') }}";
            const year = "{{ date('Y') }}";

            if (fileInput && sheet) {
                fileInput.addEventListener('change', function () {
                    const file = fileInput.files && fileInput.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        if (e.target && typeof e.target.result === 'string') {
                            sheet.style.backgroundImage = 'url("' + e.target.result + '")';
                        }
                    };
                    reader.readAsDataURL(file);
                });
            }

            const bindText = (input, targetId, transform) => {
                const target = document.getElementById(targetId);
                if (!input || !target) return;
                input.addEventListener('input', function () {
                    const val = input.value.trim();
                    target.textContent = transform ? transform(val) : val;
                });
            };

            bindText(orgInput, 'pv-org');
            bindText(taglineInput, 'pv-tagline');
            bindText(titleInput, 'pv-title');
            bindText(eyebrowInput, 'pv-eyebrow');
            bindText(sigNameInput, 'pv-sig-name');
            bindText(sigRoleInput, 'pv-sig-role', (v) => v || 'Direction pédagogique');
            bindText(prefixInput, 'pv-badge', (v) => (v || 'EDC').toUpperCase());
            bindText(prefixInput, 'pv-code', (v) => (v || 'EDC').toUpperCase() + '-' + year + '-APERCU');
            bindText(cityInput, 'pv-date-city', (v) => v ? (today + ' · ' + v) : today);

            if (showScoreInput) {
                const scoreWrap = document.getElementById('pv-score-wrap');
                showScoreInput.addEventListener('change', function () {
                    if (scoreWrap) {
                        scoreWrap.style.display = showScoreInput.checked ? '' : 'none';
                    }
                });
            }
        })();
    </script>
</section>
