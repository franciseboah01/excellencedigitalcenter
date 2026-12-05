@extends('admin.layout')

@section('title', 'Paiements · Administration EDC')

@section('content')
    <div class="toolbar">
        <div>
            <h1>
                Paiements
                @if (($adminBadges['payments'] ?? 0) > 0)
                    <span class="page-badge">{{ $adminBadges['payments'] }} en attente</span>
                @endif
            </h1>
            <p class="muted">Vérifiez les captures de paiement envoyées par les clients, validez ou refusez les versements et suivez les soldes.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.configuration.index', ['tab' => 'paiement']) }}">
            Configurer le lien &amp; frais
        </a>
    </div>

    <form method="get" class="card" style="margin-bottom: 16px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="filter-status">Statut</label>
                <select id="filter-status" name="status">
                    <option value="">---------------</option>
                    <option value="en_attente" @selected($selectedStatus === 'en_attente')>En attente</option>
                    <option value="paye" @selected($selectedStatus === 'paye')>Validé</option>
                    <option value="echoue" @selected($selectedStatus === 'echoue')>Refusé</option>
                </select>
            </div>
            <div>
                <label for="filter-kind">Type</label>
                <select id="filter-kind" name="kind">
                    <option value="">---------------</option>
                    <option value="formation" @selected($selectedKind === 'formation')>Formations</option>
                    <option value="service" @selected($selectedKind === 'service')>Services</option>
                </select>
            </div>
            <div>
                <label for="filter-formation">Formation</label>
                <select id="filter-formation" name="formation_id">
                    <option value="">---------------</option>
                    @foreach ($formations as $formation)
                        <option value="{{ $formation->id }}" @selected($selectedFormationId === $formation->id)>
                            {{ $formation->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-service">Service</label>
                <select id="filter-service" name="service_id">
                    <option value="">---------------</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected($selectedServiceId === $service->id)>
                            {{ $service->title }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="actions">
                <button type="submit">Filtrer</button>
                @if ($selectedStatus !== '' || $selectedKind !== '' || $selectedFormationId !== null || $selectedServiceId !== null)
                    <a class="button secondary" href="{{ route('admin.payments.index') }}">Réinitialiser</a>
                @endif
            </div>
        </div>
    </form>

    <form
        method="post"
        action="{{ route('admin.payments.bulk-approve') }}"
        class="card"
        style="margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;"
        data-confirm="Valider en masse tous les paiements en attente correspondant au filtre actuel ?"
        data-confirm-title="Valider les paiements en masse ?"
        data-confirm-button="Valider en masse"
        data-confirm-variant="primary"
    >
        @csrf
        <input type="hidden" name="kind" value="{{ $selectedKind }}">
        <input type="hidden" name="formation_id" value="{{ $selectedFormationId ?? '' }}">
        <input type="hidden" name="service_id" value="{{ $selectedServiceId ?? '' }}">
        <span class="muted">Validation groupée : valide tous les paiements <strong>en attente</strong> correspondant aux filtres ci-dessus.</span>
        <button type="submit">Valider en masse</button>
    </form>

    @if ($payments->isEmpty())
        <div class="card">Aucun paiement enregistré pour le moment.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Objet</th>
                        <th>Montants (FCFA)</th>
                        <th>Preuve</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        @php($client = $payment->user ?? $payment->formationEnrollment?->user ?? $payment->serviceRequest?->user)
                        @php($isFormation = $payment->formation_enrollment_id !== null)
                        @php($targetTitle = $isFormation ? ($payment->formationEnrollment?->formation?->title ?? 'Formation') : ($payment->serviceRequest?->service?->title ?? 'Service'))
                        @php($summary = $isFormation ? $payment->formationEnrollment?->paymentSummary() : $payment->serviceRequest?->paymentSummary())
                        <tr>
                            <td>
                                <strong>{{ $client?->name ?? '—' }}</strong><br>
                                <span class="muted">{{ $client?->email ?? '' }}</span>
                                @if ($payment->payer_phone)
                                    <div style="margin-top: 4px; font-size: .85rem;">
                                        <span class="badge" style="background: #1e3a5f; color: #bae6fd;">N° {{ $payment->provider ?? 'Wave' }} : {{ $payment->payer_phone }}</span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge">{{ $isFormation ? 'Formation' : 'Service' }}</span><br>
                                <strong>{{ $targetTitle }}</strong>
                                @if ($payment->client_note)
                                    <div class="muted" style="font-size: .83rem; margin-top: 4px;">Note : {{ $payment->client_note }}</div>
                                @endif
                            </td>
                            <td>
                                <div>Crédité : <strong>{{ number_format($payment->amount, 0, ',', ' ') }} F</strong></div>
                                @if ($payment->fee_amount > 0)
                                    <div class="muted" style="font-size: .83rem;">Frais : {{ number_format($payment->fee_amount, 0, ',', ' ') }} F · Total : {{ number_format($payment->total_amount, 0, ',', ' ') }} F</div>
                                @endif
                                @if ($summary && $summary['remaining_amount'] !== null)
                                    <div class="muted" style="font-size: .83rem; margin-top: 3px;">
                                        Reste : <strong>{{ number_format($summary['remaining_amount'], 0, ',', ' ') }} F</strong>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($payment->proof_path)
                                    <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener noreferrer" class="button secondary" style="padding: 6px 10px; font-size: .85rem;">
                                        Télécharger la capture
                                    </a>
                                @else
                                    <span class="muted">{{ $payment->status === 'en_attente' ? 'En attente de capture' : 'Aucune' }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($payment->status === 'paye')
                                    <span class="badge active">Validé</span>
                                @elseif ($payment->status === 'echoue')
                                    <span class="badge inactive">Refusé</span>
                                @else
                                    <span class="badge">En attente</span>
                                @endif
                            </td>
                            <td>{{ $payment->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>
                                @if ($payment->status === 'en_attente')
                                    <div class="actions">
                                        <form
                                            method="post"
                                            action="{{ route('admin.payments.status', $payment) }}"
                                            class="inline"
                                            data-confirm="Confirmer la validation de ce paiement de {{ number_format($payment->amount, 0, ',', ' ') }} FCFA pour {{ $client?->name ?? 'ce client' }} ?"
                                            data-confirm-title="Valider le paiement ?"
                                            data-confirm-button="Valider"
                                            data-confirm-variant="primary"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="approve">
                                            <button type="submit">Valider</button>
                                        </form>
                                        <form
                                            method="post"
                                            action="{{ route('admin.payments.status', $payment) }}"
                                            class="inline"
                                            data-confirm="Voulez-vous vraiment refuser ce paiement de {{ number_format($payment->amount, 0, ',', ' ') }} FCFA ? Le client en sera notifié."
                                            data-confirm-title="Refuser le paiement ?"
                                            data-confirm-button="Refuser"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="reject">
                                            <button class="danger" type="submit">Refuser</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="muted">Traité</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $payments->links() }}</div>
    @endif
@endsection
