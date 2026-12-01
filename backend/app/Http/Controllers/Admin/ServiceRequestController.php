<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function index(): View
    {
        return view('admin.operations.index', [
            'title' => 'Demandes de services',
            'items' => ServiceRequest::query()
                ->with(['user:id,name,email', 'service:id,title'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'statusOptions' => self::STATUS_LABELS,
            'allowedTransitions' => self::ALLOWED_TRANSITIONS,
            'statusRoute' => 'admin.service-requests.status',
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

        $serviceRequest->update($validated);
        $serviceRequest->loadMissing(['user', 'service']);

        $statusLabel = self::STATUS_LABELS[$serviceRequest->status] ?? $serviceRequest->status;
        $serviceTitle = $serviceRequest->service?->title ?? 'votre service';
        if ($serviceRequest->user !== null) {
            $dispatcher->notifyUser(
                $serviceRequest->user,
                'Demande de service mise à jour',
                "Votre demande pour « {$serviceTitle} » est désormais : {$statusLabel}.",
                'demande',
            );
        }

        return back()->with('success', 'Le statut de la demande a été mis à jour.');
    }
}
