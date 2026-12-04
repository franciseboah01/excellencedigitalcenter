@extends('admin.layout')

@php($isFormateurs = ($viewMode ?? '') === 'formateurs')
@php($isAdminsOnly = ($viewMode ?? '') === 'admins')

@section('title', ($isFormateurs ? 'Formateurs' : 'Administrateurs').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $isFormateurs ? 'Formateurs' : ($isAdminsOnly ? 'Administrateurs' : 'Administrateurs & Formateurs') }}</h1>
            <p class="muted">
                @if ($isFormateurs)
                    Gérez les formateurs EDC, leurs onglets autorisés et leurs modules de formation assignés.
                @else
                    Gérez les administrateurs EDC et les droits d’accès par onglet.
                @endif
            </p>
        </div>
        <a class="button" href="{{ route('admin.admins.create', ['role' => $isFormateurs ? 'formateur' : 'admin']) }}">Ajouter</a>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px;">
        @if (($viewMode ?? '') !== '')
            <input type="hidden" name="view" value="{{ $viewMode }}">
        @endif
        <div class="grid" style="align-items: end;">
            <div>
                <label for="admin-search">Rechercher</label>
                <input id="admin-search" name="search" value="{{ $search }}" placeholder="Nom ou e-mail...">
            </div>
            @if (! $isFormateurs)
                <div>
                    <label for="admin-role">Rôle</label>
                    <select id="admin-role" name="role">
                        <option value="">---------------</option>
                        <option value="super_admin" @selected($role === 'super_admin')>Super Admin</option>
                        <option value="admin" @selected($role === 'admin')>Administrateur</option>
                        @if (! $isAdminsOnly)
                            <option value="formateur" @selected($role === 'formateur')>Formateur</option>
                        @endif
                    </select>
                </div>
            @endif
            <div>
                <label for="admin-status">État</label>
                <select id="admin-status" name="status">
                    <option value="">---------------</option>
                    <option value="active" @selected($status === 'active')>Actif</option>
                    <option value="inactive" @selected($status === 'inactive')>Suspendu</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($search !== '' || $role !== '' || $status !== '')
                    <a class="button secondary" href="{{ route('admin.admins.index', ($viewMode ?? '') !== '' ? ['view' => $viewMode] : []) }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Membre</th>
                    <th>Contact</th>
                    <th>Rôle</th>
                    <th>Onglets autorisés / Modules</th>
                    <th>État</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($admins as $account)
                    <tr>
                        <td>
                            <strong>{{ $account->name }}</strong><br>
                            <span class="muted">{{ $account->email }}</span>
                        </td>
                        <td>
                            @if ($account->phone)
                                <a href="tel:{{ preg_replace('/\s+/', '', $account->phone) }}">{{ $account->phone }}</a>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $account->role === 'super_admin' ? 'active' : '' }}">
                                {{ $account->roleLabel() }}
                            </span>
                        </td>
                        <td>
                            @if ($account->role === 'super_admin')
                                <span class="badge active">Accès complet (tous onglets + audit)</span>
                            @elseif ($account->admin_permissions === null)
                                <span class="badge">Accès complet admin</span>
                            @elseif (count($account->admin_permissions) === 0)
                                <span class="muted">Aucun onglet coché</span>
                            @else
                                <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                    @foreach ($account->admin_permissions as $perm)
                                        <span class="badge" style="font-size:.75rem;">{{ $sections[$perm] ?? $perm }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($account->role === 'formateur')
                                <div style="margin-top:6px;font-size:.82rem;">
                                    <span class="muted">Modules assignés :</span>
                                    @if ($account->assignedModules->isEmpty())
                                        <span class="error">Aucun module assigné</span>
                                    @else
                                        <strong>{{ $account->assignedModules->pluck('name')->join(', ') }}</strong>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $account->is_active ? 'active' : 'inactive' }}">
                                {{ $account->is_active ? 'Actif' : 'Suspendu' }}
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                @if ($account->role !== 'super_admin' || auth()->user()?->isSuperAdmin())
                                    <a class="button secondary" href="{{ route('admin.admins.edit', $account) }}">Modifier</a>
                                @endif
                                @if (auth()->id() === $account->id)
                                    <span class="badge">Compte courant</span>
                                @elseif ($account->role !== 'super_admin' || auth()->user()?->isSuperAdmin())
                                    <form
                                        method="post"
                                        action="{{ route('admin.admins.destroy', $account) }}"
                                        class="inline"
                                        data-confirm="Supprimer définitivement le compte {{ $account->roleLabel() }} de {{ $account->name }} ?"
                                        data-confirm-title="Supprimer ce compte ?"
                                        data-confirm-button="Supprimer"
                                        data-confirm-variant="danger"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button class="danger" type="submit">Supprimer</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Aucun administrateur ou formateur trouvé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $admins->links() }}</div>
@endsection
