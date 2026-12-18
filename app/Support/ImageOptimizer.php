<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Shrinks and re-encodes uploaded images to WebP before they are stored, so the
 * storefront serves small, fast-loading images without the owner having to
 * compress anything by hand. Used for every product / review image upload.
 */
class ImageOptimizer
{
    /**
     * Resize an uploaded image so its longest side is at most $maxDimension,
     * re-encode it as WebP, store it on the public disk under $folder, and
     * return the stored path (…/<random>.webp).
     *
     * If the file can't be processed (unexpected format, GD issue, …) the
     * original is stored unchanged so an upload never fails because of this.
     */
    public static function store(
        UploadedFile $file,
        string $folder,
        int $maxDimension = 1200,
        int $quality = 78
    ): string {
        try {
            $image = Image::read($file->getRealPath());

            // scaleDown keeps the aspect ratio and only ever shrinks (never
            // upscales a small image), fitting it inside the given box.
            $image->scaleDown($maxDimension, $maxDimension);

            $encoded = $image->toWebp($quality);

            $path = trim($folder, '/') . '/' . Str::random(40) . '.webp';
            Storage::disk('public')->put($path, (string) $encoded);

            return $path;
        } catch (\Throwable $e) {
            report($e);

            // Never block an upload — fall back to the raw file.
            return $file->store($folder, 'public');
        }
    }
}
