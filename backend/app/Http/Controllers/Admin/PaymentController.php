<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Formation;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\Service;
use App\Models\User;
use App\Services\CertificateAutoIssuer;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->trim()->toString();
        $kind = $request->string('kind')->trim()->toString();
        $formationId = $request->integer('formation_id') ?: null;
        $serviceId = $request->integer('service_id') ?: null;

        $payments = FormationPayment::query()
            ->with([
                'user:id,name,email',
                'formationEnrollment.user:id,name,email',
                'formationEnrollment.formation:id,title,price',
                'formationEnrollment.payments',
                'serviceRequest.user:id,name,email',
                'serviceRequest.service:id,title,price',
                'serviceRequest.payments',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($kind === 'formation', fn ($q) => $q->whereNotNull('formation_enrollment_id'))
            ->when($kind === 'service', fn ($q) => $q->whereNotNull('service_request_id'))
            ->when($formationId !== null, fn ($q) => $q->whereHas('formationEnrollment', fn ($sq) => $sq->where('formation_id', $formationId)))
            ->when($serviceId !== null, fn ($q) => $q->whereHas('serviceRequest', fn ($sq) => $sq->where('service_id', $serviceId)))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'formations' => Formation::query()->orderBy('title')->get(['id', 'title']),
            'services' => Service::query()->orderBy('title')->get(['id', 'title']),
            'selectedStatus' => $status,
            'selectedKind' => $kind,
            'selectedFormationId' => $formationId,
            'selectedServiceId' => $serviceId,
        ]);
    }

    public function bulkApprove(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $kind = $request->string('kind')->trim()->toString();
        $formationId = $request->integer('formation_id') ?: null;
        $serviceId = $request->integer('service_id') ?: null;

        $pendingPayments = FormationPayment::query()
            ->where('status', FormationPayment::STATUS_PENDING)
            ->whereNotNull('proof_path')
            ->where('proof_path', '!=', '')
            ->when($kind === 'formation', fn ($q) => $q->whereNotNull('formation_enrollment_id'))
            ->when($kind === 'service', fn ($q) => $q->whereNotNull('service_request_id'))
            ->when($formationId !== null, fn ($q) => $q->whereHas('formationEnrollment', fn ($sq) => $sq->where('formation_id', $formationId)))
            ->when($serviceId !== null, fn ($q) => $q->whereHas('serviceRequest', fn ($sq) => $sq->where('service_id', $serviceId)))
            ->with([
                'user',
                'formationEnrollment.user',
                'formationEnrollment.formation',
                'serviceRequest.user',
                'serviceRequest.service',
            ])
            ->get();

        if ($pendingPayments->isEmpty()) {
            return back()->withErrors([
                'payment' => 'Aucun paiement en attente ne correspond à ce filtre.',
            ]);
        }

        foreach ($pendingPayments as $payment) {
            $this->approvePayment($payment, (int) $request->user()->id, $payment->admin_note, forced: false);

            $client = $payment->user
                ?? $payment->formationEnrollment?->user
                ?? $payment->serviceRequest?->user;

            if ($client !== null) {
                $this->notifyClient($payment, $client, true, $dispatcher);
            }
        }

        $count = $pendingPayments->count();

        AuditLog::record(
            $request,
            'payment.bulk_approved',
            AuditLog::CATEGORY_PAYMENT,
            "Validation en masse de {$count} paiement(s).",
            null,
            ['count' => $count],
        );

        return back()->with('success', "{$count} paiement(s) validé(s) en masse.");
    }

    public function updateStatus(
        Request $request,
        FormationPayment $payment,
        NotificationDispatcher $dispatcher,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'force_approve', 'reject', 'revoke'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $decision = $validated['decision'];
        $isForced = $decision === 'force_approve';
        $isRevoke = $decision === 'revoke';

        if ($isRevoke) {
            if ($payment->status !== FormationPayment::STATUS_PAID) {
                return back()->withErrors([
                    'payment' => 'Seul un paiement déjà validé peut être annulé.',
                ]);
            }
        } elseif ($payment->status === FormationPayment::STATUS_PAID) {
            return back()->withErrors([
                'payment' => 'Ce paiement est déjà validé. Utilisez « Annuler la validation » si vous souhaitez le révoquer.',
            ]);
        }

        if (! $isForced && ! $isRevoke && $payment->status !== FormationPayment::STATUS_PENDING) {
            return back()->withErrors([
                'payment' => 'Ce paiement a déjà été traité et ne peut plus être modifié.',
            ]);
        }

        if ($decision === 'approve' && (! is_string($payment->proof_path) || trim($payment->proof_path) === '')) {
            return back()->withErrors([
                'payment' => 'Impossible de valider ce paiement : le client n’a pas encore envoyé sa capture d’écran de preuve. Utilisez « Valider de force » si vous avez déjà vérifié l’encaissement.',
            ]);
        }

        $payment->loadMissing([
            'user',
            'formationEnrollment.user',
            'formationEnrollment.formation',
            'serviceRequest.user',
            'serviceRequest.service',
        ]);

        $client = $payment->user
            ?? $payment->formationEnrollment?->user
            ?? $payment->serviceRequest?->user;

        $isApproved = $decision === 'approve' || $isForced;
        $adminNote = filled($validated['admin_note'] ?? null) ? trim((string) $validated['admin_note']) : null;

        if ($isApproved) {
            $this->approvePayment($payment, (int) $request->user()->id, $adminNote, forced: $isForced);
        } elseif ($isRevoke) {
            $payment->status = FormationPayment::STATUS_FAILED;
            $payment->paid_at = null;
            $payment->admin_note = $adminNote ?? 'Validation annulée par l’administration';
            $payment->validated_by = $request->user()->id;
            $payment->validated_at = now();
            $payment->save();
        } else {
            $payment->status = FormationPayment::STATUS_FAILED;
            $payment->admin_note = $adminNote;
            $payment->validated_by = $request->user()->id;
            $payment->validated_at = now();
            $payment->save();
        }

        if ($client !== null) {
            $this->notifyClient($payment, $client, $isApproved, $dispatcher, revoked: $isRevoke);
        }

        $targetLabel = $payment->formationEnrollment?->formation?->title
            ?? $payment->serviceRequest?->service?->title
            ?? 'Paiement';

        $auditAction = match ($decision) {
            'force_approve' => 'payment.force_approved',
            'approve' => 'payment.approved',
            'revoke' => 'payment.revoked',
            default => 'payment.rejected',
        };
        $auditPrefix = match ($decision) {
            'force_approve' => 'Validation forcée',
            'approve' => 'Validation',
            'revoke' => 'Annulation de la validation',
            default => 'Refus',
        };

        AuditLog::record(
            $request,
            $auditAction,
            AuditLog::CATEGORY_PAYMENT,
            "{$auditPrefix} du paiement #{$payment->id} (".number_format($payment->amount, 0, ',', ' ').' FCFA) pour « '.$targetLabel.' ».',
            $payment,
        );

        return back()->with(
            'success',
            match ($decision) {
                'force_approve' => 'Le paiement a été validé de force et l’accès du client est activé.',
                'approve' => 'Le paiement a été validé et l’accès du client est activé.',
                'revoke' => 'La validation du paiement a été annulée et le solde du client a été mis à jour.',
                default => 'Le paiement a été refusé.',
            },
        );
    }

    /**
     * Valide un paiement en garantissant tous les champs requis par paymentSummary()
     * (currency, provider, provider_transaction_id, paid_at) et active automatiquement
     * l'inscription associée si elle n'est pas encore au statut « validee ».
     */
    private function approvePayment(
        FormationPayment $payment,
        int $validatorId,
        ?string $adminNote,
        bool $forced,
    ): void {
        $paymentSettings = AppSetting::paymentSettings();
        $defaultProvider = $paymentSettings['provider_name'] ?: 'Wave';

        if (! is_string($payment->currency) || trim($payment->currency) === '') {
            $payment->currency = 'XOF';
        }
        if (! is_string($payment->provider) || trim($payment->provider) === '') {
            $payment->provider = $defaultProvider;
        }
        if (! is_string($payment->provider_transaction_id) || trim($payment->provider_transaction_id) === '') {
            $prefix = $forced ? 'FORCE-' : 'ADMIN-';
            $payment->provider_transaction_id = $prefix.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
        }

        $payment->status = FormationPayment::STATUS_PAID;
        $payment->paid_at = $payment->paid_at ?? now();
        $payment->validated_by = $validatorId;
        $payment->validated_at = now();
        $payment->admin_note = $adminNote ?? ($forced ? 'Validé de force par l’administration' : $payment->admin_note);
        $payment->save();

        // S'assurer que l'inscription à la formation est immédiatement active dès validation d'un paiement.
        $enrollment = $payment->formationEnrollment;
        if ($enrollment !== null && $enrollment->status !== FormationEnrollment::STATUS_APPROVED) {
            $enrollment->forceFill(['status' => FormationEnrollment::STATUS_APPROVED])->save();
        }
    }

    private function notifyClient(
        FormationPayment $payment,
        User $client,
        bool $isApproved,
        NotificationDispatcher $dispatcher,
        bool $revoked = false,
    ): void {
        $amountFormatted = number_format($payment->amount, 0, ',', ' ');

        if ($payment->formationEnrollment !== null) {
            $enrollment = $payment->formationEnrollment->fresh(['formation', 'payments']);
            $title = $enrollment->formation?->title ?? 'votre formation';
            $summary = $enrollment->paymentSummary();

            if (! $isApproved) {
                $reason = $payment->admin_note ? " Motif : {$payment->admin_note}" : '';
                $dispatcher->notifyUser(
                    $client,
                    $revoked ? 'Validation de paiement annulée' : 'Paiement refusé',
                    $revoked
                        ? "La validation de votre paiement de {$amountFormatted} FCFA pour « {$title} » a été annulée par l’administration.{$reason}"
                        : "Votre preuve de paiement de {$amountFormatted} FCFA pour « {$title} » a été refusée.{$reason}",
                    'formation',
                );

                return;
            }

            $remaining = $summary['remaining_amount'];
            $body = $remaining <= 0
                ? "Votre paiement de {$amountFormatted} FCFA pour « {$title} » est validé. La formation est entièrement soldée !"
                : "Votre paiement de {$amountFormatted} FCFA pour « {$title} » est validé. Reste à payer : ".number_format($remaining, 0, ',', ' ').' FCFA.';

            $dispatcher->notifyUser($client, 'Paiement validé', $body, 'formation');

            // Si la formation est maintenant soldée et tous les quiz actifs sont réussis -> délivrer le certificat automatiquement !
            app(CertificateAutoIssuer::class)->issueIfEligible($client, $enrollment, $dispatcher);

            return;
        }

        if ($payment->serviceRequest !== null) {
            $serviceRequest = $payment->serviceRequest->fresh(['service', 'payments']);
            $title = $serviceRequest->service?->title ?? 'votre service';
            $summary = $serviceRequest->paymentSummary();

            if (! $isApproved) {
                $reason = $payment->admin_note ? " Motif : {$payment->admin_note}" : '';
                $dispatcher->notifyUser(
                    $client,
                    $revoked ? 'Validation de paiement annulée' : 'Paiement refusé',
                    $revoked
                        ? "La validation de votre paiement de {$amountFormatted} FCFA pour « {$title} » a été annulée par l’administration.{$reason}"
                        : "Votre preuve de paiement de {$amountFormatted} FCFA pour « {$title} » a été refusée.{$reason}",
                    'demande',
                );

                return;
            }

            $remaining = $summary['remaining_amount'];
            $body = ($remaining !== null && $remaining <= 0)
                ? "Votre paiement de {$amountFormatted} FCFA pour « {$title} » est validé. Le service est entièrement soldé !"
                : "Votre paiement de {$amountFormatted} FCFA pour « {$title} » est validé.".($remaining !== null ? ' Reste à payer : '.number_format($remaining, 0, ',', ' ').' FCFA.' : '');

            $dispatcher->notifyUser($client, 'Paiement validé', $body, 'demande');
        }
    }
}
