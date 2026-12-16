<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServerRequest;
use App\Models\VpnServer;
use App\Support\Country;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class ServerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $tier = in_array($request->query('tier'), ['free', 'pro'], true) ? $request->query('tier') : null;

        // Configs hold base64 certificates that match almost any word, so they are
        // only searched for something that looks like a host or an address.
        $columns = ['name', 'country', ...(str_contains($search, '.') ? ['config_udp', 'config_tcp'] : [])];

        $servers = VpnServer::query()
            ->when($tier, fn ($query) => $query->where('status', $tier === 'pro' ? VpnServer::PRO : VpnServer::FREE))
            ->when($search !== '', fn ($query) => $query->whereAny(
                $columns, 'like', '%'.addcslashes($search, '%_\\').'%',
            ))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $pro = VpnServer::where('status', VpnServer::PRO)->count();
        $total = VpnServer::count();

        return view('servers.index', [
            'servers' => $servers,
            'search' => $search,
            'tier' => $tier,
            'counts' => ['all' => $total, 'free' => $total - $pro, 'pro' => $pro],
        ]);
    }

    public function create(Request $request): View
    {
        $source = VpnServer::find($request->query('from'));

        return $this->form($source ? $source->replicate(['slug']) : new VpnServer(['status' => VpnServer::FREE]), $source);
    }

    public function store(ServerRequest $request): RedirectResponse
    {
        $server = VpnServer::create($request->serverData());
        defer(fn () => $server->server_ip);

        return redirect()->route('servers.index')->with('status', "Server {$server->name} ditambahkan.");
    }

    public function edit(VpnServer $server): View
    {
        return $this->form($server);
    }

    public function update(ServerRequest $request, VpnServer $server): RedirectResponse
    {
        $server->update($request->serverData());
        defer(fn () => $server->server_ip);

        return redirect()->route('servers.index')->with('status', "Perubahan pada {$server->name} disimpan.");
    }

    public function status(Request $request, VpnServer $server): JsonResponse|RedirectResponse
    {
        $server->update($request->validate(['status' => ['required', 'integer', 'in:0,1']]));
        $message = "{$server->name} sekarang ".($server->isPro() ? 'khusus Pro.' : 'gratis.');

        return $request->expectsJson()
            ? $this->reply($message, ['status' => $server->status])
            : back()->with('status', $message);
    }

    public function destroy(VpnServer $server): RedirectResponse
    {
        $server->delete();

        return back()->with('status', "Server {$server->name} dihapus.");
    }

    private function form(VpnServer $server, ?VpnServer $copiedFrom = null): View
    {
        $code = Country::codeInUrl($server->flag);

        return view('servers.form', [
            'server' => $server,
            'copiedFrom' => $copiedFrom,
            // Left blank when the flag simply follows the country.
            'customFlag' => $code !== null && $code === Country::codeFor($server->country) ? null : $server->flag,
            'countries' => Country::all(),
        ]);
    }
}
