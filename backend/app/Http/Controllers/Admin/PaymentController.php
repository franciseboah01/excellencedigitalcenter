<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Formation;
use App\Models\FormationPayment;
use App\Models\QuizAttempt;
use App\Models\Service;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            $payment->status = FormationPayment::STATUS_PAID;
            $payment->paid_at = now();
            $payment->validated_by = $request->user()->id;
            $payment->validated_at = now();
            $payment->save();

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
        if ($payment->status !== FormationPayment::STATUS_PENDING) {
            return back()->withErrors([
                'payment' => 'Ce paiement a déjà été traité et ne peut plus être modifié.',
            ]);
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['decision'] === 'approve' && (! is_string($payment->proof_path) || trim($payment->proof_path) === '')) {
            return back()->withErrors([
                'payment' => 'Impossible de valider ce paiement : le client n’a pas encore envoyé sa capture d’écran de preuve.',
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

        $isApproved = $validated['decision'] === 'approve';
        $payment->status = $isApproved ? FormationPayment::STATUS_PAID : FormationPayment::STATUS_FAILED;
        $payment->admin_note = filled($validated['admin_note'] ?? null) ? trim((string) $validated['admin_note']) : null;
        $payment->validated_by = $request->user()->id;
        $payment->validated_at = now();
        if ($isApproved) {
            $payment->paid_at = now();
        }
        $payment->save();

        if ($client !== null) {
            $this->notifyClient($payment, $client, $isApproved, $dispatcher);
        }

        $targetLabel = $payment->formationEnrollment?->formation?->title
            ?? $payment->serviceRequest?->service?->title
            ?? 'Paiement';
        AuditLog::record(
            $request,
            $isApproved ? 'payment.approved' : 'payment.rejected',
            AuditLog::CATEGORY_PAYMENT,
            ($isApproved ? 'Validation' : 'Refus').' du paiement #'.$payment->id.' ('.number_format($payment->amount, 0, ',', ' ').' FCFA) pour « '.$targetLabel.' ».',
            $payment,
        );

        return back()->with(
            'success',
            $isApproved ? 'Le paiement a été validé.' : 'Le paiement a été refusé.',
        );
    }

    private function notifyClient(
        FormationPayment $payment,
        User $client,
        bool $isApproved,
        NotificationDispatcher $dispatcher,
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
                    'Paiement refusé',
                    "Votre preuve de paiement de {$amountFormatted} FCFA pour « {$title} » a été refusée.{$reason}",
                    'formation',
                );

                return;
            }

            $remaining = $summary['remaining_amount'];
            $body = $remaining <= 0
                ? "Votre paiement de {$amountFormatted} FCFA pour « {$title} » est validé. La formation est entièrement soldée !"
                : "Votre paiement de {$amountFormatted} FCFA pour « {$title} » est validé. Reste à payer : ".number_format($remaining, 0, ',', ' ').' FCFA.';

            $dispatcher->notifyUser($client, 'Paiement validé', $body, 'formation');

            // Si la formation est maintenant soldée et le quiz déjà réussi -> délivrer le certificat automatiquement !
            if ($summary['is_fully_paid'] && AppSetting::certificateSettings()['auto_issue']) {
                $passedAttempt = QuizAttempt::query()
                    ->where('user_id', $client->id)
                    ->where('passed', true)
                    ->whereHas('quiz', fn ($q) => $q->where('formation_id', $enrollment->formation_id))
                    ->latest('id')
                    ->first();

                if ($passedAttempt !== null) {
                    $certificate = Certificate::query()->firstOrCreate(
                        [
                            'user_id' => $client->id,
                            'formation_id' => $enrollment->formation_id,
                        ],
                        [
                            'quiz_attempt_id' => $passedAttempt->id,
                            'certificate_code' => Certificate::generateCode(),
                            'issued_at' => now(),
                        ],
                    );

                    if ($certificate->wasRecentlyCreated) {
                        $dispatcher->notifyUser(
                            $client,
                            'Certificat EDC débloqué !',
                            "Votre formation « {$title} » est soldée et votre quiz est réussi : votre certificat officiel est maintenant disponible.",
                            'formation',
                            route('certificates.show', ['code' => $certificate->certificate_code]),
                        );
                    }
                }
            }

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
                    'Paiement refusé',
                    "Votre preuve de paiement de {$amountFormatted} FCFA pour « {$title} » a été refusée.{$reason}",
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
