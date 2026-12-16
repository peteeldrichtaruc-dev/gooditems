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

];
