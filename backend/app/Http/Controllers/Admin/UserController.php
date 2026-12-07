<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AccountAnonymizer;
use App\Support\PasswordPolicy;
use App\Support\SessionInvalidator;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $role = $request->string('role')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $verified = $request->string('verified')->trim()->toString();

        $users = User::query()
            ->when(
                in_array($role, [User::ROLE_CLIENT, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN, User::ROLE_INSTRUCTOR], true),
                fn ($q) => $q->where('role', $role),
                fn ($q) => $q->where('role', User::ROLE_CLIENT),
            )
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = SqlSearch::containsPattern($search);
                $query->where(function ($query) use ($pattern): void {
                    $query->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern);
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($verified === 'yes', fn ($q) => $q->whereNotNull('email_verified_at'))
            ->when($verified === 'no', fn ($q) => $q->whereNull('email_verified_at'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'role', 'status', 'verified'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $allowedRoles = $request->user()->isSuperAdmin()
            ? [User::ROLE_CLIENT, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN]
            : [User::ROLE_CLIENT];

        $isPrivileged = in_array($request->input('role'), [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true);
        if ($isPrivileged && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Seul un Super Administrateur peut créer un compte administrateur.');
        }

        $minPasswordLength = $isPrivileged ? 12 : 8;
        $passwordRules = $isPrivileged ? PasswordPolicy::admin() : PasswordPolicy::client();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', 'confirmed', ...$passwordRules],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'role.in' => 'Le rôle sélectionné est invalide ou réservé au Super Admin.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => $minPasswordLength === 12
                ? 'Le mot de passe doit contenir au moins 8 caractères (avec majuscule et minuscule).'
                : 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = new User;
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null;
        $user->password = $validated['password'];
        $user->role = $validated['role'];
        $user->is_active = (bool) $validated['is_active'];
        $user->save();

        AuditLog::record(
            $request,
            'user.created',
            AuditLog::CATEGORY_USER,
            "Création du compte {$user->name} ({$user->email}) avec le rôle {$user->roleLabel()}.",
            $user,
        );

        return redirect()
            ->route($request->boolean('stay') ? 'admin.users.create' : 'admin.users.index')
            ->with('success', $user->role === User::ROLE_CLIENT
                ? 'Le compte utilisateur a été créé.'
                : 'Le compte administrateur a été créé.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.form', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $allowedRoles = $request->user()->isSuperAdmin()
            ? [User::ROLE_CLIENT, User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN]
            : [User::ROLE_CLIENT];

        $targetRole = $request->input('role', $user->role);
        $isPrivileged = in_array($targetRole, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true);
        $minPasswordLength = $isPrivileged ? 12 : 8;

        $passwordRules = $isPrivileged ? PasswordPolicy::admin() : PasswordPolicy::client();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['nullable', 'confirmed', ...$passwordRules],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'role.in' => 'Le rôle sélectionné est invalide ou réservé au Super Admin.',
            'password.min' => $minPasswordLength === 12
                ? 'Le mot de passe doit contenir au moins 8 caractères (avec majuscule et minuscule).'
                : 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        if ($request->user()->is($user) && ($validated['role'] !== $user->role || ! (bool) $validated['is_active'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'user' => 'Vous ne pouvez pas retirer votre propre rôle administrateur ni suspendre votre propre compte.',
                ]);
        }

        $oldRole = $user->role;
        $wasActive = (bool) $user->is_active;
        $passwordChanged = filled($validated['password'] ?? null);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (array_key_exists('phone', $validated)) {
            $user->phone = filled($validated['phone']) ? trim((string) $validated['phone']) : null;
        }
        $user->role = $validated['role'];
        $user->is_active = (bool) $validated['is_active'];

        if ($passwordChanged) {
            $user->password = $validated['password'];
        }

        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
            SessionInvalidator::invalidateForUser($user);
        }

        if ($passwordChanged || $oldRole !== $user->role || ($wasActive && ! $user->is_active)) {
            SessionInvalidator::invalidateForUser(
                $user,
                $request->user()->is($user) ? $request->session()->getId() : null
            );
        }

        if ($passwordChanged) {
            AuditLog::record(
                $request,
                'auth.password_changed',
                AuditLog::CATEGORY_AUTH,
                "Modification du mot de passe de {$user->email} depuis l’administration.",
                $user,
            );
        }

        AuditLog::record(
            $request,
            'user.updated',
            AuditLog::CATEGORY_USER,
            "Mise à jour du compte {$user->name} ({$user->email}) — rôle : {$oldRole} → {$user->role}.",
            $user,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Le compte utilisateur a été mis à jour.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $this->authorize('createAdmin', User::class);

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', ...PasswordPolicy::admin()],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.max' => 'Le nom ne peut pas dépasser 255 caractères.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'Saisissez une adresse e-mail valide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères (avec majuscule et minuscule).',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $admin = new User;
        $admin->name = $validated['name'];
        $admin->email = $validated['email'];
        $admin->password = $validated['password'];
        $admin->role = User::ROLE_ADMIN;
        $admin->is_active = true;
        $admin->save();

        AuditLog::record(
            $request,
            'user.admin_created',
            AuditLog::CATEGORY_USER,
            "Création du compte administrateur {$admin->name} ({$admin->email}).",
            $admin,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Le compte administrateur a été créé.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        if ($request->user()->is($user)) {
            return back()->withErrors([
                'user' => 'Vous ne pouvez pas modifier le statut de votre propre compte.',
            ]);
        }

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->is_active = (bool) $validated['is_active'];
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
            SessionInvalidator::invalidateForUser($user);
        }

        AuditLog::record(
            $request,
            'user.status_changed',
            AuditLog::CATEGORY_USER,
            ($user->is_active ? 'Réactivation' : 'Suspension')." du compte {$user->name} ({$user->email}).",
            $user,
        );

        return back()->with('success', 'Le statut du compte a été mis à jour.');
    }

    public function verifyEmail(Request $request, User $user): RedirectResponse
    {
        if ($user->email_verified_at !== null) {
            return back()->with('success', 'L’adresse e-mail de ce compte est déjà vérifiée.');
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        AuditLog::record(
            $request,
            'user.email_verified',
            AuditLog::CATEGORY_USER,
            "Validation manuelle de l’e-mail pour {$user->name} ({$user->email}).",
            $user,
        );

        return back()->with('success', "L’adresse e-mail de {$user->name} a été validée manuellement.");
    }

    public function destroy(Request $request, User $user, AccountAnonymizer $anonymizer): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors([
                'user' => 'Vous ne pouvez pas supprimer votre propre compte.',
            ]);
        }

        $this->authorize('delete', $user);

        $summary = "{$user->name} ({$user->email})";
        $userId = $user->id;

        if ($user->serviceRequests()->exists() || $user->formationEnrollments()->exists()) {
            $anonymizer->anonymize($user);

            AuditLog::record(
                $request,
                'user.anonymized',
                AuditLog::CATEGORY_USER,
                "Anonymisation du compte {$summary} (lignes financières/inscriptions conservées sans PII).",
                $user,
                ['anonymized_user_id' => $userId],
            );

            return redirect()
                ->route('admin.users.index')
                ->with('success', 'Le compte a été anonymisé (les écritures comptables et inscriptions ont été conservées sans données personnelles).');
        }

        $user->tokens()->delete();
        SessionInvalidator::invalidateForUser($user);
        $user->delete();

        AuditLog::record(
            $request,
            'user.deleted',
            AuditLog::CATEGORY_USER,
            "Suppression du compte {$summary}.",
            null,
            ['deleted_user_id' => $userId],
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Le compte utilisateur a été supprimé.');
    }
}
