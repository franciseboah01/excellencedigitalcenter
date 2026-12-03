<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use App\Services\ImageSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $payments = FormationPayment::query()
            ->where(function ($query) use ($userId): void {
                $query->where('user_id', $userId)
                    ->orWhereHas('formationEnrollment', fn ($q) => $q->where('user_id', $userId))
                    ->orWhereHas('serviceRequest', fn ($q) => $q->where('user_id', $userId));
            })
            ->with([
                'formationEnrollment.formation:id,title',
                'serviceRequest.service:id,title',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (FormationPayment $item): array => [
                'id' => $item->id,
                'target_type' => $item->formation_enrollment_id !== null ? 'formation' : 'service',
                'target_title' => $item->formationEnrollment?->formation?->title
                    ?? $item->serviceRequest?->service?->title
                    ?? 'Paiement EDC',
                'type' => $item->type,
                'amount' => $item->amount,
                'fee_amount' => $item->fee_amount,
                'total_amount' => $item->total_amount > 0 ? $item->total_amount : $item->amount,
                'currency' => $item->currency,
                'provider' => $item->provider,
                'status' => $item->status,
                'proof_url' => $item->proofUrl(),
                'client_note' => $item->client_note,
                'admin_note' => $item->admin_note,
                'created_at' => $item->created_at?->toIso8601String(),
                'paid_at' => $item->paid_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $payments]);
    }

    public function store(Request $request, ImageSanitizer $imageSanitizer): JsonResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', Rule::in(['formation', 'service'])],
            'target_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:5'],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:6144'],
            'client_note' => ['nullable', 'string', 'max:500'],
        ], [
            'target_type.required' => 'Précisez le type de paiement.',
            'amount.required' => 'Saisissez le montant à payer.',
            'amount.min' => 'Le montant doit être supérieur ou égal à 5 FCFA.',
            'proof.required' => 'Veuillez joindre la capture d’écran de preuve de paiement.',
            'proof.image' => 'La preuve doit être une image (JPG, PNG ou WebP).',
            'proof.max' => 'La capture d’écran ne doit pas dépasser 6 Mo.',
        ]);

        $netAmount = (int) $validated['amount'];
        $paymentSettings = AppSetting::paymentSettings();
        $amounts = AppSetting::calculatePaymentAmounts($netAmount, $paymentSettings['fee_percent']);

        $enrollmentId = null;
        $serviceRequestId = null;
        $paymentType = FormationPayment::TYPE_PARTIAL;

        if ($validated['target_type'] === 'formation') {
            $enrollment = FormationEnrollment::query()
                ->whereKey((int) $validated['target_id'])
                ->where('user_id', $request->user()->id)
                ->with(['formation', 'payments'])
                ->first();

            if ($enrollment === null) {
                return response()->json(['message' => 'Inscription introuvable.'], 404);
            }

            $summary = $enrollment->paymentSummary();
            if ($summary['remaining_amount'] <= 0) {
                return response()->json(['message' => 'Cette formation est déjà entièrement payée.'], 422);
            }

            if ($netAmount > $summary['remaining_amount']) {
                return response()->json([
                    'message' => 'Le montant dépasse le reste à payer ('.$summary['remaining_amount'].' FCFA).',
                ], 422);
            }

            $minAllowed = $summary['min_payment_amount'];
            if ($minAllowed !== null && $minAllowed > 0) {
                $effectiveMin = min($minAllowed, $summary['remaining_amount']);
                if ($netAmount < $effectiveMin) {
                    return response()->json([
                        'message' => 'Le montant minimum à payer pour cette formation est de '.number_format($effectiveMin, 0, ',', ' ').' FCFA.',
                    ], 422);
                }
            }

            $enrollmentId = $enrollment->id;
            $paymentType = $netAmount >= $summary['remaining_amount']
                ? FormationPayment::TYPE_TOTAL
                : FormationPayment::TYPE_PARTIAL;

            // Figer le prix remisé dès la soumission du 1er paiement pendant une promo.
            if ($enrollment->locked_price === null && ($summary['discount_percent'] ?? null) !== null) {
                $enrollment->forceFill([
                    'locked_price' => $summary['total_price'],
                    'applied_discount_percent' => $summary['discount_percent'],
                ])->save();
            }
        } else {
            $serviceRequest = ServiceRequest::query()
                ->whereKey((int) $validated['target_id'])
                ->where('user_id', $request->user()->id)
                ->with(['service', 'payments'])
                ->first();

            if ($serviceRequest === null) {
                return response()->json(['message' => 'Demande de service introuvable.'], 404);
            }

            $summary = $serviceRequest->paymentSummary();
            if ($summary['total_price'] === null || $summary['remaining_amount'] === null) {
                return response()->json([
                    'message' => 'Le tarif de ce service n’est pas encore défini par EDC. Patientez le temps que le devis soit fixé.',
                ], 422);
            }

            if ($summary['remaining_amount'] <= 0) {
                return response()->json(['message' => 'Cette demande de service est déjà entièrement payée.'], 422);
            }

            if ($netAmount > $summary['remaining_amount']) {
                return response()->json([
                    'message' => 'Le montant dépasse le reste à payer ('.number_format($summary['remaining_amount'], 0, ',', ' ').' FCFA).',
                ], 422);
            }

            $paymentType = $netAmount >= $summary['remaining_amount']
                ? FormationPayment::TYPE_TOTAL
                : FormationPayment::TYPE_PARTIAL;

            $serviceRequestId = $serviceRequest->id;

            // Figer le prix remisé dès le 1er paiement pendant une promo.
            if ($serviceRequest->applied_discount_percent === null && ($summary['discount_percent'] ?? null) !== null) {
                $serviceRequest->forceFill([
                    'quoted_price' => $summary['total_price'],
                    'applied_discount_percent' => $summary['discount_percent'],
                ])->save();
            }
        }

        $proofPath = $imageSanitizer->storeSanitizedImage($request->file('proof'), 'payment-proofs', 'local');

        $payment = FormationPayment::create([
            'user_id' => $request->user()->id,
            'formation_enrollment_id' => $enrollmentId,
            'service_request_id' => $serviceRequestId,
            'type' => $paymentType,
            'amount' => $amounts['net_amount'],
            'fee_amount' => $amounts['fee_amount'],
            'total_amount' => $amounts['total_amount'],
            'currency' => 'XOF',
            'provider' => $paymentSettings['provider_name'],
            'provider_transaction_id' => 'LINK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            'status' => FormationPayment::STATUS_PENDING,
            'proof_path' => $proofPath,
            'client_note' => filled($validated['client_note'] ?? null) ? trim((string) $validated['client_note']) : null,
        ]);

        return response()->json([
            'message' => 'Votre preuve de paiement a été envoyée. Elle sera vérifiée par l’administration.',
            'data' => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'fee_amount' => $payment->fee_amount,
                'total_amount' => $payment->total_amount,
                'status' => $payment->status,
                'proof_url' => $payment->proofUrl(),
            ],
        ], 201);
    }
}
