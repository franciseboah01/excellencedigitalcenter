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
            ->where(function ($query): void {
                $query->where('provider', '!=', 'chariow')
                    ->orWhereNull('provider')
                    ->orWhere('status', '!=', FormationPayment::STATUS_PENDING);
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
                'payer_phone' => $item->payer_phone,
                'status' => $item->status,
                'proof_url' => $item->proofUrl(),
                'receipt_url' => $item->receiptUrl(),
                'receipt_number' => $item->status === FormationPayment::STATUS_PAID ? $item->receiptNumber() : null,
                'has_proof' => is_string($item->proof_path) && trim($item->proof_path) !== '',
                'client_note' => $item->client_note,
                'admin_note' => $item->admin_note,
                'created_at' => $item->created_at?->toIso8601String(),
                'paid_at' => $item->paid_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $payments]);
    }

    /**
     * Enregistre une intention de paiement (sans preuve encore) au moment de la redirection vers Wave.
     */
    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', Rule::in(['formation', 'service'])],
            'target_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:5'],
            'payer_phone' => ['required', 'string', 'min:8', 'max:40'],
            'client_note' => ['nullable', 'string', 'max:500'],
        ], [
            'target_type.required' => 'Précisez le type de paiement.',
            'amount.required' => 'Saisissez le montant à payer.',
            'amount.min' => 'Le montant doit être supérieur ou égal à 5 FCFA.',
            'payer_phone.required' => 'Indiquez le numéro de téléphone Wave utilisé pour le paiement.',
            'payer_phone.min' => 'Le numéro de téléphone Wave est trop court.',
            'payer_phone.max' => 'Le numéro de téléphone Wave est trop long.',
        ]);

        $netAmount = (int) $validated['amount'];
        $resolved = $this->resolveAndValidateTarget(
            $request,
            $validated['target_type'],
            (int) $validated['target_id'],
            $netAmount,
            reusingUnprovenPending: true,
        );
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }

        $paymentSettings = AppSetting::paymentSettings();
        $amounts = AppSetting::calculatePaymentAmounts($netAmount, $paymentSettings['fee_percent']);
        $payerPhone = trim((string) $validated['payer_phone']);
        $clientNote = filled($validated['client_note'] ?? null) ? trim((string) $validated['client_note']) : null;

        // Réutiliser un éventuel paiement en attente sans preuve pour la même cible afin d'éviter les doublons.
        $existingPending = FormationPayment::query()
            ->where('user_id', $request->user()->id)
            ->where('status', FormationPayment::STATUS_PENDING)
            ->whereNull('proof_path')
            ->when(
                $resolved['enrollment_id'] !== null,
                fn ($q) => $q->where('formation_enrollment_id', $resolved['enrollment_id']),
                fn ($q) => $q->where('service_request_id', $resolved['service_request_id']),
            )
            ->orderByDesc('id')
            ->first();

        if ($existingPending !== null) {
            $transactionId = (is_string($existingPending->provider_transaction_id) && trim($existingPending->provider_transaction_id) !== '')
                ? $existingPending->provider_transaction_id
                : 'LINK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));

            $existingPending->update([
                'type' => $resolved['payment_type'],
                'amount' => $amounts['net_amount'],
                'fee_amount' => $amounts['fee_amount'],
                'total_amount' => $amounts['total_amount'],
                'currency' => $existingPending->currency ?: 'XOF',
                'provider' => $paymentSettings['provider_name'],
                'provider_transaction_id' => $transactionId,
                'payer_phone' => $payerPhone,
                'client_note' => $clientNote ?? $existingPending->client_note,
            ]);
            $payment = $existingPending->fresh();
        } else {
            $payment = FormationPayment::create([
                'user_id' => $request->user()->id,
                'formation_enrollment_id' => $resolved['enrollment_id'],
                'service_request_id' => $resolved['service_request_id'],
                'type' => $resolved['payment_type'],
                'amount' => $amounts['net_amount'],
                'fee_amount' => $amounts['fee_amount'],
                'total_amount' => $amounts['total_amount'],
                'currency' => 'XOF',
                'provider' => $paymentSettings['provider_name'],
                'provider_transaction_id' => 'LINK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'payer_phone' => $payerPhone,
                'status' => FormationPayment::STATUS_PENDING,
                'proof_path' => null,
                'client_note' => $clientNote,
            ]);
        }

        return response()->json([
            'message' => 'Paiement enregistré. Effectuez le transfert sur '.$paymentSettings['provider_name'].' puis revenez envoyer la capture.',
            'data' => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'fee_amount' => $payment->fee_amount,
                'total_amount' => $payment->total_amount,
                'payer_phone' => $payment->payer_phone,
                'status' => $payment->status,
                'has_proof' => false,
                'created_at' => $payment->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Attache une capture d'écran de preuve à un paiement déjà initié en attente.
     */
    public function attachProof(Request $request, FormationPayment $payment, ImageSanitizer $imageSanitizer): JsonResponse
    {
        $userId = $request->user()->id;
        $ownsPayment = $payment->user_id === $userId
            || $payment->formationEnrollment?->user_id === $userId
            || $payment->serviceRequest?->user_id === $userId;

        if (! $ownsPayment) {
            return response()->json(['message' => 'Paiement introuvable.'], 404);
        }

        if ($payment->status !== FormationPayment::STATUS_PENDING) {
            return response()->json(['message' => 'Ce paiement a déjà été traité.'], 422);
        }

        $validated = $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:6144'],
            'client_note' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.required' => 'Veuillez joindre la capture d’écran de preuve de paiement.',
            'proof.image' => 'La preuve doit être une image (JPG, PNG ou WebP).',
            'proof.max' => 'La capture d’écran ne doit pas dépasser 6 Mo.',
        ]);

        $proofPath = $imageSanitizer->storeSanitizedImage($request->file('proof'), 'payment-proofs', 'local');

        $payment->update([
            'proof_path' => $proofPath,
            'client_note' => filled($validated['client_note'] ?? null)
                ? trim((string) $validated['client_note'])
                : $payment->client_note,
        ]);

        return response()->json([
            'message' => 'Votre preuve de paiement a été envoyée. Elle sera vérifiée par l’administration.',
            'data' => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'fee_amount' => $payment->fee_amount,
                'total_amount' => $payment->total_amount,
                'payer_phone' => $payment->payer_phone,
                'status' => $payment->status,
                'proof_url' => $payment->proofUrl(),
                'has_proof' => true,
            ],
        ]);
    }

    /**
     * Annule une intention de paiement en attente sans preuve pour permettre de modifier le montant ou changer de moyen.
     */
    public function cancelPending(Request $request, FormationPayment $payment): JsonResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Paiement introuvable.',
            ], 404);
        }

        if ($payment->status !== FormationPayment::STATUS_PENDING || filled($payment->proof_path)) {
            return response()->json([
                'message' => 'Seule une tentative de paiement sans preuve encore envoyée peut être annulée.',
            ], 422);
        }

        $payment->delete();

        return response()->json([
            'message' => 'Tentative de paiement annulée. Vous pouvez choisir un autre montant ou moyen de paiement.',
        ]);
    }

    public function store(Request $request, ImageSanitizer $imageSanitizer): JsonResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', Rule::in(['formation', 'service'])],
            'target_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:5'],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:6144'],
            'payer_phone' => ['nullable', 'string', 'max:40'],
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
        $resolved = $this->resolveAndValidateTarget(
            $request,
            $validated['target_type'],
            (int) $validated['target_id'],
            $netAmount,
            reusingUnprovenPending: false,
        );
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }

        $paymentSettings = AppSetting::paymentSettings();
        $amounts = AppSetting::calculatePaymentAmounts($netAmount, $paymentSettings['fee_percent']);
        $proofPath = $imageSanitizer->storeSanitizedImage($request->file('proof'), 'payment-proofs', 'local');

        $payment = FormationPayment::create([
            'user_id' => $request->user()->id,
            'formation_enrollment_id' => $resolved['enrollment_id'],
            'service_request_id' => $resolved['service_request_id'],
            'type' => $resolved['payment_type'],
            'amount' => $amounts['net_amount'],
            'fee_amount' => $amounts['fee_amount'],
            'total_amount' => $amounts['total_amount'],
            'currency' => 'XOF',
            'provider' => $paymentSettings['provider_name'],
            'provider_transaction_id' => 'LINK-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            'payer_phone' => filled($validated['payer_phone'] ?? null) ? trim((string) $validated['payer_phone']) : null,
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
                'payer_phone' => $payment->payer_phone,
                'status' => $payment->status,
                'proof_url' => $payment->proofUrl(),
            ],
        ], 201);
    }

    /**
     * @return array{enrollment_id: ?int, service_request_id: ?int, payment_type: string}|JsonResponse
     */
    private function resolveAndValidateTarget(
        Request $request,
        string $targetType,
        int $targetId,
        int $netAmount,
        bool $reusingUnprovenPending = false,
    ): array|JsonResponse {
        if ($targetType === 'formation') {
            $enrollment = FormationEnrollment::query()
                ->whereKey($targetId)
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

            $pendingBlocked = $reusingUnprovenPending
                ? (int) $enrollment->payments
                    ->filter(fn (FormationPayment $p): bool => $p->status === FormationPayment::STATUS_PENDING && filled($p->proof_path))
                    ->sum('amount')
                : (int) $summary['pending_amount'];
            $maxPayable = max(0, $summary['remaining_amount'] - $pendingBlocked);

            if ($maxPayable <= 0) {
                return response()->json([
                    'message' => 'Un paiement couvrant la totalité du solde est déjà en attente de validation.',
                ], 422);
            }

            if ($netAmount > $maxPayable) {
                return response()->json([
                    'message' => $pendingBlocked > 0
                        ? 'Vous avez déjà '.number_format($pendingBlocked, 0, ',', ' ').' FCFA en attente de validation. Le solde maximum à payer est de '.number_format($maxPayable, 0, ',', ' ').' FCFA.'
                        : 'Le montant dépasse le reste à payer ('.$maxPayable.' FCFA).',
                ], 422);
            }

            $minAllowed = $summary['min_payment_amount'];
            if ($minAllowed !== null && $minAllowed > 0) {
                $effectiveMin = min($minAllowed, $maxPayable);
                if ($netAmount < $effectiveMin) {
                    return response()->json([
                        'message' => 'Le montant minimum à payer pour cette formation est de '.number_format($effectiveMin, 0, ',', ' ').' FCFA.',
                    ], 422);
                }
            }

            $paymentType = $netAmount >= $maxPayable
                ? FormationPayment::TYPE_TOTAL
                : FormationPayment::TYPE_PARTIAL;

            // Figer le prix remisé dès le 1er paiement pendant une promo.
            if ($enrollment->locked_price === null && ($summary['discount_percent'] ?? null) !== null) {
                $enrollment->forceFill([
                    'locked_price' => $summary['total_price'],
                    'applied_discount_percent' => $summary['discount_percent'],
                ])->save();
            }

            return [
                'enrollment_id' => $enrollment->id,
                'service_request_id' => null,
                'payment_type' => $paymentType,
            ];
        }

        $serviceRequest = ServiceRequest::query()
            ->whereKey($targetId)
            ->where('user_id', $request->user()->id)
            ->with(['service', 'payments'])
            ->first();

        if ($serviceRequest === null) {
            return response()->json(['message' => 'Demande de service introuvable.'], 404);
        }

        if ($serviceRequest->status === ServiceRequest::STATUS_CANCELLED) {
            return response()->json([
                'message' => 'Cette demande de service a été annulée et ne peut plus être payée.',
            ], 422);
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

        $pendingBlocked = $reusingUnprovenPending
            ? (int) $serviceRequest->payments
                ->filter(fn (FormationPayment $p): bool => $p->status === FormationPayment::STATUS_PENDING && filled($p->proof_path))
                ->sum('amount')
            : (int) $summary['pending_amount'];
        $maxPayable = max(0, $summary['remaining_amount'] - $pendingBlocked);

        if ($maxPayable <= 0) {
            return response()->json([
                'message' => 'Un paiement couvrant la totalité du solde est déjà en attente de validation.',
            ], 422);
        }

        if ($netAmount > $maxPayable) {
            return response()->json([
                'message' => $pendingBlocked > 0
                    ? 'Vous avez déjà '.number_format($pendingBlocked, 0, ',', ' ').' FCFA en attente de validation. Le solde maximum à payer est de '.number_format($maxPayable, 0, ',', ' ').' FCFA.'
                    : 'Le montant dépasse le reste à payer ('.number_format($maxPayable, 0, ',', ' ').' FCFA).',
            ], 422);
        }

        $paymentType = $netAmount >= $maxPayable
            ? FormationPayment::TYPE_TOTAL
            : FormationPayment::TYPE_PARTIAL;

        // Figer le prix remisé dès le 1er paiement pendant une promo.
        if ($serviceRequest->applied_discount_percent === null && ($summary['discount_percent'] ?? null) !== null) {
            $serviceRequest->forceFill([
                'quoted_price' => $summary['total_price'],
                'applied_discount_percent' => $summary['discount_percent'],
            ])->save();
        }

        return [
            'enrollment_id' => null,
            'service_request_id' => $serviceRequest->id,
            'payment_type' => $paymentType,
        ];
    }
}
