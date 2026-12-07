<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Excellence Digital Center</title>
</head>
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr>
            <td style="background:#0052cc;padding:24px;text-align:center;">
                <div style="font-size:20px;font-weight:bold;color:#ffffff;">Excellence Digital Center</div>
                <div style="font-size:12px;color:#ffd60a;margin-top:4px;">Former • Créer • Réussir</div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px 24px;">
                <p style="margin:0 0 14px;font-size:15px;">Bonjour {{ $recipientName }},</p>
                @if (! empty($isAdminLogin))
                    <p style="margin:0 0 18px;font-size:14px;line-height:1.5;color:#334155;">
                        Une connexion à votre espace <strong>Administration / Formateur EDC</strong> est en cours.
                        Saisissez ce code à 6 chiffres pour valider votre connexion :
                    </p>
                @elseif ($isPasswordReset)
                    <p style="margin:0 0 18px;font-size:14px;line-height:1.5;color:#334155;">
                        Vous avez demandé la réinitialisation du mot de passe de votre compte EDC.
                        Saisissez le code ci-dessous dans l’application mobile :
                    </p>
                @else
                    <p style="margin:0 0 18px;font-size:14px;line-height:1.5;color:#334155;">
                        Bienvenue sur Excellence Digital Center ! Pour confirmer votre adresse e-mail,
                        saisissez le code ci-dessous dans l’application mobile :
                    </p>
                @endif

                <div style="margin:22px 0;padding:18px;background:#eff6ff;border:1px dashed #2563eb;border-radius:12px;text-align:center;">
                    <span style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#003380;">{{ $code }}</span>
                </div>

                <p style="margin:0 0 12px;font-size:13px;color:#64748b;">
                    Ce code est valable pendant <strong>{{ ! empty($isAdminLogin) ? '15 minutes' : '60 minutes' }}</strong>.
                </p>
                <p style="margin:0;font-size:12px;color:#94a3b8;">
                    Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer cet e-mail en toute sécurité.
                </p>
            </td>
        </tr>
        <tr>
            <td style="background:#f8fafc;padding:16px 24px;text-align:center;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
                © {{ date('Y') }} Excellence Digital Center (EDC)
            </td>
        </tr>
    </table>
</body>
</html>
