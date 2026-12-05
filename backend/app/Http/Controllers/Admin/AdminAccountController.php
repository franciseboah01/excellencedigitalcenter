<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Module;
use App\Models\User;
use App\Support\PasswordPolicy;
use App\Support\SessionInvalidator;
use App\Support\SqlSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $view = $request->string('view')->trim()->toString();
        $role = $request->string('role')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $isFormateursView = $view === 'formateurs';
        $view = $isFormateursView ? 'formateurs' : 'admins';

        $admins = User::query()
            ->when($isFormateursView, fn ($q) => $q->where('role', User::ROLE_INSTRUCTOR))
            ->when(! $isFormateursView, fn ($q) => $q->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN]))
            ->with('assignedModules:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = SqlSearch::containsPattern($search);
                $query->where(function ($sub) use ($pattern): void {
                    $sub->where('name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern);
                });
            })
            ->when(
                ! $isFormateursView && in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN], true),
                fn ($q) => $q->where('role', $role),
            )
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.admins.index', [
            'admins' => $admins,
            'viewMode' => $view,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'sections' => User::ADMIN_SECTIONS,
        ]);
    }

    public function create(Request $request): View
    {
        $defaultRole = in_array($request->query('role'), [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR], true)
            ? (string) $request->query('role')
            : User::ROLE_ADMIN;

        return view('admin.admins.form', [
            'account' => null,
            'defaultRole' => $defaultRole,
            'sections' => User::ADMIN_SECTIONS,
            'instructorDefaults' => User::INSTRUCTOR_DEFAULT_SECTIONS,
            'modules' => Module::query()->withCount('formations')->orderBy('name')->get(['id', 'name']),
            'assignedModuleIds' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $allowedRoles = $request->user()->isSuperAdmin()
            ? [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR, User::ROLE_SUPER_ADMIN]
            : [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', 'confirmed', ...PasswordPolicy::admin()],
            'is_active' => ['required', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(User::ADMIN_SECTIONS))],
            'module_ids' => ['nullable', 'array'],
            'module_ids.*' => ['integer', 'exists:modules,id'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'role.in' => 'Le rôle sélectionné est invalide ou réservé au Super Admin.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères (avec majuscule et minuscule).',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $permissions = $this->resolvePermissions($validated['role'], $validated['permissions'] ?? []);

        $account = new User;
        $account->name = trim($validated['name']);
        $account->email = $validated['email'];
        $account->phone = filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null;
        $account->password = $validated['password'];
        $account->role = $validated['role'];
        $account->admin_permissions = $permissions;
        $account->is_active = (bool) $validated['is_active'];
        $account->email_verified_at = now();
        $account->save();

        if ($account->role === User::ROLE_INSTRUCTOR) {
            $account->assignedModules()->sync($validated['module_ids'] ?? []);
        }

        AuditLog::record(
            $request,
            'admin_account.created',
            AuditLog::CATEGORY_USER,
            "Création du compte {$account->roleLabel()} {$account->name} ({$account->email}).",
            $account,
            ['permissions' => $permissions, 'module_ids' => $validated['module_ids'] ?? []],
        );

        if ($request->boolean('stay')) {
            return redirect()
                ->route('admin.admins.create', $account->role === User::ROLE_INSTRUCTOR ? ['role' => User::ROLE_INSTRUCTOR] : [])
                ->with('success', "Le compte {$account->roleLabel()} a été créé.");
        }

        return redirect()
            ->route('admin.admins.index', ['view' => $account->role === User::ROLE_INSTRUCTOR ? 'formateurs' : 'admins'])
            ->with('success', "Le compte {$account->roleLabel()} a été créé.");
    }

    public function edit(Request $request, User $adminAccount): View
    {
        if ($adminAccount->role === User::ROLE_SUPER_ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Seul un Super Administrateur peut modifier ce compte.');
        }

        return view('admin.admins.form', [
            'account' => $adminAccount,
            'sections' => User::ADMIN_SECTIONS,
            'instructorDefaults' => User::INSTRUCTOR_DEFAULT_SECTIONS,
            'modules' => Module::query()->withCount('formations')->orderBy('name')->get(['id', 'name']),
            'assignedModuleIds' => $adminAccount->assignedModuleIds(),
        ]);
    }

    public function update(Request $request, User $adminAccount): RedirectResponse
    {
        if ($adminAccount->role === User::ROLE_SUPER_ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Seul un Super Administrateur peut modifier ce compte.');
        }

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $allowedRoles = $request->user()->isSuperAdmin()
            ? [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR, User::ROLE_SUPER_ADMIN]
            : [User::ROLE_ADMIN, User::ROLE_INSTRUCTOR];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($adminAccount->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['nullable', 'confirmed', ...PasswordPolicy::admin()],
            'is_active' => ['required', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(User::ADMIN_SECTIONS))],
            'module_ids' => ['nullable', 'array'],
            'module_ids.*' => ['integer', 'exists:modules,id'],
        ], [
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères (avec majuscule et minuscule).',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        if ($request->user()->is($adminAccount) && ($validated['role'] !== $adminAccount->role || ! (bool) $validated['is_active'])) {
            return back()
                ->withInput()
                ->withErrors(['account' => 'Vous ne pouvez pas modifier votre propre rôle ni suspendre votre propre compte.']);
        }

        $permissions = $request->user()->is($adminAccount)
            ? $adminAccount->admin_permissions
            : $this->resolvePermissions($validated['role'], $validated['permissions'] ?? []);

        $oldRole = $adminAccount->role;
        $wasActive = (bool) $adminAccount->is_active;
        $passwordChanged = filled($validated['password'] ?? null);

        $adminAccount->name = trim($validated['name']);
        $adminAccount->email = $validated['email'];
        if (array_key_exists('phone', $validated)) {
            $adminAccount->phone = filled($validated['phone']) ? trim((string) $validated['phone']) : null;
        }
        $adminAccount->role = $validated['role'];
        $adminAccount->admin_permissions = $permissions;
        $adminAccount->is_active = (bool) $validated['is_active'];

        if ($passwordChanged) {
            $adminAccount->password = $validated['password'];
        }

        $adminAccount->save();

        if ($passwordChanged || $oldRole !== $adminAccount->role || ($wasActive && ! $adminAccount->is_active)) {
            SessionInvalidator::invalidateForUser(
                $adminAccount,
                $request->user()->is($adminAccount) ? $request->session()->getId() : null
            );
        }

        if ($passwordChanged) {
            AuditLog::record(
                $request,
                'auth.password_changed',
                AuditLog::CATEGORY_AUTH,
                "Modification du mot de passe du compte équipe {$adminAccount->email}.",
                $adminAccount,
            );
        }

        if ($adminAccount->role === User::ROLE_INSTRUCTOR) {
            $adminAccount->assignedModules()->sync($validated['module_ids'] ?? []);
        } else {
            $adminAccount->assignedModules()->detach();
        }

        if (! $adminAccount->is_active) {
            $adminAccount->tokens()->delete();
        }

        AuditLog::record(
            $request,
            'admin_account.updated',
            AuditLog::CATEGORY_USER,
            "Mise à jour du compte {$adminAccount->roleLabel()} {$adminAccount->name} ({$adminAccount->email}).",
            $adminAccount,
            ['permissions' => $permissions, 'module_ids' => $validated['module_ids'] ?? []],
        );

        return redirect()
            ->route('admin.admins.index', ['view' => $adminAccount->role === User::ROLE_INSTRUCTOR ? 'formateurs' : 'admins'])
            ->with('success', 'Le compte a été mis à jour.');
    }

    public function destroy(Request $request, User $adminAccount): RedirectResponse
    {
        if ($adminAccount->role === User::ROLE_SUPER_ADMIN && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Seul un Super Administrateur peut supprimer ce compte.');
        }

        if ($request->user()->is($adminAccount)) {
            return back()->withErrors(['account' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }

        $redirectView = $adminAccount->role === User::ROLE_INSTRUCTOR ? 'formateurs' : 'admins';
        $summary = "{$adminAccount->roleLabel()} {$adminAccount->name} ({$adminAccount->email})";
        $adminAccount->assignedModules()->detach();
        $adminAccount->assignedFormations()->detach();
        $adminAccount->tokens()->delete();
        $adminAccount->delete();

        AuditLog::record($request, 'admin_account.deleted', AuditLog::CATEGORY_USER, "Suppression du compte {$summary}.");

        return redirect()
            ->route('admin.admins.index', ['view' => $redirectView])
            ->with('success', 'Le compte administrateur / formateur a été supprimé.');
    }

    /**
     * @param  list<string>  $checked
     * @return ?list<string>
     */
    private function resolvePermissions(string $role, array $checked): ?array
    {
        if ($role === User::ROLE_SUPER_ADMIN) {
            return null;
        }

        $unique = array_values(array_unique($checked));
        if ($unique === [] && $role === User::ROLE_INSTRUCTOR) {
            return User::INSTRUCTOR_DEFAULT_SECTIONS;
        }

        return $unique;
    }
}
