<?php

namespace App\Console\Commands;

use App\Models\AuthVerificationCode;
use App\Models\ClientNotification;
use App\Models\FormationPayment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PurgeDataCommand extends Command
{
    protected $signature = 'data:purge {--dry-run : Affiche le volume à purger sans rien supprimer}';

    protected $description = 'Purge les données expirées selon config/retention.php (OTP, jetons, notifications, sessions, clés idempotency, preuves de paiement anciennes).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $otpCutoff = now()->subDays((int) config('retention.otp_days', 7));
        $notifCutoff = now()->subDays((int) config('retention.notifications_days', 90));
        $sessionCutoff = now()->subDays((int) config('retention.sessions_days', 30))->timestamp;
        $proofCutoff = now()->subMonths((int) config('retention.payment_proofs_months', 24));

        $otpQuery = AuthVerificationCode::query()->where('expires_at', '<', $otpCutoff);
        $notifQuery = ClientNotification::query()->where('created_at', '<', $notifCutoff);
        $proofQuery = FormationPayment::query()
            ->whereNotNull('proof_path')
            ->where('created_at', '<', $proofCutoff);

        $counts = [
            'otp_codes' => $otpQuery->count(),
            'notifications' => $notifQuery->count(),
            'sessions' => Schema::hasTable('sessions')
                ? DB::table('sessions')->where('last_activity', '<', $sessionCutoff)->count()
                : 0,
            'idempotency_keys' => Schema::hasTable('idempotency_keys')
                ? DB::table('idempotency_keys')->where('expires_at', '<', now())->count()
                : 0,
            'old_payment_proofs' => $proofQuery->count(),
        ];

        if (! $dryRun) {
            $otpQuery->delete();
            $notifQuery->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('last_activity', '<', $sessionCutoff)->delete();
            }

            if (Schema::hasTable('idempotency_keys')) {
                DB::table('idempotency_keys')->where('expires_at', '<', now())->delete();
            }

            $proofQuery->get()->each(function (FormationPayment $payment): void {
                if (is_string($payment->proof_path) && $payment->proof_path !== '') {
                    Storage::disk('local')->delete($payment->proof_path);
                }
                $payment->forceFill(['proof_path' => null])->save();
            });

            Log::channel('security')->info('data:purge exécuté', $counts);
        }

        $this->table(
            ['Catégorie', $dryRun ? 'À purger (dry-run)' : 'Purgé'],
            [
                ['Codes OTP expirés', $counts['otp_codes']],
                ['Notifications anciennes', $counts['notifications']],
                ['Sessions inactives', $counts['sessions']],
                ['Clés Idempotency expirées', $counts['idempotency_keys']],
                ['Captures preuves de paiement (> '.config('retention.payment_proofs_months', 24).' mois)', $counts['old_payment_proofs']],
            ]
        );

        return self::SUCCESS;
    }
}
