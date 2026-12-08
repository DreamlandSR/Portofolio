@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => null,
])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <x-seo :title="$title" :description="$description" :canonical="$canonical" :robots="$robots" />

        {{-- Dijalankan sebelum CSS dimuat agar tema langsung benar (tanpa kedipan). --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (function () {
                var root = document.documentElement;
                var tersimpan = null;
                root.classList.add('js');
                try { tersimpan = localStorage.getItem('portofolio-tema'); } catch (e) {}
                var gelap = tersimpan ? tersimpan === 'gelap' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                root.classList.toggle('dark', gelap);
            })();
        </script>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased">
        <a href="#konten" class="sr-only rounded-md bg-accent px-4 py-2 font-medium text-on-accent focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50">
            Lewati ke konten utama
        </a>

        <x-site-header />

        <main id="konten" tabindex="-1" class="flex-1 focus:outline-none">
            {{ $slot }}
        </main>

        <x-site-footer />
    </body>
</html>
