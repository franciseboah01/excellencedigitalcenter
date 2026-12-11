<?php

namespace App\Services;

use App\Models\AccountingEntry;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AccountingService
{
    /**
     * @var array<int, string>
     */
    public const MONTHS_FR = [
        1 => 'Janvier',
        2 => 'Février',
        3 => 'Mars',
        4 => 'Avril',
        5 => 'Mai',
        6 => 'Juin',
        7 => 'Juillet',
        8 => 'Août',
        9 => 'Septembre',
        10 => 'Octobre',
        11 => 'Novembre',
        12 => 'Décembre',
    ];

    /**
     * @return array{
     *     period: string,
     *     year: int,
     *     month: int,
     *     quarter: int,
     *     semester: int,
     *     start: Carbon,
     *     end: Carbon,
     *     label: string
     * }
     */
    public function resolvePeriod(
        string $period,
        ?int $year = null,
        ?int $month = null,
        ?int $quarter = null,
        ?int $semester = null,
        ?string $from = null,
        ?string $to = null,
    ): array {
        $now = now();
        $resolvedYear = ($year !== null && $year >= 2020 && $year <= 2100) ? $year : (int) $now->year;
        $resolvedMonth = ($month !== null && $month >= 1 && $month <= 12) ? $month : (int) $now->month;
        $resolvedQuarter = ($quarter !== null && $quarter >= 1 && $quarter <= 4) ? $quarter : (int) ceil($now->month / 3);
        $resolvedSemester = ($semester !== null && in_array($semester, [1, 2], true)) ? $semester : ($now->month <= 6 ? 1 : 2);

        if ($period === 'custom' && ($from || $to)) {
            $start = $from ? Carbon::parse($from)->startOfDay() : Carbon::create($resolvedYear, 1, 1)->startOfDay();
            $end = $to ? Carbon::parse($to)->endOfDay() : $now->copy()->endOfDay();
            if ($start->greaterThan($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }

            return [
                'period' => 'custom',
                'year' => (int) $start->year,
                'month' => (int) $start->month,
                'quarter' => (int) ceil($start->month / 3),
                'semester' => $start->month <= 6 ? 1 : 2,
                'start' => $start,
                'end' => $end,
                'label' => 'Du '.$start->format('d/m/Y').' au '.$end->format('d/m/Y'),
            ];
        }

        return match ($period) {
            'quarterly' => [
                'period' => 'quarterly',
                'year' => $resolvedYear,
                'month' => $resolvedMonth,
                'quarter' => $resolvedQuarter,
                'semester' => $resolvedSemester,
                'start' => Carbon::create($resolvedYear, (($resolvedQuarter - 1) * 3) + 1, 1)->startOfDay(),
                'end' => Carbon::create($resolvedYear, $resolvedQuarter * 3, 1)->endOfMonth()->endOfDay(),
                'label' => "T{$resolvedQuarter} {$resolvedYear} ("
                    .self::MONTHS_FR[(($resolvedQuarter - 1) * 3) + 1].' – '
                    .self::MONTHS_FR[$resolvedQuarter * 3].')',
            ],
            'semiannual' => [
                'period' => 'semiannual',
                'year' => $resolvedYear,
                'month' => $resolvedMonth,
                'quarter' => $resolvedQuarter,
                'semester' => $resolvedSemester,
                'start' => Carbon::create($resolvedYear, $resolvedSemester === 1 ? 1 : 7, 1)->startOfDay(),
                'end' => Carbon::create($resolvedYear, $resolvedSemester === 1 ? 6 : 12, 1)->endOfMonth()->endOfDay(),
                'label' => "S{$resolvedSemester} {$resolvedYear} ("
                    .($resolvedSemester === 1 ? 'Janvier – Juin' : 'Juillet – Décembre').')',
            ],
            'annual' => [
                'period' => 'annual',
                'year' => $resolvedYear,
                'month' => $resolvedMonth,
                'quarter' => $resolvedQuarter,
                'semester' => $resolvedSemester,
                'start' => Carbon::create($resolvedYear, 1, 1)->startOfDay(),
                'end' => Carbon::create($resolvedYear, 12, 31)->endOfDay(),
                'label' => "Année {$resolvedYear}",
            ],
            default => [
                'period' => 'monthly',
                'year' => $resolvedYear,
                'month' => $resolvedMonth,
                'quarter' => $resolvedQuarter,
                'semester' => $resolvedSemester,
                'start' => Carbon::create($resolvedYear, $resolvedMonth, 1)->startOfDay(),
                'end' => Carbon::create($resolvedYear, $resolvedMonth, 1)->endOfMonth()->endOfDay(),
                'label' => self::MONTHS_FR[$resolvedMonth]." {$resolvedYear}",
            ],
        };
    }

    /**
     * Construit le bilan comptable complet sur une période donnée, basé sur les dates de validation.
     *
     * @return array<string, mixed>
     */
    public function buildReport(Carbon $start, Carbon $end, string $periodLabel): array
    {
        $payments = $this->paymentsInPeriod($start, $end);
        $entries = AccountingEntry::query()
            ->with(['creator:id,name', 'formationEnrollment.formation:id,title', 'serviceRequest.service:id,title'])
            ->whereDate('entry_date', '>=', $start->toDateString())
            ->whereDate('entry_date', '<=', $end->toDateString())
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get();

        $formationsIncome = 0;
        $servicesIncome = 0;
        $feesCollected = 0;
        $grossClientCollected = 0;
        $paymentRefunds = 0;
        $validatedPaymentsCount = 0;

        /** @var array<string, array{method: string, count: int, income: int, outflow: int, fees: int}> $byMethod */
        $byMethod = [];

        foreach ($payments as $payment) {
            $method = $this->normalizeMethod($payment->provider);
            $byMethod[$method] ??= [
                'method' => $method,
                'count' => 0,
                'income' => 0,
                'outflow' => 0,
                'fees' => 0,
            ];
            $byMethod[$method]['count']++;

            if ($payment->status === FormationPayment::STATUS_PAID) {
                $validatedPaymentsCount++;
                $amount = (int) $payment->amount;
                $fees = (int) $payment->fee_amount;
                $gross = (int) ($payment->total_amount > 0 ? $payment->total_amount : $amount);

                if ($payment->formation_enrollment_id !== null) {
                    $formationsIncome += $amount;
                } else {
                    $servicesIncome += $amount;
                }
                $feesCollected += $fees;
                $grossClientCollected += $gross;
                $byMethod[$method]['income'] += $amount;
                $byMethod[$method]['fees'] += $fees;
            } elseif ($payment->status === FormationPayment::STATUS_REFUNDED) {
                $amount = (int) $payment->amount;
                $paymentRefunds += $amount;
                $byMethod[$method]['outflow'] += $amount;
            }
        }

        $manualIncome = 0;
        $expenses = 0;
        $manualRefunds = 0;
        /** @var array<string, array{category: string, label: string, count: int, total: int}> $expensesByCategory */
        $expensesByCategory = [];

        foreach ($entries as $entry) {
            $method = $this->normalizeMethod($entry->payment_method);
            $byMethod[$method] ??= [
                'method' => $method,
                'count' => 0,
                'income' => 0,
                'outflow' => 0,
                'fees' => 0,
            ];
            $byMethod[$method]['count']++;
            $amount = (int) $entry->amount;

            if ($entry->type === AccountingEntry::TYPE_INCOME) {
                $manualIncome += $amount;
                $byMethod[$method]['income'] += $amount;
            } elseif ($entry->type === AccountingEntry::TYPE_REFUND) {
                $manualRefunds += $amount;
                $byMethod[$method]['outflow'] += $amount;
            } else {
                $expenses += $amount;
                $byMethod[$method]['outflow'] += $amount;
                $cat = $entry->category;
                $expensesByCategory[$cat] ??= [
                    'category' => $cat,
                    'label' => $entry->categoryLabel(),
                    'count' => 0,
                    'total' => 0,
                ];
                $expensesByCategory[$cat]['count']++;
                $expensesByCategory[$cat]['total'] += $amount;
            }
        }

        $totalIncome = $formationsIncome + $servicesIncome + $manualIncome;
        $totalRefunds = $paymentRefunds + $manualRefunds;
        $totalOutflow = $expenses + $totalRefunds;
        $netBalance = $totalIncome - $totalOutflow;

        // Trésorerie cumulée globale (toutes périodes confondues)
        $allTimePaid = (int) FormationPayment::query()->where('status', FormationPayment::STATUS_PAID)->sum('amount');
        $allTimePaymentRefunds = (int) FormationPayment::query()->where('status', FormationPayment::STATUS_REFUNDED)->sum('amount');
        $allTimeManualIncome = (int) AccountingEntry::query()->where('type', AccountingEntry::TYPE_INCOME)->sum('amount');
        $allTimeManualOutflow = (int) AccountingEntry::query()
            ->whereIn('type', [AccountingEntry::TYPE_EXPENSE, AccountingEntry::TYPE_REFUND])
            ->sum('amount');
        $globalTreasury = ($allTimePaid + $allTimeManualIncome) - ($allTimePaymentRefunds + $allTimeManualOutflow);

        // Paiements en attente de validation admin (avec preuve envoyée)
        $pendingWithProofQuery = FormationPayment::query()
            ->where('status', FormationPayment::STATUS_PENDING)
            ->whereNotNull('proof_path')
            ->where('proof_path', '!=', '');
        $pendingValidationCount = (int) $pendingWithProofQuery->count();
        $pendingValidationAmount = (int) $pendingWithProofQuery->sum('amount');

        // Trop-perçus non encore remboursés & restes à encaisser (créances clients)
        [$overpayments, $receivablesTotal, $receivablesCount] = $this->analyzeOverpaymentsAndReceivables();
        $overpaymentsTotal = array_sum(array_column($overpayments, 'overpaid_remaining'));

        // Ventilation mensuelle de la période
        $monthlyBreakdown = $this->buildMonthlyBreakdown($start, $end, $payments, $entries);

        // Journal unifié (Grand Livre)
        $ledger = $this->buildLedger($payments, $entries);

        usort($byMethod, fn (array $a, array $b): int => ($b['income'] + $b['outflow']) <=> ($a['income'] + $a['outflow']));
        usort($expensesByCategory, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return [
            'period_label' => $periodLabel,
            'start' => $start,
            'end' => $end,
            'kpis' => [
                'formations_income' => $formationsIncome,
                'services_income' => $servicesIncome,
                'manual_income' => $manualIncome,
                'total_income' => $totalIncome,
                'fees_collected' => $feesCollected,
                'gross_client_collected' => $grossClientCollected,
                'expenses' => $expenses,
                'refunds' => $totalRefunds,
                'total_outflow' => $totalOutflow,
                'net_balance' => $netBalance,
                'global_treasury' => $globalTreasury,
                'validated_payments_count' => $validatedPaymentsCount,
                'pending_validation_count' => $pendingValidationCount,
                'pending_validation_amount' => $pendingValidationAmount,
                'overpayments_count' => count($overpayments),
                'overpayments_total' => $overpaymentsTotal,
                'receivables_count' => $receivablesCount,
                'receivables_total' => $receivablesTotal,
            ],
            'by_method' => array_values($byMethod),
            'expenses_by_category' => array_values($expensesByCategory),
            'monthly_breakdown' => $monthlyBreakdown,
            'overpayments' => $overpayments,
            'ledger' => $ledger,
        ];
    }

    /**
     * @return Collection<int, FormationPayment>
     */
    private function paymentsInPeriod(Carbon $start, Carbon $end): Collection
    {
        return FormationPayment::query()
            ->whereIn('status', [FormationPayment::STATUS_PAID, FormationPayment::STATUS_REFUNDED])
            ->where(function ($query) use ($start, $end): void {
                $query->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function ($sub) use ($start, $end): void {
                        $sub->whereNull('paid_at')
                            ->whereBetween('validated_at', [$start, $end]);
                    })
                    ->orWhere(function ($sub) use ($start, $end): void {
                        $sub->whereNull('paid_at')
                            ->whereNull('validated_at')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            })
            ->with([
                'user:id,name,email',
                'formationEnrollment.user:id,name,email',
                'formationEnrollment.formation:id,title',
                'serviceRequest.user:id,name,email',
                'serviceRequest.service:id,title',
            ])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Détecte les trop-perçus clients non encore intégralement remboursés
     * et calcule les créances (restes à encaisser) sur dossiers actifs.
     *
     * @return array{0: list<array<string, mixed>>, 1: int, 2: int}
     */
    private function analyzeOverpaymentsAndReceivables(): array
    {
        $enrollmentRefunds = AccountingEntry::query()
            ->where('type', AccountingEntry::TYPE_REFUND)
            ->whereNotNull('formation_enrollment_id')
            ->selectRaw('formation_enrollment_id, SUM(amount) as total_refunded')
            ->groupBy('formation_enrollment_id')
            ->pluck('total_refunded', 'formation_enrollment_id');

        $serviceRefunds = AccountingEntry::query()
            ->where('type', AccountingEntry::TYPE_REFUND)
            ->whereNotNull('service_request_id')
            ->selectRaw('service_request_id, SUM(amount) as total_refunded')
            ->groupBy('service_request_id')
            ->pluck('total_refunded', 'service_request_id');

        $overpayments = [];
        $receivablesTotal = 0;
        $receivablesCount = 0;

        $enrollments = FormationEnrollment::query()
            ->where('status', '!=', FormationEnrollment::STATUS_REJECTED)
            ->with(['user:id,name,email', 'formation:id,title,price', 'payments'])
            ->get();

        foreach ($enrollments as $enrollment) {
            $summary = $enrollment->paymentSummary();
            $expected = (int) $summary['total_price'];
            $paid = (int) $summary['paid_amount'];

            if ($paid > 0 && $expected > $paid) {
                $receivablesTotal += ($expected - $paid);
                $receivablesCount++;
            }

            if ($expected > 0 && $paid > $expected) {
                $grossOverpaid = $paid - $expected;
                $alreadyRefunded = (int) ($enrollmentRefunds[$enrollment->id] ?? 0);
                $remainingOverpaid = max(0, $grossOverpaid - $alreadyRefunded);

                if ($remainingOverpaid > 0) {
                    $overpayments[] = [
                        'target_type' => 'formation',
                        'target_id' => $enrollment->id,
                        'client_name' => $enrollment->user?->name ?? 'Client',
                        'client_email' => $enrollment->user?->email ?? '',
                        'target_title' => $enrollment->formation?->title ?? 'Formation',
                        'expected_amount' => $expected,
                        'paid_amount' => $paid,
                        'refunded_amount' => $alreadyRefunded,
                        'overpaid_remaining' => $remainingOverpaid,
                    ];
                }
            }
        }

        $serviceRequests = ServiceRequest::query()
            ->where('status', '!=', ServiceRequest::STATUS_CANCELLED)
            ->with(['user:id,name,email', 'service:id,title,price', 'payments'])
            ->get();

        foreach ($serviceRequests as $serviceRequest) {
            $summary = $serviceRequest->paymentSummary();
            $expected = $summary['total_price'];
            $paid = (int) $summary['paid_amount'];

            if ($expected !== null && $expected > 0 && $expected > $paid) {
                $receivablesTotal += ($expected - $paid);
                $receivablesCount++;
            }

            if ($expected !== null && $expected > 0 && $paid > $expected) {
                $grossOverpaid = $paid - $expected;
                $alreadyRefunded = (int) ($serviceRefunds[$serviceRequest->id] ?? 0);
                $remainingOverpaid = max(0, $grossOverpaid - $alreadyRefunded);

                if ($remainingOverpaid > 0) {
                    $overpayments[] = [
                        'target_type' => 'service',
                        'target_id' => $serviceRequest->id,
                        'client_name' => $serviceRequest->user?->name ?? 'Client',
                        'client_email' => $serviceRequest->user?->email ?? '',
                        'target_title' => $serviceRequest->service?->title ?? 'Service',
                        'expected_amount' => $expected,
                        'paid_amount' => $paid,
                        'refunded_amount' => $alreadyRefunded,
                        'overpaid_remaining' => $remainingOverpaid,
                    ];
                }
            }
        }

        usort($overpayments, fn (array $a, array $b): int => $b['overpaid_remaining'] <=> $a['overpaid_remaining']);

        return [$overpayments, $receivablesTotal, $receivablesCount];
    }

    /**
     * @param  Collection<int, FormationPayment>  $payments
     * @param  Collection<int, AccountingEntry>  $entries
     * @return list<array<string, mixed>>
     */
    private function buildMonthlyBreakdown(Carbon $start, Carbon $end, Collection $payments, Collection $entries): array
    {
        $buckets = [];
        $cursor = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();
        $safety = 0;

        while ($cursor->lessThanOrEqualTo($lastMonth) && $safety < 36) {
            $key = $cursor->format('Y-m');
            $buckets[$key] = [
                'month_key' => $key,
                'month_label' => self::MONTHS_FR[(int) $cursor->month].' '.$cursor->year,
                'formations_income' => 0,
                'services_income' => 0,
                'manual_income' => 0,
                'total_income' => 0,
                'expenses' => 0,
                'refunds' => 0,
                'total_outflow' => 0,
                'net_balance' => 0,
                'running_balance' => 0,
            ];
            $cursor->addMonth();
            $safety++;
        }

        foreach ($payments as $payment) {
            $effectiveDate = $payment->paid_at ?? $payment->validated_at ?? $payment->created_at;
            if ($effectiveDate === null) {
                continue;
            }
            $key = $effectiveDate->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }

            $amount = (int) $payment->amount;
            if ($payment->status === FormationPayment::STATUS_PAID) {
                if ($payment->formation_enrollment_id !== null) {
                    $buckets[$key]['formations_income'] += $amount;
                } else {
                    $buckets[$key]['services_income'] += $amount;
                }
            } elseif ($payment->status === FormationPayment::STATUS_REFUNDED) {
                $buckets[$key]['refunds'] += $amount;
            }
        }

        foreach ($entries as $entry) {
            $key = $entry->entry_date?->format('Y-m');
            if ($key === null || ! isset($buckets[$key])) {
                continue;
            }
            $amount = (int) $entry->amount;
            if ($entry->type === AccountingEntry::TYPE_INCOME) {
                $buckets[$key]['manual_income'] += $amount;
            } elseif ($entry->type === AccountingEntry::TYPE_REFUND) {
                $buckets[$key]['refunds'] += $amount;
            } else {
                $buckets[$key]['expenses'] += $amount;
            }
        }

        $running = 0;
        foreach ($buckets as &$bucket) {
            $bucket['total_income'] = $bucket['formations_income'] + $bucket['services_income'] + $bucket['manual_income'];
            $bucket['total_outflow'] = $bucket['expenses'] + $bucket['refunds'];
            $bucket['net_balance'] = $bucket['total_income'] - $bucket['total_outflow'];
            $running += $bucket['net_balance'];
            $bucket['running_balance'] = $running;
        }
        unset($bucket);

        return array_values($buckets);
    }

    /**
     * @param  Collection<int, FormationPayment>  $payments
     * @param  Collection<int, AccountingEntry>  $entries
     * @return list<array<string, mixed>>
     */
    private function buildLedger(Collection $payments, Collection $entries): array
    {
        $rows = [];

        foreach ($payments as $payment) {
            $effectiveDate = $payment->paid_at ?? $payment->validated_at ?? $payment->created_at ?? now();
            $client = $payment->user ?? $payment->formationEnrollment?->user ?? $payment->serviceRequest?->user;
            $isFormation = $payment->formation_enrollment_id !== null;
            $targetTitle = $isFormation
                ? ($payment->formationEnrollment?->formation?->title ?? 'Formation')
                : ($payment->serviceRequest?->service?->title ?? 'Service');
            $isRefunded = $payment->status === FormationPayment::STATUS_REFUNDED;

            $rows[] = [
                'source' => 'payment',
                'source_id' => $payment->id,
                'sort_timestamp' => $effectiveDate->getTimestamp(),
                'date' => $effectiveDate->format('d/m/Y H:i'),
                'date_iso' => $effectiveDate->format('Y-m-d'),
                'kind_label' => $isRefunded
                    ? 'Remboursement paiement'
                    : ($isFormation ? 'Entrée Formation' : 'Entrée Service'),
                'direction' => $isRefunded ? 'out' : 'in',
                'label' => $targetTitle,
                'counterparty' => $client?->name ?? 'Client',
                'method' => $this->normalizeMethod($payment->provider),
                'reference' => $payment->status === FormationPayment::STATUS_PAID
                    ? $payment->receiptNumber()
                    : ($payment->provider_transaction_id ?? '#'.$payment->id),
                'income' => $isRefunded ? 0 : (int) $payment->amount,
                'outflow' => $isRefunded ? (int) $payment->amount : 0,
                'fee_amount' => (int) $payment->fee_amount,
                'notes' => $payment->admin_note ?? $payment->client_note,
                'payment_model' => $payment,
                'entry_model' => null,
            ];
        }

        foreach ($entries as $entry) {
            $date = $entry->entry_date ?? $entry->created_at ?? now();
            $isIncome = $entry->type === AccountingEntry::TYPE_INCOME;

            $rows[] = [
                'source' => 'entry',
                'source_id' => $entry->id,
                'sort_timestamp' => $date->copy()->endOfDay()->getTimestamp(),
                'date' => $date->format('d/m/Y'),
                'date_iso' => $date->format('Y-m-d'),
                'kind_label' => $entry->typeLabel(),
                'direction' => $isIncome ? 'in' : 'out',
                'label' => $entry->label,
                'counterparty' => $entry->categoryLabel(),
                'method' => $this->normalizeMethod($entry->payment_method),
                'reference' => $entry->reference ?: ('EC-'.$entry->id),
                'income' => $isIncome ? (int) $entry->amount : 0,
                'outflow' => $isIncome ? 0 : (int) $entry->amount,
                'fee_amount' => 0,
                'notes' => $entry->notes,
                'payment_model' => null,
                'entry_model' => $entry,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['sort_timestamp'] <=> $a['sort_timestamp']);

        return $rows;
    }

    private function normalizeMethod(?string $raw): string
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return 'Autre';
        }
        if (strtolower($clean) === 'chariow') {
            return 'Chariow';
        }

        return $clean;
    }
}
