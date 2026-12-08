@props([
    'name',
    'label',
    'checked' => false,
    'hint' => null,
])
@php
    $id = $attributes->get('id', $name);
    $galat = $errors->first($name);
    $tercentang = (bool) old($name, $checked);
    $keterangan = collect([$hint ? $id.'-petunjuk' : null, $galat ? $id.'-galat' : null])->filter()->implode(' ');
@endphp
<div>
    <div class="flex min-h-11 items-center gap-3">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="checkbox"
            value="1"
            @checked($tercentang)
            @if ($galat) aria-invalid="true" @endif
            @if ($keterangan) aria-describedby="{{ $keterangan }}" @endif
            {{ $attributes->except('id')->merge(['class' => 'size-5 rounded border-line accent-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent']) }}
        >
        <label for="{{ $id }}" class="text-sm font-medium">{{ $label }}</label>
    </div>
    @if ($hint)
        <p id="{{ $id }}-petunjuk" class="text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($galat)
        <p id="{{ $id }}-galat" class="mt-1 text-sm text-danger">{{ $galat }}</p>
    @endif
</div>
