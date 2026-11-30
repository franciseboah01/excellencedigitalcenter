@extends('admin.layout')

@section('title', 'Utilisateurs · Administration EDC')

@section('content')
    <h1>Utilisateurs</h1>
    <p class="muted">Les comptes administrateur sont distincts des comptes clients et peuvent se connecter à cet espace.</p>

    <section class="card" style="margin-bottom: 18px">
        <h2>Créer un administrateur</h2>
        <p class="muted">Un compte dédié sera créé avec le rôle administrateur. Choisissez un mot de passe d’au moins 12 caractères.</p>
        <form method="post" action="{{ route('admin.users.admins.store') }}">
            @csrf
            <div class="field">
                <label for="admin-name">Nom</label>
                <input id="admin-name" name="name" value="{{ old('name') }}" autocomplete="name" required>
            </div>
            <div class="field">
                <label for="admin-email">Adresse e-mail</label>
                <input id="admin-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            </div>
            <div class="field">
                <label for="admin-password">Mot de passe</label>
                <input id="admin-password" name="password" type="password" minlength="12" autocomplete="new-password" required>
            </div>
            <div class="field">
                <label for="admin-password-confirmation">Confirmer le mot de passe</label>
                <input id="admin-password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
            </div>
            <button type="submit">Créer le compte administrateur</button>
        </form>
    </section>

    <form method="get" class="card" style="margin-bottom: 18px">
        <div class="field">
            <label for="search">Rechercher par nom ou e-mail</label>
            <input id="search" name="search" value="{{ request('search') }}">
        </div>
        <button type="submit">Rechercher</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>E-mail</th>
                    <th>Rôle</th>
                    <th>État</th>
                    <th>Inscription</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role === 'admin' ? 'Administrateur' : 'Client' }}</td>
                        <td>
                            <span class="badge {{ $user->is_active ? 'active' : 'inactive' }}">
                                {{ $user->is_active ? 'Actif' : 'Suspendu' }}
                            </span>
                        </td>
                        <td>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>
                            @if (auth()->id() === $user->id)
                                <span class="muted">Compte courant</span>
                            @else
                                <form method="post" action="{{ route('admin.users.status', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $user->is_active ? '0' : '1' }}">
                                    <button class="{{ $user->is_active ? 'danger' : 'secondary' }}" type="submit">
                                        {{ $user->is_active ? 'Suspendre' : 'Réactiver' }}
                                    </button>
                                </form>
                            @endif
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
