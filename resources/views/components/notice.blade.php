@props(['tone' => 'ok'])
<div {{ $attributes->class([
    'rounded-tile px-5 py-3.5 text-sm leading-relaxed',
    'bg-ok-soft text-ok' => $tone === 'ok',
    'bg-warn-soft text-warn' => $tone === 'warn',
    'bg-danger-soft text-danger' => $tone === 'danger',
]) }}>{{ $slot }}</div>
