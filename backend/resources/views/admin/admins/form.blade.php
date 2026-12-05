@extends('admin.layout')

@php($editing = $account !== null)
@php($isCurrentUser = $editing && auth()->id() === $account->id)
@php($selectedRole = old('role', $account?->role ?? ($defaultRole ?? 'admin')))
@php($checkedPermissions = old('permissions', $account?->admin_permissions ?? ($selectedRole === 'formateur' ? $instructorDefaults : array_keys($sections))))
@php($checkedModules = array_map('intval', (array) old('module_ids', $assignedModuleIds)))
@php($isFormateur = $selectedRole === 'formateur')
@php($backView = $isFormateur ? 'formateurs' : 'admins')

@section('title', ($editing ? ($isFormateur ? 'Modifier un formateur' : 'Modifier un administrateur') : ($isFormateur ? 'Ajouter un formateur' : 'Ajouter un administrateur')).' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? ($isFormateur ? 'Modifier un formateur' : 'Modifier un administrateur') : ($isFormateur ? 'Ajouter un formateur' : 'Ajouter un administrateur') }}</h1>
            <p class="muted">{{ $isFormateur ? 'Cochez les onglets autorisés et assignez les modules de formation du formateur.' : 'Cochez les onglets autorisés pour ce compte administrateur.' }}</p>
        </div>
        <a class="button secondary" href="{{ route('admin.admins.index', ['view' => $backView]) }}">Retour</a>
    </div>

    <form class="card" method="post" action="{{ $editing ? route('admin.admins.update', $account) : route('admin.admins.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="name">Nom complet</label>
                <input id="name" name="name" value="{{ old('name', $account?->name) }}" required>
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email', $account?->email) }}" required>
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="phone">Contact / Téléphone (facultatif)</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone', $account?->phone) }}" placeholder="Ex. +225 07 00 00 00 00" autocomplete="tel">
                @error('phone')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="field">
            <label for="role">Rôle</label>
            @if ($isCurrentUser)
                <input type="hidden" name="role" value="{{ $account->role }}">
                <select id="role" disabled>
                    <option value="{{ $account->role }}" selected>{{ $account->roleLabel() }}</option>
                </select>
            @elseif ($selectedRole === 'formateur')
                <input type="hidden" id="role" name="role" value="formateur">
                <select disabled>
                    <option value="formateur" selected>Formateur (formations &amp; quiz assignés)</option>
                </select>
            @else
                <select id="role" name="role" required>
                    <option value="admin" @selected($selectedRole === 'admin')>Administrateur</option>
                    @if (auth()->user()?->isSuperAdmin())
                        <option value="super_admin" @selected($selectedRole === 'super_admin')>Super Admin (accès total + audit)</option>
                    @endif
                </select>
            @endif
            @error('role')<div class="error">{{ $message }}</div>@enderror
        </div>

        @if (! $isCurrentUser)
            <div id="permissions-panel" class="card" style="background:#10101d;margin-bottom:18px;">
                <div class="toolbar" style="margin-bottom:10px;">
                    <div>
                        <strong style="font-size:1rem;">Onglets autorisés dans l’administration</strong>
                        <p class="muted" style="margin:4px 0 0;font-size:.86rem;">
                            Cochez chaque onglet auquel ce compte aura accès. (Un Super Admin a toujours accès à tous les onglets.)
                        </p>
                    </div>
                    <div class="actions">
                        <button type="button" class="secondary" id="check-all-perms">Tout cocher</button>
                        <button type="button" class="secondary" id="uncheck-all-perms">Tout décocher</button>
                    </div>
                </div>
                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px;">
                    @foreach ($sections as $key => $label)
                        <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin:0;padding:8px 10px;border:1px solid #34344d;border-radius:8px;background:#1a1a2e;cursor:pointer;">
                            <input
                                type="checkbox"
                                class="perm-checkbox"
                                name="permissions[]"
                                value="{{ $key }}"
                                @checked(in_array($key, (array) $checkedPermissions, true))
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div id="formations-panel" class="card" style="background:#10101d;margin-bottom:18px;">
                <strong style="font-size:1rem;">Modules de formation assignés au formateur</strong>
                <p class="muted" style="margin:4px 0 12px;font-size:.86rem;">
                    Le formateur accède automatiquement à toutes les formations (cours, quiz et visioconférences) des modules cochés ci-dessous.
                </p>
                @if ($modules->isEmpty())
                    <p class="muted">Aucun module de formation disponible.</p>
                @else
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 10px;">
                        @foreach ($modules as $module)
                            <label style="display:flex;align-items:center;gap:8px;font-weight:500;margin:0;padding:8px 10px;border:1px solid #34344d;border-radius:8px;background:#1a1a2e;cursor:pointer;">
                                <input
                                    type="checkbox"
                                    name="module_ids[]"
                                    value="{{ $module->id }}"
                                    @checked(in_array($module->id, $checkedModules, true))
                                >
                                <span>{{ $module->name }} <span class="muted" style="font-size:.8rem;">({{ $module->formations_count }} formation{{ $module->formations_count > 1 ? 's' : '' }})</span></span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="grid" style="margin-bottom: 16px;">
            <div>
                <label for="password">{{ $editing ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe (12 car. min., maj., min., chiffre, symbole)' }}</label>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input id="password" name="password" type="password" autocomplete="new-password" style="flex: 1;" @required(! $editing)>
                    <button type="button" class="secondary" data-toggle-password="password" aria-pressed="false" style="white-space: nowrap;">👁 Afficher</button>
                </div>
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" style="flex: 1;" @required(! $editing)>
                    <button type="button" class="secondary" data-toggle-password="password_confirmation" aria-pressed="false" style="white-space: nowrap;">👁 Afficher</button>
                </div>
            </div>
        </div>

        <div class="field">
            @if ($isCurrentUser)
                <input type="hidden" name="is_active" value="1">
                <label><input type="checkbox" checked disabled> Compte actif</label>
            @else
                <input type="hidden" name="is_active" value="0">
                <label>
                    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $account?->is_active ?? true))>
                    Compte actif
                </label>
            @endif
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.admins.index', ['view' => $backView]) }}">Annuler</a>
        </div>
    </form>

    @if (! $isCurrentUser)
        <script nonce="{{ $cspNonce ?? '' }}">
            (function () {
                const roleSelect = document.getElementById('role');
                const permsPanel = document.getElementById('permissions-panel');
                const formationsPanel = document.getElementById('formations-panel');
                const checkboxes = document.querySelectorAll('.perm-checkbox');
                const instructorDefaults = @json($instructorDefaults);

                function syncPanels(applyDefaults) {
                    const role = roleSelect.value;
                    permsPanel.style.display = role === 'super_admin' ? 'none' : 'block';
                    formationsPanel.style.display = role === 'formateur' ? 'block' : 'none';

                    if (applyDefaults && role === 'formateur') {
                        checkboxes.forEach((cb) => {
                            cb.checked = instructorDefaults.includes(cb.value);
                        });
                    }
                }

                document.getElementById('check-all-perms')?.addEventListener('click', () => {
                    checkboxes.forEach((cb) => { cb.checked = true; });
                });
                document.getElementById('uncheck-all-perms')?.addEventListener('click', () => {
                    checkboxes.forEach((cb) => { cb.checked = false; });
                });

                roleSelect.addEventListener('change', () => syncPanels(true));
                syncPanels(false);
            })();
        </script>
    @endif
@endsection
