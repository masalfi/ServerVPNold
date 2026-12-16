@props(['title'])
@php
    $nav = [
        ['servers.index', 'servers.*', 'Server'],
        ['preferences.edit', 'preferences.*', 'Preferensi'],
        ['account.edit', 'account.*', 'Akun'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<x-head :title="$title" />
<body class="min-h-dvh bg-canvas font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-10 focus:m-2 focus:rounded-control focus:bg-surface focus:px-4 focus:py-2">Lewati ke isi</a>

    <header class="bg-bar text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-end gap-x-8 px-4 sm:px-6 sm:pt-3">
            <a href="{{ route('servers.index') }}" class="flex min-h-11 items-center self-center py-2 text-lg font-semibold outline-white">{{ config('app.name') }}</a>

            <div class="ml-auto flex items-center gap-1 self-center text-sm sm:order-last">
                <button type="button" data-theme-toggle class="min-h-11 rounded-control px-3 outline-white hover:bg-white/15">
                    <span class="dark:hidden">Mode gelap</span><span class="hidden dark:inline">Mode terang</span>
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="min-h-11 rounded-control px-3 outline-white hover:bg-white/15">Keluar</button>
                </form>
            </div>

            <nav aria-label="Menu utama" class="-mx-4 flex w-screen max-w-none gap-1 overflow-x-auto px-4 sm:mx-0 sm:w-auto sm:px-0">
                @foreach ($nav as [$route, $pattern, $label])
                    @php $active = request()->routeIs($pattern); @endphp
                    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                        @class([
                            'flex min-h-11 items-center rounded-t-tile px-4 text-sm font-medium whitespace-nowrap -outline-offset-4',
                            'bg-canvas text-ink' => $active,
                            'text-white outline-white hover:bg-white/15' => ! $active,
                        ])>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main id="main" class="mx-auto max-w-6xl px-4 pt-8 pb-16 sm:px-6">
        @if ($redirectUrl)
            <x-notice tone="warn" class="mb-6">
                Pengguna semua aplikasi sedang dialihkan ke <span class="font-semibold break-all">{{ $redirectUrl }}</span> dan tidak bisa memakai VPN.
                @unless (request()->routeIs('preferences.*'))
                    <a href="{{ route('preferences.edit') }}" class="font-semibold underline">Ubah di Preferensi</a>
                @endunless
            </x-notice>
        @endif
        @if (session('status'))
            <x-notice tone="ok" class="mb-6" role="status">{{ session('status') }}</x-notice>
        @endif
        @if ($errors->any())
            <x-notice tone="danger" class="mb-6" role="alert">Belum tersimpan. Perbaiki isian yang ditandai di bawah.</x-notice>
        @endif

        {{ $slot }}
    </main>

    <div id="toast" role="status" hidden
        class="fixed inset-x-4 bottom-4 z-20 mx-auto w-fit max-w-[calc(100vw-2rem)] rounded-tile bg-ink px-5 py-3 text-sm font-medium text-canvas shadow-lg data-[failed=true]:bg-danger data-[failed=true]:text-danger-soft"></div>

    <dialog id="confirm" aria-labelledby="confirm-text" class="w-[min(28rem,calc(100vw-2rem))] rounded-card bg-surface p-6 text-ink shadow-xl backdrop:bg-black/55">
        <p id="confirm-text" data-confirm-text class="leading-relaxed"></p>
        <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-3">
            <x-button variant="quiet" value="no">Batal</x-button>
            <x-button variant="danger" value="yes" data-confirm-yes></x-button>
        </form>
    </dialog>
</body>
</html>
