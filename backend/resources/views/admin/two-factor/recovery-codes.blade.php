<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Codes de secours 2FA · EDC Admin</title>
    <style>
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #f3f6fb; color: #16213e; margin: 0; padding: 32px 16px; display: grid; place-items: center; min-height: 100vh; }
        .card { background: #fff; border: 1px solid #d9e2ec; border-radius: 14px; padding: 28px; max-width: 480px; width: 100%; box-shadow: 0 12px 30px rgba(15, 23, 42, .08); }
        h1 { margin-top: 0; font-size: 1.35rem; color: #15803d; }
        .muted { color: #52606d; font-size: .92rem; line-height: 1.5; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 18px 0; }
        .code { font-family: monospace; font-size: 1.05rem; text-align: center; padding: 10px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; font-weight: 700; }
        a.btn { display: block; text-align: center; text-decoration: none; margin-top: 18px; padding: 12px; border-radius: 8px; background: #1d4ed8; color: #fff; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>2FA activé avec succès</h1>
        <p class="muted">
            Conservez ces <strong>8 codes de secours à usage unique</strong> en lieu sûr.
            Ils ne seront plus jamais affichés. Ils vous permettront de vous connecter si vous perdez votre téléphone.
        </p>

        <div class="grid">
            @foreach ($recoveryCodes as $code)
                <div class="code">{{ $code }}</div>
            @endforeach
        </div>

        <a class="btn" href="{{ route('admin.dashboard') }}">Accéder au tableau de bord</a>
    </div>
</body>
</html>
