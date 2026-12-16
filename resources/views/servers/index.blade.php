<x-layout title="Server">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold">Server</h1>
        <div class="flex flex-wrap gap-3">
            @if ($counts['all'] > 0)
                <x-button variant="quiet" :href="route('servers.credentials.edit')">Ganti akun massal</x-button>
            @endif
            <x-button :href="route('servers.create')">Tambah server</x-button>
        </div>
    </div>

    @if ($counts['all'] > 0)
        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
            <nav aria-label="Saring akses" class="flex rounded-control bg-sunken p-1 text-sm font-medium">
                @foreach (['all' => 'Semua', 'free' => 'Gratis', 'pro' => 'Pro'] as $key => $label)
                    @php $active = ($tier ?? 'all') === $key; @endphp
                    <a href="{{ route('servers.index', array_filter(['tier' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                        @if ($active) aria-current="true" @endif
                        @class([
                            'flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-lg px-4 sm:min-h-9',
                            'bg-surface text-ink' => $active,
                            'text-muted hover:text-ink' => ! $active,
                        ])>{{ $label }} <span class="tabular-nums">{{ $counts[$key] }}</span></a>
                @endforeach
            </nav>
            <form method="GET" role="search" class="flex flex-1 gap-2">
                @if ($tier) <input type="hidden" name="tier" value="{{ $tier }}"> @endif
                <label for="q" class="sr-only">Cari server</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama, negara, atau host"
                    class="min-h-11 w-full min-w-0 rounded-control border border-control bg-surface px-3.5 text-base placeholder:text-muted sm:text-sm">
                <x-button variant="quiet">Cari</x-button>
            </form>
        </div>
    @endif

    @if ($servers->isEmpty())
        <x-card class="mt-6 text-center">
            @if ($counts['all'] === 0)
                <p class="font-semibold">Belum ada server</p>
                <p class="mx-auto mt-1 max-w-prose text-sm text-muted">Siapkan file .ovpn dari server VPN Anda. Alamat, port, dan protokolnya terbaca otomatis.</p>
                <x-button :href="route('servers.create')" class="mt-5">Tambah server pertama</x-button>
            @else
                <p class="font-semibold">Tidak ada server yang cocok</p>
                <p class="mt-1 text-sm text-muted">
                    @if ($search !== '') Tidak ditemukan hasil untuk "{{ $search }}"{{ $tier ? ' di daftar '.($tier === 'pro' ? 'Pro' : 'Gratis') : '' }}.
                    @else Belum ada server {{ $tier === 'pro' ? 'Pro' : 'gratis' }}. @endif
                </p>
                <x-button variant="quiet" :href="route('servers.index')" class="mt-5">Tampilkan semua server</x-button>
            @endif
        </x-card>
    @else
        <ul class="mt-6 divide-y divide-line overflow-hidden rounded-card border border-line bg-surface">
            @foreach ($servers as $server)
                <li class="grid gap-x-6 gap-y-4 p-4 sm:px-6 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_7rem_auto] md:items-center">
                    <div class="flex min-w-0 items-center gap-4">
                        <x-flag :server="$server" />
                        <div class="min-w-0">
                            <a href="{{ route('servers.edit', $server) }}" class="block truncate font-semibold hover:text-link">{{ $server->name }}</a>
                            <p class="truncate text-sm text-muted">{{ $server->country }}</p>
                        </div>
                    </div>

                    <dl class="min-w-0 space-y-1 text-sm">
                        @forelse ($server->protocols() as $protocol)
                            @php $endpoint = $server->endpoint($protocol); @endphp
                            <div class="flex gap-2.5">
                                <dt class="w-9 shrink-0 font-semibold text-link">{{ strtoupper($protocol) }}</dt>
                                @if ($endpoint)
                                    <dd class="min-w-0 truncate tabular-nums" title="{{ $endpoint->host }}:{{ $endpoint->port }}">{{ $endpoint->host }}:{{ $endpoint->port }}</dd>
                                @else
                                    <dd class="text-danger">Config tanpa alamat server</dd>
                                @endif
                            </div>
                        @empty
                            <div class="text-danger">Config kosong, tidak tampil di aplikasi</div>
                        @endforelse
                    </dl>

                    <form method="POST" action="{{ route('servers.status', $server) }}" data-tier>
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $server->isPro() ? 0 : 1 }}">
                        <button role="switch" aria-checked="{{ $server->isPro() ? 'true' : 'false' }}" aria-label="Khusus Pro: {{ $server->name }}"
                            class="group flex min-h-11 items-center gap-3 rounded-control text-sm font-medium disabled:opacity-60">
                            <span class="relative h-7 w-12 shrink-0 rounded-full bg-control transition-colors group-aria-checked:bg-brand after:absolute after:top-1 after:left-1 after:size-5 after:rounded-full after:bg-white after:transition-transform group-aria-checked:after:translate-x-5"></span>
                            <span class="group-aria-checked:hidden">Gratis</span><span class="hidden group-aria-checked:inline">Pro</span>
                        </button>
                    </form>

                    <div class="-mx-3 flex items-center text-sm font-medium md:mx-0">
                        <a href="{{ route('servers.edit', $server) }}" class="flex min-h-11 items-center rounded-control px-3 text-link hover:bg-sunken">Ubah</a>
                        <a href="{{ route('servers.create', ['from' => $server->id]) }}" class="flex min-h-11 items-center rounded-control px-3 text-link hover:bg-sunken">Duplikat</a>
                        <form method="POST" action="{{ route('servers.destroy', $server) }}"
                            data-confirm="Hapus {{ $server->name }}? Server ini hilang dari semua aplikasi dan tidak bisa dikembalikan." data-confirm-action="Hapus server">
                            @csrf @method('DELETE')
                            <button class="min-h-11 rounded-control px-3 text-danger hover:bg-danger-soft">Hapus</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $servers->links('components.pagination') }}
    @endif
</x-layout>
