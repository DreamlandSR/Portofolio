@props(['batal'])
<div class="flex flex-wrap items-center gap-3">
    <x-form.button>{{ $slot }}</x-form.button>
    <a href="{{ $batal }}" class="inline-flex min-h-11 items-center rounded-md px-4 font-medium text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">Batal</a>
</div>
