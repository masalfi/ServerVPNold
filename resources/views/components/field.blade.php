@props(['name', 'label', 'hint' => null, 'type' => 'text', 'value' => null, 'hideLabel' => false])
@php
    $described = array_filter([$hint ? "$name-hint" : null, $errors->has($name) ? "$name-error" : null]);
@endphp
<div class="min-w-0">
    <label for="{{ $name }}" @class(['mb-1.5 block text-sm font-medium', 'sr-only' => $hideLabel])>{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($described) aria-describedby="{{ implode(' ', $described) }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->class([
            'block min-h-11 w-full min-w-0 rounded-control border bg-surface px-3.5 py-2 text-base sm:text-sm placeholder:text-muted',
            'border-danger' => $errors->has($name),
            'border-control' => ! $errors->has($name),
        ]) }}>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1.5 text-sm leading-relaxed text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $name }}-error" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
