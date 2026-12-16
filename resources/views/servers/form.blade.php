@php $title = $server->exists ? 'Ubah '.$server->name : 'Tambah server'; @endphp
<x-layout :title="$title">
    <a href="{{ route('servers.index') }}" class="-ml-3 inline-flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-link hover:bg-sunken">Kembali ke daftar server</a>
    <h1 class="mt-1 text-2xl font-semibold break-words">{{ $title }}</h1>
    @if ($copiedFrom)
        <p class="mt-1 text-sm text-muted">Isian disalin dari {{ $copiedFrom->name }}. Ganti nama dan config-nya sebelum menyimpan.</p>
    @endif

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <form method="POST" data-server-form class="min-w-0 space-y-6"
            action="{{ $server->exists ? route('servers.update', $server) : route('servers.store') }}">
            @csrf
            @if ($server->exists) @method('PUT') @endif

            <x-card title="Config OpenVPN" hint="Pilih satu atau dua file .ovpn. Isinya masuk ke kolom UDP atau TCP sesuai protokolnya.">
                <label data-dropzone class="flex flex-col items-start gap-3 rounded-tile border-2 border-dashed border-control bg-canvas p-5 text-sm data-over:border-link data-over:bg-brand-soft sm:flex-row sm:items-center">
                    <input type="file" data-ovpn-files multiple accept=".ovpn,.conf,.txt"
                        class="max-w-full text-sm text-muted file:mr-4 file:min-h-11 file:rounded-control file:border-0 file:bg-brand file:px-5 file:font-semibold file:text-white hover:file:bg-brand-hover">
                    <span class="text-muted">atau tarik file ke sini</span>
                </label>

                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    @foreach (['udp', 'tcp'] as $protocol)
                        @php $name = "config_$protocol"; @endphp
                        <div class="min-w-0">
                            <label for="{{ $name }}" class="block text-sm font-medium">Config {{ strtoupper($protocol) }}</label>
                            <p data-endpoint="{{ $protocol }}" class="mt-0.5 mb-1.5 truncate text-sm text-muted tabular-nums data-[state=bad]:text-danger data-[state=ok]:text-ok"></p>
                            <textarea id="{{ $name }}" name="{{ $name }}" rows="9" spellcheck="false" wrap="off" placeholder="Kosongkan kalau tidak ada"
                                @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                                @class([
                                    'block w-full rounded-control border bg-surface px-3.5 py-2.5 font-mono text-xs leading-relaxed placeholder:font-sans placeholder:text-sm placeholder:text-muted',
                                    'border-danger' => $errors->has($name),
                                    'border-control' => ! $errors->has($name),
                                ])>{{ old($name, $server->$name) }}</textarea>
                            @error($name)
                                <p id="{{ $name }}-error" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card title="Yang dilihat pengguna">
                <div class="grid gap-5 md:grid-cols-2">
                    <x-field name="name" label="Nama server" :value="$server->name" required maxlength="255" placeholder="Contoh: Jakarta 1" />
                    <x-field name="country" label="Negara" :value="$server->country" required maxlength="64" list="country-list" autocomplete="off"
                        placeholder="Ketik lalu pilih" hint="Nama dalam bahasa Inggris. Bendera mengikuti negara." />
                    <div class="md:col-span-2">
                        <x-field name="flag" label="Bendera lain (opsional)" :value="$customFlag" maxlength="255" placeholder="https://…/gambar.png"
                            hint="Isi hanya kalau ingin memakai gambar sendiri, atau nama bendera yang sudah ada di dalam aplikasi, seperti russia." />
                    </div>
                </div>
                <datalist id="country-list">
                    @foreach ($countries as $name)<option value="{{ $name }}"></option>@endforeach
                </datalist>
            </x-card>

            <x-card title="Akses dan akun VPN">
                <fieldset>
                    <legend class="text-sm font-medium">Siapa yang boleh memakai server ini?</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach ([0 => ['Semua pengguna', 'Masuk daftar server gratis'], 1 => ['Pelanggan Pro', 'Masuk daftar server Pro']] as $value => [$label, $hint])
                            <label class="flex cursor-pointer items-start gap-3 rounded-tile border border-control p-4 has-checked:border-link has-checked:bg-brand-soft">
                                <input type="radio" name="status" value="{{ $value }}" @checked((int) old('status', $server->status) === $value) class="mt-0.5 size-5 accent-brand">
                                <span><span class="block text-sm font-medium">{{ $label }}</span><span class="block text-sm text-muted">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    @error('status') <p class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </fieldset>
                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <x-field name="vpn_username" label="Username VPN" :value="$server->username" maxlength="255" autocomplete="off" spellcheck="false" />
                    <x-field name="vpn_password" label="Password VPN" :value="$server->password" maxlength="255" autocomplete="off" spellcheck="false" />
                </div>
                <p class="mt-3 text-sm leading-relaxed text-muted">Boleh dikosongkan kalau aplikasi sudah punya akun VPN bawaan.</p>
            </x-card>

            <div class="flex flex-wrap gap-3">
                <x-button data-busy="Menyimpan…">{{ $server->exists ? 'Simpan perubahan' : 'Simpan server' }}</x-button>
                <x-button variant="quiet" :href="route('servers.index')">Batal</x-button>
            </div>
        </form>

        <aside class="lg:sticky lg:top-6" aria-label="Pratinjau">
            <h2 class="text-sm font-medium text-muted">Pratinjau</h2>
            <div data-preview class="mt-3 flex items-center gap-4 rounded-card border-2 border-link bg-surface p-4">
                <span class="grid size-[50px] shrink-0 place-items-center rounded-tile bg-brand-soft p-2">
                    <img data-preview-flag alt="" hidden class="max-h-full">
                </span>
                <span class="min-w-0 flex-1">
                    <span data-preview-name class="block font-semibold break-words">Nama server</span>
                    <span data-preview-country class="block text-sm break-words text-muted">Negara</span>
                </span>
                <span class="grid size-10 shrink-0 place-items-center rounded-full border-2 border-control">
                    <svg data-preview-lock hidden viewBox="0 0 20 20" class="size-5 fill-link" role="img" aria-label="Terkunci untuk pengguna gratis"><path d="M10 2a4 4 0 0 0-4 4v3H5a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1v-7a1 1 0 0 0-1-1h-1V6a4 4 0 0 0-4-4Zm-2 7V6a2 2 0 1 1 4 0v3H8Z"/></svg>
                </span>
            </div>
        </aside>
    </div>

    <script type="application/json" id="countries">{!! json_encode([
        'base' => url('flags'),
        'codes' => collect($countries)->flip()->mapWithKeys(fn ($code, $name) => [mb_strtolower($name) => $code]),
    ], JSON_HEX_TAG) !!}</script>
</x-layout>
