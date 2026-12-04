<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FormationEnrollmentResource;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class FormationEnrollmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $enrollments = $request->user()
            ->formationEnrollments()
            ->with('formation.module:id,name,slug,is_active')
            ->with([
                'payments' => fn ($query) => $query
                    ->select([
                        'id',
                        'formation_enrollment_id',
                        'amount',
                        'fee_amount',
                        'total_amount',
                        'currency',
                        'provider',
                        'provider_transaction_id',
                        'payer_phone',
                        'proof_path',
                        'status',
                        'paid_at',
                        'created_at',
                    ]),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return FormationEnrollmentResource::collection($enrollments);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'formation_id' => ['required', 'integer', 'exists:formations,id'],
        ], [
            'formation_id.required' => 'Sélectionnez une formation.',
            'formation_id.exists' => 'La formation sélectionnée est introuvable.',
        ]);

        $formationIsAvailable = Formation::query()
            ->whereKey($validated['formation_id'])
            ->where('is_active', true)
            ->whereHas('module', fn ($query) => $query->where('is_active', true))
            ->exists();

        if (! $formationIsAvailable) {
            throw ValidationException::withMessages([
                'formation_id' => 'Cette formation n’est plus disponible.',
            ]);
        }

        // Toute formation active du catalogue en ligne est validée automatiquement :
        // le client passe directement au paiement sans attendre l'admin.
        $enrollment = $request->user()->formationEnrollments()->firstOrCreate(
            ['formation_id' => $validated['formation_id']],
            ['status' => FormationEnrollment::STATUS_APPROVED],
        );

        if (! $enrollment->wasRecentlyCreated) {
            throw ValidationException::withMessages([
                'formation_id' => 'Vous êtes déjà inscrit à cette formation.',
            ]);
        }

        $enrollment->load(['formation.module:id,name,slug,is_active', 'payments']);

        return FormationEnrollmentResource::make($enrollment)
            ->response($request)
            ->setStatusCode(201);
    }
}
