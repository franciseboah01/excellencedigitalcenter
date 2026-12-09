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
                            @php($canDestroyEnrollment = $type === 'formation-enrollment' && isset($destroyRoute) && $item->canBeCancelled())
                            @if ($nextStatuses === [] && ! $canDestroyEnrollment)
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
                                    @if ($canDestroyEnrollment)
                                        <form
                                            method="post"
                                            action="{{ route($destroyRoute, $item) }}"
                                            data-confirm="Annuler et retirer cette inscription non payée de l’application du client ? Il pourra se réinscrire plus tard."
                                            data-confirm-title="Annuler l’inscription non payée"
                                            data-confirm-button="Oui, annuler"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="danger">Annuler / Retirer</button>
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
