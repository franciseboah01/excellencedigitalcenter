<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy Mode
    |--------------------------------------------------------------------------
    | Passez CSP_REPORT_ONLY=true temporairement si vous souhaitez observer
    | les violations sans bloquer avant de réactiver le mode bloquant.
    */
    'csp_report_only' => (bool) env('CSP_REPORT_ONLY', false),

    /*
    |--------------------------------------------------------------------------
    | Versions des documents légaux (consentement horodaté)
    |--------------------------------------------------------------------------
    */
    'terms_version' => (string) env('EDC_TERMS_VERSION', '2026-12'),

    /*
    |--------------------------------------------------------------------------
    | Authentification 2FA TOTP pour /admin
    |--------------------------------------------------------------------------
    | Désactivé par défaut (mettre ADMIN_2FA_ENABLED=true pour réactiver).
    */
    'admin_2fa_enabled' => (bool) env('ADMIN_2FA_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | OTP de connexion par e-mail (code à 6 chiffres) pour /admin & Formateurs
    |--------------------------------------------------------------------------
    | Activé par défaut en production (mettre ADMIN_LOGIN_OTP_ENABLED=false pour désactiver).
    */
    'admin_login_otp_enabled' => (bool) env('ADMIN_LOGIN_OTP_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Nombre maximal de jetons Sanctum actifs par utilisateur
    |--------------------------------------------------------------------------
    */
    'max_active_tokens_per_user' => (int) env('SANCTUM_MAX_TOKENS_PER_USER', 5),
];
