@php
    /** @var \App\Models\Profile|null $profil */
    $tautan = collect([
        ['label' => 'Email', 'url' => filled($profil?->public_email) ? 'mailto:'.$profil->public_email : null, 'teks' => $profil?->public_email, 'eksternal' => false],
        ['label' => 'LinkedIn', 'url' => $profil?->linkedin_url, 'teks' => 'LinkedIn', 'eksternal' => true],
        ['label' => 'GitHub', 'url' => $profil?->github_url, 'teks' => 'GitHub', 'eksternal' => true],
    ])->filter(fn ($t) => filled($t['url']));
@endphp
<x-layouts.public title="Kontak" description="Kirim pesan untuk diskusi proyek pengujian, kebutuhan IT support, atau kolaborasi.">
    <div class="mx-auto max-w-5xl px-4 py-12 sm:py-16">
        <header class="max-w-2xl">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Kontak</h1>
            <p class="mt-2 text-muted">Punya pertanyaan atau ingin bekerja sama? Kirim pesan lewat form ini, saya akan membalas lewat email.</p>
        </header>

        <div class="mt-10 grid gap-10 md:grid-cols-[1fr_16rem]">
            <section aria-labelledby="judul-form">
                <h2 id="judul-form" class="sr-only">Form kontak</h2>

                @if (session('terkirim'))
                    <div role="status" class="mb-6 rounded-lg border border-accent/50 bg-surface-muted p-4">
                        <p class="font-medium">Terima kasih, pesan Anda sudah terkirim.</p>
                        <p class="mt-1 text-sm text-muted">Saya akan membalas ke alamat email yang Anda isi.</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-6 rounded-lg border border-danger/50 p-4 text-sm">
                        Pesan belum terkirim. Periksa {{ $errors->count() }} isian yang ditandai di bawah.
                    </div>
                @endif

                <form method="POST" action="{{ route('kontak.kirim') }}" class="space-y-5" data-proses="Mengirim…" novalidate>
                    @csrf
                    <x-form.field name="name" label="Nama" maxlength="100" autocomplete="name" required />
                    <x-form.field name="email" label="Email" type="email" maxlength="150" autocomplete="email" inputmode="email" hint="Hanya dipakai untuk membalas pesan Anda." required />
                    <x-form.textarea name="message" label="Pesan" rows="7" minlength="10" maxlength="5000" hint="10–5000 karakter." required />

                    {{-- Honeypot: tersembunyi dari manusia & pembaca layar; bila terisi, kiriman dibuang diam-diam. --}}
                    <div aria-hidden="true" class="hp">
                        <label for="website">Jangan isi kolom ini</label>
                        <input id="website" type="text" name="website" value="" autocomplete="off" tabindex="-1">
                    </div>

                    <p class="text-sm text-muted">
                        Dengan mengirim pesan, Anda setuju nama, email, dan pesan Anda disimpan untuk keperluan membalas,
                        sesuai <a href="{{ route('privasi') }}" class="font-medium text-accent underline underline-offset-4">Kebijakan Privasi</a>.
                    </p>

                    <x-form.button>Kirim pesan</x-form.button>
                </form>
            </section>

            @if ($tautan->isNotEmpty())
                <aside aria-labelledby="judul-tautan">
                    <h2 id="judul-tautan" class="font-semibold">Tautan lain</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($tautan as $t)
                            <li>
                                <span class="text-sm text-muted">{{ $t['label'] }}:</span>
                                <a href="{{ $t['url'] }}"@if ($t['eksternal']) target="_blank" rel="noopener noreferrer"@endif class="inline-flex min-h-6 items-center break-all font-medium text-accent underline underline-offset-4">{{ $t['teks'] }}@if ($t['eksternal'])<span class="sr-only"> (membuka tab baru)</span>@endif</a>
                            </li>
                        @endforeach
                    </ul>
                </aside>
            @endif
        </div>
    </div>
</x-layouts.public>
