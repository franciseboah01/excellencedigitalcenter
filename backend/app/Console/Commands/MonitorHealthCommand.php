<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MonitorHealthCommand extends Command
{
    protected $signature = 'monitor:health {--force : Ignore le délai anti-doublon}';

    protected $description = 'Surveille la santé applicative et sécurité (failed_jobs, file en retard, pic d’échecs auth, disque) et alerte le Super Admin.';

    public function handle(): int
    {
        $alerts = [];

        // 1. Jobs en échec
        if (Schema::hasTable('failed_jobs')) {
            $failedCount = DB::table('failed_jobs')->count();
            if ($failedCount > 0) {
                $alerts['failed_jobs'] = "File d’attente : {$failedCount} tâche(s) en échec dans failed_jobs.";
            }
        }

        // 2. File d'attente en retard (> 15 minutes)
        if (Schema::hasTable('jobs')) {
            $threshold = now()->subMinutes(15)->timestamp;
            $staleJobs = DB::table('jobs')->where('created_at', '<', $threshold)->count();
            if ($staleJobs > 0) {
                $alerts['stale_jobs'] = "File d’attente en retard : {$staleJobs} tâche(s) en attente depuis plus de 15 minutes.";
            }
        }

        // 3. Pic d'échecs de connexion (>= 20 sur les 15 dernières minutes)
        if (Schema::hasTable('audit_logs')) {
            $authFailures = AuditLog::query()
                ->whereIn('action', ['auth.login_failed', 'auth.lockout', 'auth.2fa_failed'])
                ->where('created_at', '>=', now()->subMinutes(15))
                ->count();
            if ($authFailures >= 20) {
                $alerts['auth_spike'] = "Pic d’échecs d’authentification : {$authFailures} échecs enregistrés sur les 15 dernières minutes.";
            }
        }

        // 4. Espace disque (>= 85% utilisé)
        $storagePath = storage_path();
        $total = @disk_total_space($storagePath);
        $free = @disk_free_space($storagePath);
        if (is_numeric($total) && $total > 0 && is_numeric($free)) {
            $usedPercent = (int) round((($total - $free) / $total) * 100);
            if ($usedPercent >= 85) {
                $alerts['disk_usage'] = "Espace disque critique : {$usedPercent}% utilisé sur {$storagePath}.";
            }
        }

        if ($alerts === []) {
            $this->info('Santé EDC OK : aucune alerte.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $alertsToSend = [];
        foreach ($alerts as $key => $message) {
            $cacheKey = 'monitor_health_alert:'.$key;
            if ($force || Cache::add($cacheKey, true, now()->addMinutes(60))) {
                $alertsToSend[$key] = $message;
            }
        }

        Log::channel('security')->warning('monitor:health alertes détectées', [
            'alerts' => $alerts,
            'sent' => array_keys($alertsToSend),
        ]);

        if ($alertsToSend === []) {
            $this->line('Alertes déjà notifiées récemment (anti-doublon actif).');

            return self::SUCCESS;
        }

        $recipients = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->pluck('email')
            ->filter()
            ->all();

        if ($recipients === []) {
            $this->warn('Aucun Super Admin actif trouvé pour recevoir les alertes.');

            return self::SUCCESS;
        }

        $body = 'Alerte de surveillance Excellence Digital Center ('.now()->format('d/m/Y H:i').")\n\n"
            .implode("\n", array_map(fn (string $m): string => "- {$m}", $alertsToSend))
            ."\n\nConnectez-vous à l’administration ou en SSH pour diagnostiquer.";

        try {
            Mail::raw($body, function ($message) use ($recipients): void {
                $message->to($recipients)
                    ->subject('[EDC Alerte] Anomalie détectée sur le serveur');
            });
            $this->warn('Alerte envoyée à '.implode(', ', $recipients));
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Échec d’envoi de l’e-mail d’alerte : '.$exception->getMessage());
        }

        return self::SUCCESS;
    }
}
