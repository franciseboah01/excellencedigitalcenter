<?php

namespace App\Console\Commands;

use App\Models\Formation;
use App\Models\HomeBanner;
use App\Models\Service;
use App\Services\ImageSanitizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OptimizeCatalogImages extends Command
{
    protected $signature = 'edc:optimize-images';

    protected $description = 'Compresse et convertit en WebP/JPEG toutes les images existantes du catalogue (formations, services, bannières).';

    public function handle(ImageSanitizer $sanitizer): int
    {
        $disk = Storage::disk('public');
        $count = 0;
        $bytesBefore = 0;
        $bytesAfter = 0;

        $targets = [
            ['model' => Formation::class, 'column' => 'image_path', 'dir' => 'catalog-images/formations'],
            ['model' => Service::class, 'column' => 'icon', 'dir' => 'catalog-images/services'],
            ['model' => HomeBanner::class, 'column' => 'image_path', 'dir' => 'catalog-images/banners'],
        ];

        foreach ($targets as $target) {
            $column = $target['column'];
            $records = $target['model']::query()->whereNotNull($column)->get();

            foreach ($records as $record) {
                $path = (string) $record->{$column};
                if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    continue;
                }

                if (! $disk->exists($path)) {
                    continue;
                }

                $raw = $disk->get($path);
                $originalSize = strlen($raw);
                $optimized = $sanitizer->optimizeBytes($raw);

                if ($optimized === null) {
                    continue;
                }

                $newSize = strlen($optimized['bytes']);
                $currentExt = strtolower(pathinfo($path, PATHINFO_EXTENSION));

                // Ignorer si déjà optimisé et pas plus léger
                if ($currentExt === $optimized['ext'] && $newSize >= $originalSize * 0.95) {
                    continue;
                }

                $newPath = $target['dir'].'/'.Str::random(40).'.'.$optimized['ext'];
                $disk->put($newPath, $optimized['bytes']);

                $record->{$column} = $newPath;
                $record->save();

                $disk->delete($path);

                $count++;
                $bytesBefore += $originalSize;
                $bytesAfter += $newSize;

                $this->line(sprintf(
                    'Optimisé : %s (%d Ko → %d Ko)',
                    $newPath,
                    (int) round($originalSize / 1024),
                    (int) round($newSize / 1024),
                ));
            }
        }

        if ($count === 0) {
            $this->info('Toutes les images existantes sont déjà optimisées.');

            return self::SUCCESS;
        }

        $savedPct = $bytesBefore > 0 ? round((1 - ($bytesAfter / $bytesBefore)) * 100, 1) : 0;
        $this->info(sprintf(
            '%d image(s) optimisée(s) : %.2f Mo → %.2f Mo (-%.1f%%).',
            $count,
            $bytesBefore / 1048576,
            $bytesAfter / 1048576,
            $savedPct,
        ));

        return self::SUCCESS;
    }
}

