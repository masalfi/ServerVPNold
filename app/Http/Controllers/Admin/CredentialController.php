<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VpnServer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Changes the VPN username and password of many servers at once. */
class CredentialController extends Controller
{
    public function edit(): View
    {
        return view('servers.credentials', [
            'servers' => VpnServer::orderBy('name')->get(['id', 'name', 'country', 'status', 'username']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'servers' => ['required', 'array', Rule::exists('vpnserver', 'id')],
            'vpn_username' => ['nullable', 'string', 'max:255', 'required_without:vpn_password'],
            'vpn_password' => ['nullable', 'string', 'max:255'],
        ], [
            'servers.required' => 'Pilih minimal satu server.',
            'servers.exists' => 'Ada server yang sudah dihapus. Muat ulang halaman lalu pilih lagi.',
            'vpn_username.required_without' => 'Isi username, password, atau keduanya.',
        ]);

        // A field left empty keeps the value each server already has.
        $count = VpnServer::whereKey($data['servers'])->update(array_filter([
            'username' => $data['vpn_username'] ?? null,
            'password' => $data['vpn_password'] ?? null,
        ], fn ($value) => $value !== null));

        return redirect()->route('servers.index')->with('status', "Akun VPN di $count server diperbarui.");
    }
}
