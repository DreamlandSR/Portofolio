@php
    /** @var \App\Models\Profile|null $profil */
    $deskripsi = filled($profil?->intro) ? $profil->intro : config('portofolio.deskripsi_default');
    // Meta description berbeda dari Beranda (yang memakai perkenalan singkat).
    $metaDeskripsi = 'Profil, pengalaman kerja, pendidikan, dan tech stack'.($profil ? ' '.$profil->name : '').'.';
@endphp
<x-layouts.public title="Tentang" :description="$metaDeskripsi" :json-ld="$jsonLd">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
        <header>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Tentang</h1>
            @if (filled($profil?->headline))
                <p class="mt-2 text-lg text-muted">{{ $profil->name }} · {{ $profil->headline }}</p>
            @endif
        </header>

        <section aria-label="Profil" class="mt-8">
            @if (filled($profil?->bio_html))
                {{-- HTML hasil MarkdownRenderer (tersanitasi saat disimpan). --}}
                <div class="konten">{!! $profil->bio_html !!}</div>
            @else
                <p class="text-lg text-muted">{{ $deskripsi }}</p>
            @endif

            @if ($cvAktif)
                <a href="{{ route('cv.unduh') }}" class="mt-8 inline-flex min-h-11 items-center gap-2 rounded-md bg-accent px-5 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                    Unduh CV <span class="text-sm font-normal">(PDF, {{ Number::fileSize($cvAktif->size_bytes, precision: 0) }})</span>
                </a>
            @endif
        </section>

        @if ($pengalaman->isNotEmpty())
            <section aria-labelledby="judul-pengalaman" class="mt-14">
                <h2 id="judul-pengalaman" class="text-2xl font-bold tracking-tight">Pengalaman</h2>
                <ol class="mt-6 space-y-8 border-l-2 border-line pl-6">
                    @foreach ($pengalaman as $item)
                        <li class="relative">
                            <span aria-hidden="true" class="absolute -left-[1.85rem] top-1.5 size-3 rounded-full border-2 border-accent bg-surface"></span>
                            <h3 class="text-lg font-semibold">{{ $item->position }}</h3>
                            <p class="text-muted">
                                {{ $item->organization }}@if ($item->location) · {{ $item->location }}@endif
                            </p>
                            <p class="text-sm text-muted">{{ $item->period() }}</p>
                            @if (filled($item->description_html))
                                {{-- HTML hasil MarkdownRenderer (tersanitasi saat disimpan). --}}
                                <div class="konten mt-3">{!! $item->description_html !!}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($pendidikan->isNotEmpty())
            <section aria-labelledby="judul-pendidikan" class="mt-14">
                <h2 id="judul-pendidikan" class="text-2xl font-bold tracking-tight">Pendidikan</h2>
                <ol class="mt-6 space-y-6">
                    @foreach ($pendidikan as $item)
                        <li>
                            <h3 class="text-lg font-semibold">{{ $item->institution }}</h3>
                            <p class="text-muted">{{ $item->degree }}</p>
                            <p class="text-sm text-muted">{{ $item->period() }}</p>
                            @if (filled($item->description))
                                <p class="mt-2 whitespace-pre-line">{{ $item->description }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($techStack->isNotEmpty())
            <section aria-labelledby="judul-tech" class="mt-14">
                <h2 id="judul-tech" class="text-2xl font-bold tracking-tight">Tech stack</h2>
                <div class="mt-6 grid gap-8 sm:grid-cols-2">
                    @foreach ($techStack as $isi)
                        <section aria-labelledby="tech-{{ $isi['grup']->value }}">
                            <h3 id="tech-{{ $isi['grup']->value }}" class="font-semibold">{{ $isi['grup']->label() }}</h3>
                            <ul class="mt-3 space-y-2">
                                @foreach ($isi['daftar'] as $item)
                                    <li class="flex items-center justify-between gap-4">
                                        <span>{{ $item->name }}</span>
                                        @if ($item->level)
                                            <span class="flex gap-1" role="img" aria-label="Tingkat {{ $item->level }} dari 5">
                                                @foreach (range(1, 5) as $n)
                                                    <span @class(['size-2.5 rounded-full', 'bg-accent' => $n <= $item->level, 'border border-muted' => $n > $item->level])></span>
                                                @endforeach
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.public>
