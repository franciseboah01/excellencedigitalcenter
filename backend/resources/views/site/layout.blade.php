<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Excellence Digital Center · Former • Créer • Réussir')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="description" content="@yield('meta_description', 'Excellence Digital Center (EDC) — Formations pratiques, services numériques et accompagnement digital en Côte d’Ivoire.')">
    <style>
        :root {
            --blue: #0052cc;
            --deep: #003380;
            --yellow: #ffd60a;
            --bg: #f4f7fb;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); line-height: 1.6; }
        a { color: var(--blue); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .container { width: min(1140px, calc(100% - 32px)); margin: 0 auto; }
        header.site-header {
            position: sticky; top: 0; z-index: 50;
            background: rgba(255, 255, 255, 0.96); backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
        }
        .header-inner { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 0; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--deep); font-size: 1.05rem; }
        .brand:hover { text-decoration: none; }
        .brand-badge {
            width: 38px; height: 38px; border-radius: 10px; background: linear-gradient(135deg, var(--blue), var(--deep));
            color: #fff; display: grid; place-items: center; font-weight: 900; font-size: .85rem; letter-spacing: .04em;
        }
        nav.site-nav { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        nav.site-nav a { color: var(--text); font-weight: 600; font-size: .95rem; }
        nav.site-nav a.active, nav.site-nav a:hover { color: var(--blue); text-decoration: none; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 18px; border-radius: 10px; font-weight: 700; font-size: .94rem;
            background: var(--blue); color: #fff; border: 0; cursor: pointer;
        }
        .btn:hover { background: var(--deep); text-decoration: none; color: #fff; }
        .btn.yellow { background: var(--yellow); color: var(--deep); }
        .btn.yellow:hover { background: #f2c800; color: var(--deep); }
        .btn.outline { background: #fff; color: var(--deep); border: 1px solid var(--border); }
        .btn.outline:hover { border-color: var(--blue); color: var(--blue); }
        .hero {
            background: linear-gradient(135deg, var(--blue) 0%, var(--deep) 100%);
            color: #fff; padding: 64px 0 58px;
        }
        .hero h1 { margin: 0 0 14px; font-size: clamp(1.9rem, 3.6vw, 2.85rem); line-height: 1.18; }
        .hero p { margin: 0 0 24px; color: #dbeafe; font-size: 1.08rem; max-width: 680px; }
        .pill {
            display: inline-block; padding: 5px 12px; border-radius: 999px;
            background: var(--yellow); color: var(--deep); font-weight: 800; font-size: .8rem; margin-bottom: 14px;
        }
        section.section { padding: 52px 0; }
        .section-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
        .section-head h2 { margin: 0; font-size: 1.65rem; color: var(--deep); }
        .muted { color: var(--muted); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
        .card {
            background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 22px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .card h3 { margin: 8px 0 8px; color: var(--deep); font-size: 1.15rem; }
        .tag {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            background: #eff6ff; color: var(--blue); font-weight: 700; font-size: .78rem;
        }
        .price { color: var(--blue); font-weight: 800; font-size: 1.05rem; margin-top: 10px; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px; }
        .chip {
            padding: 8px 14px; border-radius: 999px; background: #fff; border: 1px solid var(--border);
            color: var(--text); font-weight: 600; font-size: .9rem;
        }
        .chip.active, .chip:hover { background: var(--blue); border-color: var(--blue); color: #fff; text-decoration: none; }
        details.faq-item {
            background: #fff; border: 1px solid var(--border); border-radius: 14px; padding: 16px 20px; margin-bottom: 12px;
        }
        details.faq-item summary { font-weight: 700; color: var(--deep); cursor: pointer; }
        details.faq-item p { margin: 10px 0 0; color: var(--muted); }
        footer.site-footer {
            background: #0b1426; color: #cbd5e1; padding: 44px 0 26px; margin-top: 40px;
        }
        footer.site-footer a { color: #cbd5e1; }
        footer.site-footer a:hover { color: var(--yellow); }
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 28px; margin-bottom: 28px; }
        .footer-bottom { border-top: 1px solid #1e293b; padding-top: 18px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px; font-size: .88rem; color: #94a3b8; }
        .edc-pagination {
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 12px; margin-top: 24px; padding-top: 16px;
            border-top: 1px solid var(--border);
        }
        .edc-pagination-info { color: var(--muted); font-size: .9rem; }
        .edc-pagination-list {
            display: flex; align-items: center; flex-wrap: wrap; gap: 6px;
            list-style: none; margin: 0; padding: 0;
        }
        .edc-page-link {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 36px; height: 36px; padding: 0 12px; border-radius: 10px;
            border: 1px solid var(--border); background: #fff; color: var(--text);
            font-size: .9rem; font-weight: 600; text-decoration: none;
            transition: background .15s, border-color .15s, color .15s;
        }
        a.edc-page-link:hover { background: #eff6ff; border-color: var(--blue); color: var(--blue); text-decoration: none; }
        .edc-page-item.active .edc-page-link { background: var(--blue); border-color: var(--blue); color: #fff; }
        .edc-page-item.disabled .edc-page-link { opacity: .45; cursor: not-allowed; pointer-events: none; }
        .edc-page-item.dots .edc-page-link { border-color: transparent; background: transparent; color: var(--muted); }
        nav svg { max-width: 20px; max-height: 20px; }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('site.home') }}">
                <span class="brand-badge">EDC</span>
                <span>Excellence Digital Center</span>
            </a>
            <nav class="site-nav" aria-label="Menu principal">
                <a class="{{ request()->routeIs('site.home') ? 'active' : '' }}" href="{{ route('site.home') }}">Accueil</a>
                <a class="{{ request()->routeIs('site.formations') ? 'active' : '' }}" href="{{ route('site.formations') }}">Formations</a>
                <a class="{{ request()->routeIs('site.services') ? 'active' : '' }}" href="{{ route('site.services') }}">Services</a>
                <a class="{{ request()->routeIs('site.blog.*') ? 'active' : '' }}" href="{{ route('site.blog.index') }}">Blog</a>
                <a class="{{ request()->routeIs('site.faq') ? 'active' : '' }}" href="{{ route('site.faq') }}">FAQ</a>
                <a class="{{ request()->routeIs('site.about') ? 'active' : '' }}" href="{{ route('site.about') }}">À propos</a>
                <a class="{{ request()->routeIs('site.contact') ? 'active' : '' }}" href="{{ route('site.contact') }}">Contact</a>
                <a class="btn yellow" href="{{ route('site.download') }}">Télécharger l’app</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <strong style="color:#fff;font-size:1.05rem;">Excellence Digital Center</strong>
                    <p style="margin-top:8px;font-size:.92rem;color:#94a3b8;">
                        Former • Créer • Réussir.<br>
                        Centre de formations pratiques, de services numériques et de certification professionnelle.
                    </p>
                </div>
                <div>
                    <strong style="color:#fff;">Navigation</strong>
                    <div style="display:flex;flex-direction:column;gap:6px;margin-top:8px;font-size:.92rem;">
                        <a href="{{ route('site.formations') }}">Nos formations</a>
                        <a href="{{ route('site.services') }}">Nos services</a>
                        <a href="{{ route('site.blog.index') }}">Blog</a>
                        <a href="{{ route('site.faq') }}">FAQ</a>
                        <a href="{{ route('site.download') }}">Application mobile</a>
                    </div>
                </div>
                <div>
                    <strong style="color:#fff;">Contact</strong>
                    <div style="display:flex;flex-direction:column;gap:6px;margin-top:8px;font-size:.92rem;">
                        @if (! empty($contact['phone']))
                            <span>Tél. : {{ $contact['phone'] }}</span>
                        @endif
                        @if (! empty($contact['email']))
                            <span>E-mail : {{ $contact['email'] }}</span>
                        @endif
                        @if (! empty($contact['address']))
                            <span>{{ $contact['address'] }}</span>
                        @endif
                        <a href="{{ route('site.contact') }}">Nous contacter →</a>
                    </div>
                </div>
                <div>
                    <strong style="color:#fff;">Informations légales</strong>
                    <div style="display:flex;flex-direction:column;gap:6px;margin-top:8px;font-size:.92rem;">
                        <a href="{{ route('site.legal.mentions') }}">Mentions légales</a>
                        <a href="{{ route('site.legal.cgu') }}">Conditions générales (CGU)</a>
                        <a href="{{ route('site.legal.privacy') }}">Politique de confidentialité</a>
                        <a href="{{ route('admin.login') }}" style="color:#64748b;margin-top:6px;">Espace administration</a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© {{ date('Y') }} Excellence Digital Center (EDC). Tous droits réservés.</span>
                <span>Former • Créer • Réussir</span>
            </div>
        </div>
    </footer>
</body>
</html>
