<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountingEntry;
use App\Models\AuditLog;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingController extends Controller
{
    public function index(Request $request, AccountingService $accounting): View
    {
        $periodInfo = $this->resolvePeriodFromRequest($request, $accounting);
        $report = $accounting->buildReport($periodInfo['start'], $periodInfo['end'], $periodInfo['label']);

        return view('admin.accounting.index', [
            'periodInfo' => $periodInfo,
            'report' => $report,
            'monthsFr' => AccountingService::MONTHS_FR,
            'years' => range((int) now()->year + 1, 2024),
            'typeLabels' => AccountingEntry::TYPE_LABELS,
            'categories' => AccountingEntry::CATEGORIES,
            'paymentMethods' => AccountingEntry::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(AccountingEntry::TYPE_LABELS))],
            'category' => ['required', Rule::in(array_keys(AccountingEntry::CATEGORIES))],
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999'],
            'payment_method' => ['required', 'string', 'max:40'],
            'entry_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'formation_enrollment_id' => ['nullable', 'integer', 'exists:inscriptions_formation,id'],
            'service_request_id' => ['nullable', 'integer', 'exists:demandes_service,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'type.required' => 'Choisissez le type d’écriture.',
            'category.required' => 'Choisissez une catégorie comptable.',
            'label.required' => 'Saisissez un libellé clair.',
            'amount.required' => 'Saisissez le montant en FCFA.',
            'amount.min' => 'Le montant doit être supérieur à 0 FCFA.',
            'entry_date.required' => 'Indiquez la date comptable.',
        ]);

        $entry = AccountingEntry::create([
            'type' => $validated['type'],
            'category' => $validated['category'],
            'label' => trim($validated['label']),
            'amount' => (int) $validated['amount'],
            'payment_method' => trim($validated['payment_method']),
            'entry_date' => $validated['entry_date'],
            'reference' => filled($validated['reference'] ?? null) ? trim((string) $validated['reference']) : null,
            'formation_enrollment_id' => $validated['formation_enrollment_id'] ?? null,
            'service_request_id' => $validated['service_request_id'] ?? null,
            'notes' => filled($validated['notes'] ?? null) ? trim((string) $validated['notes']) : null,
            'created_by' => $request->user()->id,
        ]);

        AuditLog::record(
            $request,
            'accounting.entry_created',
            AuditLog::CATEGORY_PAYMENT,
            "Écriture comptable ({$entry->typeLabel()}) : « {$entry->label} » — ".number_format($entry->amount, 0, ',', ' ').' FCFA.',
            $entry,
            ['type' => $entry->type, 'category' => $entry->category, 'amount' => $entry->amount],
        );

        return back()->with('success', 'L’écriture comptable a été enregistrée.');
    }

    public function destroy(Request $request, AccountingEntry $entry): RedirectResponse
    {
        $label = $entry->label;
        $amount = $entry->amount;
        $typeLabel = $entry->typeLabel();
        $entryId = $entry->id;

        $entry->delete();

        AuditLog::record(
            $request,
            'accounting.entry_deleted',
            AuditLog::CATEGORY_PAYMENT,
            "Suppression de l’écriture comptable #{$entryId} ({$typeLabel}) : « {$label} » — ".number_format($amount, 0, ',', ' ').' FCFA.',
        );

        return back()->with('success', 'L’écriture comptable a été supprimée.');
    }

    public function export(Request $request, AccountingService $accounting): StreamedResponse
    {
        $kind = $request->string('kind', 'ledger')->trim()->toString();
        $periodInfo = $this->resolvePeriodFromRequest($request, $accounting);
        $report = $accounting->buildReport($periodInfo['start'], $periodInfo['end'], $periodInfo['label']);

        if ($kind === 'summary') {
            $headers = [
                'Mois',
                'Entrées Formations (FCFA)',
                'Entrées Services (FCFA)',
                'Entrées Manuelles (FCFA)',
                'Total Entrées (FCFA)',
                'Dépenses / Sorties (FCFA)',
                'Remboursements (FCFA)',
                'Total Sorties (FCFA)',
                'Solde Net Mois (FCFA)',
                'Solde Cumulé Période (FCFA)',
            ];
            $rows = array_map(
                fn (array $m): array => [
                    $m['month_label'],
                    $m['formations_income'],
                    $m['services_income'],
                    $m['manual_income'],
                    $m['total_income'],
                    $m['expenses'],
                    $m['refunds'],
                    $m['total_outflow'],
                    $m['net_balance'],
                    $m['running_balance'],
                ],
                $report['monthly_breakdown'],
            );
            $kpis = $report['kpis'];
            $rows[] = [
                'TOTAL — '.$periodInfo['label'],
                $kpis['formations_income'],
                $kpis['services_income'],
                $kpis['manual_income'],
                $kpis['total_income'],
                $kpis['expenses'],
                $kpis['refunds'],
                $kpis['total_outflow'],
                $kpis['net_balance'],
                $kpis['global_treasury'],
            ];
            $filename = 'edc-comptabilite-bilan-'.$periodInfo['start']->format('Ymd').'-'.$periodInfo['end']->format('Ymd').'.csv';
        } else {
            $headers = [
                'Date',
                'Type',
                'Libellé',
                'Client / Catégorie',
                'Moyen',
                'Référence',
                'Entrée (FCFA)',
                'Sortie (FCFA)',
                'Frais (FCFA)',
                'Notes',
            ];
            $rows = array_map(
                fn (array $item): array => [
                    $item['date'],
                    $item['kind_label'],
                    $item['label'],
                    $item['counterparty'],
                    $item['method'],
                    $item['reference'],
                    $item['income'],
                    $item['outflow'],
                    $item['fee_amount'],
                    $item['notes'] ?? '',
                ],
                $report['ledger'],
            );
            $filename = 'edc-comptabilite-journal-'.$periodInfo['start']->format('Ymd').'-'.$periodInfo['end']->format('Ymd').'.csv';
        }

        AuditLog::record(
            $request,
            'accounting.exported',
            AuditLog::CATEGORY_OPERATION,
            "Export comptable CSV ({$kind}) — {$periodInfo['label']} (".count($rows).' lignes).',
            null,
            ['kind' => $kind, 'period' => $periodInfo['label'], 'rows' => count($rows)],
        );

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([ExportController::class, 'sanitizeCsvCell'], $headers), ';');
            foreach (array_slice($rows, 0, ExportController::MAX_EXPORT_ROWS) as $row) {
                fputcsv($handle, array_map([ExportController::class, 'sanitizeCsvCell'], $row), ';');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvePeriodFromRequest(Request $request, AccountingService $accounting): array
    {
        return $accounting->resolvePeriod(
            period: $request->string('period', 'monthly')->trim()->toString(),
            year: $request->filled('year') ? $request->integer('year') : null,
            month: $request->filled('month') ? $request->integer('month') : null,
            quarter: $request->filled('quarter') ? $request->integer('quarter') : null,
            semester: $request->filled('semester') ? $request->integer('semester') : null,
            from: $request->filled('from') ? $request->string('from')->trim()->toString() : null,
            to: $request->filled('to') ? $request->string('to')->trim()->toString() : null,
        );
    }
}
