<?php

/*
| Response headers set by App\Http\Middleware\SecurityHeaders.
*/

return [

    // Report-only until we've seen a clean week of reports in production
    // (storage/logs/csp-*.log); then set CSP_ENFORCE=true. docs/DEPLOYMENT.md.
    'csp_enforce' => (bool) env('CSP_ENFORCE', false),

    // HSTS tells browsers to use HTTPS only. On in production; never on a
    // site that might still be served over plain HTTP.
    'hsts' => (bool) env('HSTS', env('APP_ENV') === 'production'),

];
