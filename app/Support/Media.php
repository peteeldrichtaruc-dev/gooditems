<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Where uploads live and how their resized copies are found.
 *
 * Every upload goes to one disk (config filesystems.media: "public" locally,
 * "r2" in production). Next to each original, MakeImageVariants writes WebP
 * copies named "{name}-{width}.webp". The model keeps what was made as
 * {width, height, widths} in a "*_variants" column; until then (or if making
 * them failed) the original is shown.
 */
class Media
{
    /** Widths of the WebP copies. Smaller originals get a copy at their own width too. */
    public const WIDTHS = [400, 800, 1600];

    public static function diskName(): string
    {
        return (string) config('filesystems.media', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function variantPath(string $path, int $width): string
    {
        $dot = strrpos($path, '.');
        $base = $dot === false ? $path : substr($path, 0, $dot);

        return "{$base}-{$width}.webp";
    }

    /**
     * The address of the smallest copy at least $width wide (or the largest
     * there is). No $width, or no copies yet, gives the original.
     *
     * @param  array{width?: int, height?: int, widths?: list<int>}|null  $variants
     */
    public static function url(?string $path, ?array $variants = null, ?int $width = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $widths = $variants['widths'] ?? [];
        if ($width === null || $widths === []) {
            return self::disk()->url($path);
        }

        sort($widths);
        $pick = collect($widths)->first(fn (int $w) => $w >= $width) ?? end($widths);

        return self::disk()->url(self::variantPath($path, $pick));
    }

    /**
     * "url 400w, url 800w, …" for <img srcset>, or null until copies exist.
     *
     * @param  array{width?: int, height?: int, widths?: list<int>}|null  $variants
     */
    public static function srcset(?string $path, ?array $variants): ?string
    {
        $widths = $variants['widths'] ?? [];
        if ($path === null || $path === '' || $widths === []) {
            return null;
        }

        sort($widths);

        return collect($widths)
            ->map(fn (int $w) => self::disk()->url(self::variantPath($path, $w))." {$w}w")
            ->implode(', ');
    }

    /**
     * Delete originals and every copy that could have been made from them.
     *
     * @param  string|list<string|null>|null  $paths
     */
    public static function delete(string|array|null $paths): void
    {
        $files = collect((array) $paths)->filter()->flatMap(fn (string $path) => [
            $path,
            ...array_map(fn (int $w) => self::variantPath($path, $w), self::WIDTHS),
        ]);

        // Copies at an original's own width (smaller than 1600) have other names;
        // look for them next to the original.
        $extra = collect((array) $paths)->filter()->flatMap(function (string $path) {
            $dir = dirname($path);
            $pattern = '/^'.preg_quote(basename(self::variantPath($path, 0), '-0.webp'), '/').'-\d+\.webp$/';

            return collect(self::disk()->files($dir === '.' ? '' : $dir))
                ->filter(fn (string $file) => preg_match($pattern, basename($file)) === 1);
        });

        $all = $files->merge($extra)->unique()->values()->all();
        if ($all !== []) {
            self::disk()->delete($all);
        }
    }
}
