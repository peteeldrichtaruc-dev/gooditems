<?php

namespace App\Support;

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
}
