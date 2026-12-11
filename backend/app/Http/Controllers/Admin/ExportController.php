<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\VideoSession;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const DATASETS = [
        'clients' => 'Clients (Utilisateurs)',
        'admins' => 'Administrateurs & Formateurs',
        'payments' => 'Paiements (Formations & Services)',
        'accounting_ledger' => 'Comptabilité — Journal complet (Entrées, Sorties, Remboursements)',
        'accounting_summary' => 'Comptabilité — Bilan mensuel & Solde',
        'enrollments' => 'Inscriptions aux formations',
        'service_requests' => 'Demandes de services',
        'formations' => 'Catalogue Formations',
        'services' => 'Catalogue Services',
        'certificates' => 'Certificats délivrés',
        'video_sessions' => 'Visioconférences',
        'audit_logs' => 'Journal d’audit (Super Admin)',
    ];

    public const MAX_EXPORT_ROWS = 5000;

    /**
     * Section requise pour autoriser l'export de chaque jeu de données.
     *
     * @var array<string, string>
     */
    private const DATASET_REQUIRED_SECTION = [
        'clients' => 'users',
        'admins' => 'admins',
        'payments' => 'payments',
        'accounting_ledger' => 'accounting',
        'accounting_summary' => 'accounting',
        'enrollments' => 'formation_enrollments',
        'service_requests' => 'service_requests',
        'formations' => 'formations',
        'services' => 'services',
        'certificates' => 'quizzes',
        'video_sessions' => 'video_sessions',
        'audit_logs' => 'audit',
    ];

    public function index(Request $request): View
    {
        $datasets = $this->allowedDatasetsFor($request->user());

        return view('admin.exports.index', [
            'datasets' => $datasets,
            'formations' => Formation::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $allowedKeys = array_keys($this->allowedDatasetsFor($request->user()));

        $validated = $request->validate([
            'dataset' => ['required', Rule::in($allowedKeys)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'formation_id' => ['nullable', 'integer', 'exists:formations,id'],
            'status' => ['nullable', 'string', 'max:40'],
        ], [
            'dataset.required' => 'Sélectionnez le type de données à exporter.',
        ]);

        $dataset = $validated['dataset'];
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        $formationId = isset($validated['formation_id']) ? (int) $validated['formation_id'] : null;
        $status = trim((string) ($validated['status'] ?? ''));

        [$headers, $rows] = $this->buildDataset($dataset, $from, $to, $formationId, $status);
        $rows = array_slice($rows, 0, self::MAX_EXPORT_ROWS);

        AuditLog::record(
            $request,
            'export.downloaded',
            AuditLog::CATEGORY_OPERATION,
            'Export CSV : '.(self::DATASETS[$dataset] ?? $dataset).' ('.count($rows).' lignes).',
            null,
            ['dataset' => $dataset, 'rows' => count($rows)],
        );

        $filename = 'edc-'.$dataset.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            // UTF-8 BOM for clean accent display in Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map([self::class, 'sanitizeCsvCell'], $headers), ';');
            foreach ($rows as $row) {
                fputcsv($handle, array_map([self::class, 'sanitizeCsvCell'], $row), ';');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Neutralise les formules Excel/LibreOffice (CSV injection).
     */
    public static function sanitizeCsvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $firstChar = $str[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * @return array<string, string>
     */
    private function allowedDatasetsFor(User $user): array
    {
        $result = [];
        foreach (self::DATASETS as $key => $label) {
            $requiredSection = self::DATASET_REQUIRED_SECTION[$key] ?? 'exports';
            if ($user->isSuperAdmin() || $user->canAccessAdminSection($requiredSection)) {
                $result[$key] = $label;
            }
        }

        return $result;
    }

    /**
     * @return array{0: list<string>, 1: list<list<scalar|null>>}
     */
    private function buildDataset(
        string $dataset,
        ?string $from,
        ?string $to,
        ?int $formationId,
        string $status,
    ): array {
        return match ($dataset) {
            'clients' => [
                ['ID', 'Nom', 'E-mail', 'Téléphone', 'État', 'E-mail vérifié', 'Date inscription'],
                User::query()
                    ->where('role', User::ROLE_CLIENT)
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $u): array => [
                        $u->id,
                        $u->name,
                        $u->email,
                        $u->phone ?? '',
                        $u->is_active ? 'Actif' : 'Suspendu',
                        $u->email_verified_at ? 'Oui' : 'Non',
                        $u->created_at?->format('d/m/Y H:i') ?? '',
                    ])
                    ->all(),
            ],
            'admins' => [
                ['ID', 'Nom', 'E-mail', 'Rôle', 'État', 'Modules assignés', 'Créé le'],
                User::query()
                    ->whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_INSTRUCTOR])
                    ->with('assignedModules:id,name')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $u): array => [
                        $u->id,
                        $u->name,
                        $u->email,
                        $u->roleLabel(),
                        $u->is_active ? 'Actif' : 'Suspendu',
                        $u->assignedModules->pluck('name')->join(', '),
                        $u->created_at?->format('d/m/Y H:i') ?? '',
                    ])
                    ->all(),
            ],
            'payments' => [
                ['ID', 'Référence', 'Client', 'E-mail', 'Type', 'Cible', 'Montant EDC (FCFA)', 'Frais (FCFA)', 'Total payé (FCFA)', 'Statut', 'Date'],
                FormationPayment::query()
                    ->with(['user:id,name,email', 'formationEnrollment.formation:id,title', 'serviceRequest.service:id,title'])
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->when($status !== '', fn ($q) => $q->where('status', $status))
                    ->when($formationId !== null, fn ($q) => $q->whereHas('formationEnrollment', fn ($sub) => $sub->where('formation_id', $formationId)))
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(fn (FormationPayment $p): array => [
                        $p->id,
                        $p->provider_transaction_id ?? '',
                        $p->user?->name ?? '',
                        $p->user?->email ?? '',
                        $p->formation_enrollment_id !== null ? 'Formation' : 'Service',
                        $p->formationEnrollment?->formation?->title ?? $p->serviceRequest?->service?->title ?? '',
                        $p->amount,
                        $p->fee_amount,
                        $p->total_amount > 0 ? $p->total_amount : $p->amount,
                        $p->status,
                        $p->created_at?->format('d/m/Y H:i') ?? '',
                    ])
                    ->all(),
            ],
            'enrollments' => [
                ['ID', 'Client', 'E-mail', 'Formation', 'Module', 'Statut', 'Montant total', 'Payé', 'Reste', 'Date'],
                FormationEnrollment::query()
                    ->with(['user:id,name,email', 'formation.module:id,name', 'payments' => fn ($q) => $q->successful()])
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->when($formationId !== null, fn ($q) => $q->where('formation_id', $formationId))
                    ->when($status !== '', fn ($q) => $q->where('status', $status))
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(function (FormationEnrollment $e): array {
                        $summary = $e->paymentSummary();

                        return [
                            $e->id,
                            $e->user?->name ?? '',
                            $e->user?->email ?? '',
                            $e->formation?->title ?? '',
                            $e->formation?->module?->name ?? '',
                            $e->status,
                            $summary['total_price'],
                            $summary['paid_amount'],
                            $summary['remaining_amount'],
                            $e->created_at?->format('d/m/Y H:i') ?? '',
                        ];
                    })
                    ->all(),
            ],
            'service_requests' => [
                ['ID', 'Client', 'E-mail', 'Service', 'Tarif / Devis (FCFA)', 'Statut', 'Description', 'Date'],
                ServiceRequest::query()
                    ->with(['user:id,name,email', 'service:id,title,price'])
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->when($status !== '', fn ($q) => $q->where('status', $status))
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(fn (ServiceRequest $r): array => [
                        $r->id,
                        $r->user?->name ?? '',
                        $r->user?->email ?? '',
                        $r->service?->title ?? '',
                        $r->quoted_price ?? $r->service?->price ?? '',
                        $r->status,
                        $r->description,
                        $r->created_at?->format('d/m/Y H:i') ?? '',
                    ])
                    ->all(),
            ],
            'formations' => [
                ['ID', 'Titre', 'Module', 'Tarif (FCFA)', 'Minimum (FCFA)', 'Durée', 'État'],
                Formation::query()
                    ->with('module:id,name')
                    ->orderBy('title')
                    ->get()
                    ->map(fn (Formation $f): array => [
                        $f->id,
                        $f->title,
                        $f->module?->name ?? '',
                        $f->price,
                        $f->min_payment_amount ?? '',
                        $f->duration,
                        $f->is_active ? 'Actif' : 'Inactif',
                    ])
                    ->all(),
            ],
            'services' => [
                ['ID', 'Titre', 'Catégorie', 'Tarif (FCFA)', 'État'],
                Service::query()
                    ->with('category:id,name')
                    ->orderBy('title')
                    ->get()
                    ->map(fn (Service $s): array => [
                        $s->id,
                        $s->title,
                        $s->category?->name ?? '',
                        $s->price ?? 'Sur devis',
                        $s->is_active ? 'Actif' : 'Inactif',
                    ])
                    ->all(),
            ],
            'certificates' => [
                ['Code', 'Apprenant', 'E-mail', 'Formation', 'Score (%)', 'Délivré le'],
                Certificate::query()
                    ->with(['user:id,name,email', 'formation:id,title', 'quizAttempt:id,score'])
                    ->when($from, fn ($q) => $q->whereDate('issued_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('issued_at', '<=', $to))
                    ->when($formationId !== null, fn ($q) => $q->where('formation_id', $formationId))
                    ->orderByDesc('issued_at')
                    ->get()
                    ->map(fn (Certificate $c): array => [
                        $c->certificate_code,
                        $c->user?->name ?? '',
                        $c->user?->email ?? '',
                        $c->formation?->title ?? '',
                        $c->quizAttempt?->score ?? '',
                        $c->issued_at?->format('d/m/Y H:i') ?? '',
                    ])
                    ->all(),
            ],
            'video_sessions' => [
                ['ID', 'Formation', 'Titre', 'Plateforme', 'Date & heure', 'Durée (min)', 'Lien', 'État'],
                VideoSession::query()
                    ->with('formation:id,title')
                    ->when($formationId !== null, fn ($q) => $q->where('formation_id', $formationId))
                    ->orderByDesc('scheduled_at')
                    ->get()
                    ->map(fn (VideoSession $v): array => [
                        $v->id,
                        $v->formation?->title ?? '',
                        $v->title,
                        $v->platformLabel(),
                        $v->scheduled_at?->format('d/m/Y H:i') ?? '',
                        $v->duration_minutes,
                        $v->meeting_url,
                        $v->is_active ? 'Active' : 'Inactive',
                    ])
                    ->all(),
            ],
            'accounting_ledger' => $this->buildAccountingLedgerDataset($from, $to),
            'accounting_summary' => $this->buildAccountingSummaryDataset($from, $to),
            'audit_logs' => [
                ['Date', 'Acteur', 'Rôle', 'Catégorie', 'Action', 'Description', 'IP'],
                AuditLog::query()
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->orderByDesc('created_at')
                    ->limit(2000)
                    ->get()
                    ->map(fn (AuditLog $l): array => [
                        $l->created_at?->format('d/m/Y H:i:s') ?? '',
                        $l->actor_name,
                        $l->actor_role,
                        $l->category,
                        $l->action,
                        $l->description,
                        $l->ip_address ?? '',
                    ])
                    ->all(),
            ],
            default => [[], []],
        };
    }

    /**
     * @return array{0: list<string>, 1: list<list<scalar|null>>}
     */
    private function buildAccountingLedgerDataset(?string $from, ?string $to): array
    {
        $accounting = app(AccountingService::class);
        $periodInfo = ($from || $to)
            ? $accounting->resolvePeriod('custom', from: $from, to: $to)
            : $accounting->resolvePeriod('annual', year: (int) now()->year);
        $report = $accounting->buildReport($periodInfo['start'], $periodInfo['end'], $periodInfo['label']);

        return [
            ['Date', 'Type', 'Libellé', 'Client / Catégorie', 'Moyen', 'Référence', 'Entrée (FCFA)', 'Sortie (FCFA)', 'Frais (FCFA)', 'Notes'],
            array_map(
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
            ),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<list<scalar|null>>}
     */
    private function buildAccountingSummaryDataset(?string $from, ?string $to): array
    {
        $accounting = app(AccountingService::class);
        $periodInfo = ($from || $to)
            ? $accounting->resolvePeriod('custom', from: $from, to: $to)
            : $accounting->resolvePeriod('annual', year: (int) now()->year);
        $report = $accounting->buildReport($periodInfo['start'], $periodInfo['end'], $periodInfo['label']);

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

        return [
            [
                'Mois',
                'Entrées Formations (FCFA)',
                'Entrées Services (FCFA)',
                'Entrées Manuelles (FCFA)',
                'Total Entrées (FCFA)',
                'Dépenses / Sorties (FCFA)',
                'Remboursements (FCFA)',
                'Total Sorties (FCFA)',
                'Solde Net Mois (FCFA)',
                'Solde Cumulé (FCFA)',
            ],
            $rows,
        ];
    }
}
