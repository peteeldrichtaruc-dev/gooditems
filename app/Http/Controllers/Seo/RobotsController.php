<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * /robots.txt. Private areas aren't crawled; search results stay crawlable so
 * their "noindex" is seen (blocking them would let bare URLs into the index).
 * Anything but production asks not to be crawled at all.
 */
class RobotsController extends Controller
{
    public const PRIVATE = ['/admin', '/vendor', '/account', '/basket', '/checkout', '/profile', '/sell/apply', '/sell/application', '/webhooks', '/dev'];

    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        if (app()->isProduction()) {
            foreach (self::PRIVATE as $path) {
                $lines[] = "Disallow: {$path}";
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('sitemap');
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
