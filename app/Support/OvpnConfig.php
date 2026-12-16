<?php

namespace App\Support;

final readonly class OvpnConfig
{
    private function __construct(
        public string $host,
        public string $port,
        public ?string $protocol,
    ) {}

    /** Reads the first `remote` line. Returns null when there is none. */
    public static function parse(?string $config): ?self
    {
        $config ??= '';

        if (! preg_match('/^[ \t]*remote[ \t]+(\S+)(?:[ \t]+(\d{1,5}))?(?:[ \t]+(\S+))?/mi', $config, $remote)) {
            return null;
        }

        $port = $remote[2] ?? '';
        if ($port === '') {
            $port = preg_match('/^[ \t]*r?port[ \t]+(\d{1,5})/mi', $config, $match) ? $match[1] : '1194';
        }

        $protocol = $remote[3] ?? '';
        if ($protocol === '' && preg_match('/^[ \t]*proto[ \t]+(\S+)/mi', $config, $match)) {
            $protocol = $match[1];
        }

        return new self($remote[1], $port, match (strtolower(substr($protocol, 0, 3))) {
            'tcp' => 'tcp',
            'udp' => 'udp',
            default => null,
        });
    }
}
