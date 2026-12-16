<?php

namespace Tests\Unit;

use App\Support\OvpnConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OvpnConfigTest extends TestCase
{
    #[DataProvider('configs')]
    public function test_it_reads_the_first_remote(string $config, array $expected): void
    {
        $parsed = OvpnConfig::parse($config);

        $this->assertSame($expected, [$parsed->host, $parsed->port, $parsed->protocol]);
    }

    public static function configs(): array
    {
        return [
            'host and port' => ["client\nproto udp\nremote vpn.example.com 1194\n", ['vpn.example.com', '1194', 'udp']],
            'protocol on the remote line' => ["remote 1.2.3.4 443 tcp-client\nproto udp", ['1.2.3.4', '443', 'tcp']],
            'windows line endings' => ["proto tcp\r\nremote 1.2.3.4 8443\r\nclient", ['1.2.3.4', '8443', 'tcp']],
            'separate port' => ["remote 1.2.3.4\nport 53\nproto udp4", ['1.2.3.4', '53', 'udp']],
            'default port' => ['remote 1.2.3.4', ['1.2.3.4', '1194', null]],
            'commented and lookalike lines' => ["#remote 9.9.9.9 1\n;remote 8.8.8.8 2\nremote-cert-tls server\nremote 1.2.3.4 1195", ['1.2.3.4', '1195', null]],
        ];
    }

    public function test_it_returns_null_without_a_remote(): void
    {
        $this->assertNull(OvpnConfig::parse("client\nremote-cert-tls server"));
        $this->assertNull(OvpnConfig::parse(null));
    }
}
