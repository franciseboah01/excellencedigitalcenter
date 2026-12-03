<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion administrateur · EDC</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; background: #0f0f1a; color: #f3f4f6; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; display: grid; place-items: center; margin: 0; padding: 20px; }
        .card { width: min(440px, 100%); background: #1a1a2e; border: 1px solid #34344d; border-radius: 14px; padding: 28px; }
        label { display: block; margin: 16px 0 6px; font-weight: 600; }
        input { width: 100%; padding: 12px; border: 1px solid #474760; border-radius: 8px; background: #10101d; color: #fff; font: inherit; }
        button { margin-top: 20px; width: 100%; padding: 12px; border: 0; border-radius: 8px; background: #6c63ff; color: #fff; font: inherit; cursor: pointer; }
        .error { color: #ff9b9b; }
        .muted { color: #aaa9bd; }
    </style>
</head>
<body>
    <main class="card">
        <h1>Administration EDC</h1>
        <p class="muted">Connectez-vous avec un compte administrateur actif.</p>
        @if (session('status'))
            <p style="color: #86efac;" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="post" action="{{ route('admin.login.store') }}">
            @csrf
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit">Se connecter</button>
        </form>
        <p style="margin-top: 16px; text-align: center; font-size: .9rem;">
            <a href="{{ route('admin.password.request') }}" style="color: #a5b4fc;">Mot de passe oublié ?</a>
        </p>
    </main>
</body>
</html>
