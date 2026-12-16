@props(['variant' => 'primary', 'href' => null])
@php
    $classes = [
        'inline-flex min-h-11 items-center justify-center rounded-control px-5 text-sm font-semibold whitespace-nowrap disabled:opacity-60',
        'bg-brand text-white hover:bg-brand-hover' => $variant === 'primary',
        'bg-sunken text-ink hover:bg-line' => $variant === 'quiet',
        'bg-danger text-danger-soft hover:opacity-90' => $variant === 'danger',
    ];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
