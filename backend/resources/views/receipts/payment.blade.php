<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reçu {{ $receiptNumber }} · Excellence Digital Center</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <style>
        :root {
            --blue: #0052cc;
            --deep: #003380;
            --yellow: #ffd60a;
            --green: #059669;
            --bg: #f1f5f9;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px; background: var(--bg); color: var(--text); }
        .actions-bar {
            max-width: 680px; margin: 0 auto 14px;
            display: flex; justify-content: flex-end; gap: 10px;
        }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 16px; border-radius: 10px; border: 0; cursor: pointer;
            background: var(--blue); color: #fff; font: inherit; font-weight: 700; font-size: .92rem;
            text-decoration: none;
        }
        .btn:hover { background: var(--deep); }
        .receipt {
            max-width: 680px; margin: 0 auto; background: #fff;
            border: 1px solid #cbd5e1; border-radius: 18px; overflow: hidden;
            box-shadow: 0 12px 36px rgba(15, 23, 42, .08);
        }
        .header {
            background: linear-gradient(135deg, var(--blue), var(--deep));
            color: #fff; padding: 24px 28px;
            display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand-mark {
            width: 44px; height: 44px; border-radius: 12px;
            background: linear-gradient(135deg, #0066ff, var(--deep)); color: #ffffff;
            border: 1.5px solid rgba(255, 255, 255, .4);
            display: grid; place-items: center; font-weight: 900; font-size: .95rem;
        }
        .brand h1 { margin: 0; font-size: 1.05rem; letter-spacing: .03em; }
        .brand p { margin: 2px 0 0; font-size: .85rem; color: #dbeafe; }
        .status-pill {
            padding: 6px 14px; border-radius: 999px;
            background: #10b981; color: #fff; font-weight: 800; font-size: .82rem;
        }
        .body { padding: 26px 28px; }
        .meta-row {
            display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px;
            padding-bottom: 16px; margin-bottom: 18px;
            border-bottom: 1px dashed #cbd5e1; font-size: .9rem; color: var(--muted);
        }
        .meta-row strong { color: var(--text); }
        .info-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px; margin-bottom: 20px;
        }
        .info-block .label { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 700; margin-bottom: 4px; }
        .info-block .value { font-weight: 700; font-size: 1rem; color: var(--text); }
        .info-block .sub { font-size: .88rem; color: var(--muted); margin-top: 2px; }
        .kind-pill {
            display: inline-block; padding: 2px 9px; border-radius: 999px;
            background: #eff6ff; color: var(--blue); font-weight: 700; font-size: .78rem; margin-bottom: 4px;
        }
        .amounts {
            background: #f8fafc; border: 1px solid var(--border); border-radius: 14px;
            padding: 16px 20px; margin-bottom: 20px;
        }
        .amount-line {
            display: flex; justify-content: space-between; align-items: center;
            padding: 6px 0; font-size: .94rem;
        }
        .amount-line.total {
            border-top: 1px solid var(--border); margin-top: 8px; padding-top: 12px;
            font-size: 1.08rem; font-weight: 800; color: var(--blue);
        }
        .amount-line.balance { font-size: .9rem; color: var(--muted); }
        .amount-line.balance.settled { color: var(--green); font-weight: 700; }
        .footer {
            display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;
            padding-top: 16px; border-top: 1px solid var(--border); font-size: .84rem; color: var(--muted);
        }
        .stamp {
            padding: 8px 14px; border-radius: 10px;
            border: 2px solid var(--blue); color: var(--deep);
            font-weight: 800; font-size: .8rem; text-align: center;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .actions-bar { display: none !important; }
            .receipt { box-shadow: none; border: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="actions-bar">
        <button type="button" class="btn" id="print-receipt-btn">Imprimer / Enregistrer en PDF</button>
    </div>

    <article class="receipt">
        <header class="header">
            <div class="brand">
                <div class="brand-mark">EDC</div>
                <div>
                    <h1>EXCELLENCE DIGITAL CENTER</h1>
                    <p>Reçu de paiement officiel</p>
                </div>
            </div>
            <span class="status-pill">✓ PAYÉ &amp; VALIDÉ</span>
        </header>

        <div class="body">
            @php($providerLabel = strtolower((string) ($payment->provider ?? '')) === 'chariow' ? 'Paiement en ligne' : ($payment->provider ?: 'Wave'))
            <div class="meta-row">
                <div>N° de reçu : <strong>{{ $receiptNumber }}</strong></div>
                <div>Validé le : <strong>{{ ($payment->paid_at ?? $payment->validated_at ?? $payment->created_at)?->format('d/m/Y à H:i') }}</strong></div>
            </div>

            <div class="info-grid">
                <div class="info-block">
                    <div class="label">Client</div>
                    <div class="value">{{ $client?->name ?? 'Client EDC' }}</div>
                    @if ($client?->email)
                        <div class="sub">{{ $client->email }}</div>
                    @endif
                    @if ($payment->payer_phone || $client?->phone)
                        <div class="sub">Tél / {{ $providerLabel }} : {{ $payment->payer_phone ?? $client?->phone }}</div>
                    @endif
                </div>
                <div class="info-block">
                    <div class="label">Objet du règlement</div>
                    <span class="kind-pill">{{ $isFormation ? 'Formation' : 'Service' }}</span>
                    <div class="value">{{ $targetTitle }}</div>
                    <div class="sub">{{ $payment->type === 'total' ? 'Règlement total / solde' : 'Paiement partiel' }} · {{ $providerLabel }}</div>
                </div>
            </div>

            <div class="amounts">
                <div class="amount-line">
                    <span>Montant crédité EDC</span>
                    <strong>{{ number_format($payment->amount, 0, ',', ' ') }} FCFA</strong>
                </div>
                @if ($payment->fee_amount > 0)
                    <div class="amount-line">
                        <span>Frais {{ $providerLabel }}</span>
                        <span>{{ number_format($payment->fee_amount, 0, ',', ' ') }} FCFA</span>
                    </div>
                @endif
                <div class="amount-line total">
                    <span>Total versé</span>
                    <span>{{ number_format($payment->total_amount > 0 ? $payment->total_amount : $payment->amount, 0, ',', ' ') }} FCFA</span>
                </div>
                @if ($summary !== null && $summary['total_price'] !== null)
                    <div class="amount-line balance {{ $summary['is_fully_paid'] ? 'settled' : '' }}">
                        <span>Situation globale ({{ number_format($summary['total_price'], 0, ',', ' ') }} FCFA)</span>
                        <span>
                            @if ($summary['is_fully_paid'])
                                ✓ Entièrement soldé
                            @else
                                Reste à payer : {{ number_format($summary['remaining_amount'] ?? 0, 0, ',', ' ') }} FCFA
                            @endif
                        </span>
                    </div>
                @endif
            </div>

            <footer class="footer">
                <div>
                    <div>Référence transaction : <strong>{{ $payment->provider_transaction_id ?? 'EDC-'.$payment->id }}</strong></div>
                    @if (! empty($contact['phone']) || ! empty($contact['email']))
                        <div style="margin-top: 4px;">
                            Contact EDC : {{ implode(' · ', array_filter([$contact['phone'] ?? null, $contact['email'] ?? null])) }}
                        </div>
                    @endif
                </div>
                <div class="stamp">
                    VALIDÉ PAR L’ADMINISTRATION<br>
                    EXCELLENCE DIGITAL CENTER
                </div>
            </footer>
        </div>
    </article>

    <script nonce="{{ $cspNonce ?? '' }}">
        document.getElementById('print-receipt-btn')?.addEventListener('click', function () {
            window.print();
        });
    </script>
</body>
</html>

