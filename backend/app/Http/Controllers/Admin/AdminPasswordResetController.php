<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\PasswordPolicy;
use App\Support\SessionInvalidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->where('email', $email)->first();

        AuditLog::record(
            $request,
            'auth.password_reset_requested',
            AuditLog::CATEGORY_AUTH,
            "Demande de réinitialisation de mot de passe admin pour {$email}.",
            $user && $user->isAdmin() ? $user : null,
            ['email' => $email]
        );

        if ($user && $user->isAdmin()) {
            Password::broker()->sendResetLink(['email' => $email]);
        }

        // Message volontairement générique (aucune énumération de comptes).
        return back()->with('status', 'Si un compte administrateur ou formateur correspond à cette adresse, un lien de réinitialisation vient d’être envoyé.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'confirmed', ...PasswordPolicy::admin()],
        ]);

        $validated['email'] = Str::lower(trim($validated['email']));

        $status = Password::broker()->reset(
            $validated,
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                SessionInvalidator::invalidateForUser($user);

                AuditLog::record(
                    $request,
                    'auth.password_reset_completed',
                    AuditLog::CATEGORY_AUTH,
                    "Réinitialisation de mot de passe terminée pour {$user->email}.",
                    $user
                );
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('admin.login')
                ->with('status', 'Votre mot de passe a été mis à jour. Vous pouvez vous connecter.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Lien de réinitialisation invalide ou expiré.']);
    }
}
