<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') · Excellence Digital Center</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        :root {
            --blue: #0052cc;
            --deep: #003380;
            --yellow: #ffd60a;
            --bg: #0f172a;
            --card: #162033;
            --border: #25344f;
            --text: #f8fafc;
            --muted: #94a3b8;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px 16px;
            background: radial-gradient(circle at top, #172a4f 0%, var(--bg) 60%);
            color: var(--text);
        }
        .error-card {
            width: min(480px, 100%);
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 36px 30px 30px;
            text-align: center;
            box-shadow: 0 24px 64px rgba(0, 0, 0, .45);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            text-decoration: none;
            color: var(--text);
        }
        .brand-logo {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--blue), var(--deep));
            border: 2px solid rgba(255, 214, 10, .45);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 900;
            font-size: 1rem;
            letter-spacing: .04em;
            box-shadow: 0 8px 20px rgba(0, 82, 204, .35);
        }
        .brand-text { text-align: left; }
        .brand-text strong { display: block; font-size: 1rem; line-height: 1.15; }
        .brand-text span { font-size: .78rem; color: var(--yellow); font-weight: 700; letter-spacing: .03em; }
        .code-pill {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: rgba(255, 214, 10, .14);
            border: 1px solid rgba(255, 214, 10, .35);
            color: var(--yellow);
            font-weight: 800;
            font-size: .85rem;
            letter-spacing: .04em;
            margin-bottom: 14px;
        }
        h1 {
            margin: 0 0 10px;
            font-size: 1.5rem;
            font-weight: 800;
            color: #fff;
        }
        p.message {
            margin: 0 0 26px;
            color: var(--muted);
            font-size: .96rem;
            line-height: 1.55;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 11px;
            font: inherit;
            font-weight: 700;
            font-size: .92rem;
            text-decoration: none;
            cursor: pointer;
            border: 0;
            transition: transform .12s ease, background-color .15s ease;
        }
        .btn:active { transform: translateY(1px); }
        .btn-primary { background: var(--blue); color: #fff; }
        .btn-primary:hover { background: #1a66db; }
        .btn-secondary {
            background: #22304a;
            color: #e2e8f0;
            border: 1px solid #33476b;
        }
        .btn-secondary:hover { background: #2c3e5e; }
        .footer-note {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            font-size: .78rem;
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
        $homeUrl = route('site.home');
        $homeLabel = 'Accueil du site';

        if ($user !== null && method_exists($user, 'isAdmin') && $user->isAdmin()) {
            $landingRoute = \App\Http\Controllers\Admin\AdminSessionController::landingRouteFor($user);
            $homeUrl = route($landingRoute);
            $homeLabel = 'Mon espace Admin';
        }
    @endphp

    <main class="error-card" role="main">
        <a class="brand" href="{{ $homeUrl }}">
            <span class="brand-logo" aria-hidden="true">EDC</span>
            <span class="brand-text">
                <strong>Excellence Digital Center</strong>
                <span>Former • Créer • Réussir</span>
            </span>
        </a>

        <div>
            <span class="code-pill">Erreur @yield('code')</span>
        </div>

        <h1>@yield('title')</h1>
        <p class="message">@yield('message')</p>

        <div class="actions">
            <button type="button" class="btn btn-primary" id="edc-error-back-btn">← Retour</button>
            <a class="btn btn-secondary" href="{{ $homeUrl }}">{{ $homeLabel }}</a>
        </div>

        <div class="footer-note">
            Excellence Digital Center · Si vous pensez qu’il s’agit d’une erreur, contactez un Super Administrateur.
        </div>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('edc-error-back-btn')?.addEventListener('click', function () {
            if (window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = @json($homeUrl);
            }
        });
    </script>
</body>
</html>

