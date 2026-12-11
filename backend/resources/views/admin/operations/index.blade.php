@extends('admin.layout')

@section('title', $title.' · Administration EDC')

@section('content')
    @php($pendingOpsCount = request()->routeIs('admin.service-requests.*') ? ($adminBadges['service_requests'] ?? 0) : ($adminBadges['formation_enrollments'] ?? 0))
    <h1>
        {{ $title }}
        @if ($pendingOpsCount > 0)
            <span class="page-badge">{{ $pendingOpsCount }} en attente</span>
        @endif
    </h1>

    @if ($type === 'formation-enrollment' && isset($createEnrollmentRoute))
        <form method="post" action="{{ route($createEnrollmentRoute) }}" class="card" style="margin-bottom: 16px;">
            @csrf
            <h2 style="margin: 0 0 10px; font-size: 1.05rem;">Inscrire manuellement un client à une formation</h2>
            <div class="grid" style="align-items: end;">
                <div>
                    <label for="enroll-user-id">Client</label>
                    <select id="enroll-user-id" name="user_id" required>
                        <option value="">-- Choisir un client --</option>
                        @foreach (($clients ?? []) as $client)
                            <option value="{{ $client->id }}" @selected((int) old('user_id') === $client->id)>
                                {{ $client->name }} ({{ $client->email }}@if ($client->phone) · {{ $client->phone }}@endif)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="enroll-formation-id">Formation</label>
                    <select id="enroll-formation-id" name="formation_id" required>
                        <option value="">-- Choisir une formation --</option>
                        @foreach (($activeFormations ?? []) as $formation)
                            <option value="{{ $formation->id }}" @selected((int) old('formation_id') === $formation->id)>
                                {{ $formation->title }} ({{ number_format($formation->price, 0, ',', ' ') }} FCFA)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="enroll-paid-amount">Montant déjà encaissé (FCFA, facultatif)</label>
                    <input
                        id="enroll-paid-amount"
                        type="number"
                        name="paid_amount"
                        min="0"
                        step="5"
                        value="{{ old('paid_amount') }}"
                        placeholder="0 = en attente de paiement"
                    >
                </div>
                <div>
                    <label for="enroll-provider">Moyen d’encaissement</label>
                    <select id="enroll-provider" name="provider">
                        <option value="Wave" @selected(old('provider', 'Wave') === 'Wave')>Wave</option>
                        <option value="Espèces" @selected(old('provider') === 'Espèces')>Espèces</option>
                        <option value="Chariow" @selected(old('provider') === 'Chariow')>Paiement en ligne (Chariow)</option>
                        <option value="Administration" @selected(old('provider') === 'Administration')>Administration / Offert</option>
                    </select>
                </div>
                <div>
                    <label for="enroll-note">Note interne (facultatif)</label>
                    <input
                        id="enroll-note"
                        type="text"
                        name="admin_note"
                        maxlength="500"
                        value="{{ old('admin_note') }}"
                        placeholder="Ex. Payé en espèces / Wave direct..."
                    >
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: center; gap: 8px; margin: 0; font-weight: 600; cursor: pointer;">
                        <input type="checkbox" name="mark_fully_paid" value="1" @checked(old('mark_fully_paid')) style="width: auto; margin: 0;">
                        <span>Soldée à 100 % (accès complet)</span>
                    </label>
                    <button type="submit" class="accent">+ Inscrire le client</button>
                </div>
            </div>
        </form>
    @endif

    <form method="get" class="card" style="margin-bottom: 16px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="filter-entity">Filtrer par {{ strtolower($entityLabel) }}</label>
                <select id="filter-entity" name="entity_id">
                    <option value="">---------------</option>
                    @foreach ($entities as $entity)
                        <option value="{{ $entity->id }}" @selected($selectedEntityId === $entity->id)>
                            {{ $entity->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status">Filtrer par statut</label>
                <select id="filter-status" name="status">
                    <option value="">---------------</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($selectedEntityId !== null || $selectedStatus !== '')
                    <a class="button secondary" href="{{ route($indexRoute) }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <form
        method="post"
        action="{{ route($bulkRoute) }}"
        class="card"
        style="margin-bottom: 18px;"
        data-confirm="Appliquer cette action en masse à tous les éléments éligibles correspondant au filtre actuel ?"
        data-confirm-title="Validation en masse"
        data-confirm-button="Confirmer en masse"
        data-confirm-variant="primary"
    >
        @csrf
        <input type="hidden" name="entity_id" value="{{ $selectedEntityId ?? '' }}">
        <input type="hidden" name="current_status" value="{{ $selectedStatus }}">
        <div class="actions" style="align-items: flex-end;">
            <div style="flex: 1; min-width: 240px;">
                <label for="bulk-target-status">Action en masse (selon le filtre ci-dessus)</label>
                <select id="bulk-target-status" name="target_status" required>
                    <option value="">---------------</option>
                    @foreach ($bulkTargetStatuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit">Valider en masse</button>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>{{ $type === 'service-request' ? 'Service' : 'Formation' }}</th>
                    @if ($type === 'service-request')
                        <th>Description</th>
                        <th>Montant (FCFA)</th>
                    @endif
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Mettre à jour</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>
                            {{ $item->user->name }}<br>
                            <span class="muted">{{ $item->user->email }}</span>
                        </td>
                        <td>{{ $type === 'service-request' ? $item->service->title : $item->formation->title }}</td>
                        @if ($type === 'service-request')
                            <td>
                                {{ $item->description }}
                                @if ($item->attachment_path)
                                    <div style="margin-top: 6px;">
                                        <a href="{{ route('admin.service-requests.attachment', $item) }}" target="_blank" rel="noopener noreferrer" class="button secondary" style="padding: 4px 10px; font-size: 12px;">
                                            📎 {{ $item->attachment_name ?: 'Télécharger la pièce jointe' }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @php($effectivePrice = $item->quoted_price ?? $item->service?->price)
                                <form method="post" action="{{ route('admin.service-requests.quote', $item) }}" class="actions" style="gap: 6px;">
                                    @csrf
                                    @method('PATCH')
                                    <input
                                        type="number"
                                        name="quoted_price"
                                        min="5"
                                        step="5"
                                        value="{{ $effectivePrice ?? '' }}"
                                        placeholder="Tarif FCFA"
                                        style="width: 115px; margin: 0;"
                                        required
                                    >
                                    <button type="submit" class="secondary">Fixer</button>
                                </form>
                            </td>
                        @endif
                        <td>{{ $item->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td><span class="badge">{{ $statusOptions[$item->status] ?? $item->status }}</span></td>
                        <td>
                            @php($nextStatuses = $allowedTransitions[$item->status] ?? [])
                            @php($isEnrollmentRow = $type === 'formation-enrollment' && isset($destroyRoute))
                            @php($canCancelWithoutForce = $isEnrollmentRow && $item->canBeCancelled())
                            @php($enrollmentPaidAmount = $isEnrollmentRow ? (int) ($item->paymentSummary()['paid_amount'] ?? 0) : 0)
                            @if ($nextStatuses === [] && ! $isEnrollmentRow)
                                <span class="muted">Statut final</span>
                            @else
                                <div class="actions" style="flex-wrap: wrap; gap: 6px;">
                                    @if ($nextStatuses !== [])
                                        <form method="post" action="{{ route($statusRoute, $item) }}" class="actions">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" aria-label="Nouveau statut" required>
                                                <option value="">---------------</option>
                                                @foreach ($nextStatuses as $value)
                                                    <option value="{{ $value }}">{{ $statusOptions[$value] ?? $value }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit">Enregistrer</button>
                                        </form>
                                    @endif
                                    @if ($isEnrollmentRow)
                                        <form
                                            method="post"
                                            action="{{ route($destroyRoute, $item) }}"
                                            data-confirm="{{ $canCancelWithoutForce
                                                ? 'Annuler et retirer cette inscription non payée de l’application du client ? Il pourra se réinscrire plus tard.'
                                                : 'Attention : cette inscription comporte un paiement validé ou une preuve en cours ('.number_format($enrollmentPaidAmount, 0, ',', ' ').' FCFA validés). Confirmez-vous l’annulation et la suppression définitive de cette inscription ?' }}"
                                            data-confirm-title="{{ $canCancelWithoutForce ? 'Annuler l’inscription non payée' : 'Annuler de force cette inscription ?' }}"
                                            data-confirm-button="{{ $canCancelWithoutForce ? 'Oui, annuler' : 'Oui, annuler de force' }}"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            @if (! $canCancelWithoutForce)
                                                <input type="hidden" name="force" value="1">
                                            @endif
                                            <button type="submit" class="danger">{{ $canCancelWithoutForce ? 'Annuler / Retirer' : 'Annuler (forcer)' }}</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $type === 'service-request' ? 6 : 5 }}">Aucun élément enregistré.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $items->links() }}</div>
@endsection
