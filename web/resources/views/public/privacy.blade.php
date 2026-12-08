<x-layouts.public
    title="Kebijakan Privasi"
    description="Data apa yang dikumpulkan situs ini, untuk apa, berapa lama disimpan, dan hak Anda sebagai pemilik data."
>
    <article class="mx-auto max-w-3xl px-4 py-12 sm:py-16">
        <header>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Kebijakan Privasi</h1>
            <p class="mt-2 text-sm text-muted">Terakhir diperbarui: 8 Desember 2026</p>
        </header>

        <div class="mt-8 space-y-10 leading-relaxed">
            <section aria-labelledby="ringkasan">
                <h2 id="ringkasan" class="text-xl font-semibold">Ringkasan</h2>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-muted">
                    <li>Situs ini hanya meminta data pribadi saat Anda mengirim pesan lewat form kontak.</li>
                    <li>Statistik kunjungan dicatat tanpa cookie pelacak dan tanpa menyimpan alamat IP.</li>
                    <li>Data tidak dijual dan tidak dibagikan untuk iklan.</li>
                </ul>
            </section>

            <section aria-labelledby="pengelola">
                <h2 id="pengelola" class="text-xl font-semibold">Pengelola data</h2>
                <p class="mt-3">
                    {{ config('app.name') }} adalah situs portofolio pribadi. Pemilik situs bertindak sebagai pengendali data
                    pribadi yang dijelaskan di halaman ini, sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan
                    Data Pribadi (UU PDP).
                </p>
            </section>

            <section aria-labelledby="form-kontak">
                <h2 id="form-kontak" class="text-xl font-semibold">Form kontak</h2>
                <p class="mt-3">
                    Saat Anda mengirim pesan, situs ini menyimpan nama, alamat email, dan isi pesan yang Anda tulis.
                    Data tersebut hanya dipakai untuk membaca dan membalas pesan Anda.
                </p>
                <ul class="mt-3 list-disc space-y-1 pl-5">
                    <li>Dasar pemrosesan: persetujuan Anda saat mengirim form.</li>
                    <li>Data disimpan dalam bentuk terenkripsi di basis data situs.</li>
                    <li>Pemberitahuan pesan baru dikirim ke email pemilik situs melalui penyedia layanan email.</li>
                    <li>Pesan dihapus otomatis setelah 12 bulan, atau lebih cepat bila Anda memintanya.</li>
                </ul>
            </section>

            <section aria-labelledby="statistik">
                <h2 id="statistik" class="text-xl font-semibold">Statistik kunjungan</h2>
                <p class="mt-3">
                    Untuk mengetahui halaman mana yang berguna, situs ini mencatat halaman yang dibuka, waktu kunjungan,
                    nama situs perujuk (misalnya linkedin.com), serta jenis perangkat dan peramban.
                </p>
                <ul class="mt-3 list-disc space-y-1 pl-5">
                    <li>Situs ini tidak memakai cookie pelacak maupun layanan analitik pihak ketiga.</li>
                    <li>
                        Alamat IP Anda tidak disimpan. Alamat IP hanya dipakai sesaat untuk membuat kode acak harian
                        yang tidak dapat dikembalikan ke alamat aslinya dan tidak dapat dikaitkan antarhari.
                    </li>
                    <li>Data statistik dihapus setelah sekitar 13 bulan.</li>
                </ul>
            </section>

            <section aria-labelledby="cookie">
                <h2 id="cookie" class="text-xl font-semibold">Cookie dan penyimpanan di perangkat</h2>
                <ul class="mt-3 list-disc space-y-1 pl-5">
                    <li>
                        Situs ini memakai cookie teknis yang diperlukan agar situs berfungsi dengan aman, yaitu cookie sesi
                        dan cookie perlindungan form (CSRF). Cookie ini tidak dipakai untuk melacak Anda.
                    </li>
                    <li>
                        Pilihan mode gelap atau terang disimpan di penyimpanan lokal peramban Anda dan tidak dikirim ke server.
                    </li>
                </ul>
            </section>

            <section aria-labelledby="hak-anda">
                <h2 id="hak-anda" class="text-xl font-semibold">Hak Anda</h2>
                <p class="mt-3">
                    Sesuai UU PDP, Anda berhak meminta akses, perbaikan, atau penghapusan data pribadi Anda, serta menarik
                    persetujuan yang telah diberikan. Kirimkan permintaan ke alamat email yang tercantum di halaman Kontak;
                    permintaan akan ditanggapi paling lambat 3 × 24 jam sejak diterima.
                </p>
            </section>

            <section aria-labelledby="keamanan">
                <h2 id="keamanan" class="text-xl font-semibold">Keamanan</h2>
                <p class="mt-3">
                    Situs ini diakses melalui koneksi terenkripsi (HTTPS). Akses ke data pesan dibatasi hanya untuk pemilik
                    situs dengan login yang dilindungi verifikasi dua langkah.
                </p>
            </section>

            <section aria-labelledby="perubahan">
                <h2 id="perubahan" class="text-xl font-semibold">Perubahan kebijakan</h2>
                <p class="mt-3">
                    Kebijakan ini dapat diperbarui bila cara situs mengelola data berubah. Tanggal pembaruan terakhir
                    selalu tercantum di bagian atas halaman ini.
                </p>
            </section>
        </div>
    </article>
</x-layouts.public>
