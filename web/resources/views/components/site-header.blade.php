<header class="border-b border-line">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
        <a href="{{ route('beranda') }}" class="inline-flex min-h-11 items-center rounded-md text-lg font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            {{ config('app.name') }}
        </a>

        <div class="flex items-center gap-2 md:order-last">
            <x-theme-toggle />

            <button
                type="button"
                class="js-only inline-flex size-11 items-center justify-center rounded-md border border-line hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:hidden"
                data-nav-toggle
                aria-controls="menu-utama"
                aria-expanded="false"
            >
                <span class="sr-only">Menu</span>
                <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <nav id="menu-utama" aria-label="Menu utama" data-nav class="w-full md:w-auto">
            <ul class="flex flex-col gap-1 pb-2 md:flex-row md:gap-2 md:pb-0">
                @foreach ($items as $item)
                    <li>
                        <a
                            href="{{ $item['url'] }}"@if ($item['aktif']) aria-current="page"@endif
                            class="flex min-h-11 items-center rounded-md px-3 text-muted hover:bg-surface-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent aria-[current=page]:font-semibold aria-[current=page]:text-accent"
                        >
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</header>
