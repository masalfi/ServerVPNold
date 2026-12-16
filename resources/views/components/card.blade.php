@props(['title' => null, 'hint' => null])
<section {{ $attributes->class('rounded-card border border-line bg-surface p-5 sm:p-7') }}>
    @if ($title)
        <h2 class="text-lg font-semibold">{{ $title }}</h2>
    @endif
    @if ($hint)
        <p class="mt-1 max-w-prose text-sm leading-relaxed text-muted">{{ $hint }}</p>
    @endif
    @if ($title || $hint)
        <div class="mt-5">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</section>
