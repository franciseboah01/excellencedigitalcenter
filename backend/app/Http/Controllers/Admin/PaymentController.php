<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\FormationPayment;
use App\Models\QuizAttempt;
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
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'selectedStatus' => $status,
            'selectedKind' => $kind,
        ]);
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
