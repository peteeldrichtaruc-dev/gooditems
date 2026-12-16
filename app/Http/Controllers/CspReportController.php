<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Browsers post Content-Security-Policy violations here (both the older
 * "csp-report" body and the Reporting API's list). They go to their own log
 * (storage/logs/csp-*.log) so the policy can be checked before enforcing it.
 */
class CspReportController extends Controller
{
    public const MAX_REPORTS = 20;

    public function __invoke(Request $request): Response
    {
        $body = json_decode($request->getContent(), true);
        $reports = match (true) {
            is_array($body) && isset($body['csp-report']) => [$body['csp-report']],
            is_array($body) && array_is_list($body) => array_map(fn ($r) => $r['body'] ?? [], $body),
            default => [],
        };

        foreach (array_slice($reports, 0, self::MAX_REPORTS) as $report) {
            if (! is_array($report)) {
                continue;
            }

            Log::channel('csp')->warning('CSP violation', [
                'page' => Str::limit((string) ($report['document-uri'] ?? $report['documentURL'] ?? ''), 300),
                'directive' => Str::limit((string) ($report['effective-directive'] ?? $report['effectiveDirective'] ?? $report['violated-directive'] ?? ''), 100),
                'blocked' => Str::limit((string) ($report['blocked-uri'] ?? $report['blockedURL'] ?? ''), 300),
                'source' => Str::limit((string) ($report['source-file'] ?? $report['sourceFile'] ?? ''), 300),
            ]);
        }

        return response()->noContent();
    }
}
