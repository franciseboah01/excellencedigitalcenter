<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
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
            'statusOptions' => [
                ServiceRequest::STATUS_PENDING => 'En attente',
                ServiceRequest::STATUS_IN_PROGRESS => 'En cours',
                ServiceRequest::STATUS_COMPLETED => 'Terminée',
                ServiceRequest::STATUS_CANCELLED => 'Annulée',
            ],
            'statusRoute' => 'admin.service-requests.status',
            'type' => 'service-request',
        ]);
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ServiceRequest::STATUS_PENDING,
                    ServiceRequest::STATUS_IN_PROGRESS,
                    ServiceRequest::STATUS_COMPLETED,
                    ServiceRequest::STATUS_CANCELLED,
                ]),
            ],
        ]);

        $serviceRequest->update($validated);

        return back()->with('success', 'Le statut de la demande a été mis à jour.');
    }
}
