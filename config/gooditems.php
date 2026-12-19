<?php

/*
| Gooditems' own settings.
*/

return [

    /*
    | Who runs the marketplace and how to reach them. Shown in the Terms,
    | Seller Agreement and Privacy Policy (App\Support\Legal) and the footer.
    | Set the real values in .env before launch (docs/ROADMAP.md › chunk 12).
    */
    'contact' => [
        'legal_name' => env('LEGAL_NAME', env('APP_NAME', 'Gooditems')),
        'support_email' => env('SUPPORT_EMAIL', 'support@gooditems.ph'),
        // The Data Protection Officer (RA 10173), named as a role.
        'privacy_email' => env('PRIVACY_EMAIL', 'privacy@gooditems.ph'),
        'legal_email' => env('LEGAL_EMAIL', 'legal@gooditems.ph'),
        'sellers_email' => env('SELLERS_EMAIL', 'sellers@gooditems.ph'),
        'business_address' => env('BUSINESS_ADDRESS', 'Philippines'),
    ],

    /*
    | Demo site notice: a strip at the top of every page (resources/js/Components/
    | DemoBanner.vue) while DEMO_MODE is on. A safety notice, so it can't be
    | dismissed. DEMO_BANNER_TEXT replaces the wording; empty keeps the default.
    */
    // "Designed and built by …" in the storefront footer. An empty CREDIT_NAME
    // hides the line; an empty CREDIT_URL shows the name without a link.
    'credit' => [
        'name' => env('CREDIT_NAME', 'Pete Eldrich Taruc'),
        'url' => env('CREDIT_URL', 'https://www.peteeldrichtaruc.dev/'),
    ],

    'demo' => [
        'enabled' => (bool) env('DEMO_MODE', false),
        'banner' => env('DEMO_BANNER_TEXT') ?: 'Demo site: payments run in the PayMongo sandbox, so no real money is taken. Please do not enter real card or GCash details. Orders, stalls and deliveries are not real.',
        /*
        | New accounts count as verified at sign-up, so visitors can check out and
        | open a store without a mail link (no mail is sent). Only for a demo: real
        | shoppers need the verification mail, so keep this false in launch mode.
        */
        'auto_verify_email' => (bool) env('AUTO_VERIFY_EMAIL', false),
    ],

];
