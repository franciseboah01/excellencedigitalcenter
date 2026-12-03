<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        ServiceRequest::STATUS_PENDING => 'En attente',
        ServiceRequest::STATUS_IN_PROGRESS => 'En cours',
        ServiceRequest::STATUS_COMPLETED => 'Terminée',
        ServiceRequest::STATUS_CANCELLED => 'Annulée',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        ServiceRequest::STATUS_PENDING => [
            ServiceRequest::STATUS_IN_PROGRESS,
            ServiceRequest::STATUS_COMPLETED,
            ServiceRequest::STATUS_CANCELLED,
        ],
        ServiceRequest::STATUS_IN_PROGRESS => [
            ServiceRequest::STATUS_COMPLETED,
            ServiceRequest::STATUS_CANCELLED,
        ],
        ServiceRequest::STATUS_COMPLETED => [],
        ServiceRequest::STATUS_CANCELLED => [],
    ];

    public function index(Request $request): View
    {
        $selectedEntityId = $request->integer('entity_id') ?: null;
        $selectedStatus = $request->string('status')->trim()->toString();

        return view('admin.operations.index', [
            'title' => 'Demandes de services',
            'items' => ServiceRequest::query()
                ->with(['user:id,name,email', 'service:id,title,price'])
                ->when($selectedEntityId !== null, fn ($q) => $q->where('service_id', $selectedEntityId))
                ->when($selectedStatus !== '', fn ($q) => $q->where('status', $selectedStatus))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'statusOptions' => self::STATUS_LABELS,
            'allowedTransitions' => self::ALLOWED_TRANSITIONS,
            'statusRoute' => 'admin.service-requests.status',
            'bulkRoute' => 'admin.service-requests.bulk-status',
            'indexRoute' => 'admin.service-requests.index',
            'entityLabel' => 'Service',
            'entities' => Service::query()->orderBy('title')->get(['id', 'title']),
            'selectedEntityId' => $selectedEntityId,
            'selectedStatus' => $selectedStatus,
            'bulkTargetStatuses' => [
                ServiceRequest::STATUS_IN_PROGRESS => 'Passer « En cours » en masse',
                ServiceRequest::STATUS_COMPLETED => 'Marquer « Terminée » en masse',
                ServiceRequest::STATUS_CANCELLED => 'Annuler en masse',
            ],
            'type' => 'service-request',
        ]);
    }

    public function updateStatus(
        Request $request,
        ServiceRequest $serviceRequest,
        NotificationDispatcher $dispatcher,
    ): RedirectResponse {
        $allowed = self::ALLOWED_TRANSITIONS[$serviceRequest->status] ?? [];

        if ($allowed === []) {
            return back()->withErrors([
                'status' => 'Cette demande a déjà un statut final et ne peut plus être modifiée.',
            ]);
        }

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in($allowed),
            ],
        ], [
            'status.required' => 'Sélectionnez un nouveau statut.',
            'status.in' => 'Cette transition de statut n’est pas autorisée.',
        ]);

        $this->applyStatus($serviceRequest, $validated['status'], $dispatcher);

        AuditLog::record(
            $request,
            'service_request.status_changed',
            AuditLog::CATEGORY_OPERATION,
            "Demande #{$serviceRequest->id} passée au statut « ".(self::STATUS_LABELS[$validated['status']] ?? $validated['status']).' ».',
            $serviceRequest,
        );

        return back()->with('success', 'Le statut de la demande a été mis à jour.');
    }

    public function updateQuote(
        Request $request,
        ServiceRequest $serviceRequest,
        NotificationDispatcher $dispatcher,
    ): RedirectResponse {
        $validated = $request->validate([
            'quoted_price' => ['required', 'integer', 'min:5'],
        ], [
            'quoted_price.required' => 'Saisissez le montant du service en FCFA.',
            'quoted_price.integer' => 'Le montant doit être un nombre entier.',
            'quoted_price.min' => 'Le montant doit être supérieur ou égal à 5 FCFA.',
        ]);

        $serviceRequest->update([
            'quoted_price' => (int) $validated['quoted_price'],
        ]);
        $serviceRequest->loadMissing(['user', 'service']);

        $serviceTitle = $serviceRequest->service?->title ?? 'votre service';
        $formatted = number_format((int) $validated['quoted_price'], 0, ',', ' ');
        if ($serviceRequest->user !== null) {
            $dispatcher->notifyUser(
                $serviceRequest->user,
                'Tarif de votre service fixé',
                "Le montant pour « {$serviceTitle} » a été fixé à {$formatted} FCFA. Vous pouvez désormais procéder au paiement.",
                'demande',
            );
        }

        AuditLog::record(
            $request,
            'service_request.quote_updated',
            AuditLog::CATEGORY_OPERATION,
            "Montant de la demande #{$serviceRequest->id} (« {$serviceTitle} ») fixé à {$formatted} FCFA.",
            $serviceRequest,
        );

        return back()->with('success', 'Le montant du service a été enregistré.');
    }

    public function bulkUpdateStatus(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $validated = $request->validate([
            'target_status' => [
                'required',
                Rule::in([
                    ServiceRequest::STATUS_IN_PROGRESS,
                    ServiceRequest::STATUS_COMPLETED,
                    ServiceRequest::STATUS_CANCELLED,
                ]),
            ],
            'entity_id' => ['nullable', 'integer', 'exists:services,id'],
            'current_status' => ['nullable', 'string'],
        ], [
            'target_status.required' => 'Choisissez une action de mise à jour en masse.',
        ]);

        $targetStatus = $validated['target_status'];
        $eligibleCurrentStatuses = match ($targetStatus) {
            ServiceRequest::STATUS_IN_PROGRESS => [ServiceRequest::STATUS_PENDING],
            default => [ServiceRequest::STATUS_PENDING, ServiceRequest::STATUS_IN_PROGRESS],
        };

        $filterStatus = $validated['current_status'] ?? '';
        if ($filterStatus !== '' && in_array($filterStatus, $eligibleCurrentStatuses, true)) {
            $eligibleCurrentStatuses = [$filterStatus];
        } elseif ($filterStatus !== '') {
            return back()->withErrors([
                'bulk' => 'Aucune demande ne peut effectuer cette transition depuis le statut filtré.',
            ]);
        }

        $requests = ServiceRequest::query()
            ->whereIn('status', $eligibleCurrentStatuses)
            ->when(filled($validated['entity_id'] ?? null), fn ($q) => $q->where('service_id', (int) $validated['entity_id']))
            ->with(['user', 'service'])
            ->get();

        if ($requests->isEmpty()) {
            return back()->withErrors([
                'bulk' => 'Aucune demande éligible ne correspond à ce filtre.',
            ]);
        }

        foreach ($requests as $item) {
            $this->applyStatus($item, $targetStatus, $dispatcher);
        }

        $count = $requests->count();

        AuditLog::record(
            $request,
            'service_request.bulk_status',
            AuditLog::CATEGORY_OPERATION,
            "Mise à jour en masse de {$count} demande(s) vers « ".(self::STATUS_LABELS[$targetStatus] ?? $targetStatus).' ».',
            null,
            ['count' => $count, 'target_status' => $targetStatus],
        );

        return back()->with('success', "{$count} demande(s) mise(s) à jour en masse.");
    }

    private function applyStatus(
        ServiceRequest $serviceRequest,
        string $status,
        NotificationDispatcher $dispatcher,
    ): void {
        $serviceRequest->update(['status' => $status]);
        $serviceRequest->loadMissing(['user', 'service']);

        $statusLabel = self::STATUS_LABELS[$status] ?? $status;
        $serviceTitle = $serviceRequest->service?->title ?? 'votre service';
        if ($serviceRequest->user !== null) {
            $dispatcher->notifyUser(
                $serviceRequest->user,
                'Demande de service mise à jour',
                "Votre demande pour « {$serviceTitle} » est désormais : {$statusLabel}.",
                'demande',
            );
        }
    }
}
