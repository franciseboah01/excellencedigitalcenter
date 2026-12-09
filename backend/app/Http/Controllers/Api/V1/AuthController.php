<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\AuthVerificationCode;
use App\Models\User;
use App\Services\LoginLockoutService;
use App\Services\VerificationEmailSender;
use App\Support\PasswordPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginLockoutService $lockout,
    ) {}

    public function register(Request $request, VerificationEmailSender $emailSender): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', ...PasswordPolicy::client()],
            'accepted_terms' => ['required', 'accepted'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.string' => 'Le nom doit être du texte.',
            'name.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.max' => 'L’adresse e-mail ne peut pas dépasser 255 caractères.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.mixed' => 'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
            'accepted_terms.required' => 'Vous devez accepter les CGU et la politique de confidentialité.',
            'accepted_terms.accepted' => 'Vous devez accepter les CGU et la politique de confidentialité.',
        ]);

        $now = now();
        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $validated['password'],
        ]);

        $user->forceFill([
            'terms_accepted_at' => $now,
            'terms_version' => (string) config('security.terms_version', '2026-12'),
            'privacy_accepted_at' => $now,
        ])->save();

        if (AppSetting::authSettings()['require_email_verification']) {
            $code = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);
            try {
                $emailSender->send($user, $code, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);
            } catch (Throwable $exception) {
                report($exception);
            }
        } else {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        AuditLog::record(
            $request,
            'auth.register',
            AuditLog::CATEGORY_AUTH,
            "Inscription mobile pour {$user->email}.",
            $user,
            ['terms_version' => $user->terms_version]
        );

        return $this->tokenResponse($user->fresh(), $request, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ], [
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $ip = (string) $request->ip();

        if ($this->lockout->isLocked('api', $email, $ip)) {
            $minutes = (int) ceil($this->lockout->secondsRemaining('api', $email, $ip) / 60);

            AuditLog::record(
                $request,
                'auth.lockout_blocked',
                AuditLog::CATEGORY_AUTH,
                "Tentative de connexion API bloquée par verrouillage progressif ({$email}).",
                null,
                ['email' => $email, 'remaining_minutes' => $minutes]
            );

            return response()->json([
                'message' => "Trop de tentatives échouées. Réessayez dans {$minutes} minute(s).",
            ], 429);
        }

        $user = User::query()
            ->where('email', $email)
            ->first();

        if (
            ! $user
            || ! $user->is_active
            || ! Hash::check($validated['password'], $user->password)
        ) {
            $result = $this->lockout->recordFailure('api', $email, $ip);

            AuditLog::record(
                $request,
                $result['locked'] ? 'auth.lockout' : 'auth.login_failed',
                AuditLog::CATEGORY_AUTH,
                $result['locked']
                    ? "Verrouillage progressif activé sur /api/v1/auth/login ({$email}, {$result['attempts']} échecs)."
                    : "Échec de connexion API pour {$email}.",
                $user,
                ['email' => $email, 'attempts' => $result['attempts'], 'lock_seconds' => $result['lock_seconds']]
            );

            return response()->json([
                'message' => 'Les identifiants fournis sont incorrects.',
            ], 422);
        }

        $this->lockout->clear('api', $email, $ip);

        AuditLog::record(
            $request,
            'auth.login_success',
            AuditLog::CATEGORY_AUTH,
            "Connexion API réussie pour {$user->email}.",
            $user
        );

        return $this->tokenResponse($user, $request);
    }

    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentToken = $user->currentAccessToken();
        $deviceName = $this->resolveDeviceName($request, $currentToken?->name);

        if ($currentToken !== null) {
            $currentToken->delete();
        }

        return $this->tokenResponse($user, $request, 200, $deviceName);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Saisissez le code à 6 chiffres reçu par e-mail.',
            'code.digits' => 'Le code doit contenir exactement 6 chiffres.',
        ]);

        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return UserResource::make($user)
                ->additional(['message' => 'Votre adresse e-mail est déjà vérifiée.'])
                ->response($request);
        }

        $verified = AuthVerificationCode::verifyAndConsume(
            $user,
            AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION,
            $validated['code'],
        );

        if (! $verified) {
            return response()->json([
                'message' => 'Code invalide ou expiré. Demandez un nouveau code.',
            ], 422);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return UserResource::make($user->fresh())
            ->additional(['message' => 'Adresse e-mail vérifiée avec succès.'])
            ->response($request);
    }

    public function resendEmailVerification(Request $request, VerificationEmailSender $emailSender): JsonResponse
    {
        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => 'Votre adresse e-mail est déjà vérifiée.',
            ]);
        }

        $code = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);

        try {
            $emailSender->send($user, $code, AuthVerificationCode::PURPOSE_EMAIL_VERIFICATION);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Impossible d’envoyer l’e-mail pour le moment. Réessayez dans quelques instants.',
            ], 503);
        }

        return response()->json([
            'message' => 'Un nouveau code de vérification a été envoyé à votre adresse e-mail.',
        ]);
    }

    public function forgotPassword(Request $request, VerificationEmailSender $emailSender): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Saisissez votre adresse e-mail.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
        ]);

        $email = Str::lower($validated['email']);
        $user = User::query()
            ->where('email', $email)
            ->where('is_active', true)
            ->first();

        AuditLog::record(
            $request,
            'auth.password_reset_requested',
            AuditLog::CATEGORY_AUTH,
            "Demande de code de réinitialisation API pour {$email}.",
            $user,
            ['email' => $email]
        );

        if ($user !== null) {
            $code = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_PASSWORD_RESET);
            try {
                $emailSender->send($user, $code, AuthVerificationCode::PURPOSE_PASSWORD_RESET);
            } catch (Throwable $exception) {
                report($exception);

                return response()->json([
                    'message' => 'Impossible d’envoyer l’e-mail de réinitialisation pour le moment.',
                ], 503);
            }
        }

        return response()->json([
            'message' => 'Si un compte actif existe avec cette adresse, un code à 6 chiffres a été envoyé par e-mail.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', ...PasswordPolicy::client()],
        ], [
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'code.required' => 'Saisissez le code à 6 chiffres reçu par e-mail.',
            'code.digits' => 'Le code doit contenir exactement 6 chiffres.',
            'password.required' => 'Saisissez un nouveau mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.mixed' => 'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = User::query()
            ->where('email', Str::lower($validated['email']))
            ->where('is_active', true)
            ->first();

        if (
            $user === null
            || ! AuthVerificationCode::verifyAndConsume(
                $user,
                AuthVerificationCode::PURPOSE_PASSWORD_RESET,
                $validated['code'],
            )
        ) {
            return response()->json([
                'message' => 'Code invalide ou expiré.',
            ], 422);
        }

        $user->password = $validated['password'];
        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }
        $user->save();
        $user->tokens()->delete();

        AuditLog::record(
            $request,
            'auth.password_reset_completed',
            AuditLog::CATEGORY_AUTH,
            "Mot de passe réinitialisé via API pour {$user->email}.",
            $user
        );

        return response()->json([
            'message' => 'Mot de passe réinitialisé avec succès. Vous pouvez maintenant vous connecter.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $count = $user->tokens()->delete();

        AuditLog::record(
            $request,
            'auth.logout_all',
            AuditLog::CATEGORY_AUTH,
            "Déconnexion de tous les appareils ({$count} jetons révoqués) pour {$user->email}.",
            $user,
            ['revoked_tokens' => $count]
        );

        return response()->json([
            'message' => 'Tous vos appareils ont été déconnectés.',
        ]);
    }

    private function tokenResponse(
        User $user,
        Request $request,
        int $status = 200,
        ?string $forcedDeviceName = null,
    ): JsonResponse {
        $deviceName = $forcedDeviceName ?? $this->resolveDeviceName($request);

        // Un jeton par appareil : on remplace l'ancien jeton du même nom d'appareil.
        $user->tokens()->where('name', $deviceName)->delete();

        // Maximum 5 jetons actifs par utilisateur (révocation des plus anciens).
        $maxTokens = max(1, (int) config('security.max_active_tokens_per_user', 5));
        $existingIds = $user->tokens()->orderByDesc('id')->pluck('id')->all();
        if (count($existingIds) >= $maxTokens) {
            $idsToDelete = array_slice($existingIds, $maxTokens - 1);
            if ($idsToDelete !== []) {
                $user->tokens()->whereIn('id', $idsToDelete)->delete();
            }
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        return UserResource::make($user)
            ->additional([
                'token' => $token,
                'token_issued_at' => now()->toIso8601String(),
            ])
            ->response($request)
            ->setStatusCode($status);
    }

    private function resolveDeviceName(Request $request, ?string $fallback = null): string
    {
        $raw = trim((string) $request->input('device_name', ''));
        if ($raw !== '') {
            return Str::limit($raw, 80, '');
        }

        if (is_string($fallback) && trim($fallback) !== '') {
            return Str::limit(trim($fallback), 80, '');
        }

        return 'edc-mobile';
    }
}
