<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configuration 2FA · EDC Admin</title>
    <style>
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #f3f6fb; color: #16213e; margin: 0; padding: 32px 16px; display: grid; place-items: center; min-height: 100vh; }
        .card { background: #fff; border: 1px solid #d9e2ec; border-radius: 14px; padding: 28px; max-width: 480px; width: 100%; box-shadow: 0 12px 30px rgba(15, 23, 42, .08); }
        h1 { margin-top: 0; font-size: 1.35rem; }
        .muted { color: #52606d; font-size: .92rem; line-height: 1.5; }
        .qr-box { text-align: center; margin: 18px 0; padding: 14px; background: #f8fafc; border-radius: 10px; border: 1px dashed #cbd5e1; }
        .secret { font-family: monospace; font-size: 1rem; letter-spacing: 2px; background: #eef2ff; padding: 8px 12px; border-radius: 8px; display: inline-block; margin-top: 8px; word-break: break-all; }
        label { display: block; font-weight: 600; margin-bottom: 6px; margin-top: 14px; }
        input { width: 100%; box-sizing: border-box; padding: 11px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1.05rem; letter-spacing: 3px; text-align: center; }
        button { width: 100%; margin-top: 16px; padding: 12px; border: 0; border-radius: 8px; background: #1d4ed8; color: #fff; font-weight: 600; font-size: 1rem; cursor: pointer; }
        .error { color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; font-size: .9rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Activation obligatoire du 2FA (TOTP)</h1>
        <p class="muted">
            Pour sécuriser votre accès administrateur / formateur, scannez ce QR code avec
            <strong>Google Authenticator</strong>, <strong>Authy</strong> ou <strong>Microsoft Authenticator</strong>,
            puis saisissez le code à 6 chiffres affiché.
        </p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <div class="qr-box">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&amp;data={{ urlencode($otpauthUri) }}" alt="QR Code 2FA" width="180" height="180">
            <div class="muted" style="margin-top: 8px;">Clé manuelle :</div>
            <div class="secret">{{ $secret }}</div>
        </div>

        <form method="post" action="{{ route('admin.two-factor.confirm') }}">
            @csrf
            <label for="code">Code à 6 chiffres</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required autofocus>
            <button type="submit">Activer le 2FA</button>
        </form>
    </div>
</body>
</html>
