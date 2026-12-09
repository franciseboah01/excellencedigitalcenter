<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\FormationEnrollment;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireUnpaidEnrollmentsCommand extends Command
{
    protected $signature = 'enrollments:expire-unpaid {--dry-run : Affiche le nombre d’inscriptions à expirer sans les supprimer}';

    protected $description = 'Supprime automatiquement les inscriptions non payées dépassant le délai configuré dans Admin -> Configuration -> Paiement.';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $expiryDays = AppSetting::paymentSettings()['unpaid_enrollment_expiry_days'];

        if ($expiryDays <= 0) {
            $this->info('Expiration automatique désactivée (délai configuré à 0 jour).');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($expiryDays);

        $candidates = FormationEnrollment::query()
            ->where('created_at', '<=', $cutoff)
            ->with(['formation:id,title,price', 'user', 'payments'])
            ->get()
            ->filter(function (FormationEnrollment $enrollment): bool {
                $price = (int) ($enrollment->formation?->price ?? 0);
                if ($price <= 0) {
                    return false;
                }

                return $enrollment->canBeCancelled();
            })
            ->values();

        $expiredCount = $candidates->count();

        if (! $dryRun && $expiredCount > 0) {
            foreach ($candidates as $enrollment) {
                $user = $enrollment->user;
                $formationTitle = $enrollment->formation?->title ?? 'votre formation';

                $enrollment->cancelAndDelete();

                if ($user !== null) {
                    $dayLabel = $expiryDays > 1 ? "{$expiryDays} jours" : "{$expiryDays} jour";
                    $dispatcher->notifyUser(
                        $user,
                        'Inscription expirée',
                        "Votre inscription non payée à « {$formationTitle} » a expiré après {$dayLabel}. Vous pouvez vous réinscrire à tout moment depuis le catalogue.",
                        'inscription',
                    );
                }
            }

            Log::channel('security')->info('enrollments:expire-unpaid exécuté', [
                'expiry_days' => $expiryDays,
                'expired_count' => $expiredCount,
            ]);
        }

        $this->info(
            $dryRun
                ? "{$expiredCount} inscription(s) non payée(s) éligible(s) à l’expiration (> {$expiryDays} j, dry-run)."
                : "{$expiredCount} inscription(s) non payée(s) expirée(s) (> {$expiryDays} j)."
        );

        return self::SUCCESS;
    }
}
