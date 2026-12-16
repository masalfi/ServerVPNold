<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VpnServer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServerController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): JsonResponse
    {
        return $this->list($request, VpnServer::orderBy('status'), udpIdPort: 'tcp_port');
    }

    public function free(Request $request): JsonResponse
    {
        return $this->list($request, VpnServer::where('status', VpnServer::FREE), udpIdPort: 'udp_port');
    }

    public function pro(Request $request): JsonResponse
    {
        return $this->list($request, VpnServer::where('status', VpnServer::PRO), udpIdPort: 'udp_port');
    }

    private function random(Request $request): JsonResponse
    {
        $server = VpnServer::where('status', VpnServer::FREE)->inRandomOrder()->first();

        return $server
            ? $this->reply('Berhasil mendapatkan random VPN', $this->detail($request, $server))
            : $this->reply('There is no data', success: false);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        if (strtolower($slug) === 'random') {
            return $this->random($request);
        }

        $server = VpnServer::where('slug', $slug)->first();

        return $server
            ? $this->reply('Success load VPN Detail', $this->detail($request, $server))
            : $this->reply('VPN is not valid', success: false);
    }

    /**
     * A server with both protocols is listed twice, once per protocol.
     *
     * The app marks the selected server by comparing the id in /free and /pro with the one from
     * detail(), so those must match. /allservers has always used the TCP port and the app does not call it.
     */
    private function list(Request $request, Builder $query, string $udpIdPort): JsonResponse
    {
        if ($request->input('page') !== null) {
            $query->forPage(max(1, $request->integer('page')), self::PER_PAGE);
        }

        $entries = [];
        foreach ($query->get() as $server) {
            foreach ($server->protocols() as $protocol) {
                $entries[] = array_merge($server->toArray(), [
                    'port' => $server->{"{$protocol}_port"},
                    'protocol' => $protocol,
                    'id' => $server->slug.$server->{$protocol === 'udp' ? $udpIdPort : 'tcp_port'}.$protocol,
                ]);
            }
        }

        return $this->reply('All Servers loaded', $entries);
    }

    /** @return array<string, mixed> */
    private function detail(Request $request, VpnServer $server): array
    {
        $protocol = $request->input('protocol') === 'tcp' ? 'tcp' : 'udp';

        // The app keeps asking again when config is null, so send the protocol the server does have.
        if (blank($server->{"config_$protocol"})) {
            $protocol = $server->protocols()[0] ?? $protocol;
        }

        $port = $server->{"{$protocol}_port"};

        return array_merge($server->toArray(), [
            'username' => $server->username,
            'password' => $server->password,
            'id' => $server->slug.$port.$protocol,
            'port' => $port,
            'protocol' => $protocol,
            'config' => $server->{"config_$protocol"},
        ]);
    }
}
