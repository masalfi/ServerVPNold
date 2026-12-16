<?php

namespace App\Support;

class Country
{
    /** @return array<string, string> code => name */
    public static function all(): array
    {
        return config('countries');
    }

    public static function codeFor(?string $name): ?string
    {
        $name = mb_strtolower(trim((string) $name));

        foreach (self::all() as $code => $label) {
            if ($name === mb_strtolower($label)) {
                return $code;
            }
        }

        return null;
    }

    /** Stored in the database and sent to the app as is, which loads it because it starts with "http". */
    public static function flagUrl(string $code): string
    {
        return url("flags/$code.png");
    }

    /** The country code behind one of our own flag URLs, or behind one from countryflags.io, which shut down. */
    public static function codeInUrl(?string $flag): ?string
    {
        $pattern = '~(?:/flags/([a-z]{2})\.png$|countryflags\.io/([a-z]{2})/)~i';

        return preg_match($pattern, (string) $flag, $match) ? strtolower(end($match)) : null;
    }
}
