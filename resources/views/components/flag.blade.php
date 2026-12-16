@props(['server'])
@php
    $initials = mb_strtoupper(mb_substr($server->country, 0, 2));
    // countryflags.io shut down, so the browser would only wait for it.
    $loadable = str_starts_with(strtolower($server->flag), 'http') && ! str_contains($server->flag, 'countryflags.io');
@endphp
{{-- Falls back to initials for flags a browser cannot load, such as the ones bundled in the app. --}}
<span class="relative grid size-12 shrink-0 place-items-center overflow-hidden rounded-tile bg-brand-soft p-2 text-xs font-semibold text-link">
    @if ($loadable)
        <img src="{{ $server->flag }}" alt="" width="32" class="max-h-full" loading="lazy" onerror="this.replaceWith(@js($initials))">
    @else
        {{ $initials }}
    @endif
</span>
