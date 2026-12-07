<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\VerificationCodeMail;
use App\Models\AuditLog;
use App\Models\AuthVerificationCode;
use App\Models\User;
use App\Services\LoginLockoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AdminSessionController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const SECTION_ROUTES = [
        'dashboard' => 'admin.dashboard',
        'instructor_dashboard' => 'admin.instructor-dashboard',
        'courses' => 'admin.courses.index',
        'quizzes' => 'admin.quizzes.index',
        'video_sessions' => 'admin.video-sessions.index',
        'payments' => 'admin.payments.index',
        'service_requests' => 'admin.service-requests.index',
        'formation_enrollments' => 'admin.formation-enrollments.index',
        'users' => 'admin.users.index',
        'admins' => 'admin.admins.index',
        'exports' => 'admin.exports.index',
        'announcements' => 'admin.announcements.index',
        'configuration' => 'admin.configuration.index',
    ];

    public function __construct(
        private readonly LoginLockoutService $lockout,
    ) {}

    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route(self::landingRouteFor(Auth::user()));
        }

        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = Str::lower(trim($validated['email']));
        $ip = (string) $request->ip();

        if ($this->lockout->isLocked('admin', $email, $ip)) {
            $minutes = (int) ceil($this->lockout->secondsRemaining('admin', $email, $ip) / 60);

            AuditLog::record(
                $request,
                'auth.lockout_blocked',
                AuditLog::CATEGORY_AUTH,
                "Tentative de connexion admin bloquée par verrouillage progressif ({$email}).",
                null,
                ['email' => $email, 'remaining_minutes' => $minutes]
            );

            return back()
                ->withErrors([
                    'email' => "Trop de tentatives échouées. Réessayez dans {$minutes} minute(s).",
                ])
                ->onlyInput('email');
        }

        if (! Auth::validate([
            'email' => $email,
            'password' => $validated['password'],
            'is_active' => true,
        ])) {
            $result = $this->lockout->recordFailure('admin', $email, $ip);

            AuditLog::record(
                $request,
                $result['locked'] ? 'auth.lockout' : 'auth.login_failed',
                AuditLog::CATEGORY_AUTH,
                $result['locked']
                    ? "Verrouillage progressif activé sur /admin/login ({$email}, {$result['attempts']} échecs)."
                    : "Échec de connexion admin pour {$email}.",
                null,
                ['email' => $email, 'attempts' => $result['attempts'], 'lock_seconds' => $result['lock_seconds']]
            );

            return back()
                ->withErrors([
                    'email' => $result['locked']
                        ? 'Trop de tentatives échouées. Compte temporairement bloqué.'
                        : 'Identifiants incorrects ou accès non autorisé.',
                ])
                ->onlyInput('email');
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user || ! $user->isAdmin()) {
            $this->lockout->recordFailure('admin', $email, $ip);

            AuditLog::record(
                $request,
                'auth.login_failed',
                AuditLog::CATEGORY_AUTH,
                "Tentative de connexion admin refusée (rôle insuffisant) pour {$email}.",
                $user,
                ['email' => $email]
            );

            return back()
                ->withErrors([
                    'email' => 'Identifiants incorrects ou accès non autorisé.',
                ])
                ->onlyInput('email');
        }

        $this->lockout->clear('admin', $email, $ip);

        if (config('security.admin_2fa_enabled', false)) {
            // Si le 2FA est déjà activé : exiger le défi TOTP avant d'ouvrir la session.
            if ($user->hasTwoFactorEnabled()) {
                $request->session()->regenerate();
                $request->session()->put('admin_2fa_pending_user_id', $user->id);

                return redirect()->route('admin.two-factor.challenge');
            }

            // Première connexion sans 2FA : ouvrir la session mais forcer la configuration 2FA.
            if (config('security.admin_login_otp_enabled', true)) {
                $plainCode = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_ADMIN_LOGIN);

                try {
                    Mail::to($user->email)->send(new VerificationCodeMail(
                        recipientName: $user->name,
                        code: $plainCode,
                        purpose: AuthVerificationCode::PURPOSE_ADMIN_LOGIN,
                    ));
                } catch (Throwable $exception) {
                    Log::error('Échec envoi OTP connexion admin/formateur', [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'error' => $exception->getMessage(),
                    ]);

                    return back()
                        ->withErrors([
                            'email' => "Impossible d'envoyer le code de vérification par e-mail pour le moment. Veuillez réessayer.",
                        ])
                        ->onlyInput('email');
                }

                $request->session()->regenerate();
                $request->session()->put('admin_otp_pending_user_id', $user->id);
                $request->session()->put('admin_otp_pending_email', $user->email);

                AuditLog::record(
                    $request,
                    'auth.admin_otp_sent',
                    AuditLog::CATEGORY_AUTH,
                    "Code OTP de connexion envoyé par e-mail pour {$user->email}.",
                    $user
                );

                return redirect()
                    ->route('admin.otp.show')
                    ->with('status', 'Un code de vérification à 6 chiffres vient d’être envoyé à votre adresse e-mail.');
            }

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('admin_2fa_setup_required', true);

            AuditLog::record(
                $request,
                'auth.login_success',
                AuditLog::CATEGORY_AUTH,
                "Connexion admin réussie pour {$user->email} (configuration 2FA requise).",
                $user
            );

            return redirect()->route('admin.two-factor.setup');
        }

        if (config('security.admin_login_otp_enabled', true)) {
            $plainCode = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_ADMIN_LOGIN);

            try {
                Mail::to($user->email)->send(new VerificationCodeMail(
                    recipientName: $user->name,
                    code: $plainCode,
                    purpose: AuthVerificationCode::PURPOSE_ADMIN_LOGIN,
                ));
            } catch (Throwable $exception) {
                Log::error('Échec envoi OTP connexion admin/formateur', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $exception->getMessage(),
                ]);

                return back()
                    ->withErrors([
                        'email' => "Impossible d'envoyer le code de vérification par e-mail pour le moment. Veuillez réessayer.",
                    ])
                    ->onlyInput('email');
            }

            $request->session()->regenerate();
            $request->session()->put('admin_otp_pending_user_id', $user->id);
            $request->session()->put('admin_otp_pending_email', $user->email);

            AuditLog::record(
                $request,
                'auth.admin_otp_sent',
                AuditLog::CATEGORY_AUTH,
                "Code OTP de connexion envoyé par e-mail pour {$user->email}.",
                $user
            );

            return redirect()
                ->route('admin.otp.show')
                ->with('status', 'Un code de vérification à 6 chiffres vient d’être envoyé à votre adresse e-mail.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record(
            $request,
            'auth.login_success',
            AuditLog::CATEGORY_AUTH,
            "Connexion admin réussie pour {$user->email}.",
            $user
        );

        return redirect()->intended(route(self::landingRouteFor($user)));
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route(self::landingRouteFor(Auth::user()));
        }

        if (! $request->session()->has('admin_otp_pending_user_id')) {
            return redirect()->route('admin.login');
        }

        $maskedEmail = self::maskEmail((string) $request->session()->get('admin_otp_pending_email', ''));

        return view('admin.auth.otp', [
            'maskedEmail' => $maskedEmail,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Veuillez saisir le code à 6 chiffres reçu par e-mail.',
            'code.digits' => 'Le code de vérification doit contenir exactement 6 chiffres.',
        ]);

        $pendingUserId = $request->session()->get('admin_otp_pending_user_id');
        $user = $pendingUserId ? User::query()->find($pendingUserId) : null;

        if (! $user || ! $user->is_active || ! $user->isAdmin()) {
            $request->session()->forget(['admin_otp_pending_user_id', 'admin_otp_pending_email']);

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Session de vérification expirée. Veuillez vous reconnecter.']);
        }

        if (! AuthVerificationCode::verifyAndConsume($user, AuthVerificationCode::PURPOSE_ADMIN_LOGIN, $validated['code'])) {
            AuditLog::record(
                $request,
                'auth.admin_otp_failed',
                AuditLog::CATEGORY_AUTH,
                "Échec de vérification du code OTP de connexion pour {$user->email}.",
                $user
            );

            return back()->withErrors([
                'code' => 'Code invalide, expiré ou nombre maximal de tentatives atteint. Demandez un nouveau code si besoin.',
            ]);
        }

        $request->session()->forget(['admin_otp_pending_user_id', 'admin_otp_pending_email']);

        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record(
            $request,
            'auth.login_success',
            AuditLog::CATEGORY_AUTH,
            "Connexion admin réussie avec OTP e-mail pour {$user->email}.",
            $user
        );

        return redirect()->intended(route(self::landingRouteFor($user)));
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $pendingUserId = $request->session()->get('admin_otp_pending_user_id');
        $user = $pendingUserId ? User::query()->find($pendingUserId) : null;

        if (! $user || ! $user->is_active || ! $user->isAdmin()) {
            $request->session()->forget(['admin_otp_pending_user_id', 'admin_otp_pending_email']);

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Session de vérification expirée. Veuillez vous reconnecter.']);
        }

        $plainCode = AuthVerificationCode::issue($user, AuthVerificationCode::PURPOSE_ADMIN_LOGIN);

        try {
            Mail::to($user->email)->send(new VerificationCodeMail(
                recipientName: $user->name,
                code: $plainCode,
                purpose: AuthVerificationCode::PURPOSE_ADMIN_LOGIN,
            ));
        } catch (Throwable $exception) {
            Log::error('Échec renvoi OTP connexion admin/formateur', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'code' => "Impossible d'envoyer un nouveau code pour le moment. Veuillez réessayer.",
            ]);
        }

        AuditLog::record(
            $request,
            'auth.admin_otp_sent',
            AuditLog::CATEGORY_AUTH,
            "Nouveau code OTP de connexion renvoyé par e-mail pour {$user->email}.",
            $user
        );

        return back()->with('status', 'Un nouveau code de vérification à 6 chiffres a été envoyé à votre adresse e-mail.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public static function landingRouteFor(User $user): string
    {
        if ($user->isInstructor()) {
            return 'admin.instructor-dashboard';
        }

        foreach (self::SECTION_ROUTES as $section => $routeName) {
            if ($user->canAccessAdminSection($section)) {
                return $routeName;
            }
        }

        return 'admin.dashboard';
    }

    private static function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }
}
