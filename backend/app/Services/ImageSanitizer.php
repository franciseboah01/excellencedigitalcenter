<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ré-encode et compresse côté serveur les images envoyées via PHP GD afin de :
 * - supprimer toutes les métadonnées EXIF/GPS ;
 * - borner les dimensions maximales (1280 px) ;
 * - convertir en WebP (ou JPEG) léger pour un chargement quasi instantané sur mobile.
 */
class ImageSanitizer
{
    public const MAX_DIMENSION = 1280;

    public const WEBP_QUALITY = 80;

    public const JPEG_QUALITY = 82;

    /**
     * Optimise des octets d'image bruts en WebP (si disponible) ou JPEG.
     *
     * @return array{bytes: string, ext: string}|null
     */
    public function optimizeBytes(string $raw, int $maxDimension = self::MAX_DIMENSION): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return null;
        }

        try {
            $width = imagesx($source);
            $height = imagesy($source);
            $target = $source;

            if ($width > $maxDimension || $height > $maxDimension) {
                $ratio = min($maxDimension / max(1, $width), $maxDimension / max(1, $height));
                $newWidth = max(1, (int) round($width * $ratio));
                $newHeight = max(1, (int) round($height * $ratio));

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                if ($resized !== false) {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    $target = $resized;
                }
            }

            ob_start();
            if (function_exists('imagewebp')) {
                $ext = 'webp';
                imagepalettetotruecolor($target);
                imagealphablending($target, true);
                imagesavealpha($target, true);
                imagewebp($target, null, self::WEBP_QUALITY);
            } else {
                $ext = 'jpg';
                // Aplatir l'éventuelle transparence sur fond blanc pour JPEG
                $flat = imagecreatetruecolor(imagesx($target), imagesy($target));
                if ($flat !== false) {
                    $white = imagecolorallocate($flat, 255, 255, 255);
                    imagefilledrectangle($flat, 0, 0, imagesx($target), imagesy($target), $white);
                    imagecopy($flat, $target, 0, 0, 0, 0, imagesx($target), imagesy($target));
                    imagejpeg($flat, null, self::JPEG_QUALITY);
                    imagedestroy($flat);
                } else {
                    imagejpeg($target, null, self::JPEG_QUALITY);
                }
            }
            $encoded = ob_get_clean();

            if ($target !== $source) {
                imagedestroy($target);
            }

            if (! is_string($encoded) || $encoded === '') {
                return null;
            }

            return ['bytes' => $encoded, 'ext' => $ext];
        } finally {
            imagedestroy($source);
        }
    }

    public function storeSanitizedImage(UploadedFile $file, string $directory, string $disk = 'local'): string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return (string) $file->store($directory, $disk);
        }

        $optimized = $this->optimizeBytes($raw);
        if ($optimized === null) {
            return (string) $file->store($directory, $disk);
        }

        $path = trim($directory, '/').'/'.Str::random(40).'.'.$optimized['ext'];
        Storage::disk($disk)->put($path, $optimized['bytes']);

        return $path;
    }
}
