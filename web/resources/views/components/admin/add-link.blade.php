@props(['href'])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center rounded-md bg-accent px-4 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent']) }}>
    {{ $slot }}
</a>
