<?php

namespace Database\Factories;

use App\Models\VpnServer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VpnServer> */
class VpnServerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Jakarta 1',
            'country' => 'Indonesia',
            'flag' => 'id',
            'status' => VpnServer::FREE,
            'username' => 'vpnuser',
            'password' => 'vpnpass',
            'config_udp' => "client\nproto udp\nremote 10.0.0.1 1194\n",
            'config_tcp' => null,
        ];
    }

    public function pro(): static
    {
        return $this->state(['status' => VpnServer::PRO]);
    }

    public function tcpOnly(): static
    {
        return $this->state(['config_udp' => null, 'config_tcp' => "client\nproto tcp\nremote 10.0.0.2 443\n"]);
    }
}
