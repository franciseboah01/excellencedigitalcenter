<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\TotpService;
use App\Support\SessionInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
    ) {}

    public function showSetup(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->forget('admin_2fa_setup_required');

            return redirect()->route('admin.dashboard');
        }

        $secret = (string) $request->session()->get('admin_2fa_pending_secret', '');
        if ($secret === '') {
            $secret = $this->totp->generateSecret();
            $request->session()->put('admin_2fa_pending_secret', $secret);
        }

        $otpauthUri = $this->totp->provisioningUri($user->email, $secret);

        return view('admin.two-factor.setup', [
            'secret' => $secret,
            'otpauthUri' => $otpauthUri,
        ]);
    }

    public function confirmSetup(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $secret = (string) $request->session()->get('admin_2fa_pending_secret', '');

        if ($secret === '') {
            return redirect()->route('admin.two-factor.setup')
                ->withErrors(['code' => 'Votre session de configuration a expiré. Recommencez.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ], [
            'code.required' => 'Saisissez le code à 6 chiffres généré par votre application.',
        ]);

        if (! $this->totp->verifyCode($secret, $validated['code'])) {
            AuditLog::record(
                $request,
                'auth.2fa_setup_failed',
                AuditLog::CATEGORY_AUTH,
                "Échec de confirmation 2FA pour {$user->email}.",
                $user
            );

            return back()->withErrors([
                'code' => 'Code TOTP invalide. Vérifiez l’heure de votre téléphone et réessayez.',
            ]);
        }

        $recovery = $this->totp->generateRecoveryCodes(8);

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recovery['hashed'],
        ])->save();

        $request->session()->forget(['admin_2fa_pending_secret', 'admin_2fa_setup_required']);

        AuditLog::record(
            $request,
            'auth.2fa_enabled',
            AuditLog::CATEGORY_AUTH,
            "Activation du 2FA TOTP pour {$user->email}.",
            $user
        );

        return view('admin.two-factor.recovery-codes', [
            'recoveryCodes' => $recovery['plain'],
        ]);
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('admin_2fa_pending_user_id')) {
            return redirect()->route('admin.login');
        }

        return view('admin.two-factor.challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $userId = (int) $request->session()->get('admin_2fa_pending_user_id', 0);
        if ($userId <= 0) {
            return redirect()->route('admin.login');
        }

        $user = User::find($userId);
        if (! $user || ! $user->isAdmin() || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget('admin_2fa_pending_user_id');

            return redirect()->route('admin.login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [
            'code.required' => 'Saisissez votre code à 6 chiffres ou un code de secours.',
        ]);

        $input = trim($validated['code']);
        $method = null;

        if ($this->totp->verifyCode((string) $user->two_factor_secret, $input)) {
            $method = 'totp';
        } elseif ($this->totp->consumeRecoveryCode($user, $input)) {
            $method = 'recovery_code';
        }

        if ($method === null) {
            AuditLog::record(
                $request,
                'auth.2fa_failed',
                AuditLog::CATEGORY_AUTH,
                "Échec du défi 2FA pour {$user->email}.",
                $user
            );

            return back()->withErrors([
                'code' => 'Code invalide ou déjà utilisé.',
            ]);
        }

        $request->session()->forget('admin_2fa_pending_user_id');
        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record(
            $request,
            'auth.login_success',
            AuditLog::CATEGORY_AUTH,
            "Connexion admin réussie avec 2FA ({$method}) pour {$user->email}.",
            $user,
            ['method' => $method]
        );

        return redirect()->intended(route(AdminSessionController::landingRouteFor($user)));
    }

    public function resetForAdmin(Request $request, User $adminAccount): RedirectResponse
    {
        $adminAccount->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        SessionInvalidator::invalidateForUser(
            $adminAccount,
            $adminAccount->id === $request->user()->id ? $request->session()->getId() : null
        );

        AuditLog::record(
            $request,
            'auth.2fa_reset',
            AuditLog::CATEGORY_AUTH,
            "Réinitialisation du 2FA de {$adminAccount->email} par un Super Admin.",
            $adminAccount
        );

        return back()->with('success', "Le 2FA de {$adminAccount->name} a été réinitialisé. Il devra le reconfigurer à sa prochaine connexion.");
    }
}
