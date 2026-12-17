<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

/**
 * The search and sharing tags for a storefront page: meta description,
 * canonical URL, robots, and the Open Graph image and type. Pages render
 * them through the PageMeta component, so they're in the SSR head.
 */
class PageMeta
{
    /**
     * @param  array<string, string>  $extra  Additional Open Graph properties (e.g. product:price:amount).
     * @param  list<array<string, mixed>>  $schema  schema.org objects (App\Support\StructuredData).
     * @return array{description: string, canonical: string, image: string|null, type: string, robots: string|null, extra: array<string, string>, json_ld: string|null}
     */
    public static function make(
        string $description,
        string $canonical,
        ?string $image = null,
        string $type = 'website',
        bool $index = true,
        array $extra = [],
        array $schema = [],
    ): array {
        // Pages without a picture of their own share the Gooditems sign.
        if ($image === null) {
            $image = self::defaultImage();
            $extra += ['og:image:width' => '1200', 'og:image:height' => '630'];
        }

        return [
            'description' => Str::limit(trim((string) preg_replace('/\s+/u', ' ', $description)), 160),
            'canonical' => $canonical,
            'image' => $image,
            'type' => $type,
            'robots' => $index ? null : 'noindex, follow',
            'extra' => $extra,
            'json_ld' => StructuredData::encode($schema),
        ];
    }

    /** The sharing image source, built by Vite (scripts/brand-assets.php makes it). */
    public const DEFAULT_IMAGE = 'resources/images/brand/generated/gooditems-social.png';

    /** Absolute, hashed URL of the 1200×630 sharing image. */
    public static function defaultImage(): string
    {
        return url(Vite::asset(self::DEFAULT_IMAGE));
    }
}
