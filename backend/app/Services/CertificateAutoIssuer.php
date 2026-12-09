<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Certificate;
use App\Models\FormationEnrollment;
use App\Models\User;

class CertificateAutoIssuer
{
    public function __construct(
        private readonly FormationQuizProgressService $quizProgress,
    ) {}

    /**
     * Délivre automatiquement le certificat officiel si la formation est entièrement soldée,
     * si l'émission automatique est activée et si tous les quiz actifs sont réussis.
     */
    public function issueIfEligible(
        User $client,
        FormationEnrollment $enrollment,
        NotificationDispatcher $dispatcher,
    ): ?Certificate {
        $freshEnrollment = $enrollment->fresh(['formation', 'payments']);
        if ($freshEnrollment === null) {
            return null;
        }

        $summary = $freshEnrollment->paymentSummary();
        if (! $summary['is_fully_paid'] || ! AppSetting::certificateSettings()['auto_issue']) {
            return null;
        }

        $progress = $this->quizProgress->evaluate($client, (int) $freshEnrollment->formation_id);
        if (! $progress['all_passed'] || $progress['latest_passing_attempt'] === null) {
            return null;
        }

        $certificate = Certificate::query()->firstOrCreate(
            [
                'user_id' => $client->id,
                'formation_id' => $freshEnrollment->formation_id,
            ],
            [
                'quiz_attempt_id' => $progress['latest_passing_attempt']->id,
                'certificate_code' => Certificate::generateCode(),
                'issued_at' => now(),
            ],
        );

        if ($certificate->wasRecentlyCreated) {
            $title = $freshEnrollment->formation?->title ?? 'votre formation';
            $dispatcher->notifyUser(
                $client,
                'Certificat EDC débloqué !',
                "Votre formation « {$title} » est soldée et vos quiz sont réussis : votre certificat officiel est maintenant disponible.",
                'formation',
                route('certificates.show', ['code' => $certificate->certificate_code]),
            );
        }

        return $certificate;
    }
}
