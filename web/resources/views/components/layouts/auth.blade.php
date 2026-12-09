@props(['title'])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <x-seo :title="$title" robots="noindex, nofollow" :social="false" />
        <x-theme-script />
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface-muted font-sans text-ink antialiased">
        <div class="flex justify-end p-4">
            <x-theme-toggle />
        </div>
        <main id="konten" class="flex flex-1 items-start justify-center px-4 pb-16 sm:items-center">
            <div class="w-full max-w-sm rounded-xl border border-line bg-surface p-6 shadow-sm sm:p-8">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
