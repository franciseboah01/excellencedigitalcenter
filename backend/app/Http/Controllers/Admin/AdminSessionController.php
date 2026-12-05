<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\LoginLockoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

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
}
