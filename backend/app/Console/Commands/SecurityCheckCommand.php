<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SecurityCheckCommand extends Command
{
    protected $signature = 'security:check';

    protected $description = 'Vérifie le durcissement de la configuration de production avant ou après déploiement.';

    public function handle(): int
    {
        $checks = [];

        $checks[] = [
            'APP_ENV=production',
            app()->environment('production'),
            'Actuel : '.app()->environment(),
        ];

        $checks[] = [
            'APP_DEBUG=false',
            config('app.debug') === false,
            config('app.debug') ? 'APP_DEBUG est activé (DANGEREUX)' : 'Désactivé',
        ];

        $appUrl = (string) config('app.url', '');
        $checks[] = [
            'APP_URL en HTTPS',
            str_starts_with($appUrl, 'https://'),
            'Actuel : '.$appUrl,
        ];

        $appKey = (string) config('app.key', '');
        $checks[] = [
            'APP_KEY défini',
            $appKey !== '',
            $appKey !== '' ? 'Défini' : 'Manquant',
        ];

        $checks[] = [
            'SESSION_SECURE_COOKIE=true',
            (bool) config('session.secure') === true,
            config('session.secure') ? 'true' : 'false',
        ];

        $checks[] = [
            'SESSION_ENCRYPT=true',
            (bool) config('session.encrypt') === true,
            config('session.encrypt') ? 'true' : 'false',
        ];

        // Permissions du fichier Firebase Admin JSON (600 sur Unix)
        $firebasePath = (string) config('services.firebase.credentials_path', env('FIREBASE_CREDENTIALS', ''));
        if ($firebasePath !== '' && is_file($firebasePath)) {
            if (DIRECTORY_SEPARATOR === '/') {
                $perms = substr(sprintf('%o', fileperms($firebasePath)), -3);
                $checks[] = [
                    'Permissions Firebase JSON (600)',
                    $perms === '600',
                    "Actuel : {$perms} ({$firebasePath})",
                ];
            } else {
                $checks[] = [
                    'Permissions Firebase JSON (600)',
                    true,
                    'Ignoré sous Windows (vérifier chmod 600 sur Alwaysdata)',
                ];
            }
        } else {
            $checks[] = [
                'Fichier Firebase JSON',
                true,
                'Non configuré sur cet environnement',
            ];
        }

        // Absence de fichiers confidentiels sous public/storage
        $exposed = [];
        foreach (['payment-proofs', 'service-request-attachments', 'course-resources'] as $dir) {
            $full = public_path('storage/'.$dir);
            if (is_dir($full)) {
                $entries = array_values(array_diff(scandir($full) ?: [], ['.', '..']));
                if ($entries !== []) {
                    $exposed[] = "{$dir} (".count($entries).' fichier(s))';
                }
            }
        }
        $checks[] = [
            'Aucun fichier confidentiel sous public/storage',
            $exposed === [],
            $exposed === [] ? 'OK' : 'Exposés : '.implode(', ', $exposed),
        ];

        $rows = [];
        $failed = 0;
        foreach ($checks as [$label, $ok, $detail]) {
            if (! $ok) {
                $failed++;
            }
            $rows[] = [$label, $ok ? 'OK' : 'ECHEC', $detail];
        }

        $this->table(['Contrôle', 'Statut', 'Détail'], $rows);

        if ($failed > 0) {
            $this->error("{$failed} contrôle(s) de sécurité ont échoué.");

            return self::FAILURE;
        }

        $this->info('Tous les contrôles de sécurité de production sont conformes.');

        return self::SUCCESS;
    }
}
