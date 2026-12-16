<?php

namespace App\Support;

use App\Models\Payout;
use App\Models\ProblemReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The Terms of Use, Seller Agreement and Privacy Policy. Each is a Markdown
 * file in resources/legal with a version and effective date at the top. Names,
 * emails and live figures come from config and settings through {placeholders},
 * so nothing is typed twice and a change in .env shows up everywhere.
 */
class Legal
{
    public const DOCUMENTS = [
        'terms' => 'Terms of Use',
        'seller-terms' => 'Seller Agreement',
        'privacy' => 'Privacy Policy',
        'refunds' => 'Returns & Refunds Policy',
    ];

    /** @return array{legal_name: string, support_email: string, privacy_email: string, legal_email: string, sellers_email: string, business_address: string} */
    public static function contact(): array
    {
        return array_map('strval', config('gooditems.contact'));
    }

    /** The version people agree to, e.g. "2026-12-16". */
    public static function version(string $document): string
    {
        return self::frontMatter($document)['version'];
    }

    /**
     * @return array{key: string, title: string, version: string, effective: Carbon, summary: string, html: string, toc: list<array{id: string, title: string}>}
     */
    public static function document(string $document): array
    {
        $meta = self::frontMatter($document);
        $markdown = strtr($meta['body'], self::replacements());

        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        // Sections get ids, so the contents list can link to them.
        $toc = [];
        $html = (string) preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $m) use (&$toc) {
            $title = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5);
            $id = Str::slug($title);
            $toc[] = ['id' => $id, 'title' => $title];

            return '<h2 id="'.e($id).'">'.$m[1].'</h2>';
        }, $html);

        return [
            'key' => $document,
            'title' => self::DOCUMENTS[$document],
            'version' => $meta['version'],
            'effective' => Carbon::parse($meta['effective'], config('app.timezone')),
            'summary' => strtr($meta['summary'], self::plainReplacements()),
            'html' => $html,
            'toc' => $toc,
        ];
    }

    /** @return array{version: string, effective: string, summary: string, body: string} */
    private static function frontMatter(string $document): array
    {
        if (! array_key_exists($document, self::DOCUMENTS)) {
            throw new RuntimeException("Unknown legal document [{$document}].");
        }

        $raw = (string) file_get_contents(resource_path("legal/{$document}.md"));
        if (! preg_match('/\A---\R(.*?)\R---\R(.*)\z/s', $raw, $m)) {
            throw new RuntimeException("resources/legal/{$document}.md needs a front matter block.");
        }

        $meta = [];
        foreach (preg_split('/\R/', trim($m[1])) as $line) {
            [$key, $value] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
            $meta[$key] = trim($value, '"');
        }

        return [
            'version' => $meta['version'] ?? throw new RuntimeException("{$document}.md has no version."),
            'effective' => $meta['effective'] ?? $meta['version'],
            'summary' => $meta['summary'] ?? '',
            'body' => $m[2],
        ];
    }

    /** Placeholders inside Markdown: emails become mailto links. */
    private static function replacements(): array
    {
        $plain = self::plainReplacements();
        foreach (['support_email', 'privacy_email', 'legal_email', 'sellers_email'] as $key) {
            $email = self::contact()[$key];
            $plain['{'.$key.'}'] = "[{$email}](mailto:{$email})";
        }

        foreach (self::DOCUMENTS as $key => $title) {
            $plain['{link:'.$key.'}'] = '['.$title.']('.route('legal.'.$key).')';
        }

        return $plain;
    }

    /** @return array<string, string> */
    private static function plainReplacements(): array
    {
        $contact = self::contact();

        return [
            '{app}' => (string) config('app.name'),
            '{url}' => rtrim((string) config('app.url'), '/'),
            '{legal_name}' => $contact['legal_name'],
            '{business_address}' => $contact['business_address'],
            '{support_email}' => $contact['support_email'],
            '{privacy_email}' => $contact['privacy_email'],
            '{legal_email}' => $contact['legal_email'],
            '{sellers_email}' => $contact['sellers_email'],
            '{commission}' => Commission::percent(Commission::platformBps()),
            '{payout_minimum}' => Money::format(Payout::MINIMUM_CENTS),
            '{cod_limit}' => Money::format(CodLimit::cents()),
            '{payment_window}' => (string) config('services.paymongo.payment_window'),
            '{report_days}' => (string) ProblemReport::REPORT_DAYS,
            '{reply_days}' => (string) ProblemReport::REPLY_DAYS,
            '{return_days}' => (string) ProblemReport::RETURN_DAYS,
            '{confirm_days}' => (string) ProblemReport::CONFIRM_DAYS,
            '{escalate_days}' => (string) ProblemReport::ESCALATE_DAYS,
            '{max_photos}' => (string) ProblemReport::MAX_PHOTOS,
        ];
    }
}
