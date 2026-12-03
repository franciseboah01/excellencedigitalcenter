<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * @var array<string, string>
     */
    private const ROUTE_SECTION_MAP = [
        'admin.dashboard' => 'dashboard',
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
            abort(403);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if ($routeName !== '' && $routeName !== 'admin.logout') {
            $section = $this->resolveSection($routeName);
            if ($section !== null && ! $user->canAccessAdminSection($section)) {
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
}
