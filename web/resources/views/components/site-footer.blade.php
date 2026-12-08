<footer class="border-t border-line">
    <div class="mx-auto flex max-w-5xl flex-col gap-2 px-4 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
        <p>&copy; {{ now()->year }} {{ config('app.name') }}</p>
        <ul class="flex flex-wrap gap-x-4">
            <li>
                <a href="{{ route('privasi') }}" class="inline-flex min-h-11 items-center underline-offset-4 hover:text-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                    Kebijakan Privasi
                </a>
            </li>
        </ul>
    </div>
</footer>
