@props(['variant' => 'primary'])
@php
    $gaya = [
        'primary' => 'bg-accent text-on-accent hover:opacity-90',
        'secondary' => 'border border-line bg-surface text-ink hover:bg-surface-muted',
        'danger' => 'border border-danger text-danger hover:bg-surface-muted',
    ][$variant];
@endphp
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-11 items-center justify-center rounded-md px-4 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent '.$gaya]) }}>
    {{ $slot }}
</button>
