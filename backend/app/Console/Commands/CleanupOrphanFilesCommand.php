<?php

namespace App\Console\Commands;

use App\Models\CourseResource;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupOrphanFilesCommand extends Command
{
    protected $signature = 'files:cleanup-orphans {--dry-run : Liste les fichiers orphelins sans les supprimer}';

    protected $description = 'Supprime les fichiers orphelins sur le disque privé local non référencés en base de données.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $disk = Storage::disk('local');

        $referenced = array_flip(array_filter(array_merge(
            FormationPayment::query()->whereNotNull('proof_path')->pluck('proof_path')->all(),
            ServiceRequest::query()->whereNotNull('attachment_path')->pluck('attachment_path')->all(),
            CourseResource::query()->whereNotNull('file_path')->pluck('file_path')->all(),
        )));

        $orphans = 0;
        foreach (['payment-proofs', 'service-request-attachments', 'course-resources'] as $dir) {
            foreach ($disk->files($dir) as $file) {
                if (! isset($referenced[$file])) {
                    $orphans++;
                    if ($dryRun) {
                        $this->line("[DRY-RUN ORPHELIN] {$file}");
                    } else {
                        $disk->delete($file);
                        $this->info("[SUPPRIMÉ] {$file}");
                    }
                }
            }
        }

        $this->info($dryRun
            ? "{$orphans} fichier(s) orphelin(s) détecté(s) (mode simulation)."
            : "{$orphans} fichier(s) orphelin(s) nettoyé(s).");

        return self::SUCCESS;
    }
}
