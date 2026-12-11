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
                                    <button
                                        type="button"
                                        class="secondary"
                                        style="padding: 6px 10px; font-size: .85rem;"
                                        data-review-payment
                                        data-proof-url="{{ route('admin.payments.proof', $payment) }}"
                                        data-status-url="{{ route('admin.payments.status', $payment) }}"
                                        data-can-decide="{{ $payment->status === 'en_attente' ? '1' : '0' }}"
                                        data-client="{{ $client?->name ?? 'Client' }}"
                                        data-phone="{{ $payment->payer_phone ?? '' }}"
                                        data-target="{{ $targetTitle }}"
                                        data-amount="{{ number_format($payment->amount, 0, ',', ' ') }} FCFA"
                                        data-total="{{ number_format($payment->total_amount > 0 ? $payment->total_amount : $payment->amount, 0, ',', ' ') }} FCFA"
                                    >
                                        {{ $payment->status === 'en_attente' ? 'Vérifier la capture' : 'Voir la capture' }}
                                    </button>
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
                                        @if ($payment->proof_path)
                                            <button
                                                type="button"
                                                data-review-payment
                                                data-proof-url="{{ route('admin.payments.proof', $payment) }}"
                                                data-status-url="{{ route('admin.payments.status', $payment) }}"
                                                data-can-decide="1"
                                                data-client="{{ $client?->name ?? 'Client' }}"
                                                data-phone="{{ $payment->payer_phone ?? '' }}"
                                                data-target="{{ $targetTitle }}"
                                                data-amount="{{ number_format($payment->amount, 0, ',', ' ') }} FCFA"
                                                data-total="{{ number_format($payment->total_amount > 0 ? $payment->total_amount : $payment->amount, 0, ',', ' ') }} FCFA"
                                            >
                                                Vérifier &amp; décider
                                            </button>
                                        @else
                                            <form
                                                method="post"
                                                action="{{ route('admin.payments.status', $payment) }}"
                                                class="inline"
                                                data-confirm="Valider de force ce paiement de {{ number_format($payment->amount, 0, ',', ' ') }} FCFA sans capture d’écran ? L’accès du client sera activé immédiatement."
                                                data-confirm-title="Valider le paiement de force ?"
                                                data-confirm-button="Oui, valider de force"
                                                data-confirm-variant="primary"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="decision" value="force_approve">
                                                <button class="accent" type="submit" style="padding: 6px 10px; font-size: .83rem;">✓ Valider de force</button>
                                            </form>
                                            <form
                                                method="post"
                                                action="{{ route('admin.payments.status', $payment) }}"
                                                class="inline"
                                                data-confirm="Refuser cette tentative de paiement sans capture de {{ number_format($payment->amount, 0, ',', ' ') }} FCFA ?"
                                                data-confirm-title="Refuser le paiement ?"
                                                data-confirm-button="Refuser"
                                                data-confirm-variant="danger"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="decision" value="reject">
                                                <button class="danger" type="submit" style="padding: 6px 10px; font-size: .83rem;">Refuser</button>
                                            </form>
                                        @endif
                                    </div>
                                @elseif ($payment->status === 'paye')
                                    <div class="actions" style="gap: 6px; flex-wrap: wrap;">
                                        <a
                                            href="{{ route('admin.payments.receipt', $payment) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="button accent"
                                            style="padding: 6px 11px; font-size: .84rem;"
                                        >
                                            Reçu {{ $payment->receiptNumber() }}
                                        </a>
                                        <form
                                            method="post"
                                            action="{{ route('admin.payments.status', $payment) }}"
                                            class="inline"
                                            data-confirm="Annuler la validation de ce paiement de {{ number_format($payment->amount, 0, ',', ' ') }} FCFA ? Le montant sera retiré du solde payé et l’accès du client pourra être suspendu."
                                            data-confirm-title="Annuler la validation du paiement ?"
                                            data-confirm-button="Oui, annuler la validation"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="revoke">
                                            <button class="danger" type="submit" style="padding: 6px 10px; font-size: .8rem;">Annuler</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="actions" style="gap: 6px; flex-wrap: wrap;">
                                        <span class="muted">Refusé</span>
                                        <form
                                            method="post"
                                            action="{{ route('admin.payments.status', $payment) }}"
                                            class="inline"
                                            data-confirm="Valider de force ce paiement précédemment refusé de {{ number_format($payment->amount, 0, ',', ' ') }} FCFA ? L’accès du client sera activé immédiatement."
                                            data-confirm-title="Valider de force ?"
                                            data-confirm-button="Oui, valider de force"
                                            data-confirm-variant="primary"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="force_approve">
                                            <button class="secondary" type="submit" style="padding: 5px 9px; font-size: .8rem;">✓ Valider de force</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $payments->links() }}</div>
    @endif

    <dialog id="payment-review-dialog" class="confirm-dialog" style="width: min(640px, calc(100% - 24px));">
        <div class="confirm-body" style="max-height: 85vh; overflow-y: auto;">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px;">
                <h2 style="margin: 0; font-size: 1.1rem;">Vérification du paiement</h2>
                <button type="button" class="secondary" id="review-close-btn" style="padding: 5px 10px;">✕</button>
            </div>

            <div class="card" style="background: #10101d; padding: 12px 14px; margin-bottom: 14px; font-size: .9rem;">
                <div><strong>Client :</strong> <span id="review-client"></span> <span id="review-phone" class="badge" style="margin-left: 6px; display: none; background: #1e3a5f; color: #bae6fd;"></span></div>
                <div style="margin-top: 4px;"><strong>Objet :</strong> <span id="review-target"></span></div>
                <div style="margin-top: 4px;"><strong>Crédité :</strong> <span id="review-amount"></span> · <strong>Total versé :</strong> <span id="review-total"></span></div>
            </div>

            <div style="background: #0b0b16; border: 1px solid #34344d; border-radius: 12px; padding: 10px; text-align: center; margin-bottom: 14px;">
                <img id="review-proof-img" src="" alt="Capture de preuve de paiement" style="max-width: 100%; max-height: 420px; border-radius: 8px; object-fit: contain;">
                <div style="margin-top: 8px;">
                    <a id="review-proof-link" href="#" target="_blank" rel="noopener noreferrer" style="font-size: .85rem;">Ouvrir la capture en plein écran ↗</a>
                </div>
            </div>

            <form id="review-decision-form" method="post" action="">
                @csrf
                @method('PATCH')
                <input type="hidden" name="decision" id="review-decision-input" value="approve">
                <div class="field" style="margin-bottom: 14px;">
                    <label for="review-admin-note" style="font-size: .88rem;">Note administration (facultatif, visible si refus)</label>
                    <input id="review-admin-note" name="admin_note" type="text" maxlength="500" placeholder="Ex. Capture illisible ou montant incorrect...">
                </div>
                <div class="actions" style="justify-content: flex-end;">
                    <button type="button" class="danger" id="review-reject-btn">✕ Refuser le paiement</button>
                    <button type="button" class="accent" id="review-approve-btn">✓ Valider le paiement</button>
                </div>
            </form>
        </div>
    </dialog>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const dialog = document.getElementById('payment-review-dialog');
            if (!dialog) return;

            const clientEl = document.getElementById('review-client');
            const phoneEl = document.getElementById('review-phone');
            const targetEl = document.getElementById('review-target');
            const amountEl = document.getElementById('review-amount');
            const totalEl = document.getElementById('review-total');
            const imgEl = document.getElementById('review-proof-img');
            const linkEl = document.getElementById('review-proof-link');
            const formEl = document.getElementById('review-decision-form');
            const decisionEl = document.getElementById('review-decision-input');
            const noteEl = document.getElementById('review-admin-note');

            document.addEventListener('click', function (event) {
                const btn = event.target instanceof Element ? event.target.closest('[data-review-payment]') : null;
                if (!btn) return;

                clientEl.textContent = btn.dataset.client || '';
                if (btn.dataset.phone) {
                    phoneEl.textContent = 'N° ' + btn.dataset.phone;
                    phoneEl.style.display = 'inline-block';
                } else {
                    phoneEl.style.display = 'none';
                }
                targetEl.textContent = btn.dataset.target || '';
                amountEl.textContent = btn.dataset.amount || '';
                totalEl.textContent = btn.dataset.total || '';
                imgEl.src = btn.dataset.proofUrl || '';
                linkEl.href = btn.dataset.proofUrl || '#';
                formEl.action = btn.dataset.statusUrl || '';
                noteEl.value = '';
                formEl.style.display = btn.dataset.canDecide === '1' ? 'block' : 'none';

                dialog.showModal();
            });

            document.getElementById('review-close-btn')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });

            document.getElementById('review-approve-btn')?.addEventListener('click', () => {
                decisionEl.value = 'approve';
                formEl.submit();
            });
            document.getElementById('review-reject-btn')?.addEventListener('click', () => {
                decisionEl.value = 'reject';
                formEl.submit();
            });
        })();
    </script>
@endsection
