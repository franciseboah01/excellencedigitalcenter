<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration EDC')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        :root { color-scheme: dark; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #0f0f1a; color: #f3f4f6; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; }
        a { color: #b6b0ff; text-decoration: none; }
        a:hover { color: #fff; }
        .admin-shell { display: flex; min-height: 100vh; }
        .sidebar {
            width: 256px;
            flex-shrink: 0;
            background: #1a1a2e;
            border-right: 1px solid #34344d;
            position: sticky;
            top: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 20px 16px;
            overflow-y: auto;
        }
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 8px 18px;
            margin-bottom: 12px;
            border-bottom: 1px solid #34344d;
            color: #fff;
            font-weight: 700;
        }
        .brand-mark {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, #0052cc, #003380);
            display: grid;
            place-items: center;
            font-size: .82rem;
            font-weight: 800;
            letter-spacing: .03em;
            color: #fff;
            flex-shrink: 0;
        }
        .sidebar-nav { display: flex; flex-direction: column; gap: 6px; }
        .sidebar-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 12px;
            border-radius: 8px;
            color: #c9c6e8;
            font-weight: 500;
            font-size: .94rem;
            transition: background-color .15s ease, color .15s ease;
        }
        .sidebar-link:hover { background: #262642; color: #fff; }
        .sidebar-link.current { background: #6c63ff; color: #fff; font-weight: 600; }
        .nav-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: .73rem;
            font-weight: 800;
            line-height: 1;
            flex-shrink: 0;
        }
        .nav-badge.info { background: #2563eb; }
        .page-badge {
            display: inline-flex;
            align-items: center;
            vertical-align: middle;
            margin-left: 8px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #ef4444;
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
        }
        .page-badge.info { background: #2563eb; }
        .sidebar-group {
            border-radius: 10px;
            background: rgba(255, 255, 255, .025);
            border: 1px solid #2b2b44;
            overflow: hidden;
        }
        .sidebar-group > summary {
            list-style: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 12px;
            color: #e4e2f5;
            font-weight: 700;
            font-size: .88rem;
            letter-spacing: .02em;
            user-select: none;
            transition: background-color .15s ease;
        }
        .sidebar-group > summary::-webkit-details-marker { display: none; }
        .sidebar-group > summary:hover { background: #262642; }
        .sidebar-group > summary::after {
            content: '▸';
            font-size: .85rem;
            color: #9e9bc2;
            transition: transform .15s ease;
        }
        .sidebar-group[open] > summary::after { transform: rotate(90deg); color: #fff; }
        .sidebar-group[open] > summary { border-bottom: 1px solid #2b2b44; background: #22223a; }
        .sidebar-group-items {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 6px;
        }
        .sidebar-group-items .sidebar-link { padding: 8px 10px; font-size: .9rem; }
        .sidebar-footer {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid #34344d;
        }
        .sidebar-user {
            font-size: .85rem;
            color: #aaa9bd;
            margin: 0 0 10px;
            padding: 0 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .sidebar-footer button { width: 100%; }
        main { flex: 1; min-width: 0; padding: 32px 36px 56px; }
        .content-inner { width: min(1120px, 100%); margin: 0 auto; }
        h1 { margin-top: 0; }
        .card, table { background: #1a1a2e; border: 1px solid #34344d; border-radius: 12px; }
        .card { padding: 20px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; }
        .stat { font-size: 1.8rem; font-weight: 700; margin: 8px 0 0; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; overflow: hidden; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #34344d; text-align: left; vertical-align: top; }
        th { color: #c9c6e8; font-size: .85rem; }
        tr:last-child td { border-bottom: 0; }
        .table-wrap { overflow-x: auto; }
        label { display: block; font-weight: 600; margin-bottom: 6px; }
        input, select, textarea { width: 100%; padding: 11px 12px; color: #f3f4f6; background: #10101d; border: 1px solid #474760; border-radius: 8px; font: inherit; }
        input[type=checkbox] { width: auto; }
        textarea { min-height: 120px; resize: vertical; }
        .field { margin-bottom: 16px; }
        .actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        button, .button { display: inline-block; padding: 9px 13px; border: 0; border-radius: 8px; background: #6c63ff; color: #fff; font: inherit; cursor: pointer; transition: background-color .15s ease, opacity .15s ease; }
        button:hover, .button:hover { background: #7d75ff; color: #fff; }
        button.secondary, .button.secondary { background: #36364d; }
        button.secondary:hover, .button.secondary:hover { background: #464662; }
        button.accent, .button.accent { background: #1e6f5c; }
        button.accent:hover, .button.accent:hover { background: #26876f; }
        button.danger { background: #a8324a; }
        button.danger:hover { background: #bf3b56; }
        .inline { display: inline; }
        .notice { padding: 12px 14px; margin-bottom: 16px; border-radius: 8px; background: #173a32; border: 1px solid #255b4e; }
        .error { color: #ff9b9b; margin-top: 6px; font-size: .9rem; }
        .error-box { background: #48232b; border: 1px solid #6e3440; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; }
        .badge { display: inline-block; border-radius: 20px; padding: 4px 9px; background: #36364d; font-size: .85rem; }
        .badge.active { color: #8be6bf; }
        .badge.inactive { color: #ff9b9b; }
        .muted { color: #aaa9bd; }
        .pagination { margin-top: 18px; }
        .edc-pagination {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: #1a1a2e;
            border: 1px solid #34344d;
            border-radius: 12px;
        }
        .edc-pagination-info { color: #aaa9bd; font-size: .88rem; }
        .edc-pagination-list {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .edc-page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1px solid #34344d;
            background: #10101d;
            color: #e5e7eb;
            font-size: .88rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color .15s ease, border-color .15s ease;
        }
        a.edc-page-link:hover { background: #262642; border-color: #6c63ff; color: #fff; }
        .edc-page-item.active .edc-page-link { background: #6c63ff; border-color: #6c63ff; color: #fff; }
        .edc-page-item.disabled .edc-page-link { opacity: .45; cursor: not-allowed; }
        .pagination svg { width: 16px; height: 16px; }
        .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; border-bottom: 1px solid #34344d; padding-bottom: 12px; }
        .tab-link { display: inline-block; padding: 9px 15px; border-radius: 8px; background: #1a1a2e; border: 1px solid #34344d; color: #c9c6e8; font-weight: 600; }
        .tab-link:hover { background: #262642; color: #fff; }
        .tab-link.active { background: #6c63ff; border-color: #6c63ff; color: #fff; }

        /* Boîte de dialogue de confirmation stylisée */
        dialog.confirm-dialog {
            width: min(440px, calc(100% - 32px));
            padding: 0;
            border: 1px solid #3c3c5c;
            border-radius: 16px;
            background: #1a1a2e;
            color: #f3f4f6;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.55);
            overflow: hidden;
        }
        dialog.confirm-dialog::backdrop {
            background: rgba(8, 8, 18, 0.72);
            backdrop-filter: blur(4px);
        }
        dialog.confirm-dialog[open] {
            animation: edc-dialog-in .16s ease-out;
        }
        @keyframes edc-dialog-in {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .confirm-body { padding: 24px 24px 18px; }
        .confirm-header { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .confirm-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 1.05rem;
            flex-shrink: 0;
            background: rgba(108, 99, 255, 0.18);
            color: #c9c5ff;
            border: 1px solid rgba(108, 99, 255, 0.35);
        }
        .confirm-icon.danger {
            background: rgba(168, 50, 74, 0.2);
            color: #ff9b9b;
            border-color: rgba(168, 50, 74, 0.45);
        }
        .confirm-title { margin: 0; font-size: 1.12rem; }
        .confirm-message { margin: 0; color: #c2c1d6; line-height: 1.55; font-size: .95rem; }
        .confirm-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 16px 24px;
            background: #141426;
            border-top: 1px solid #2b2b44;
        }

        .mobile-topbar {
            display: none;
        }
        .sidebar-backdrop {
            display: none;
        }

        @media (max-width: 820px) {
            .admin-shell { flex-direction: column; }
            .mobile-topbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                position: sticky;
                top: 0;
                z-index: 900;
                background: #141428;
                border-bottom: 1px solid #34344d;
                padding: 12px 16px;
            }
            .mobile-menu-btn {
                background: #232342;
                color: #fff;
                border: 1px solid #3b3b63;
                border-radius: 10px;
                padding: 8px 13px;
                font-size: .95rem;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                gap: 7px;
            }
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                width: min(290px, 84vw);
                height: 100vh;
                z-index: 950;
                transform: translateX(-105%);
                transition: transform .22s ease;
                box-shadow: 12px 0 40px rgba(0, 0, 0, .55);
                overflow-y: auto;
            }
            body.mobile-nav-open .sidebar {
                transform: translateX(0);
            }
            body.mobile-nav-open .sidebar-backdrop {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(5, 7, 18, .65);
                z-index: 940;
            }
            main { padding: 18px 14px 48px; }
            .toolbar { align-items: flex-start; flex-direction: column; }
        }
    </style>
</head>
<body>
    <header class="mobile-topbar">
        <a class="sidebar-brand" href="{{ route('admin.dashboard') }}" style="margin-bottom: 0;">
            <span class="brand-mark" aria-hidden="true">EDC</span>
            <span>Admin</span>
        </a>
        <button type="button" class="mobile-menu-btn" id="edc-mobile-menu-toggle" aria-label="Ouvrir le menu">
            ☰ Menu
        </button>
    </header>
    <div class="sidebar-backdrop" id="edc-sidebar-backdrop"></div>
    <div class="admin-shell">
        <aside class="sidebar">
            <a class="sidebar-brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-mark" aria-hidden="true">EDC</span>
                <span>Administration</span>
            </a>

            <nav class="sidebar-nav" aria-label="Navigation principale">
                @php($navUser = auth()->user())
                @if ($navUser?->canAccessAdminSection('dashboard'))
                    <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'current' : '' }}" href="{{ route('admin.dashboard') }}">T B Admin</a>
                @endif
                @if ($navUser?->canAccessAdminSection('instructor_dashboard'))
                    <a class="sidebar-link {{ request()->routeIs('admin.instructor-dashboard') ? 'current' : '' }}" href="{{ route('admin.instructor-dashboard') }}">T B Formateur</a>
                @endif

                @php($badges = $adminBadges ?? [])
                @php($canAccounts = $navUser?->canAccessAdminSection('users') || $navUser?->canAccessAdminSection('admins'))
                @if ($canAccounts)
                    <details class="sidebar-group" @if (request()->routeIs('admin.users.*', 'admin.admins.*')) open @endif>
                        <summary>
                            <span>Comptes</span>
                            @if (($badges['group_accounts'] ?? 0) > 0)
                                <span class="nav-badge info" title="Nouveaux clients (24h)">{{ $badges['group_accounts'] }}</span>
                            @endif
                        </summary>
                        <div class="sidebar-group-items">
                            @if ($navUser?->canAccessAdminSection('users'))
                                <a class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'current' : '' }}" href="{{ route('admin.users.index') }}">
                                    <span>Utilisateurs</span>
                                    @if (($badges['new_users'] ?? 0) > 0)
                                        <span class="nav-badge info" title="Nouveaux clients (24h)">{{ $badges['new_users'] }}</span>
                                    @endif
                                </a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('admins'))
                                @php($isInstructorRoute = request()->routeIs('admin.admins.*') && (request('view') === 'formateurs' || request('role') === 'formateur' || request()->route('adminAccount')?->role === 'formateur'))
                                <a class="sidebar-link {{ $isInstructorRoute ? 'current' : '' }}" href="{{ route('admin.admins.index', ['view' => 'formateurs']) }}">Formateurs</a>
                                <a class="sidebar-link {{ request()->routeIs('admin.admins.*') && ! $isInstructorRoute ? 'current' : '' }}" href="{{ route('admin.admins.index', ['view' => 'admins']) }}">Administrateurs</a>
                            @endif
                        </div>
                    </details>
                @endif

                @php($canCatalog = $navUser?->canAccessAdminSection('categories') || $navUser?->canAccessAdminSection('services') || $navUser?->canAccessAdminSection('modules') || $navUser?->canAccessAdminSection('formations') || $navUser?->canAccessAdminSection('courses') || $navUser?->canAccessAdminSection('video_sessions') || $navUser?->canAccessAdminSection('quizzes'))
                @if ($canCatalog)
                    <details class="sidebar-group" @if (request()->routeIs('admin.categories.*', 'admin.services.*', 'admin.modules.*', 'admin.formations.*', 'admin.courses.*', 'admin.video-sessions.*', 'admin.quizzes.*')) open @endif>
                        <summary>Catalogue &amp; Pédagogie</summary>
                        <div class="sidebar-group-items">
                            @if ($navUser?->canAccessAdminSection('categories'))
                                <a class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'current' : '' }}" href="{{ route('admin.categories.index') }}">Catégories</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('services'))
                                <a class="sidebar-link {{ request()->routeIs('admin.services.*') ? 'current' : '' }}" href="{{ route('admin.services.index') }}">Services</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('modules'))
                                <a class="sidebar-link {{ request()->routeIs('admin.modules.*') ? 'current' : '' }}" href="{{ route('admin.modules.index') }}">Modules</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('formations'))
                                <a class="sidebar-link {{ request()->routeIs('admin.formations.*') ? 'current' : '' }}" href="{{ route('admin.formations.index') }}">Formations</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('courses'))
                                <a class="sidebar-link {{ request()->routeIs('admin.courses.*') ? 'current' : '' }}" href="{{ route('admin.courses.index') }}">Cours &amp; Ressources</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('video_sessions'))
                                <a class="sidebar-link {{ request()->routeIs('admin.video-sessions.*') ? 'current' : '' }}" href="{{ route('admin.video-sessions.index') }}">Visioconférences</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('quizzes'))
                                <a class="sidebar-link {{ request()->routeIs('admin.quizzes.*') ? 'current' : '' }}" href="{{ route('admin.quizzes.index') }}">Quiz &amp; Certificats</a>
                            @endif
                        </div>
                    </details>
                @endif

                @php($canOps = $navUser?->canAccessAdminSection('service_requests') || $navUser?->canAccessAdminSection('formation_enrollments') || $navUser?->canAccessAdminSection('payments') || $navUser?->canAccessAdminSection('accounting') || $navUser?->canAccessAdminSection('exports'))
                @if ($canOps)
                    <details class="sidebar-group" @if (request()->routeIs('admin.service-requests.*', 'admin.formation-enrollments.*', 'admin.payments.*', 'admin.accounting.*', 'admin.exports.*')) open @endif>
                        <summary>
                            <span>Opérations &amp; Finances</span>
                            @if (($badges['group_operations'] ?? 0) > 0)
                                <span class="nav-badge" title="Actions clients en attente">{{ $badges['group_operations'] }}</span>
                            @endif
                        </summary>
                        <div class="sidebar-group-items">
                            @if ($navUser?->canAccessAdminSection('service_requests'))
                                <a class="sidebar-link {{ request()->routeIs('admin.service-requests.*') ? 'current' : '' }}" href="{{ route('admin.service-requests.index') }}">
                                    <span>Demandes</span>
                                    @if (($badges['service_requests'] ?? 0) > 0)
                                        <span class="nav-badge">{{ $badges['service_requests'] }}</span>
                                    @endif
                                </a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('formation_enrollments'))
                                <a class="sidebar-link {{ request()->routeIs('admin.formation-enrollments.*') ? 'current' : '' }}" href="{{ route('admin.formation-enrollments.index') }}">
                                    <span>Inscriptions</span>
                                    @if (($badges['formation_enrollments'] ?? 0) > 0)
                                        <span class="nav-badge">{{ $badges['formation_enrollments'] }}</span>
                                    @endif
                                </a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('payments'))
                                <a class="sidebar-link {{ request()->routeIs('admin.payments.*') ? 'current' : '' }}" href="{{ route('admin.payments.index') }}">
                                    <span>Paiements</span>
                                    @if (($badges['payments'] ?? 0) > 0)
                                        <span class="nav-badge">{{ $badges['payments'] }}</span>
                                    @endif
                                </a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('accounting'))
                                <a class="sidebar-link {{ request()->routeIs('admin.accounting.*') ? 'current' : '' }}" href="{{ route('admin.accounting.index') }}">Comptabilité</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('exports'))
                                <a class="sidebar-link {{ request()->routeIs('admin.exports.*') ? 'current' : '' }}" href="{{ route('admin.exports.index') }}">Exports</a>
                            @endif
                        </div>
                    </details>
                @endif

                @php($canComms = $navUser?->canAccessAdminSection('banners') || $navUser?->canAccessAdminSection('announcements') || $navUser?->canAccessAdminSection('blog') || $navUser?->canAccessAdminSection('faq'))
                @if ($canComms)
                    <details class="sidebar-group" @if (request()->routeIs('admin.banners.*', 'admin.announcements.*', 'admin.blog.*', 'admin.faq.*')) open @endif>
                        <summary>
                            <span>Communication &amp; Site</span>
                            @if (($badges['group_comms'] ?? 0) > 0)
                                <span class="nav-badge" title="Messages clients non lus">{{ $badges['group_comms'] }}</span>
                            @endif
                        </summary>
                        <div class="sidebar-group-items">
                            @if ($navUser?->canAccessAdminSection('banners'))
                                <a class="sidebar-link {{ request()->routeIs('admin.banners.*') ? 'current' : '' }}" href="{{ route('admin.banners.index') }}">Bannières &amp; Promos</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('announcements'))
                                <a class="sidebar-link {{ request()->routeIs('admin.announcements.*') ? 'current' : '' }}" href="{{ route('admin.announcements.index') }}">
                                    <span>Actualités &amp; Notifs</span>
                                    @if (($badges['messages'] ?? 0) > 0)
                                        <span class="nav-badge" title="Messages clients non lus">{{ $badges['messages'] }}</span>
                                    @endif
                                </a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('blog'))
                                <a class="sidebar-link {{ request()->routeIs('admin.blog.*') ? 'current' : '' }}" href="{{ route('admin.blog.index') }}">Blog</a>
                            @endif
                            @if ($navUser?->canAccessAdminSection('faq'))
                                <a class="sidebar-link {{ request()->routeIs('admin.faq.*') ? 'current' : '' }}" href="{{ route('admin.faq.index') }}">FAQ</a>
                            @endif
                        </div>
                    </details>
                @endif

                @php($canSystem = $navUser?->canAccessAdminSection('configuration') || $navUser?->isSuperAdmin())
                @if ($canSystem)
                    <details class="sidebar-group" @if (request()->routeIs('admin.configuration.*', 'admin.audit.*')) open @endif>
                        <summary>Système</summary>
                        <div class="sidebar-group-items">
                            @if ($navUser?->canAccessAdminSection('configuration'))
                                <a class="sidebar-link {{ request()->routeIs('admin.configuration.*') ? 'current' : '' }}" href="{{ route('admin.configuration.index') }}">Configuration</a>
                            @endif
                            @if ($navUser?->isSuperAdmin())
                                <a class="sidebar-link {{ request()->routeIs('admin.audit.*') ? 'current' : '' }}" href="{{ route('admin.audit.index') }}">Journal d’audit</a>
                            @endif
                        </div>
                    </details>
                @endif
            </nav>

            <div class="sidebar-footer">
                @auth
                    <p class="sidebar-user" title="{{ auth()->user()->email }}">
                        {{ auth()->user()->name }}
                        <br>
                        <span class="badge active" style="font-size: .72rem; margin-top: 4px;">{{ auth()->user()->roleLabel() }}</span>
                    </p>
                @endauth
                <form
                    method="post"
                    action="{{ route('admin.logout') }}"
                    data-confirm="Voulez-vous vraiment vous déconnecter de l’espace d’administration ?"
                    data-confirm-title="Déconnexion"
                    data-confirm-button="Se déconnecter"
                    data-confirm-variant="primary"
                >
                    @csrf
                    <button class="secondary" type="submit">Déconnexion</button>
                </form>
            </div>
        </aside>

        <main>
            <div class="content-inner">
                @if (session('success'))
                    <div class="notice" role="status">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="error-box" role="alert">
                        <strong>Vérifiez les informations saisies.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>

    <dialog id="edc-confirm-dialog" class="confirm-dialog" aria-labelledby="edc-confirm-title" aria-describedby="edc-confirm-message">
        <div class="confirm-body">
            <div class="confirm-header">
                <span id="edc-confirm-icon" class="confirm-icon" aria-hidden="true">!</span>
                <h2 id="edc-confirm-title" class="confirm-title">Confirmation</h2>
            </div>
            <p id="edc-confirm-message" class="confirm-message"></p>
        </div>
        <div class="confirm-footer">
            <button type="button" class="secondary" id="edc-confirm-cancel">Annuler</button>
            <button type="button" id="edc-confirm-accept">Confirmer</button>
        </div>
    </dialog>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            // Menu tiroir mobile sur petit écran (<= 820px)
            const menuBtn = document.getElementById('edc-mobile-menu-toggle');
            const backdrop = document.getElementById('edc-sidebar-backdrop');
            if (menuBtn && backdrop) {
                const closeNav = () => document.body.classList.remove('mobile-nav-open');
                menuBtn.addEventListener('click', () => document.body.classList.toggle('mobile-nav-open'));
                backdrop.addEventListener('click', closeNav);
                document.querySelectorAll('.sidebar-link').forEach((link) => {
                    link.addEventListener('click', closeNav);
                });
            }

            // Accordéon sur le menu latéral : ouvrir un groupe referme les autres.
            const sidebarGroups = Array.from(document.querySelectorAll('.sidebar-group'));
            sidebarGroups.forEach(function (group) {
                group.addEventListener('toggle', function () {
                    if (!group.open) {
                        return;
                    }
                    sidebarGroups.forEach(function (other) {
                        if (other !== group && other.open) {
                            other.open = false;
                        }
                    });
                });
            });

            // Boutons Afficher / Masquer sur les champs mot de passe.
            document.addEventListener('click', function (event) {
                const btn = event.target instanceof Element ? event.target.closest('[data-toggle-password]') : null;
                if (!btn) {
                    return;
                }
                const targetId = btn.getAttribute('data-toggle-password');
                const input = targetId ? document.getElementById(targetId) : null;
                if (!input) {
                    return;
                }
                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.textContent = showing ? '👁 Afficher' : '🙈 Masquer';
                btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
            });

            // Prévisualisation instantanée des images uploadées dans les formulaires.
            document.addEventListener('change', function (event) {
                const input = event.target;
                if (!(input instanceof HTMLInputElement) || !input.dataset.imagePreview) {
                    return;
                }
                const preview = document.getElementById(input.dataset.imagePreview);
                const empty = document.getElementById(input.dataset.imagePreview + '-empty');
                const file = input.files && input.files[0];
                if (!preview || !file) {
                    return;
                }
                preview.src = URL.createObjectURL(file);
                preview.style.display = 'block';
                if (empty) {
                    empty.style.display = 'none';
                }
            });

            const dialog = document.getElementById('edc-confirm-dialog');
            if (!dialog || typeof dialog.showModal !== 'function') {
                return;
            }

            const titleEl = document.getElementById('edc-confirm-title');
            const messageEl = document.getElementById('edc-confirm-message');
            const iconEl = document.getElementById('edc-confirm-icon');
            const cancelBtn = document.getElementById('edc-confirm-cancel');
            const acceptBtn = document.getElementById('edc-confirm-accept');
            let pendingForm = null;

            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'true') {
                    return;
                }

                event.preventDefault();
                pendingForm = form;

                const isDanger = form.dataset.confirmVariant === 'danger';
                titleEl.textContent = form.dataset.confirmTitle || 'Confirmation';
                messageEl.textContent = form.dataset.confirm;
                acceptBtn.textContent = form.dataset.confirmButton || 'Confirmer';
                acceptBtn.className = isDanger ? 'danger' : '';
                iconEl.className = isDanger ? 'confirm-icon danger' : 'confirm-icon';
                iconEl.textContent = isDanger ? '!' : '?';

                dialog.showModal();
                cancelBtn.focus();
            });

            cancelBtn.addEventListener('click', function () {
                pendingForm = null;
                dialog.close();
            });

            acceptBtn.addEventListener('click', function () {
                if (!pendingForm) {
                    dialog.close();
                    return;
                }

                const formToSubmit = pendingForm;
                pendingForm = null;
                dialog.close();
                formToSubmit.dataset.confirmed = 'true';
                formToSubmit.submit();
            });

            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    pendingForm = null;
                    dialog.close();
                }
            });

            dialog.addEventListener('cancel', function () {
                pendingForm = null;
            });
        })();

        // Tri alphabétique français automatique de toutes les listes déroulantes de l'administration
        (function () {
            const collator = new Intl.Collator('fr', { sensitivity: 'base', numeric: true });

            function sortOptions(container) {
                const options = Array.from(container.children).filter((el) => el.tagName === 'OPTION');
                if (options.length <= 1) {
                    return;
                }

                const placeholders = [];
                const sortable = [];

                options.forEach((opt) => {
                    if (opt.value === '') {
                        placeholders.push(opt);
                    } else {
                        sortable.push(opt);
                    }
                });

                sortable.sort((a, b) => collator.compare(a.textContent.trim(), b.textContent.trim()));
                [...placeholders, ...sortable].forEach((opt) => container.appendChild(opt));
            }

            document.querySelectorAll('select:not([data-no-sort])').forEach((select) => {
                const selectedValue = select.value;
                const optgroups = Array.from(select.children).filter((el) => el.tagName === 'OPTGROUP');

                if (optgroups.length > 0) {
                    optgroups.forEach(sortOptions);
                } else {
                    sortOptions(select);
                }

                if (selectedValue !== undefined && select.value !== selectedValue) {
                    select.value = selectedValue;
                }
            });
        })();
    </script>
</body>
</html>
