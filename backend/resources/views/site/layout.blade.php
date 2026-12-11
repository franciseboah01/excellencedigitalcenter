<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Excellence Digital Center · Former • Créer • Réussir')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="description" content="@yield('meta_description', 'Excellence Digital Center (EDC) — Formations digitales certifiantes sur smartphone (paiement en tranches, certificat QR Code) et création de sites web & applications mobiles en Côte d’Ivoire.')">
    @yield('meta_head')
    <style nonce="{{ $cspNonce ?? '' }}">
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
        html, body { max-width: 100%; overflow-x: clip; }
        body { margin: 0; background: var(--bg); color: var(--text); line-height: 1.6; }
        img, video, iframe { max-width: 100%; height: auto; }
        h1, h2, h3, p, a, span { overflow-wrap: break-word; }
        a { color: var(--blue); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .container { width: min(1140px, calc(100% - 28px)); margin: 0 auto; }
        header.site-header {
            position: sticky; top: 0; z-index: 50;
            background: rgba(255, 255, 255, 0.96); backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
        }
        .header-inner { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px 0; flex-wrap: nowrap; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--deep); min-width: 0; }
        .brand:hover { text-decoration: none; }
        .brand-badge {
            width: 38px; height: 38px; flex-shrink: 0; border-radius: 10px; background: linear-gradient(135deg, var(--blue), var(--deep));
            color: #fff; display: grid; place-items: center; font-weight: 900; font-size: .85rem; letter-spacing: .04em;
        }
        .brand-sep {
            width: 2px; height: 30px; flex-shrink: 0; border-radius: 2px;
            background: var(--blue); opacity: .35;
        }
        .brand-text { display: flex; flex-direction: column; line-height: 1.1; min-width: 0; }
        .brand-title { font-size: 1.04rem; font-weight: 900; color: var(--deep); letter-spacing: -.01em; }
        .brand-sub { font-size: .78rem; font-weight: 700; color: var(--blue); letter-spacing: .02em; margin-top: 2px; }
        .nav-toggle {
            display: none;
            align-items: center; justify-content: center; gap: 6px;
            padding: 8px 12px; border-radius: 10px;
            background: #eff6ff; color: var(--deep);
            border: 1px solid #bfdbfe; font-weight: 700; font-size: .92rem;
            cursor: pointer; flex-shrink: 0;
        }
        nav.site-nav { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        nav.site-nav a { color: var(--text); font-weight: 600; font-size: .95rem; }
        nav.site-nav a.active, nav.site-nav a:hover { color: var(--blue); text-decoration: none; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 18px; border-radius: 10px; font-weight: 700; font-size: .94rem;
            background: var(--blue); color: #fff; border: 0; cursor: pointer; text-align: center;
        }
        .btn:hover { background: var(--deep); text-decoration: none; color: #fff; }
        .btn.yellow { background: var(--yellow); color: var(--deep); }
        .btn.yellow:hover { background: #f2c800; color: var(--deep); }
        .btn.outline { background: #fff; color: var(--deep); border: 1px solid var(--border); }
        .btn.outline:hover { border-color: var(--blue); color: var(--blue); }
        .btn.whatsapp { background: #16a34a; color: #fff; }
        .btn.whatsapp:hover { background: #15803d; color: #fff; text-decoration: none; }
        .btn.ghost-light {
            background: rgba(255, 255, 255, .12); color: #fff;
            border: 1px solid rgba(255, 255, 255, .35);
        }
        .btn.ghost-light:hover {
            background: rgba(255, 255, 255, .22); color: #fff; text-decoration: none;
        }
        .trust-grid {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px; margin-top: 30px;
        }
        .trust-card {
            background: rgba(255, 255, 255, .11);
            border: 1px solid rgba(255, 255, 255, .22);
            border-radius: 16px; padding: 18px; color: #fff; min-width: 0;
        }
        .trust-card strong { display: block; font-size: 1rem; color: var(--yellow); margin-bottom: 6px; }
        .trust-card p { margin: 0; font-size: .92rem; color: #e2e8f0; max-width: none; }
        .compare-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px; margin-top: 22px;
        }
        .cta-band {
            background: linear-gradient(135deg, var(--blue) 0%, var(--deep) 100%);
            color: #fff; border-radius: 20px; padding: 38px 28px; text-align: center;
            box-shadow: 0 12px 30px rgba(0, 51, 128, .18);
        }
        .cta-band h2 { margin: 0 0 10px; color: #fff; font-size: clamp(1.35rem, 3.2vw, 1.9rem); line-height: 1.22; }
        .cta-band p { margin: 0 auto 22px; max-width: 640px; color: #dbeafe; font-size: 1rem; }
        .cta-band-actions { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; }
        .wa-float {
            position: fixed; right: 18px; bottom: 18px; z-index: 60;
            display: inline-flex; align-items: center; gap: 8px;
            padding: 12px 18px; border-radius: 999px;
            background: #16a34a; color: #fff; font-weight: 800; font-size: .92rem;
            box-shadow: 0 10px 24px rgba(22, 163, 74, .35);
            transition: transform .16s ease, background .16s ease;
        }
        .wa-float:hover { background: #15803d; color: #fff; text-decoration: none; transform: translateY(-2px); }
        .hero {
            background: linear-gradient(135deg, var(--blue) 0%, var(--deep) 100%);
            color: #fff; padding: 64px 0 58px;
        }
        .hero h1 { margin: 0 0 14px; font-size: clamp(1.65rem, 4.2vw, 2.85rem); line-height: 1.18; }
        .hero p { margin: 0 0 24px; color: #dbeafe; font-size: clamp(.98rem, 2.2vw, 1.08rem); max-width: 680px; }
        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }
        .pill {
            display: inline-block; padding: 5px 12px; border-radius: 999px;
            background: var(--yellow); color: var(--deep); font-weight: 800; font-size: .8rem; margin-bottom: 14px;
        }
        section.section { padding: 52px 0; }
        .section-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
        .section-head h2 { margin: 0; font-size: clamp(1.3rem, 3.2vw, 1.65rem); color: var(--deep); }
        .muted { color: var(--muted); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 270px), 1fr)); gap: 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-top: 32px; }
        .card {
            background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 22px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04); min-width: 0;
        }
        .card.media-card {
            padding: 0; overflow: hidden; display: flex; flex-direction: column;
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .card.media-card:hover {
            transform: translateY(-2px); box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
        }
        .card-media {
            display: block; position: relative; width: 100%; aspect-ratio: 16 / 9; overflow: hidden;
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
            border-bottom: 1px solid var(--border); text-decoration: none;
        }
        .card-media:hover { text-decoration: none; }
        .card-media img {
            width: 100%; height: 100%; object-fit: cover; display: block;
        }
        .card-media-placeholder {
            width: 100%; height: 100%; display: grid; place-items: center;
            background: linear-gradient(135deg, var(--blue) 0%, var(--deep) 100%);
            color: rgba(255, 255, 255, .92); font-weight: 800; font-size: .95rem;
            letter-spacing: .04em; text-transform: uppercase;
        }
        .detail-layout {
            display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(290px, .95fr);
            gap: 24px; align-items: start;
        }
        .detail-sticky { position: sticky; top: 82px; }
        .detail-hero-media {
            border-radius: 16px; overflow: hidden; aspect-ratio: 16 / 9;
            background: linear-gradient(135deg, var(--blue) 0%, var(--deep) 100%);
            border: 1px solid var(--border); margin-bottom: 18px;
        }
        .detail-hero-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .kpi-pills { display: flex; flex-wrap: wrap; gap: 8px; margin: 14px 0 0; }
        .kpi-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 12px; border-radius: 999px; background: #eff6ff;
            color: var(--deep); font-size: .86rem; font-weight: 700;
            border: 1px solid #dbeafe;
        }
        .check-list { list-style: none; padding: 0; margin: 12px 0 0; display: grid; gap: 10px; }
        .check-list li { display: flex; align-items: flex-start; gap: 10px; }
        .curriculum-list { list-style: none; padding: 0; margin: 12px 0 0; display: grid; gap: 8px; }
        .curriculum-item {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 11px 14px; border-radius: 12px; background: #f8fafc;
            border: 1px solid var(--border);
        }
        .breadcrumb { font-size: .88rem; color: var(--muted); margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .promo-badge {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            background: var(--yellow); color: var(--deep); font-weight: 900; font-size: .78rem;
        }
        .installment-box {
            margin-top: 10px; padding: 10px 12px; border-radius: 12px;
            background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;
            font-size: .88rem; font-weight: 700;
        }
        @media (max-width: 860px) {
            .detail-layout { grid-template-columns: 1fr; }
            .detail-sticky { position: static; }
        }
        .card-body {
            padding: 18px 20px 20px; display: flex; flex-direction: column; flex: 1;
        }
        .card-body .price { margin-top: auto; padding-top: 12px; }
        .card h3 { margin: 8px 0 8px; color: var(--deep); font-size: 1.12rem; }
        .tag {
            display: inline-block; padding: 4px 10px; border-radius: 999px;
            background: #eff6ff; color: var(--blue); font-weight: 700; font-size: .78rem;
        }
        .price { color: var(--blue); font-weight: 800; font-size: 1.05rem; margin-top: 10px; }
        .chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 22px; }
        .chip {
            padding: 8px 14px; border-radius: 999px; background: #fff; border: 1px solid var(--border);
            color: var(--text); font-weight: 600; font-size: .9rem; white-space: nowrap;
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
        .footer-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 28px; margin-bottom: 28px; }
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

        @media (max-width: 960px) {
            .header-inner { flex-wrap: wrap; }
            .nav-toggle { display: inline-flex; }
            nav.site-nav {
                display: none;
                width: 100%;
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
                padding: 12px 0 6px;
                border-top: 1px solid var(--border);
            }
            nav.site-nav.open { display: flex; }
            nav.site-nav a:not(.btn) {
                padding: 10px 12px;
                border-radius: 10px;
            }
            nav.site-nav a.active:not(.btn), nav.site-nav a:hover:not(.btn) {
                background: #eff6ff;
            }
            nav.site-nav .btn {
                margin-top: 6px;
                width: 100%;
                padding: 12px 16px;
            }
        }

        @media (max-width: 640px) {
            .container { width: calc(100% - 24px); }
            .hero { padding: 38px 0 34px; }
            .hero-actions { flex-direction: column; }
            .hero-actions .btn { width: 100%; }
            .stats-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 24px; }
            .stats-grid .card { padding: 12px 10px; text-align: center; }
            section.section { padding: 34px 0; }
            .section-head { align-items: stretch; margin-bottom: 18px; }
            .section-head .btn { width: 100%; }
            .grid { grid-template-columns: 1fr; gap: 14px; }
            .trust-grid { grid-template-columns: 1fr; gap: 12px; margin-top: 22px; }
            .compare-grid { grid-template-columns: 1fr; gap: 14px; }
            .cta-band { padding: 28px 18px; border-radius: 16px; }
            .cta-band-actions { flex-direction: column; }
            .cta-band-actions .btn { width: 100%; }
            .card { padding: 16px; border-radius: 14px; }
            .chips { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
            details.faq-item { padding: 14px 16px; }
            footer.site-footer { padding: 34px 0 22px; margin-top: 28px; }
            .footer-grid { grid-template-columns: 1fr; gap: 20px; }
            .footer-bottom { flex-direction: column; text-align: center; }
            .edc-pagination { flex-direction: column; align-items: center; text-align: center; }
            .edc-pagination-list { justify-content: center; }
        }

        @media (max-width: 480px) {
            .wa-float { right: 12px; bottom: 12px; padding: 10px 14px; font-size: .84rem; }
        }

        @media (max-width: 390px) {
            .brand { gap: 8px; }
            .brand-badge { width: 34px; height: 34px; font-size: .78rem; }
            .brand-sep { height: 26px; }
            .brand-title { font-size: .95rem; }
            .brand-sub { font-size: .72rem; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('site.home') }}">
                <span class="brand-badge">EDC</span>
                <span class="brand-sep" aria-hidden="true"></span>
                <span class="brand-text">
                    <span class="brand-title">Excellence</span>
                    <span class="brand-sub">Digital Center</span>
                </span>
            </a>
            <button
                type="button"
                class="nav-toggle"
                id="site-nav-toggle"
                aria-expanded="false"
                aria-controls="site-nav-menu"
                aria-label="Ouvrir le menu"
            >
                ☰ Menu
            </button>
            <nav class="site-nav" id="site-nav-menu" aria-label="Menu principal">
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
                        Centre de formations digitales certifiantes sur mobile et studio de solutions numériques — Sirasso / Korhogo, Côte d’Ivoire.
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
                        <a href="{{ route('site.certificates.verify') }}">Vérifier un certificat</a>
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

    @php($waDigits = ! empty($contact['whatsapp']) ? preg_replace('/\D+/', '', $contact['whatsapp']) : null)
    @if (! empty($waDigits))
        <a
            class="wa-float"
            href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Bonjour Excellence Digital Center, je viens de votre site web et je souhaite en savoir plus.') }}"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Discuter avec Excellence Digital Center sur WhatsApp"
        >
            💬 WhatsApp EDC
        </a>
    @endif

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const toggle = document.getElementById('site-nav-toggle');
            const nav = document.getElementById('site-nav-menu');
            if (!toggle || !nav) return;

            function setOpen(open) {
                nav.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.textContent = open ? '✕ Fermer' : '☰ Menu';
            }

            toggle.addEventListener('click', () => setOpen(!nav.classList.contains('open')));
            nav.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => setOpen(false));
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setOpen(false);
            });
        })();
    </script>
</body>
</html>
