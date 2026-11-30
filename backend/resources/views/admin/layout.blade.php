<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration EDC')</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; background: #0f0f1a; color: #f3f4f6; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: #b6b0ff; text-decoration: none; }
        a:hover { color: #fff; }
        header { background: #1a1a2e; border-bottom: 1px solid #34344d; }
        .nav, main { width: min(1120px, calc(100% - 32px)); margin: auto; }
        .nav { min-height: 64px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .nav-links { display: flex; align-items: center; flex-wrap: wrap; gap: 14px; }
        main { padding: 28px 0 56px; }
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
        @media (max-width: 700px) { .nav { align-items: flex-start; flex-direction: column; padding: 14px 0; } .toolbar { align-items: flex-start; flex-direction: column; } }
    </style>
</head>
<body>
    <header>
        <div class="nav">
            <a href="{{ route('admin.dashboard') }}"><strong>EDC · Administration</strong></a>
            <nav class="nav-links" aria-label="Navigation principale">
                <a href="{{ route('admin.dashboard') }}">Tableau de bord</a>
                <a href="{{ route('admin.users.index') }}">Utilisateurs</a>
                <a href="{{ route('admin.categories.index') }}">Catégories</a>
                <a href="{{ route('admin.services.index') }}">Services</a>
                <a href="{{ route('admin.modules.index') }}">Modules</a>
                <a href="{{ route('admin.formations.index') }}">Formations</a>
                <a href="{{ route('admin.service-requests.index') }}">Demandes</a>
                <a href="{{ route('admin.formation-enrollments.index') }}">Inscriptions</a>
                <form method="post" action="{{ route('admin.logout') }}" class="inline">
                    @csrf
                    <button class="secondary" type="submit">Déconnexion</button>
                </form>
            </nav>
        </div>
    </header>
    <main>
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
    </main>
</body>
</html>
