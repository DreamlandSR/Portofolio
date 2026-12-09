<x-layouts.public title="Berlangganan via RSS" description="Cara mengikuti artikel baru lewat aplikasi pembaca feed RSS." rss>
    <div class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
        <a href="{{ route('blog.index') }}" class="inline-flex min-h-6 items-center text-sm font-medium text-accent underline underline-offset-4">← Semua artikel</a>
        <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Berlangganan via RSS</h1>

        <div class="konten mt-8">
            <p>
                RSS memungkinkan Anda mengikuti artikel baru tanpa perlu membuka situs ini atau mendaftar email.
                Cukup tambahkan alamat feed ke <strong>aplikasi pembaca feed</strong>, dan artikel baru akan muncul di sana secara otomatis.
            </p>
        </div>

        <section aria-labelledby="judul-alamat" class="mt-8 rounded-xl border border-line bg-surface-muted p-5">
            <h2 id="judul-alamat" class="font-semibold">Alamat feed</h2>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <label for="alamat-feed" class="sr-only">Alamat feed RSS</label>
                <input id="alamat-feed" type="text" readonly value="{{ route('feed') }}" class="min-h-11 w-full min-w-0 rounded-md border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-accent focus:outline-2 focus:outline-accent">
                <button type="button" data-salin="#alamat-feed" class="js-only inline-flex min-h-11 shrink-0 items-center justify-center rounded-md bg-accent px-4 font-medium text-on-accent hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                    Salin alamat
                </button>
            </div>
            <p data-status-salin role="status" class="mt-2 min-h-5 text-sm text-muted"></p>
        </section>

        <section aria-labelledby="judul-cara" class="mt-10">
            <h2 id="judul-cara" class="text-xl font-semibold">Cara berlangganan</h2>
            <ol class="mt-4 list-decimal space-y-2 pl-6">
                <li>Buka aplikasi pembaca feed, misalnya Feedly, Inoreader, NetNewsWire, atau Thunderbird.</li>
                <li>Pilih menu untuk menambah langganan (biasanya “Add feed”, “Subscribe”, atau tanda +).</li>
                <li>Tempel alamat feed di atas, lalu simpan.</li>
            </ol>
        </section>

        <p class="mt-10 text-sm text-muted">
            Ingin melihat isi mentahnya? <a href="{{ route('feed') }}" class="font-medium text-accent underline underline-offset-4">Buka feed RSS (XML)</a>.
            Di sebagian browser, halaman itu tampil sebagai kode XML. Hal ini normal, karena alamat tersebut memang ditujukan untuk aplikasi pembaca feed.
        </p>
    </div>
</x-layouts.public>
