@props([
    'name',
    'label',
    'hint' => null,
    'value' => null,
    'rows' => 4,
    'pratinjau' => false,
])
@php
    $id = $attributes->get('id', $name);
    $galat = $errors->first($name);
    $keterangan = collect([$hint ? $id.'-petunjuk' : null, $galat ? $id.'-galat' : null])->filter()->implode(' ');
@endphp
<div @if ($pratinjau) data-pratinjau="{{ route('admin.markdown.pratinjau') }}" @endif>
    <div class="flex flex-wrap items-end justify-between gap-2">
        <label for="{{ $id }}" class="block text-sm font-medium">{{ $label }}</label>
        @if ($pratinjau)
            {{-- Tanpa JS tombol disembunyikan; textarea tetap bisa dipakai. --}}
            <div class="js-only flex gap-1" role="group" aria-label="Mode editor {{ $label }}">
                <button type="button" data-mode="tulis" aria-pressed="true" class="min-h-9 rounded-md px-3 text-sm font-medium aria-pressed:bg-surface-muted aria-pressed:text-ink text-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Tulis</button>
                <button type="button" data-mode="pratinjau" aria-pressed="false" class="min-h-9 rounded-md px-3 text-sm font-medium aria-pressed:bg-surface-muted aria-pressed:text-ink text-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Pratinjau</button>
            </div>
        @endif
    </div>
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
    @if ($pratinjau)
        <div data-hasil-pratinjau hidden tabindex="-1" aria-live="polite" aria-label="Pratinjau {{ $label }}" class="konten mt-1 min-h-40 rounded-md border border-line bg-surface p-4 focus:outline-2 focus:outline-accent"></div>
    @endif
    @if ($galat)
        <p id="{{ $id }}-galat" class="mt-1 text-sm text-danger">{{ $galat }}</p>
    @endif
</div>
