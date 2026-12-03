<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ré-encode côté serveur les images envoyées via PHP GD afin de supprimer
 * toutes les métadonnées EXIF/GPS et borner les dimensions maximales.
 */
class ImageSanitizer
{
    public const MAX_DIMENSION = 1920;

    public function storeSanitizedImage(UploadedFile $file, string $directory, string $disk = 'local'): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return (string) $file->store($directory, $disk);
        }

        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            return (string) $file->store($directory, $disk);
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            return (string) $file->store($directory, $disk);
        }

        try {
            $width = imagesx($source);
            $height = imagesy($source);
            $target = $source;

            if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
                $ratio = min(self::MAX_DIMENSION / max(1, $width), self::MAX_DIMENSION / max(1, $height));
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

            $mime = (string) $file->getMimeType();
            ob_start();
            $ext = 'jpg';
            if ($mime === 'image/png') {
                $ext = 'png';
                imagesavealpha($target, true);
                imagepng($target, null, 6);
            } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
                $ext = 'webp';
                imagewebp($target, null, 85);
            } else {
                imagejpeg($target, null, 85);
            }
            $encoded = ob_get_clean();

            if ($target !== $source) {
                imagedestroy($target);
            }

            if (! is_string($encoded) || $encoded === '') {
                return (string) $file->store($directory, $disk);
            }

            $path = trim($directory, '/').'/'.Str::random(40).'.'.$ext;
            Storage::disk($disk)->put($path, $encoded);

            return $path;
        } finally {
            imagedestroy($source);
        }
    }
}
