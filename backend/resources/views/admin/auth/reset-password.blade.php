<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réinitialiser le mot de passe · EDC Admin</title>
    <style>
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #f3f6fb; color: #16213e; margin: 0; padding: 32px 16px; display: grid; place-items: center; min-height: 100vh; }
        .card { background: #fff; border: 1px solid #d9e2ec; border-radius: 14px; padding: 28px; max-width: 440px; width: 100%; box-shadow: 0 12px 30px rgba(15, 23, 42, .08); }
        h1 { margin-top: 0; font-size: 1.35rem; }
        .muted { color: #52606d; font-size: .88rem; }
        label { display: block; font-weight: 600; margin-bottom: 6px; margin-top: 12px; }
        input { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; }
        button { width: 100%; margin-top: 16px; padding: 11px; border: 0; border-radius: 8px; background: #1d4ed8; color: #fff; font-weight: 600; cursor: pointer; }
        .error { color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; font-size: .9rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Nouveau mot de passe</h1>
        <p class="muted">Minimum 12 caractères avec majuscule, minuscule, chiffre et symbole.</p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('admin.password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
            <label for="password">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" minlength="12" required>
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required>
            <button type="submit">Enregistrer le mot de passe</button>
        </form>
    </div>
</body>
</html>
