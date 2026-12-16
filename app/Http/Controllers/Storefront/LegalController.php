<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\Legal;
use App\Support\PageMeta;
use Inertia\Inertia;
use Inertia\Response;

/** /terms, /seller-terms and /privacy, from resources/legal (App\Support\Legal). */
class LegalController extends Controller
{
    public function __invoke(string $document): Response
    {
        $doc = Legal::document($document);

        return Inertia::render('Storefront/Legal', [
            'document' => [
                'key' => $doc['key'],
                'title' => $doc['title'],
                'version' => $doc['version'],
                'effective' => $doc['effective']->format('F j, Y'),
                'effective_iso' => $doc['effective']->toDateString(),
                'upcoming' => $doc['effective']->isFuture(),
                'summary' => $doc['summary'],
                'html' => $doc['html'],
                'toc' => $doc['toc'],
            ],
            'documents' => collect(Legal::DOCUMENTS)
                ->map(fn (string $title, string $key) => ['key' => $key, 'title' => $title, 'url' => route('legal.'.$key)])
                ->values(),
            'contact' => Legal::contact(),
            'meta' => PageMeta::make($doc['summary'], route('legal.'.$document)),
        ]);
    }
}
