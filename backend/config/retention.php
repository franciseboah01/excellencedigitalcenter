<?php

return [
    // Conservation des codes OTP expirés (en jours)
    'otp_days' => (int) env('RETENTION_OTP_DAYS', 7),

    // Conservation des jetons Sanctum expirés (en jours)
    'expired_tokens_days' => (int) env('RETENTION_EXPIRED_TOKENS_DAYS', 30),

    // Conservation des notifications mobiles lues/anciennes (en jours)
    'notifications_days' => (int) env('RETENTION_NOTIFICATIONS_DAYS', 90),

    // Conservation des sessions web inactives (en jours)
    'sessions_days' => (int) env('RETENTION_SESSIONS_DAYS', 30),

    // Conservation des captures de preuves de paiement (en mois — défaut 24 mois, les montants comptables restent conservés)
    'payment_proofs_months' => (int) env('RETENTION_PAYMENT_PROOFS_MONTHS', 24),
];
