@extends('admin.layout')

@php($editing = $user !== null)
@php($isCurrentUser = $editing && auth()->id() === $user->id)

@section('title', ($editing ? 'Modifier un utilisateur' : 'Ajouter un utilisateur').' · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $editing ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' }}</h1>
            <p class="muted">
                {{ $editing ? 'Mettez à jour les informations, le rôle ou le statut du compte.' : 'Créez un nouveau compte client ou administrateur.' }}
            </p>
        </div>
        <a class="button secondary" href="{{ route('admin.users.index') }}">Retour</a>
    </div>

    <form class="card" method="post" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="field">
            <label for="name">Nom</label>
            <input id="name" name="name" value="{{ old('name', $user?->name) }}" autocomplete="name" required>
            @error('name')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" autocomplete="email" required>
            @error('email')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="phone">Contact / Téléphone (facultatif)</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user?->phone) }}" placeholder="Ex. +225 07 00 00 00 00" autocomplete="tel">
            @error('phone')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="role">Rôle</label>
            @if ($isCurrentUser)
                <input type="hidden" name="role" value="{{ $user->role }}">
                <select id="role" disabled>
                    <option value="{{ $user->role }}" selected>{{ $user->roleLabel() }}</option>
                </select>
                <p class="muted" style="margin: 6px 0 0; font-size: .88rem;">Vous ne pouvez pas modifier votre propre rôle.</p>
            @else
                <input type="hidden" name="role" value="client">
                <select id="role" disabled>
                    <option value="client" selected>Client</option>
                </select>
            @endif
            @error('role')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password">
                {{ $editing ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' }}
            </label>
            <div style="display: flex; gap: 8px; align-items: center;">
                <input id="password" name="password" type="password" autocomplete="new-password" style="flex: 1;" @required(! $editing)>
                <button type="button" class="secondary" data-toggle-password="password" aria-pressed="false" style="white-space: nowrap;">👁 Afficher</button>
            </div>
            <p class="muted" style="margin: 6px 0 0; font-size: .88rem;">
                {{ $editing ? 'Laissez vide pour conserver le mot de passe actuel. ' : '' }}12 caractères min. (majuscule, minuscule, chiffre, symbole) pour un admin, 8 caractères min. pour un client.
            </p>
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <div style="display: flex; gap: 8px; align-items: center;">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" style="flex: 1;" @required(! $editing)>
                <button type="button" class="secondary" data-toggle-password="password_confirmation" aria-pressed="false" style="white-space: nowrap;">👁 Afficher</button>
            </div>
        </div>

        <div class="field">
            @if ($isCurrentUser)
                <input type="hidden" name="is_active" value="1">
                <label>
                    <input type="checkbox" checked disabled>
                    Compte actif
                </label>
                <p class="muted" style="margin: 6px 0 0; font-size: .88rem;">Vous ne pouvez pas suspendre votre propre compte.</p>
            @else
                <input type="hidden" name="is_active" value="0">
                <label>
                    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $user?->is_active ?? true))>
                    Compte actif
                </label>
            @endif
            @error('is_active')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="actions">
            <button type="submit">Enregistrer</button>
            @if (! $editing)
                <button type="submit" name="stay" value="1" class="accent">Enregistrer et ajouter un autre</button>
            @endif
            <a class="button secondary" href="{{ route('admin.users.index') }}">Annuler</a>
        </div>
    </form>
@endsection
