<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * @var array<string, string>
     */
    private const ROUTE_SECTION_MAP = [
        'admin.dashboard' => 'dashboard',
        'admin.instructor-dashboard' => 'instructor_dashboard',
        'admin.users.' => 'users',
        'admin.admins.' => 'admins',
        'admin.categories.' => 'categories',
        'admin.services.' => 'services',
        'admin.modules.' => 'modules',
        'admin.formations.' => 'formations',
        'admin.courses.' => 'courses',
        'admin.video-sessions.' => 'video_sessions',
        'admin.quizzes.' => 'quizzes',
        'admin.service-requests.' => 'service_requests',
        'admin.formation-enrollments.' => 'formation_enrollments',
        'admin.payments.' => 'payments',
        'admin.accounting.' => 'accounting',
        'admin.banners.' => 'banners',
        'admin.announcements.' => 'announcements',
        'admin.blog.' => 'blog',
        'admin.faq.' => 'faq',
        'admin.exports.' => 'exports',
        'admin.configuration.' => 'configuration',
        'admin.audit.' => 'audit',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->guest(route('admin.login'));
        }

        $user = $request->user();
        if (! $user->isAdmin()) {
            $this->logForbidden($request, 'Accès refusé à /admin (compte non administrateur).');
            abort(403);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');

        // Imposer la configuration 2FA TOTP uniquement si le 2FA admin est activé.
        $isTwoFactorRoute = $routeName === 'admin.logout' || str_starts_with($routeName, 'admin.two-factor.');
        if (config('security.admin_2fa_enabled', false)) {
            $mustSetupTwoFactor = $request->session()->get('admin_2fa_setup_required', false)
                || (! app()->runningUnitTests() && ! $user->hasTwoFactorEnabled());

            if ($mustSetupTwoFactor && ! $user->hasTwoFactorEnabled() && ! $isTwoFactorRoute) {
                return redirect()->route('admin.two-factor.setup');
            }
        }

        if ($routeName !== '' && ! $isTwoFactorRoute) {
            $section = $this->resolveSection($routeName);
            if ($section !== null && ! $user->canAccessAdminSection($section)) {
                $this->logForbidden($request, "Accès refusé à l’onglet {$section} ({$routeName}).");
                abort(403, 'Vous n’avez pas accès à cet onglet.');
            }
        }

        return $next($request);
    }

    private function resolveSection(string $routeName): ?string
    {
        foreach (self::ROUTE_SECTION_MAP as $prefix => $section) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix)) {
                return $section;
            }
        }

        return null;
    }

    private function logForbidden(Request $request, string $description): void
    {
        $key = 'audit_403:'.hash('sha256', ($request->user()?->id ?? 'guest').'|'.$request->path().'|'.$request->ip());
        if (! Cache::add($key, true, now()->addMinute())) {
            return;
        }

        AuditLog::record(
            $request,
            'auth.admin_forbidden',
            AuditLog::CATEGORY_AUTH,
            $description,
            $request->user(),
            ['path' => $request->path()]
        );
    }
}
