@php
    $slots = [
        'banner_ad' => ['Banner', 'Iklan kecil di dalam halaman'],
        'interstitial_ad' => ['Interstitial', 'Iklan layar penuh'],
        'open_ad' => ['App Open', 'Muncul saat aplikasi dibuka'],
        'native_ad' => ['Native', 'Ada aplikasi yang memuat ID ini sebagai interstitial. Samakan jenis unitnya dengan yang dipakai aplikasi'],
        'rewarded_ad' => ['Rewarded', 'Iklan video berhadiah'],
    ];
@endphp
<x-layout title="Preferensi">
    <h1 class="text-2xl font-semibold">Preferensi</h1>
    <p class="mt-1 max-w-prose text-sm leading-relaxed text-muted">Berlaku untuk semua aplikasi yang memakai endpoint ini. Semua isian boleh kosong, dan yang kosong dikirim sebagai null.</p>

    <form method="POST" action="{{ route('preferences.update') }}" class="mt-6 space-y-6">
        @csrf @method('PUT')

        <x-card title="Iklan">
            <x-switch name="show_ads" label="Tampilkan iklan" :checked="$settings['show_ads']"
                hint="Saat dimatikan, API tidak mengirim ID iklan satu pun. ID di bawah tetap tersimpan di sini." />

            <div class="mt-6 border-t border-line pt-2">
                <div class="hidden gap-5 pt-3 text-sm font-medium md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)_minmax(0,1.15fr)]" aria-hidden="true">
                    <span>Penempatan</span><span>ID utama</span><span>ID cadangan</span>
                </div>
                @foreach ($slots as $slot => [$label, $where])
                    <div class="grid gap-x-5 gap-y-3 border-line py-5 not-last:border-b md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)_minmax(0,1.15fr)]">
                        <div>
                            <h3 class="text-sm font-semibold">{{ $label }}</h3>
                            <p class="mt-0.5 text-sm leading-relaxed text-muted">{{ $where }}.</p>
                            <p class="mt-1 font-mono text-xs text-muted">{{ $slot }}</p>
                        </div>
                        {{-- Ad blockers hide elements whose id is "interstitial_ad" or "native_ad2", so the ids are neutral. --}}
                        <x-field :name="$slot" :id="'unit-'.$loop->iteration.'-utama'" :label="'ID utama '.$label" column-label :value="$settings[$slot]" placeholder="ca-app-pub-…/…" spellcheck="false" autocomplete="off" />
                        <x-field :name="$slot.'2'" :id="'unit-'.$loop->iteration.'-cadangan'" :label="'ID cadangan '.$label" column-label :value="$settings[$slot.'2']"
                            placeholder="/12345678/nama-unit" spellcheck="false" autocomplete="off" />
                    </div>
                @endforeach
                <p class="max-w-prose text-sm leading-relaxed text-muted">ID utama memakai format AdMob. ID cadangan boleh dari AdMob atau Google Ad Manager, dan dikirim dengan akhiran 2 (contoh: banner_ad2).</p>
            </div>

            <div class="mt-6">
                <x-field name="keywords" label="Kata kunci iklan" :value="$settings['keywords']" placeholder="vpn, keamanan, internet"
                    hint="Pisahkan dengan koma." />
            </div>
        </x-card>

        <x-card title="Alihkan pengguna ke aplikasi lain">
            <x-switch name="redirect_app" label="Kunci aplikasi dan alihkan pengguna" :checked="$settings['redirect_app']"
                hint="Pengguna semua aplikasi diarahkan ke URL di bawah dan tidak bisa memakai VPN sampai ini dimatikan." />
            <div class="mt-5 max-w-xl">
                <x-field name="redirect_url" label="URL tujuan" type="url" :value="$settings['redirect_url']" placeholder="https://play.google.com/store/apps/details?id=…" />
            </div>
        </x-card>

        <x-button data-busy="Menyimpan…">Simpan preferensi</x-button>
    </form>

    <details class="mt-8 rounded-card border border-line bg-surface">
        <summary class="min-h-11 rounded-card px-5 py-4 text-sm font-medium sm:px-7">Lihat data yang diterima aplikasi sekarang</summary>
        <pre tabindex="0" class="overflow-x-auto px-5 pb-5 font-mono text-xs leading-relaxed sm:px-7">{{ json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </details>
</x-layout>
