@props(['kode'])
<ul {{ $attributes->merge(['class' => 'grid gap-2 rounded-lg border border-line bg-surface p-4 font-mono text-sm sm:grid-cols-2']) }} aria-label="Kode pemulihan">
    @foreach ($kode as $satuKode)
        <li>{{ $satuKode }}</li>
    @endforeach
</ul>
