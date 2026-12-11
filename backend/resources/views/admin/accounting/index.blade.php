@extends('admin.layout')

@section('title', 'Comptabilité · Administration EDC')

@section('content')
    @php
        $kpis = $report['kpis'];
        $exportParams = [
            'period' => $periodInfo['period'],
            'year' => $periodInfo['year'],
            'month' => $periodInfo['month'],
            'quarter' => $periodInfo['quarter'],
            'semester' => $periodInfo['semester'],
            'from' => $periodInfo['start']->format('Y-m-d'),
            'to' => $periodInfo['end']->format('Y-m-d'),
        ];
    @endphp

    <style nonce="{{ $cspNonce ?? '' }}">
        .acct-pos { color: #8be6bf; }
        .acct-neg { color: #ff9b9b; }
        .acct-warn { color: #fde68a; }
        .acct-sub { font-size: .82rem; color: #aaa9bd; margin-top: 6px; line-height: 1.45; }
        .acct-split { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .acct-alert { background: #3b2a10; border: 1px solid #92661e; border-radius: 12px; padding: 18px; margin-bottom: 20px; }
        .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        @media print {
            .sidebar, .mobile-header, .no-print { display: none !important; }
            body, main, .card, table { background: #fff !important; color: #111 !important; border-color: #ccc !important; }
            th, td { color: #111 !important; border-color: #ddd !important; }
            .acct-pos { color: #065f46 !important; }
            .acct-neg { color: #991b1b !important; }
            .acct-sub, .muted { color: #444 !important; }
            main { padding: 0 !important; }
        }
    </style>

    <div class="toolbar">
        <div>
            <h1>
                Comptabilité
                <span class="badge" style="vertical-align: middle; margin-left: 8px; background: #2d2d52; color: #c7d2fe;">
                    {{ $periodInfo['label'] }}
                </span>
            </h1>
            <p class="muted">
                Suivi des entrées validées, sorties/dépenses, trop-perçus, remboursements, créances et bilans périodiques.
            </p>
        </div>
        <div class="actions no-print">
            <a class="button accent" href="{{ route('admin.accounting.export', [...$exportParams, 'kind' => 'ledger']) }}">
                Export Journal CSV
            </a>
            <a class="button secondary" href="{{ route('admin.accounting.export', [...$exportParams, 'kind' => 'summary']) }}">
                Export Bilan CSV
            </a>
            <button type="button" class="secondary" id="accounting-print-btn">Imprimer / PDF</button>
        </div>
    </div>

    {{-- Sélecteur de période comptable --}}
    <form method="get" action="{{ route('admin.accounting.index') }}" class="card no-print" style="margin-bottom: 18px;">
        <div class="grid" style="align-items: end;">
            <div>
                <label for="acct-period">Période du bilan</label>
                <select id="acct-period" name="period">
                    <option value="monthly" @selected($periodInfo['period'] === 'monthly')>Mensuel</option>
                    <option value="quarterly" @selected($periodInfo['period'] === 'quarterly')>Trimestriel</option>
                    <option value="semiannual" @selected($periodInfo['period'] === 'semiannual')>Semestriel</option>
                    <option value="annual" @selected($periodInfo['period'] === 'annual')>Annuel</option>
                    <option value="custom" @selected($periodInfo['period'] === 'custom')>Personnalisé (dates)</option>
                </select>
            </div>
            <div data-period-field="year">
                <label for="acct-year">Année</label>
                <select id="acct-year" name="year">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($periodInfo['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div data-period-field="month">
                <label for="acct-month">Mois</label>
                <select id="acct-month" name="month">
                    @foreach ($monthsFr as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected($periodInfo['month'] === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div data-period-field="quarter">
                <label for="acct-quarter">Trimestre</label>
                <select id="acct-quarter" name="quarter">
                    <option value="1" @selected($periodInfo['quarter'] === 1)>T1 (Jan – Mar)</option>
                    <option value="2" @selected($periodInfo['quarter'] === 2)>T2 (Avr – Juin)</option>
                    <option value="3" @selected($periodInfo['quarter'] === 3)>T3 (Juil – Sep)</option>
                    <option value="4" @selected($periodInfo['quarter'] === 4)>T4 (Oct – Déc)</option>
                </select>
            </div>
            <div data-period-field="semester">
                <label for="acct-semester">Semestre</label>
                <select id="acct-semester" name="semester">
                    <option value="1" @selected($periodInfo['semester'] === 1)>S1 (Janvier – Juin)</option>
                    <option value="2" @selected($periodInfo['semester'] === 2)>S2 (Juillet – Décembre)</option>
                </select>
            </div>
            <div data-period-field="custom">
                <label for="acct-from">Du</label>
                <input id="acct-from" type="date" name="from" value="{{ $periodInfo['start']->format('Y-m-d') }}">
            </div>
            <div data-period-field="custom">
                <label for="acct-to">Au</label>
                <input id="acct-to" type="date" name="to" value="{{ $periodInfo['end']->format('Y-m-d') }}">
            </div>
            <div class="actions">
                <button type="submit">Afficher le bilan</button>
                <a class="button secondary" href="{{ route('admin.accounting.index') }}">Mois en cours</a>
            </div>
        </div>
    </form>

    {{-- Cartes de synthèse financière --}}
    <div class="grid" style="margin-bottom: 18px;">
        <div class="card">
            <div class="muted">Entrées validées (période)</div>
            <div class="stat acct-pos">+ {{ number_format($kpis['total_income'], 0, ',', ' ') }} F</div>
            <div class="acct-sub">
                Formations : <strong>{{ number_format($kpis['formations_income'], 0, ',', ' ') }} F</strong><br>
                Services : <strong>{{ number_format($kpis['services_income'], 0, ',', ' ') }} F</strong>
                @if ($kpis['manual_income'] > 0)
                    <br>Hors app : <strong>{{ number_format($kpis['manual_income'], 0, ',', ' ') }} F</strong>
                @endif
                <br>{{ $kpis['validated_payments_count'] }} paiement(s) validé(s)
                @if ($kpis['fees_collected'] > 0)
                    · Frais : {{ number_format($kpis['fees_collected'], 0, ',', ' ') }} F
                @endif
            </div>
        </div>

        <div class="card">
            <div class="muted">Sorties &amp; Remboursements</div>
            <div class="stat acct-neg">- {{ number_format($kpis['total_outflow'], 0, ',', ' ') }} F</div>
            <div class="acct-sub">
                Dépenses : <strong>{{ number_format($kpis['expenses'], 0, ',', ' ') }} F</strong><br>
                Remboursements : <strong>{{ number_format($kpis['refunds'], 0, ',', ' ') }} F</strong>
            </div>
        </div>

        <div class="card">
            <div class="muted">Solde net ({{ $periodInfo['label'] }})</div>
            <div class="stat {{ $kpis['net_balance'] >= 0 ? 'acct-pos' : 'acct-neg' }}">
                {{ $kpis['net_balance'] >= 0 ? '+' : '' }}{{ number_format($kpis['net_balance'], 0, ',', ' ') }} F
            </div>
            <div class="acct-sub">
                Trésorerie cumulée globale :<br>
                <strong class="{{ $kpis['global_treasury'] >= 0 ? 'acct-pos' : 'acct-neg' }}">
                    {{ number_format($kpis['global_treasury'], 0, ',', ' ') }} FCFA
                </strong>
            </div>
        </div>

        <div class="card">
            <div class="muted">Suivi &amp; Régularisations</div>
            <div class="stat {{ $kpis['overpayments_total'] > 0 ? 'acct-warn' : '' }}" style="font-size: 1.45rem;">
                @if ($kpis['overpayments_total'] > 0)
                    {{ number_format($kpis['overpayments_total'], 0, ',', ' ') }} F trop-perçu
                @else
                    0 F trop-perçu
                @endif
            </div>
            <div class="acct-sub">
                Restes à encaisser : <strong>{{ number_format($kpis['receivables_total'], 0, ',', ' ') }} F</strong> ({{ $kpis['receivables_count'] }} dossier(s))<br>
                Preuves en attente : <strong>{{ number_format($kpis['pending_validation_amount'], 0, ',', ' ') }} F</strong> ({{ $kpis['pending_validation_count'] }})
                @if ($kpis['pending_validation_count'] > 0)
                    · <a href="{{ route('admin.payments.index', ['status' => 'en_attente']) }}">Vérifier →</a>
                @endif
            </div>
        </div>
    </div>

    {{-- Alertes Trop-perçus clients à régulariser --}}
    @if ($report['overpayments'] !== [])
        <div class="acct-alert">
            <h2 style="margin: 0 0 8px; font-size: 1.05rem; color: #fde68a;">
                ⚠ Trop-perçus détectés ({{ $kpis['overpayments_count'] }} dossier(s) — {{ number_format($kpis['overpayments_total'], 0, ',', ' ') }} FCFA à régulariser)
            </h2>
            <p class="muted" style="margin: 0 0 12px; font-size: .88rem;">
                Ces clients ont payé plus que le tarif prévu (double paiement ou paiement libre supérieur au solde). Enregistrez le remboursement une fois effectué pour solder la comptabilité.
            </p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Objet</th>
                            <th class="num">Tarif prévu</th>
                            <th class="num">Total payé</th>
                            <th class="num">Trop-perçu restant</th>
                            <th class="no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['overpayments'] as $op)
                            <tr>
                                <td>
                                    <strong>{{ $op['client_name'] }}</strong><br>
                                    <span class="muted" style="font-size: .82rem;">{{ $op['client_email'] }}</span>
                                </td>
                                <td>
                                    <span class="badge">{{ $op['target_type'] === 'formation' ? 'Formation' : 'Service' }}</span>
                                    {{ $op['target_title'] }}
                                </td>
                                <td class="num">{{ number_format($op['expected_amount'], 0, ',', ' ') }} F</td>
                                <td class="num">{{ number_format($op['paid_amount'], 0, ',', ' ') }} F</td>
                                <td class="num acct-warn"><strong>{{ number_format($op['overpaid_remaining'], 0, ',', ' ') }} F</strong></td>
                                <td class="no-print">
                                    <form
                                        method="post"
                                        action="{{ route('admin.accounting.entries.store') }}"
                                        data-confirm="Enregistrer le remboursement de trop-perçu de {{ number_format($op['overpaid_remaining'], 0, ',', ' ') }} FCFA pour {{ $op['client_name'] }} ?"
                                        data-confirm-title="Enregistrer le remboursement"
                                        data-confirm-button="Confirmer le remboursement"
                                        data-confirm-variant="primary"
                                    >
                                        @csrf
                                        <input type="hidden" name="type" value="{{ \App\Models\AccountingEntry::TYPE_REFUND }}">
                                        <input type="hidden" name="category" value="remboursement_trop_percu">
                                        <input type="hidden" name="label" value="Remboursement trop-perçu — {{ $op['client_name'] }} ({{ $op['target_title'] }})">
                                        <input type="hidden" name="amount" value="{{ $op['overpaid_remaining'] }}">
                                        <input type="hidden" name="payment_method" value="Wave">
                                        <input type="hidden" name="entry_date" value="{{ now()->format('Y-m-d') }}">
                                        @if ($op['target_type'] === 'formation')
                                            <input type="hidden" name="formation_enrollment_id" value="{{ $op['target_id'] }}">
                                        @else
                                            <input type="hidden" name="service_request_id" value="{{ $op['target_id'] }}">
                                        @endif
                                        <button type="submit" class="accent" style="padding: 6px 10px; font-size: .82rem;">
                                            ✓ Marquer remboursé
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Formulaire d'ajout d'une écriture comptable (Sortie / Remboursement / Entrée manuelle) --}}
    <form method="post" action="{{ route('admin.accounting.entries.store') }}" class="card no-print" style="margin-bottom: 20px;">
        @csrf
        <h2 style="margin: 0 0 12px; font-size: 1.05rem;">Enregistrer une écriture (Sortie / Dépense, Remboursement ou Entrée manuelle)</h2>
        <div class="grid" style="align-items: end;">
            <div>
                <label for="entry-type">Type</label>
                <select id="entry-type" name="type" required>
                    @foreach ($typeLabels as $tKey => $tLabel)
                        <option value="{{ $tKey }}" @selected(old('type', 'sortie') === $tKey)>{{ $tLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="entry-category">Catégorie</label>
                <select id="entry-category" name="category" required>
                    @foreach ($categories as $cKey => $cLabel)
                        <option value="{{ $cKey }}" @selected(old('category', 'depense_autre') === $cKey)>{{ $cLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="entry-label">Libellé</label>
                <input id="entry-label" name="label" type="text" maxlength="255" value="{{ old('label') }}" placeholder="Ex. Renouvellement Alwaysdata / Pub Meta..." required>
            </div>
            <div>
                <label for="entry-amount">Montant (FCFA)</label>
                <input id="entry-amount" name="amount" type="number" min="1" step="1" value="{{ old('amount') }}" placeholder="Ex. 15000" required>
            </div>
            <div>
                <label for="entry-method">Moyen</label>
                <select id="entry-method" name="payment_method" required>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method }}" @selected(old('payment_method', 'Wave') === $method)>{{ $method }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="entry-date">Date comptable</label>
                <input id="entry-date" name="entry_date" type="date" value="{{ old('entry_date', now()->format('Y-m-d')) }}" required>
            </div>
            <div>
                <label for="entry-reference">Référence / N° facture (facultatif)</label>
                <input id="entry-reference" name="reference" type="text" maxlength="100" value="{{ old('reference') }}" placeholder="Ex. FAC-2026-01">
            </div>
            <div>
                <label for="entry-notes">Notes (facultatif)</label>
                <input id="entry-notes" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" placeholder="Détail complémentaire...">
            </div>
            <div>
                <button type="submit" class="accent" style="width: 100%;">+ Enregistrer l’écriture</button>
            </div>
        </div>
    </form>

    {{-- Bilan mensuel de la période --}}
    <div class="card" style="margin-bottom: 20px;">
        <h2 style="margin: 0 0 12px; font-size: 1.05rem;">Bilan périodique — Ventilation par mois</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mois</th>
                        <th class="num">Formations</th>
                        <th class="num">Services</th>
                        <th class="num">Hors app</th>
                        <th class="num">Total Entrées</th>
                        <th class="num">Dépenses</th>
                        <th class="num">Remboursements</th>
                        <th class="num">Solde net</th>
                        <th class="num">Cumul période</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($report['monthly_breakdown'] as $row)
                        <tr>
                            <td><strong>{{ $row['month_label'] }}</strong></td>
                            <td class="num">{{ number_format($row['formations_income'], 0, ',', ' ') }} F</td>
                            <td class="num">{{ number_format($row['services_income'], 0, ',', ' ') }} F</td>
                            <td class="num">{{ number_format($row['manual_income'], 0, ',', ' ') }} F</td>
                            <td class="num acct-pos"><strong>+{{ number_format($row['total_income'], 0, ',', ' ') }} F</strong></td>
                            <td class="num">{{ number_format($row['expenses'], 0, ',', ' ') }} F</td>
                            <td class="num">{{ number_format($row['refunds'], 0, ',', ' ') }} F</td>
                            <td class="num {{ $row['net_balance'] >= 0 ? 'acct-pos' : 'acct-neg' }}">
                                <strong>{{ $row['net_balance'] >= 0 ? '+' : '' }}{{ number_format($row['net_balance'], 0, ',', ' ') }} F</strong>
                            </td>
                            <td class="num">{{ number_format($row['running_balance'], 0, ',', ' ') }} F</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #22223a; font-weight: 700;">
                        <td>TOTAL ({{ $periodInfo['label'] }})</td>
                        <td class="num">{{ number_format($kpis['formations_income'], 0, ',', ' ') }} F</td>
                        <td class="num">{{ number_format($kpis['services_income'], 0, ',', ' ') }} F</td>
                        <td class="num">{{ number_format($kpis['manual_income'], 0, ',', ' ') }} F</td>
                        <td class="num acct-pos">+{{ number_format($kpis['total_income'], 0, ',', ' ') }} F</td>
                        <td class="num">{{ number_format($kpis['expenses'], 0, ',', ' ') }} F</td>
                        <td class="num">{{ number_format($kpis['refunds'], 0, ',', ' ') }} F</td>
                        <td class="num {{ $kpis['net_balance'] >= 0 ? 'acct-pos' : 'acct-neg' }}">
                            {{ $kpis['net_balance'] >= 0 ? '+' : '' }}{{ number_format($kpis['net_balance'], 0, ',', ' ') }} F
                        </td>
                        <td class="num">{{ number_format($kpis['global_treasury'], 0, ',', ' ') }} F (Global)</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Répartition par moyen de paiement & Dépenses par catégorie --}}
    <div class="acct-split">
        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 1.02rem;">Répartition par moyen de paiement</h2>
            @if ($report['by_method'] === [])
                <p class="muted" style="margin: 0;">Aucun mouvement sur cette période.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Moyen</th>
                                <th class="num">Opérations</th>
                                <th class="num">Entrées</th>
                                <th class="num">Sorties</th>
                                <th class="num">Net</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['by_method'] as $m)
                                @php($net = $m['income'] - $m['outflow'])
                                <tr>
                                    <td><strong>{{ $m['method'] }}</strong></td>
                                    <td class="num">{{ $m['count'] }}</td>
                                    <td class="num acct-pos">+{{ number_format($m['income'], 0, ',', ' ') }} F</td>
                                    <td class="num acct-neg">-{{ number_format($m['outflow'], 0, ',', ' ') }} F</td>
                                    <td class="num {{ $net >= 0 ? 'acct-pos' : 'acct-neg' }}">
                                        <strong>{{ $net >= 0 ? '+' : '' }}{{ number_format($net, 0, ',', ' ') }} F</strong>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 style="margin: 0 0 12px; font-size: 1.02rem;">Dépenses par catégorie</h2>
            @if ($report['expenses_by_category'] === [])
                <p class="muted" style="margin: 0;">Aucune dépense enregistrée sur cette période.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Catégorie</th>
                                <th class="num">Nb</th>
                                <th class="num">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['expenses_by_category'] as $cat)
                                <tr>
                                    <td>{{ $cat['label'] }}</td>
                                    <td class="num">{{ $cat['count'] }}</td>
                                    <td class="num acct-neg"><strong>{{ number_format($cat['total'], 0, ',', ' ') }} F</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Journal comptable (Grand Livre) --}}
    <div class="card">
        <h2 style="margin: 0 0 12px; font-size: 1.05rem;">
            Journal comptable ({{ count($report['ledger']) }} opération(s) sur la période)
        </h2>
        @if ($report['ledger'] === [])
            <p class="muted" style="margin: 0;">Aucune opération comptable validée sur cette période.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Libellé / Objet</th>
                            <th>Client / Catégorie</th>
                            <th>Moyen &amp; Réf.</th>
                            <th class="num">Entrée (+)</th>
                            <th class="num">Sortie (-)</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['ledger'] as $item)
                            <tr>
                                <td style="white-space: nowrap;">{{ $item['date'] }}</td>
                                <td>
                                    <span class="badge {{ $item['direction'] === 'in' ? 'active' : 'inactive' }}">
                                        {{ $item['kind_label'] }}
                                    </span>
                                </td>
                                <td>
                                    <strong>{{ $item['label'] }}</strong>
                                    @if (! empty($item['notes']))
                                        <div class="muted" style="font-size: .8rem; margin-top: 3px;">{{ $item['notes'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $item['counterparty'] }}</td>
                                <td>
                                    {{ $item['method'] }}<br>
                                    <span class="muted" style="font-size: .8rem;">{{ $item['reference'] }}</span>
                                </td>
                                <td class="num acct-pos">
                                    @if ($item['income'] > 0)
                                        <strong>+{{ number_format($item['income'], 0, ',', ' ') }} F</strong>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="num acct-neg">
                                    @if ($item['outflow'] > 0)
                                        <strong>-{{ number_format($item['outflow'], 0, ',', ' ') }} F</strong>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="no-print">
                                    @if ($item['source'] === 'payment' && $item['payment_model']?->status === 'paye')
                                        <a
                                            href="{{ route('admin.payments.receipt', $item['payment_model']) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="button secondary"
                                            style="padding: 5px 9px; font-size: .8rem;"
                                        >
                                            Reçu
                                        </a>
                                    @elseif ($item['source'] === 'entry' && $item['entry_model'] !== null)
                                        <form
                                            method="post"
                                            action="{{ route('admin.accounting.entries.destroy', $item['entry_model']) }}"
                                            class="inline"
                                            data-confirm="Supprimer définitivement cette écriture comptable de {{ number_format($item['entry_model']->amount, 0, ',', ' ') }} FCFA ?"
                                            data-confirm-title="Supprimer l’écriture ?"
                                            data-confirm-button="Supprimer"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="danger" style="padding: 5px 9px; font-size: .8rem;">Supprimer</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            const periodSelect = document.getElementById('acct-period');
            const printBtn = document.getElementById('accounting-print-btn');

            function syncPeriodFields() {
                if (!periodSelect) return;
                const mode = periodSelect.value;
                document.querySelectorAll('[data-period-field]').forEach((el) => {
                    const field = el.getAttribute('data-period-field');
                    const visible = (field === 'year' && mode !== 'custom')
                        || (field === 'month' && mode === 'monthly')
                        || (field === 'quarter' && mode === 'quarterly')
                        || (field === 'semester' && mode === 'semiannual')
                        || (field === 'custom' && mode === 'custom');
                    el.style.display = visible ? '' : 'none';
                });
            }

            if (periodSelect) {
                periodSelect.addEventListener('change', syncPeriodFields);
                syncPeriodFields();
            }

            if (printBtn) {
                printBtn.addEventListener('click', () => window.print());
            }
        })();
    </script>
@endsection
