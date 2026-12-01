<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Excellence Digital Center · Accueil</title>
    <style>
        :root {
            color-scheme: dark;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #0f0f1a;
            color: #f3f4f6;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(circle at 18% 12%, rgba(108, 99, 255, 0.18), transparent 42%),
                radial-gradient(circle at 85% 85%, rgba(108, 99, 255, 0.12), transparent 40%),
                #0f0f1a;
        }
        a { color: #b6b0ff; text-decoration: none; }
        a:hover { color: #ffffff; }
        header {
            background: rgba(26, 26, 46, 0.85);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #34344d;
        }
        .container {
            width: min(1040px, calc(100% - 32px));
            margin: 0 auto;
        }
        .nav {
            min-height: 68px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 1.05rem;
            color: #ffffff;
        }
        .brand-mark {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #6c63ff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 0.9rem;
            letter-spacing: 0.03em;
            color: #ffffff;
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 48px 0;
        }
        .hero {
            background: #1a1a2e;
            border: 1px solid #34344d;
            border-radius: 16px;
            padding: 44px 36px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(108, 99, 255, 0.16);
            border: 1px solid rgba(108, 99, 255, 0.4);
            color: #c9c5ff;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        h1 {
            margin: 0 0 14px;
            font-size: clamp(1.85rem, 4vw, 2.75rem);
            line-height: 1.15;
            letter-spacing: -0.02em;
        }
        .lead {
            margin: 0 0 28px;
            max-width: 640px;
            color: #c2c1d6;
            font-size: 1.05rem;
            line-height: 1.65;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 22px;
            border-radius: 10px;
            background: #6c63ff;
            color: #ffffff;
            font-weight: 600;
            font-size: 0.98rem;
            transition: background-color 0.15s ease, transform 0.15s ease;
        }
        .button:hover {
            background: #7c74ff;
            color: #ffffff;
            transform: translateY(-1px);
        }
        .button:focus-visible {
            outline: 2px solid #b6b0ff;
            outline-offset: 3px;
        }
        .button-sm {
            padding: 9px 15px;
            font-size: 0.9rem;
            border-radius: 8px;
        }
        .pillars {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-top: 36px;
            padding-top: 32px;
            border-top: 1px solid #34344d;
        }
        .pillar {
            background: #131325;
            border: 1px solid #2c2c45;
            border-radius: 12px;
            padding: 20px;
        }
        .pillar h2 {
            margin: 0 0 8px;
            font-size: 1.02rem;
            color: #ffffff;
        }
        .pillar p {
            margin: 0;
            color: #aaa9bd;
            font-size: 0.92rem;
            line-height: 1.55;
        }
        footer {
            border-top: 1px solid #26263d;
            padding: 20px 0;
            color: #8f8ea6;
            font-size: 0.88rem;
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        @media (max-width: 640px) {
            .hero { padding: 28px 22px; }
            .nav { padding: 12px 0; flex-wrap: wrap; }
        }
    </style>
</head>
<body>
    <header>
        <div class="container nav">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark" aria-hidden="true">EDC</span>
                <span>Excellence Digital Center</span>
            </a>
            <a class="button button-sm" href="{{ route('admin.login') }}">
                Se connecter en tant qu'administrateur
            </a>
        </div>
    </header>

    <main>
        <div class="container">
            <section class="hero">
                <span class="badge">Plateforme officielle · EDC</span>
                <h1>Excellence Digital Center</h1>
                <p class="lead">
                    Bienvenue sur le portail web d'Excellence Digital Center. Gérez le catalogue des services numériques, les formations, les demandes clients et les inscriptions depuis l'espace d'administration.
                </p>

                <div class="actions">
                    <a class="button" href="{{ route('admin.login') }}">
                        Se connecter en tant qu'administrateur
                    </a>
                </div>

                <div class="pillars">
                    <article class="pillar">
                        <h2>Services numériques</h2>
                        <p>Catalogue des prestations digitales et suivi des demandes soumises par les clients depuis l'application mobile.</p>
                    </article>
                    <article class="pillar">
                        <h2>Formations digitales</h2>
                        <p>Gestion des modules, des formations et validation administrative des inscriptions.</p>
                    </article>
                    <article class="pillar">
                        <h2>Administration sécurisée</h2>
                        <p>Accès réservé aux administrateurs autorisés pour piloter les contenus, les utilisateurs et les opérations.</p>
                    </article>
                </div>
            </section>
        </div>
    </main>

    <footer>
        <div class="container footer-inner">
            <span>&copy; {{ date('Y') }} Excellence Digital Center</span>
            <a href="{{ route('admin.login') }}">Espace administrateur</a>
        </div>
    </footer>
</body>
</html>
