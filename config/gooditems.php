<?php

return [

    /*
    | Demo storefront data (App\Support\StorefrontDemoData).
    | Only ever used in the local environment; set to false locally to see the
    | empty states. Production ignores this flag and never shows demo data.
    | Removed in roadmap chunk 3, when the home page switches to real queries.
    */
    'demo_data' => (bool) env('GOODITEMS_DEMO_DATA', true),

];
