@extends('admin.layout')

@section('title', 'Utilisateurs · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>
                Utilisateurs (Clients)
                @if (($adminBadges['new_users'] ?? 0) > 0)
                    <span class="page-badge info">+{{ $adminBadges['new_users'] }} nouveau{{ ($adminBadges['new_users'] ?? 0) > 1 ? 'x' : '' }} (24h)</span>
                @endif
            </h1>
            <p class="muted">Gestion des comptes clients EDC. Les administrateurs et formateurs se gèrent dans l’onglet Administrateurs.</p>
        </div>
        <a class="button" href="{{ route('admin.users.create') }}">Ajouter</a>
    </div>

    <form method="get" class="card" style="margin-bottom: 18px">
        <div class="grid" style="align-items: end">
            <div>
                <label for="search">Nom, e-mail ou téléphone</label>
                <input id="search" name="search" value="{{ $search ?? request('search') }}" placeholder="Rechercher...">
            </div>
            <div>
                <label for="filter-status">État</label>
                <select id="filter-status" name="status">
                    <option value="">---------------</option>
                    <option value="active" @selected(($status ?? '') === 'active')>Actif</option>
                    <option value="inactive" @selected(($status ?? '') === 'inactive')>Suspendu</option>
                </select>
            </div>
            <div>
                <label for="filter-verified">E-mail vérifié</label>
                <select id="filter-verified" name="verified">
                    <option value="">---------------</option>
                    <option value="yes" @selected(($verified ?? '') === 'yes')>Vérifié</option>
                    <option value="no" @selected(($verified ?? '') === 'no')>Non vérifié</option>
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if (($search ?? '') !== '' || ($status ?? '') !== '' || ($verified ?? '') !== '')
                    <a class="button secondary" href="{{ route('admin.users.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>E-mail</th>
                    <th>Contact</th>
                    <th>Rôle</th>
                    <th>État</th>
                    <th>Inscription</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>
                            {{ $user->email }}
                            <div style="margin-top: 4px;">
                                @if ($user->email_verified_at)
                                    <span class="badge active" style="font-size: .75rem;">E-mail vérifié</span>
                                @else
                                    <span class="badge inactive" style="font-size: .75rem;">E-mail non vérifié</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if ($user->phone)
                                <a href="tel:{{ preg_replace('/\s+/', '', $user->phone) }}">{{ $user->phone }}</a>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $user->role === 'super_admin' ? 'active' : '' }}">
                                {{ $user->roleLabel() }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $user->is_active ? 'active' : 'inactive' }}">
                                {{ $user->is_active ? 'Actif' : 'Suspendu' }}
                            </span>
                        </td>
                        <td>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            <div class="actions">
                                @if ($user->role === 'client' && auth()->user()?->canAccessAdminSection('announcements'))
                                    <a
                                        class="button accent"
                                        href="{{ route('admin.announcements.index', ['tab' => 'messages', 'client_id' => $user->id]) }}"
                                        title="Écrire un message à {{ $user->name }}"
                                    >
                                        💬 Message
                                    </a>
                                @endif
                                <a class="button secondary" href="{{ route('admin.users.edit', $user) }}">Modifier</a>
                                @if (! $user->email_verified_at)
                                    <form
                                        method="post"
                                        action="{{ route('admin.users.verify-email', $user) }}"
                                        class="inline"
                                        data-confirm="Valider manuellement l’adresse e-mail de {{ $user->name }} ({{ $user->email }}) sans code ?"
                                        data-confirm-title="Valider l’e-mail ?"
                                        data-confirm-button="Valider"
                                        data-confirm-variant="primary"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit">Valider l’e-mail</button>
                                    </form>
                                @endif
                                @if (auth()->id() === $user->id)
                                    <span class="badge">Compte courant</span>
                                @else
                                    <form
                                        method="post"
                                        action="{{ route('admin.users.status', $user) }}"
                                        class="inline"
                                        data-confirm="{{ $user->is_active ? 'Voulez-vous vraiment suspendre le compte de '.$user->name.' ? Ses sessions API actives seront immédiatement révoquées.' : 'Voulez-vous réactiver le compte de '.$user->name.' ?' }}"
                                        data-confirm-title="{{ $user->is_active ? 'Suspendre ce compte ?' : 'Réactiver ce compte ?' }}"
                                        data-confirm-button="{{ $user->is_active ? 'Suspendre' : 'Réactiver' }}"
                                        data-confirm-variant="{{ $user->is_active ? 'danger' : 'primary' }}"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                        <button class="secondary" type="submit">
                                            {{ $user->is_active ? 'Suspendre' : 'Réactiver' }}
                                        </button>
                                    </form>
                                    <form
                                        method="post"
                                        action="{{ route('admin.users.destroy', $user) }}"
                                        class="inline"
                                        data-confirm="Voulez-vous vraiment supprimer définitivement le compte de {{ $user->name }} ({{ $user->email }}) ? Cette action est irréversible."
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
                    <tr><td colspan="6">Aucun utilisateur trouvé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $users->links() }}</div>
@endsection
