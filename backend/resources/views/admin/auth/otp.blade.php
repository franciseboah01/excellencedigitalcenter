<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification de connexion · EDC</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; background: #0f0f1a; color: #f3f4f6; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; display: grid; place-items: center; margin: 0; padding: 20px; }
        .card { width: min(440px, 100%); background: #1a1a2e; border: 1px solid #34344d; border-radius: 14px; padding: 28px; }
        .brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .brand-badge { display: inline-grid; place-items: center; padding: 6px 12px; border-radius: 10px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #ffffff; font-weight: 800; letter-spacing: .08em; font-size: .85rem; }
        h1 { margin: 4px 0 8px; font-size: 1.45rem; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        input { width: 100%; padding: 14px 12px; border: 1px solid #474760; border-radius: 8px; background: #10101d; color: #fff; font: inherit; font-size: 1.4rem; letter-spacing: .38em; text-align: center; font-weight: 700; }
        button { margin-top: 18px; width: 100%; padding: 12px; border: 0; border-radius: 8px; background: #6c63ff; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        button:hover { background: #5b52e8; }
        .btn-secondary { margin-top: 10px; background: #262640; border: 1px solid #3c3c5c; color: #e5e7eb; }
        .btn-secondary:hover { background: #313152; }
        .error { color: #ff9b9b; background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.35); padding: 10px 12px; border-radius: 8px; font-size: .92rem; }
        .status { color: #86efac; background: rgba(34, 197, 94, 0.12); border: 1px solid rgba(34, 197, 94, 0.3); padding: 10px 12px; border-radius: 8px; font-size: .92rem; }
        .muted { color: #aaa9bd; font-size: .95rem; line-height: 1.5; }
        .email-pill { color: #e2e8f0; font-weight: 600; }
        .footer-link { margin-top: 18px; text-align: center; font-size: .9rem; }
        .footer-link a { color: #a5b4fc; text-decoration: none; }
        .footer-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <main class="card">
        <div class="brand">
            <span class="brand-badge">EDC</span>
            <span class="muted">Espace Administration &amp; Formateurs</span>
        </div>
        <h1>Vérification en 2 étapes</h1>
        <p class="muted">
            Saisissez le code à 6 chiffres envoyé à
            <span class="email-pill">{{ $maskedEmail }}</span>.
            Ce code est valable 15 minutes.
        </p>

        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->first() }}</p>
        @endif

        <form method="post" action="{{ route('admin.otp.verify') }}">
            @csrf
            <label for="code">Code de vérification</label>
            <input
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                autocomplete="one-time-code"
                placeholder="000000"
                required
                autofocus
            >
            <button type="submit">Valider et accéder</button>
        </form>

        <form method="post" action="{{ route('admin.otp.resend') }}">
            @csrf
            <button type="submit" class="btn-secondary">Renvoyer un nouveau code</button>
        </form>

        <p class="footer-link">
            <a href="{{ route('admin.login') }}">Retour à la connexion</a>
        </p>
    </main>
</body>
</html>
