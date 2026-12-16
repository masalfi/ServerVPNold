<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class HostResolver
{
    /**
     * The app gives up after 3 seconds, so lookups are cached. After 5 minutes the old address is
     * still served once while a new lookup runs after the response.
     */
    public static function ip(string $host): string
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $host;
        }

        return Cache::flexible("dns:$host", [300, 3600], fn () => gethostbyname($host));
    }
}
