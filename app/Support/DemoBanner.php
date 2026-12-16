<?php

namespace App\Support;

/** The demo site notice (config/gooditems.php › demo): its text, or null when it's off. */
class DemoBanner
{
    public static function text(): ?string
    {
        return config('gooditems.demo.enabled') ? (string) config('gooditems.demo.banner') : null;
    }
}
