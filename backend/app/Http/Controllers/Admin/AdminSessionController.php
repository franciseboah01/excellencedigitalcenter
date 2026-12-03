<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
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

    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route($this->landingRouteFor(Auth::user()));
        }

        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $validated['email'] = Str::lower($validated['email']);

        if (! Auth::attempt([
            ...$validated,
            'is_active' => true,
        ])) {
            return back()
                ->withErrors([
                    'email' => 'Identifiants incorrects ou accès non autorisé.',
                ])
                ->onlyInput('email');
        }

        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            Auth::logout();

            return back()
                ->withErrors([
                    'email' => 'Identifiants incorrects ou accès non autorisé.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route($this->landingRouteFor($user)));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function landingRouteFor(User $user): string
    {
        foreach (self::SECTION_ROUTES as $section => $routeName) {
            if ($user->canAccessAdminSection($section)) {
                return $routeName;
            }
        }

        return 'admin.dashboard';
    }
}
