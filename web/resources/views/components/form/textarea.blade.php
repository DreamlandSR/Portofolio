@props([
    'name',
    'label',
    'hint' => null,
    'value' => null,
    'rows' => 4,
])
@php
    $id = $attributes->get('id', $name);
    $galat = $errors->first($name);
    $keterangan = collect([$hint ? $id.'-petunjuk' : null, $galat ? $id.'-galat' : null])->filter()->implode(' ');
@endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $id }}-petunjuk" class="mt-1 text-sm text-muted">{{ $hint }}</p>
    @endif
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($galat) aria-invalid="true" @endif
        @if ($keterangan) aria-describedby="{{ $keterangan }}" @endif
        {{ $attributes->except('id')->merge(['class' => 'mt-1 block w-full rounded-md border border-line bg-surface px-3 py-2 text-ink focus:border-accent focus:outline-2 focus:outline-accent aria-[invalid=true]:border-danger']) }}
    >{{ old($name, $value) }}</textarea>
    @if ($galat)
        <p id="{{ $id }}-galat" class="mt-1 text-sm text-danger">{{ $galat }}</p>
    @endif
</div>
