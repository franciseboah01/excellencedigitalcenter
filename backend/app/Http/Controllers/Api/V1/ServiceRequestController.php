<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceRequestResource;
use App\Models\AuditLog;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Services\ImageSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class ServiceRequestController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $serviceRequests = $request->user()
            ->serviceRequests()
            ->where('status', '!=', ServiceRequest::STATUS_CANCELLED)
            ->with([
                'service:id,title,slug,price',
                'payments',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return ServiceRequestResource::collection($serviceRequests);
    }

    public function store(Request $request, ImageSanitizer $imageSanitizer): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf', 'max:8192'],
        ], [
            'service_id.required' => 'Sélectionnez un service.',
            'service_id.exists' => 'Le service sélectionné est introuvable.',
            'description.required' => 'Décrivez votre besoin.',
            'description.min' => 'La description doit contenir au moins 10 caractères.',
            'description.max' => 'La description ne peut pas dépasser 5 000 caractères.',
            'attachment.file' => 'La pièce jointe est invalide.',
            'attachment.mimes' => 'La pièce jointe doit être une image (JPG, PNG, WebP) ou un PDF.',
            'attachment.max' => 'La pièce jointe ne doit pas dépasser 8 Mo.',
        ]);

        $service = Service::query()
            ->whereKey($validated['service_id'])
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->first(['id', 'price']);

        if ($service === null) {
            throw ValidationException::withMessages([
                'service_id' => 'Ce service n’est plus disponible.',
            ]);
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $mime = (string) $file->getMimeType();
            $attachmentPath = str_starts_with($mime, 'image/')
                ? $imageSanitizer->storeSanitizedImage($file, 'service-request-attachments', 'local')
                : $file->store('service-request-attachments', 'local');
            $attachmentName = $file->getClientOriginalName();
        }

        $serviceRequest = $request->user()->serviceRequests()->create([
            'service_id' => $validated['service_id'],
            'description' => $validated['description'],
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'quoted_price' => ($service->price !== null && $service->price > 0) ? $service->price : null,
            'status' => ServiceRequest::STATUS_PENDING,
        ]);

        $serviceRequest->load('service:id,title,slug,price');

        return ServiceRequestResource::make($serviceRequest)
            ->response($request)
            ->setStatusCode(201);
    }

    public function destroy(Request $request, ServiceRequest $serviceRequest): JsonResponse
    {
        if ($serviceRequest->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Demande de service introuvable.',
            ], 404);
        }

        if (! $serviceRequest->canBeCancelled()) {
            return response()->json([
                'message' => 'Impossible d’annuler cette demande : un paiement est déjà validé ou en cours de vérification, ou la demande est terminée.',
            ], 422);
        }

        $serviceRequest->loadMissing('service:id,title');
        $requestId = $serviceRequest->id;
        $serviceTitle = $serviceRequest->service?->title ?? 'service';

        $serviceRequest->cancelAndDelete();

        AuditLog::record(
            $request,
            'service_request.cancelled_by_client',
            AuditLog::CATEGORY_OPERATION,
            "Demande de service non payée #{$requestId} (« {$serviceTitle} ») annulée par le client.",
        );

        return response()->json([
            'message' => 'Votre demande de service a été annulée.',
        ]);
    }
}
