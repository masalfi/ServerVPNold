@php $chosen = array_map('intval', (array) old('servers', [])); @endphp
<x-layout title="Ganti akun VPN massal">
    <a href="{{ route('servers.index') }}" class="-ml-3 inline-flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-link hover:bg-sunken">Kembali ke daftar server</a>
    <h1 class="mt-1 text-2xl font-semibold">Ganti akun VPN massal</h1>
    <p class="mt-1 max-w-prose text-sm leading-relaxed text-muted">Satu username dan password untuk banyak server sekaligus.</p>

    @if ($servers->isEmpty())
        <x-card class="mt-6 text-center">
            <p class="font-semibold">Belum ada server</p>
            <x-button :href="route('servers.create')" class="mt-5">Tambah server pertama</x-button>
        </x-card>
    @else
        <form method="POST" action="{{ route('servers.credentials.update') }}" class="mt-6 space-y-6" data-bulk
            data-confirm="Username dan password lama di server yang dipilih akan diganti. Lanjutkan?" data-confirm-action="Ganti akun VPN">
            @csrf @method('PUT')

            <x-card title="Akun baru" hint="Kolom yang kosong tidak mengubah nilai yang sekarang.">
                <div class="grid gap-5 md:grid-cols-2">
                    <x-field name="vpn_username" label="Username VPN" maxlength="255" autocomplete="off" spellcheck="false" />
                    <x-field name="vpn_password" label="Password VPN" maxlength="255" autocomplete="off" spellcheck="false" />
                </div>
            </x-card>

            <x-card>
                <fieldset @error('servers') aria-describedby="servers-error" @enderror>
                    <legend class="text-lg font-semibold">Server yang diganti</legend>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach (['all' => 'Pilih semua', 'free' => 'Hanya gratis', 'pro' => 'Hanya Pro', 'none' => 'Kosongkan'] as $pick => $label)
                            <x-button type="button" variant="quiet" data-pick="{{ $pick }}">{{ $label }}</x-button>
                        @endforeach
                    </div>
                    @error('servers') <p id="servers-error" class="mt-3 text-sm font-medium text-danger">{{ $message }}</p> @enderror

                    <div class="mt-4 divide-y divide-line border-y border-line">
                        @foreach ($servers as $server)
                            <label class="flex min-h-14 cursor-pointer items-center gap-4 py-2.5 has-checked:bg-brand-soft sm:px-3">
                                <input type="checkbox" name="servers[]" value="{{ $server->id }}" data-tier-of="{{ $server->isPro() ? 'pro' : 'free' }}"
                                    @checked(in_array($server->id, $chosen, true)) class="size-5 shrink-0 accent-brand">
                                <span class="grid min-w-0 flex-1 gap-x-6 sm:grid-cols-2">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold">{{ $server->name }}</span>
                                        <span class="block truncate text-sm text-muted">{{ $server->country }}, {{ $server->isPro() ? 'Pro' : 'gratis' }}</span>
                                    </span>
                                    <span class="truncate text-sm text-muted sm:self-center">{{ filled($server->username) ? 'Username sekarang: '.$server->username : 'Belum punya username' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </x-card>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                <x-button data-busy="Menyimpan…">Ganti akun VPN</x-button>
                <p data-picked role="status" class="text-sm text-muted"></p>
            </div>
        </form>
    @endif
</x-layout>
