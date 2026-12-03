<?php

namespace App\Console\Commands;

use App\Models\CourseResource;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MigrateFilesToPrivateDisk extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:migrate-to-private
        {--dry-run : Liste les fichiers à migrer sans effectuer aucune modification}
        {--delete-originals : Supprime les originaux du disque public après vérification SHA-256}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migre les fichiers confidentiels (preuves de paiement, pièces jointes, supports de cours) du disque public vers le disque privé local.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $deleteOriginals = (bool) $this->option('delete-originals');

        if ($dryRun) {
            $this->warn('Mode simulation (--dry-run) : aucune copie ni suppression ne sera effectuée.');
        }

        $publicDisk = Storage::disk('public');
        $localDisk = Storage::disk('local');

        $targets = $this->collectFilePaths();

        if ($targets === []) {
            $this->info('Aucun fichier confidentiel référencé en base de données.');

            return self::SUCCESS;
        }

        $stats = [
            'copied' => 0,
            'already_private' => 0,
            'deleted_public' => 0,
            'missing' => 0,
            'errors' => 0,
        ];

        foreach ($targets as $entry) {
            $path = $entry['path'];
            $source = $entry['source'];
            $existsPublic = $publicDisk->exists($path);
            $existsLocal = $localDisk->exists($path);

            if (! $existsPublic && ! $existsLocal) {
                $stats['missing']++;
                $this->warn("[ABSENT] {$source} -> {$path}");
                Log::warning('files:migrate-to-private fichier introuvable sur public et local', [
                    'source' => $source,
                    'path' => $path,
                    'dry_run' => $dryRun,
                ]);

                continue;
            }

            if ($existsLocal && ! $existsPublic) {
                $stats['already_private']++;
                $this->line("[DÉJÀ PRIVÉ] {$source} -> {$path}");
                Log::info('files:migrate-to-private fichier déjà présent sur local uniquement', [
                    'source' => $source,
                    'path' => $path,
                    'dry_run' => $dryRun,
                ]);

                continue;
            }

            // Existe sur public (avec ou sans copie déjà sur local)
            if ($dryRun) {
                $action = $existsLocal ? 'VÉRIFIER' : 'COPIER';
                if ($deleteOriginals) {
                    $action .= ' + SUPPRIMER ORIGINAL';
                }
                $this->line("[DRY-RUN {$action}] {$source} -> {$path}");
                Log::info('files:migrate-to-private dry-run', [
                    'source' => $source,
                    'path' => $path,
                    'action' => $action,
                ]);

                continue;
            }

            $publicFullPath = $publicDisk->path($path);
            $sourceHash = @hash_file('sha256', $publicFullPath);

            if ($sourceHash === false) {
                $stats['errors']++;
                $this->error("[ERREUR HASH SOURCE] {$source} -> {$path}");
                Log::error('files:migrate-to-private impossible de calculer le SHA-256 source', [
                    'source' => $source,
                    'path' => $path,
                ]);

                continue;
            }

            if (! $existsLocal) {
                $stream = $publicDisk->readStream($path);
                if ($stream === false) {
                    $stats['errors']++;
                    $this->error("[ERREUR LECTURE] {$source} -> {$path}");
                    Log::error('files:migrate-to-private impossible de lire le fichier source', [
                        'source' => $source,
                        'path' => $path,
                    ]);

                    continue;
                }

                try {
                    $written = $localDisk->writeStream($path, $stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                if (! $written) {
                    $stats['errors']++;
                    $this->error("[ERREUR ÉCRITURE] {$source} -> {$path}");
                    Log::error('files:migrate-to-private échec écriture sur local', [
                        'source' => $source,
                        'path' => $path,
                    ]);

                    continue;
                }

                $stats['copied']++;
            } else {
                $stats['already_private']++;
            }

            $localFullPath = $localDisk->path($path);
            $destHash = @hash_file('sha256', $localFullPath);

            if ($destHash === false || ! hash_equals($sourceHash, $destHash)) {
                $stats['errors']++;
                $this->error("[ERREUR INTÉGRITÉ SHA-256] {$source} -> {$path}");
                Log::error('files:migrate-to-private incohérence SHA-256 entre public et local', [
                    'source' => $source,
                    'path' => $path,
                    'source_sha256' => $sourceHash,
                    'dest_sha256' => $destHash,
                ]);

                continue;
            }

            Log::info('files:migrate-to-private fichier vérifié sur disque privé', [
                'source' => $source,
                'path' => $path,
                'sha256' => $destHash,
                'delete_originals' => $deleteOriginals,
            ]);

            if ($deleteOriginals) {
                if ($publicDisk->delete($path)) {
                    $stats['deleted_public']++;
                    $this->info("[MIGRÉ + ORIGINAL SUPPRIMÉ] {$source} -> {$path}");
                    Log::info('files:migrate-to-private original supprimé du disque public', [
                        'source' => $source,
                        'path' => $path,
                        'sha256' => $destHash,
                    ]);
                } else {
                    $stats['errors']++;
                    $this->error("[ERREUR SUPPRESSION PUBLIC] {$source} -> {$path}");
                }
            } else {
                $this->info("[COPIÉ + VÉRIFIÉ] {$source} -> {$path}");
            }
        }

        $this->newLine();
        $this->table(
            ['Indicateur', 'Nombre'],
            [
                ['Total référencé', count($targets)],
                ['Copiés vers local', $stats['copied']],
                ['Déjà présents sur local', $stats['already_private']],
                ['Originaux supprimés de public', $stats['deleted_public']],
                ['Introuvables', $stats['missing']],
                ['Erreurs', $stats['errors']],
            ]
        );

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<array{source: string, path: string}>
     */
    private function collectFilePaths(): array
    {
        $entries = [];
        $seen = [];

        $append = static function (string $source, ?string $rawPath) use (&$entries, &$seen): void {
            $path = is_string($rawPath) ? ltrim(trim($rawPath), '/') : '';
            if ($path === '' || isset($seen[$path])) {
                return;
            }
            $seen[$path] = true;
            $entries[] = ['source' => $source, 'path' => $path];
        };

        FormationPayment::query()
            ->whereNotNull('proof_path')
            ->select(['id', 'proof_path'])
            ->chunkById(200, function ($payments) use ($append): void {
                foreach ($payments as $payment) {
                    $append("payment#{$payment->id}", $payment->proof_path);
                }
            });

        ServiceRequest::query()
            ->whereNotNull('attachment_path')
            ->select(['id', 'attachment_path'])
            ->chunkById(200, function ($requests) use ($append): void {
                foreach ($requests as $request) {
                    $append("service_request#{$request->id}", $request->attachment_path);
                }
            });

        CourseResource::query()
            ->whereNotNull('file_path')
            ->select(['id', 'file_path'])
            ->chunkById(200, function ($resources) use ($append): void {
                foreach ($resources as $resource) {
                    $append("course_resource#{$resource->id}", $resource->file_path);
                }
            });

        return $entries;
    }
}
