<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PublishMobileReleaseCommand extends Command
{
    protected $signature = 'app:publish-release
        {version : Numéro de version sémantique (ex. 1.0.0)}
        {--force : Rend cette mise à jour obligatoire (met aussi à jour min_app_version)}
        {--notes= : Notes de mise à jour affichées dans la notification}
        {--no-notify : Met à jour la version sans envoyer de notification push}';

    protected $description = 'Publie une nouvelle version de l’application mobile EDC et active automatiquement la notification de mise à jour.';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $version = trim((string) $this->argument('version'));
        if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            $this->error('Format de version invalide. Utilisez X.Y.Z (ex. 1.0.0).');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $baseUrl = rtrim((string) config('app.url', 'https://excellencedc.alwaysdata.net'), '/');
        $updateUrl = is_file(public_path('downloads/EDC-App.apk'))
            ? $baseUrl.'/downloads/EDC-App.apk'
            : $baseUrl.'/telecharger';

        $settings = [
            AppSetting::KEY_MOBILE_LATEST_APP_VERSION => $version,
            AppSetting::KEY_MOBILE_UPDATE_URL => $updateUrl,
        ];

        if ($force) {
            $settings[AppSetting::KEY_MOBILE_MIN_APP_VERSION] = $version;
        }

        AppSetting::putMany($settings);

        $notes = trim((string) ($this->option('notes') ?? ''));
        $body = $notes !== ''
            ? "Version {$version} disponible : {$notes}"
            : "La nouvelle version {$version} de l’application EDC est disponible. Mettez à jour pour profiter des dernières améliorations.";

        if (! $this->option('no-notify')) {
            $dispatcher->notifyAll(
                "Mise à jour EDC v{$version} disponible",
                $body,
                'update',
                $updateUrl,
            );
        }

        Log::channel('security')->info('app:publish-release exécuté', [
            'version' => $version,
            'force' => $force,
            'update_url' => $updateUrl,
            'notified' => ! $this->option('no-notify'),
        ]);

        $this->info("Version mobile {$version} publiée (obligatoire : ".($force ? 'OUI' : 'NON').", lien : {$updateUrl}).");

        return self::SUCCESS;
    }
}
