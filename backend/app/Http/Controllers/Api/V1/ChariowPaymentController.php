<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\CertificateAutoIssuer;
use App\Services\ChariowClient;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ChariowPaymentController extends Controller
{
    public function __construct(
        private readonly ChariowClient $chariow,
    ) {}

    /**
     * Initie un paiement Chariow :
     * - Mode "fixed" (POST /v1/checkout) si paiement intégral sur une formation ayant un chariow_product_id ;
     * - Mode "flexible" (lien produit Prix libre Chariow) pour les paiements partiels ou services.
     */
    public function initiate(Request $request): JsonResponse
    {
        $paymentSettings = AppSetting::paymentSettings();
        if (! $paymentSettings['chariow_enabled']) {
            return response()->json([
                'message' => 'Le paiement en ligne Chariow n’est pas activé actuellement.',
            ], 422);
        }

        $validated = $request->validate([
            'target_type' => ['required', Rule::in(['formation', 'service'])],
            'target_id' => ['required', 'integer', 'min:1'],
            'mode' => ['nullable', Rule::in(['auto', 'fixed', 'flexible'])],
            'amount' => ['nullable', 'integer', 'min:5'],
        ]);

        $user = $request->user();
        $targetType = $validated['target_type'];
        $targetId = (int) $validated['target_id'];
        $requestedMode = (string) ($validated['mode'] ?? 'auto');

        $enrollment = null;
        $serviceRequest = null;
        $formation = null;
        $remainingAmount = null;
        $minPaymentAmount = null;

        if ($targetType === 'formation') {
            $enrollment = $user->formationEnrollments()
                ->whereKey($targetId)
                ->with('formation.module:id,name')
                ->first();

            if ($enrollment === null || $enrollment->formation === null) {
                return response()->json([
                    'message' => 'Inscription à la formation introuvable.',
                ], 404);
            }

            if ($enrollment->status === FormationEnrollment::STATUS_REJECTED) {
                return response()->json([
                    'message' => 'Cette inscription a été refusée et ne peut pas être payée.',
                ], 422);
            }

            $summary = $enrollment->paymentSummary();
            if ($summary['is_fully_paid']) {
                return response()->json([
                    'message' => 'Cette formation est déjà intégralement payée.',
                ], 422);
            }

            $formation = $enrollment->formation;
            $remainingAmount = (int) ($summary['payable_amount'] ?? $summary['remaining_amount'] ?? $formation->price);
            if ($remainingAmount <= 0) {
                return response()->json([
                    'message' => 'Un paiement couvrant le solde restant est déjà en cours de vérification.',
                ], 422);
            }
            $minPaymentAmount = $formation->min_payment_amount;
        } else {
            $serviceRequest = $user->serviceRequests()
                ->whereKey($targetId)
                ->with('service:id,title,price')
                ->first();

            if ($serviceRequest === null) {
                return response()->json([
                    'message' => 'Demande de service introuvable.',
                ], 404);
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

            if ($summary['is_fully_paid']) {
                return response()->json([
                    'message' => 'Cette demande de service est déjà intégralement payée.',
                ], 422);
            }

            $remainingAmount = (int) ($summary['payable_amount'] ?? $summary['remaining_amount']);
            if ($remainingAmount <= 0) {
                return response()->json([
                    'message' => 'Un paiement couvrant le solde restant est déjà en cours de vérification.',
                ], 422);
            }
        }

        $requestedAmount = isset($validated['amount']) ? (int) $validated['amount'] : $remainingAmount;
        if ($requestedAmount !== null && $remainingAmount !== null && $requestedAmount > $remainingAmount) {
            return response()->json([
                'message' => "Le montant ne peut pas dépasser le solde restant ({$remainingAmount} FCFA).",
            ], 422);
        }

        $isPartialRequested = $remainingAmount !== null
            && $requestedAmount !== null
            && $requestedAmount < $remainingAmount;

        if ($isPartialRequested && $minPaymentAmount !== null && $minPaymentAmount > 0 && $requestedAmount < $minPaymentAmount) {
            return response()->json([
                'message' => "Le montant minimum pour un paiement partiel est de {$minPaymentAmount} FCFA.",
            ], 422);
        }

        $chariowMinAmount = (int) ($paymentSettings['chariow_min_amount'] ?? 0);
        if ($chariowMinAmount > 0 && $requestedAmount !== null && $requestedAmount < $chariowMinAmount) {
            $providerLabel = $paymentSettings['provider_name'] ?: 'Wave';

            return response()->json([
                'message' => "Le paiement Chariow est disponible à partir de {$chariowMinAmount} FCFA. Utilisez {$providerLabel} pour ce montant.",
            ], 422);
        }

        $hasFixedProduct = $formation !== null
            && is_string($formation->chariow_product_id)
            && trim($formation->chariow_product_id) !== ''
            && $this->chariow->isApiConfigured();

        $flexibleUrl = $paymentSettings['chariow_flexible_url'];

        $useFixedApi = $requestedMode === 'fixed'
            || ($requestedMode === 'auto' && $hasFixedProduct && ! $isPartialRequested);

        if ($useFixedApi && ! $hasFixedProduct) {
            $useFixedApi = false;
        }

        if ($useFixedApi) {
            $amount = (int) ($remainingAmount ?? $formation->price);
            $payment = $this->upsertPendingChariowPayment(
                user: $user,
                enrollmentId: $enrollment?->id,
                serviceRequestId: null,
                amount: $amount,
                type: FormationPayment::TYPE_TOTAL,
                note: 'Paiement en ligne Chariow (Checkout API)',
            );

            try {
                $checkout = $this->chariow->createCheckout(
                    productId: (string) $formation->chariow_product_id,
                    user: $user,
                    metadata: [
                        'edc_payment_id' => $payment->id,
                        'edc_enrollment_id' => $enrollment?->id,
                        'edc_user_id' => $user->id,
                    ],
                    redirectUrl: url('/'),
                );
            } catch (RuntimeException $exception) {
                Log::warning('Échec initiation Chariow Checkout API', [
                    'payment_id' => $payment->id,
                    'error' => $exception->getMessage(),
                ]);

                return response()->json([
                    'message' => $exception->getMessage(),
                ], 502);
            }

            if ($checkout['purchase_id'] !== null) {
                $payment->forceFill(['provider_transaction_id' => $checkout['purchase_id']])->save();
            }

            if ($checkout['checkout_url'] === null) {
                return response()->json([
                    'message' => 'Chariow n’a pas renvoyé de lien de paiement pour ce produit.',
                ], 502);
            }

            return response()->json([
                'data' => [
                    'mode' => 'fixed',
                    'payment_id' => $payment->id,
                    'purchase_id' => $checkout['purchase_id'],
                    'checkout_url' => $checkout['checkout_url'],
                    'reminder_email' => $user->email,
                ],
            ]);
        }

        // Mode Prix libre (paiement partiel ou service) via l'URL du produit Chariow Prix libre
        if ($flexibleUrl === null) {
            return response()->json([
                'message' => 'Le paiement partiel Chariow (prix libre) n’est pas encore configuré par l’administrateur.',
            ], 422);
        }

        $netAmount = max(5, (int) ($requestedAmount ?? $remainingAmount ?? 5000));
        $paymentType = ($remainingAmount !== null && $netAmount < $remainingAmount)
            ? FormationPayment::TYPE_PARTIAL
            : FormationPayment::TYPE_TOTAL;

        $payment = $this->upsertPendingChariowPayment(
            user: $user,
            enrollmentId: $enrollment?->id,
            serviceRequestId: $serviceRequest?->id,
            amount: $netAmount,
            type: $paymentType,
            note: 'Paiement en ligne Chariow (prix libre)',
        );

        return response()->json([
            'data' => [
                'mode' => 'flexible',
                'payment_id' => $payment->id,
                'purchase_id' => null,
                'checkout_url' => $flexibleUrl,
                'reminder_email' => $user->email,
            ],
        ]);
    }

    /**
     * Réception sécurisée des Pulses (Webhooks) Chariow.
     * Vérifie la signature HMAC-SHA256 sur le corps brut et garantit l'idempotence via x-pulse-delivery-id.
     */
    public function webhook(Request $request, NotificationDispatcher $dispatcher): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('x-chariow-signature');

        if (! $this->chariow->verifyWebhookSignature($rawBody, $signature)) {
            AuditLog::record(
                $request,
                'payment.chariow_webhook_rejected',
                AuditLog::CATEGORY_PAYMENT,
                'Webhook Chariow rejeté : signature HMAC-SHA256 invalide ou secret manquant.',
            );

            return response()->json(['message' => 'Signature invalide.'], 401);
        }

        $deliveryId = trim((string) $request->header('x-pulse-delivery-id', ''));
        if ($deliveryId !== '' && FormationPayment::query()->where('webhook_delivery_id', $deliveryId)->exists()) {
            return response()->json(['status' => 'already_processed']);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Corps JSON invalide.'], 400);
        }

        $event = Str::lower(trim((string) ($request->header('x-pulse-event') ?: ($payload['event'] ?? ''))));
        if (! in_array($event, ['successful_sale', 'sale.completed', 'sale_completed'], true)) {
            return response()->json(['status' => 'ignored', 'event' => $event]);
        }

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;

        $saleId = $this->extractString($data, ['sale.id', 'purchase.id', 'id']);
        $productId = $this->extractString($data, ['product.id', 'sale.product_id', 'product_id']);
        $customerEmail = $this->extractString($data, ['customer.email', 'sale.customer.email', 'email']);
        $paidAmount = $this->extractAmount($data);
        $metadata = $this->extractMetadata($payload, $data);

        if ($saleId !== null && FormationPayment::query()->where('provider', 'chariow')->where('provider_transaction_id', $saleId)->where('status', FormationPayment::STATUS_PAID)->exists()) {
            return response()->json(['status' => 'already_processed']);
        }

        try {
            $result = DB::transaction(function () use (
                $saleId,
                $productId,
                $customerEmail,
                $paidAmount,
                $metadata,
                $deliveryId,
                $request,
            ): ?FormationPayment {
                $payment = $this->resolveTargetPayment($saleId, $productId, $customerEmail, $metadata, $paidAmount);
                if ($payment === null) {
                    return null;
                }

                $finalAmount = $paidAmount > 0 ? $paidAmount : (int) $payment->amount;
                $finalType = $this->computePaymentType($payment, $finalAmount);
                $overpaymentAmount = $this->computeOverpaymentAmount($payment, $finalAmount);
                $adminNote = $overpaymentAmount > 0
                    ? "Validé automatiquement via Chariow Pulse — Trop-perçu de {$overpaymentAmount} FCFA à vérifier"
                    : 'Validé automatiquement via Chariow Pulse';

                $payment->forceFill([
                    'provider' => 'chariow',
                    'provider_transaction_id' => $saleId ?? $payment->provider_transaction_id ?? ('CHW-'.($deliveryId !== '' ? $deliveryId : Str::upper(Str::random(10)))),
                    'webhook_delivery_id' => $deliveryId !== '' ? $deliveryId : null,
                    'amount' => $finalAmount,
                    'fee_amount' => 0,
                    'total_amount' => $finalAmount,
                    'currency' => 'XOF',
                    'type' => $finalType,
                    'status' => FormationPayment::STATUS_PAID,
                    'paid_at' => now(),
                    'validated_at' => now(),
                    'admin_note' => $adminNote,
                ])->save();

                if ($payment->formation_enrollment_id !== null) {
                    $enrollment = FormationEnrollment::query()->find($payment->formation_enrollment_id);
                    if ($enrollment !== null && $enrollment->status === FormationEnrollment::STATUS_PENDING) {
                        $enrollment->forceFill(['status' => FormationEnrollment::STATUS_APPROVED])->save();
                    }
                }

                AuditLog::record(
                    $request,
                    'payment.chariow_paid',
                    AuditLog::CATEGORY_PAYMENT,
                    "Paiement Chariow #{$payment->id} validé automatiquement ({$finalAmount} FCFA).",
                    $payment,
                    [
                        'sale_id' => $saleId,
                        'delivery_id' => $deliveryId,
                        'product_id' => $productId,
                        'amount' => $finalAmount,
                    ],
                );

                return $payment->fresh(['user', 'formationEnrollment.formation', 'serviceRequest.service']);
            });
        } catch (Throwable $exception) {
            Log::error('Erreur traitement webhook Chariow', [
                'delivery_id' => $deliveryId,
                'sale_id' => $saleId,
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Erreur interne lors du traitement du webhook.'], 500);
        }

        if ($result === null) {
            Log::warning('Webhook Chariow reçu sans cible correspondante', [
                'delivery_id' => $deliveryId,
                'sale_id' => $saleId,
                'email' => $customerEmail,
                'product_id' => $productId,
                'amount' => $paidAmount,
            ]);

            return response()->json(['status' => 'unmatched']);
        }

        if ($result->user !== null) {
            $targetTitle = $result->formationEnrollment?->formation?->title
                ?? $result->serviceRequest?->service?->title
                ?? 'votre commande EDC';
            $formattedAmount = number_format((int) $result->amount, 0, ',', ' ');

            $dispatcher->notifyUser(
                $result->user,
                'Paiement Chariow confirmé !',
                "Votre paiement de {$formattedAmount} FCFA pour « {$targetTitle} » a été validé automatiquement. Vos accès et votre reçu officiel sont disponibles.",
                'paiement',
            );

            if ($result->formationEnrollment !== null) {
                app(CertificateAutoIssuer::class)->issueIfEligible(
                    $result->user,
                    $result->formationEnrollment,
                    $dispatcher,
                );
            }
        }

        return response()->json([
            'status' => 'processed',
            'payment_id' => $result->id,
        ]);
    }

    private function upsertPendingChariowPayment(
        User $user,
        ?int $enrollmentId,
        ?int $serviceRequestId,
        int $amount,
        string $type,
        string $note,
    ): FormationPayment {
        $existing = FormationPayment::query()
            ->where('user_id', $user->id)
            ->where('provider', 'chariow')
            ->where('status', FormationPayment::STATUS_PENDING)
            ->when(
                $enrollmentId !== null,
                fn ($q) => $q->where('formation_enrollment_id', $enrollmentId),
                fn ($q) => $q->where('service_request_id', $serviceRequestId),
            )
            ->orderByDesc('id')
            ->first();

        if ($existing !== null) {
            $existing->forceFill([
                'type' => $type,
                'amount' => $amount,
                'fee_amount' => 0,
                'total_amount' => $amount,
                'client_note' => $note,
            ])->save();

            return $existing;
        }

        return FormationPayment::create([
            'user_id' => $user->id,
            'formation_enrollment_id' => $enrollmentId,
            'service_request_id' => $serviceRequestId,
            'type' => $type,
            'amount' => $amount,
            'fee_amount' => 0,
            'total_amount' => $amount,
            'currency' => 'XOF',
            'provider' => 'chariow',
            'status' => FormationPayment::STATUS_PENDING,
            'client_note' => $note,
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function resolveTargetPayment(
        ?string $saleId,
        ?string $productId,
        ?string $customerEmail,
        array $metadata,
        int $paidAmount,
    ): ?FormationPayment {
        // 1. Par edc_payment_id transmis dans custom_metadata (Checkout API)
        $metaPaymentId = isset($metadata['edc_payment_id']) && is_numeric($metadata['edc_payment_id'])
            ? (int) $metadata['edc_payment_id']
            : null;
        if ($metaPaymentId !== null) {
            $payment = FormationPayment::query()->find($metaPaymentId);
            if ($payment !== null) {
                return $payment;
            }
        }

        // 2. Par provider_transaction_id (sale_id)
        if ($saleId !== null) {
            $payment = FormationPayment::query()
                ->where('provider', 'chariow')
                ->where('provider_transaction_id', $saleId)
                ->first();
            if ($payment !== null) {
                return $payment;
            }
        }

        // 3. Par e-mail client (mode Prix libre / paiement partiel ou achat direct sur la boutique)
        if ($customerEmail === null) {
            return null;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower(trim($customerEmail))])
            ->first();
        if ($user === null) {
            return null;
        }

        // 3a. Intention de paiement Chariow en attente (créée au clic dans l'app mobile)
        $pendingChariow = FormationPayment::query()
            ->where('user_id', $user->id)
            ->where('provider', 'chariow')
            ->where('status', FormationPayment::STATUS_PENDING)
            ->orderByDesc('id')
            ->first();
        if ($pendingChariow !== null) {
            return $pendingChariow;
        }

        // 3b. Correspondance par chariow_product_id sur une formation
        if ($productId !== null) {
            $formation = Formation::query()->where('chariow_product_id', $productId)->first();
            if ($formation !== null) {
                $enrollment = FormationEnrollment::query()->firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'formation_id' => $formation->id,
                    ],
                    [
                        'status' => FormationEnrollment::STATUS_APPROVED,
                    ],
                );

                return FormationPayment::create([
                    'user_id' => $user->id,
                    'formation_enrollment_id' => $enrollment->id,
                    'type' => FormationPayment::TYPE_TOTAL,
                    'amount' => $paidAmount > 0 ? $paidAmount : (int) $formation->price,
                    'fee_amount' => 0,
                    'total_amount' => $paidAmount > 0 ? $paidAmount : (int) $formation->price,
                    'currency' => 'XOF',
                    'provider' => 'chariow',
                    'status' => FormationPayment::STATUS_PENDING,
                ]);
            }
        }

        // 3c. Dernière inscription non soldée du client (cas produit Prix libre payé directement)
        $unpaidEnrollment = $user->formationEnrollments()
            ->where('status', '!=', FormationEnrollment::STATUS_REJECTED)
            ->with('formation')
            ->orderByDesc('id')
            ->get()
            ->first(fn (FormationEnrollment $e): bool => ! $e->paymentSummary()['is_fully_paid']);

        if ($unpaidEnrollment !== null) {
            return FormationPayment::create([
                'user_id' => $user->id,
                'formation_enrollment_id' => $unpaidEnrollment->id,
                'type' => FormationPayment::TYPE_PARTIAL,
                'amount' => max(1, $paidAmount),
                'fee_amount' => 0,
                'total_amount' => max(1, $paidAmount),
                'currency' => 'XOF',
                'provider' => 'chariow',
                'status' => FormationPayment::STATUS_PENDING,
            ]);
        }

        return null;
    }

    private function computePaymentType(FormationPayment $payment, int $paidAmount): string
    {
        if ($payment->formation_enrollment_id !== null) {
            $enrollment = FormationEnrollment::query()
                ->with('formation:id,price')
                ->find($payment->formation_enrollment_id);

            if ($enrollment !== null && $enrollment->formation !== null) {
                $expectedPrice = (int) $enrollment->paymentSummary()['total_price'];
                $alreadyPaid = (int) $enrollment->payments()
                    ->where('id', '!=', $payment->id)
                    ->where('status', FormationPayment::STATUS_PAID)
                    ->sum('amount');

                return ($alreadyPaid + $paidAmount) >= $expectedPrice
                    ? FormationPayment::TYPE_TOTAL
                    : FormationPayment::TYPE_PARTIAL;
            }
        }

        return $payment->type ?: FormationPayment::TYPE_PARTIAL;
    }

    private function computeOverpaymentAmount(FormationPayment $payment, int $paidAmount): int
    {
        if ($payment->formation_enrollment_id !== null) {
            $enrollment = FormationEnrollment::query()
                ->with('formation:id,price')
                ->find($payment->formation_enrollment_id);

            if ($enrollment !== null && $enrollment->formation !== null) {
                $expectedPrice = (int) $enrollment->paymentSummary()['total_price'];
                $alreadyPaid = (int) $enrollment->payments()
                    ->where('id', '!=', $payment->id)
                    ->where('status', FormationPayment::STATUS_PAID)
                    ->sum('amount');

                return max(0, ($alreadyPaid + $paidAmount) - $expectedPrice);
            }
        }

        if ($payment->service_request_id !== null) {
            $serviceRequest = ServiceRequest::query()
                ->with('service:id,price')
                ->find($payment->service_request_id);

            if ($serviceRequest !== null) {
                $expectedPrice = $serviceRequest->paymentSummary()['total_price'];
                if ($expectedPrice !== null && $expectedPrice > 0) {
                    $alreadyPaid = (int) $serviceRequest->payments()
                        ->where('id', '!=', $payment->id)
                        ->where('status', FormationPayment::STATUS_PAID)
                        ->sum('amount');

                    return max(0, ($alreadyPaid + $paidAmount) - (int) $expectedPrice);
                }
            }
        }

        return 0;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $paths
     */
    private function extractString(array $data, array $paths): ?string
    {
        foreach ($paths as $path) {
            $value = data_get($data, $path);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function extractAmount(array $data): int
    {
        $candidates = [
            data_get($data, 'sale.amount.value'),
            data_get($data, 'sale.amount'),
            data_get($data, 'amount.value'),
            data_get($data, 'amount'),
            data_get($data, 'total_amount'),
        ];

        foreach ($candidates as $candidate) {
            if (is_numeric($candidate) && (float) $candidate > 0) {
                return (int) round((float) $candidate);
            }
        }

        return 0;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function extractMetadata(array $payload, array $data): array
    {
        foreach ([
            data_get($data, 'custom_metadata'),
            data_get($data, 'sale.custom_metadata'),
            data_get($payload, 'custom_metadata'),
            data_get($data, 'metadata'),
        ] as $meta) {
            if (is_array($meta) && $meta !== []) {
                return $meta;
            }
        }

        return [];
    }
}
