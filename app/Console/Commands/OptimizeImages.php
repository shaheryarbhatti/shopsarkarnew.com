<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Review;
use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * One-off (re-runnable) bulk converter: turns every already-uploaded product and
 * review image into a resized WebP. New uploads are optimised automatically by
 * ImageOptimizer; this catches the images that existed before that was added.
 */
class OptimizeImages extends Command
{
    protected $signature = 'images:optimize {--dry-run : Only report what would change, without touching any file}';

    protected $description = 'Resize and convert existing product/review images to WebP';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $disk = Storage::disk('public');

        $converted = 0;
        $savedBytes = 0;
        $skipped = 0;

        // Each target: a model record + the column that holds the image path.
        $targets = [
            'Product thumbnail' => Product::whereNotNull('thumbnail')->get()
                ->map(fn ($m) => [$m, 'thumbnail']),
            'Product image'     => ProductMedia::where('type', 'image')->whereNotNull('file_path')->get()
                ->map(fn ($m) => [$m, 'file_path']),
            'Video/YouTube poster' => ProductMedia::whereNotNull('poster_path')->get()
                ->map(fn ($m) => [$m, 'poster_path']),
            'Review photo'      => Review::whereNotNull('image_path')->get()
                ->map(fn ($m) => [$m, 'image_path']),
        ];

        foreach ($targets as $label => $rows) {
            foreach ($rows as [$model, $column]) {
                $path = $model->{$column};

                if (! $path || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'webp') {
                    $skipped++;
                    continue;
                }
                if (! $disk->exists($path)) {
                    $this->warn("  missing: {$path}");
                    $skipped++;
                    continue;
                }

                $before = $disk->size($path);

                if ($dry) {
                    $this->line("  would convert [{$label}] {$path} (" . $this->kb($before) . ')');
                    $converted++;
                    continue;
                }

                $newPath = ImageOptimizer::convertStored($path);

                if (! $newPath) {
                    $this->warn("  failed: {$path}");
                    $skipped++;
                    continue;
                }

                $model->update([$column => $newPath]);

                $after = $disk->exists($newPath) ? $disk->size($newPath) : $before;
                $savedBytes += max(0, $before - $after);
                $converted++;
                $this->line("  ✓ [{$label}] " . $this->kb($before) . ' → ' . $this->kb($after));
            }
        }

        $this->newLine();
        if ($dry) {
            $this->info("Dry run: {$converted} image(s) would be converted, {$skipped} skipped.");
        } else {
            $this->info("Done: {$converted} converted, {$skipped} skipped, saved " . $this->kb($savedBytes) . '.');
        }

        return self::SUCCESS;
    }

    private function kb(int $bytes): string
    {
        return round($bytes / 1024) . ' KiB';
    }
}
