@props([
    'name',
    'label',
    'options',
    'value' => null,
    'hint' => null,
    'placeholder' => null,
])
@php
    /** @var array<string, string> $options nilai => label */
    $id = $attributes->get('id', $name);
    $galat = $errors->first($name);
    $terpilih = (string) old($name, $value);
    $keterangan = collect([$hint ? $id.'-petunjuk' : null, $galat ? $id.'-galat' : null])->filter()->implode(' ');
@endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium">{{ $label }}</label>
    @if ($hint)
        <p id="{{ $id }}-petunjuk" class="mt-1 text-sm text-muted">{{ $hint }}</p>
    @endif
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($galat) aria-invalid="true" @endif
        @if ($keterangan) aria-describedby="{{ $keterangan }}" @endif
        {{ $attributes->except('id')->merge(['class' => 'mt-1 block min-h-11 w-full rounded-md border border-line bg-surface px-3 text-ink focus:border-accent focus:outline-2 focus:outline-accent aria-[invalid=true]:border-danger']) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $nilai => $teks)
            <option value="{{ $nilai }}" @selected($terpilih === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
    @if ($galat)
        <p id="{{ $id }}-galat" class="mt-1 text-sm text-danger">{{ $galat }}</p>
    @endif
</div>
