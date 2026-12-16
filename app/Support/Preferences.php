<?php

namespace App\Support;

use App\Models\Setting;

class Preferences
{
    public const AD_SLOTS = ['banner_ad', 'interstitial_ad', 'open_ad', 'native_ad', 'rewarded_ad'];

    private const DEFAULTS = [
        'show_ads' => true,
        'redirect_app' => false,
        'redirect_url' => null,
        'keywords' => null,
    ];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $defaults = self::DEFAULTS;
        foreach (self::AD_SLOTS as $slot) {
            $defaults[$slot] = null;
            $defaults["{$slot}2"] = null;
        }

        return array_merge($defaults, array_intersect_key(
            Setting::all()->pluck('value', 'key')->all(),
            $defaults,
        ));
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key];
    }

    /** @param array<string, mixed> $values */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /**
     * The shape the app's ServerConfig model reads.
     *
     * The app never looks at show_ads, so ad ids are withheld to really turn ads off.
     * It compares redirect_app with the string "true".
     *
     * @return array<string, mixed>
     */
    public static function payload(): array
    {
        $settings = self::all();
        $payload = ['show_ads' => (bool) $settings['show_ads']];

        foreach (['', '2'] as $suffix) {
            foreach (self::AD_SLOTS as $slot) {
                $payload[$slot.$suffix] = $settings['show_ads'] ? $settings[$slot.$suffix] : null;
            }
        }

        return $payload + [
            'redirect_app' => $settings['redirect_app'] && $settings['redirect_url'] ? 'true' : 'false',
            'redirect_url' => $settings['redirect_url'],
            'keywords' => $settings['keywords'],
        ];
    }
}
