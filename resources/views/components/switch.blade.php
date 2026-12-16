@props(['name', 'label', 'hint' => null, 'checked' => false])
<input type="hidden" name="{{ $name }}" value="0">
<label class="flex min-h-11 cursor-pointer items-start gap-4">
    <input type="checkbox" name="{{ $name }}" value="1" role="switch"
        @checked(old($name, $checked))
        @if ($hint) aria-describedby="{{ $name }}-hint" @endif
        class="relative mt-0.5 h-7 w-12 shrink-0 cursor-pointer appearance-none rounded-full bg-control transition-colors before:absolute before:top-1 before:left-1 before:size-5 before:rounded-full before:bg-white before:transition-transform checked:bg-live checked:before:translate-x-5">
    <span>
        <span class="block font-medium">{{ $label }}</span>
        @if ($hint)
            <span id="{{ $name }}-hint" class="mt-1 block max-w-prose text-sm leading-relaxed text-muted">{{ $hint }}</span>
        @endif
    </span>
</label>
