<?php

/*
| Only what differs from the package's defaults (vendor/inertiajs/inertia-laravel/
| config/inertia.php); Laravel merges this over them.
|
| The pages live in resources/js/Pages. The package looks in js/pages, which only
| works on a case-insensitive disk (the Windows checkout behind the dev
| container), not on Linux (CI, the production image).
*/

return [

    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [
            resource_path('js/Pages'),
        ],
        'extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],

];
