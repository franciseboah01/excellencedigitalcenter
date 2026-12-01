<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration EDC')</title>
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
            background: #6c63ff;
            display: grid;
            place-items: center;
            font-size: .82rem;
            font-weight: 800;
            letter-spacing: .03em;
            color: #fff;
            flex-shrink: 0;
        }
        .sidebar-nav { display: flex; flex-direction: column; gap: 4px; }
        .sidebar-link {
            display: block;
            padding: 10px 12px;
            border-radius: 8px;
            color: #c9c6e8;
            font-weight: 500;
            transition: background-color .15s ease, color .15s ease;
        }
        .sidebar-link:hover { background: #262642; color: #fff; }
        .sidebar-link.current { background: #6c63ff; color: #fff; font-weight: 600; }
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
        button, .button { display: inline-block; padding: 9px 13px; border: 0; border-radius: 8px; background: #6c63ff; color: #fff; font: inherit; cursor: pointer; }
        button.secondary, .button.secondary { background: #36364d; }
        button.danger { background: #a8324a; }
        .inline { display: inline; }
        .notice { padding: 12px 14px; margin-bottom: 16px; border-radius: 8px; background: #173a32; }
        .error { color: #ff9b9b; }
        .error-box { background: #48232b; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; }
        .badge { display: inline-block; border-radius: 20px; padding: 4px 9px; background: #36364d; font-size: .85rem; }
        .badge.active { color: #8be6bf; }
        .badge.inactive { color: #ff9b9b; }
        .muted { color: #aaa9bd; }
        .pagination { margin-top: 18px; }
        @media (max-width: 820px) {
            .admin-shell { flex-direction: column; }
            .sidebar {
                width: 100%;
                height: auto;
                position: static;
                border-right: 0;
                border-bottom: 1px solid #34344d;
                padding: 16px;
            }
            .sidebar-nav { flex-direction: row; flex-wrap: wrap; gap: 6px; }
            .sidebar-link { padding: 8px 11px; font-size: .92rem; }
            .sidebar-footer { margin-top: 14px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
            .sidebar-user { margin: 0; }
            .sidebar-footer button { width: auto; }
            main { padding: 24px 16px 48px; }
            .toolbar { align-items: flex-start; flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="admin-shell">
        <aside class="sidebar">
            <a class="sidebar-brand" href="{{ route('admin.dashboard') }}">
                <span class="brand-mark" aria-hidden="true">EDC</span>
                <span>Administration</span>
            </a>

            <nav class="sidebar-nav" aria-label="Navigation principale">
                <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'current' : '' }}" href="{{ route('admin.dashboard') }}">Tableau de bord</a>
                <a class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'current' : '' }}" href="{{ route('admin.users.index') }}">Utilisateurs</a>
                <a class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'current' : '' }}" href="{{ route('admin.categories.index') }}">Catégories</a>
                <a class="sidebar-link {{ request()->routeIs('admin.services.*') ? 'current' : '' }}" href="{{ route('admin.services.index') }}">Services</a>
                <a class="sidebar-link {{ request()->routeIs('admin.modules.*') ? 'current' : '' }}" href="{{ route('admin.modules.index') }}">Modules</a>
                <a class="sidebar-link {{ request()->routeIs('admin.formations.*') ? 'current' : '' }}" href="{{ route('admin.formations.index') }}">Formations</a>
                <a class="sidebar-link {{ request()->routeIs('admin.service-requests.*') ? 'current' : '' }}" href="{{ route('admin.service-requests.index') }}">Demandes</a>
                <a class="sidebar-link {{ request()->routeIs('admin.formation-enrollments.*') ? 'current' : '' }}" href="{{ route('admin.formation-enrollments.index') }}">Inscriptions</a>
            </nav>

            <div class="sidebar-footer">
                @auth
                    <p class="sidebar-user" title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</p>
                @endauth
                <form method="post" action="{{ route('admin.logout') }}">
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
</body>
</html>
