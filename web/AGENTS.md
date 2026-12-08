# Aturan Layanan: web/ (Laravel)

Mewarisi aturan global dan `../AGENTS.md`.

## Stack
- PHP 8.3 · Laravel (versi di composer.json) · MySQL 8 (Laragon)
- Blade + Tailwind (Vite) · Test: Pest · Analisis statis: Larastan level 6 · Format: Pint

## Perintah (jalankan dari folder web/)
- Dev:       `composer run dev`  atau  `php artisan serve`
- Format:    `php vendor/bin/pint`        (cek saja: `php vendor/bin/pint --test`)
- Analisis:  `php vendor/bin/phpstan analyse --memory-limit=1G`
- Test:      `php vendor/bin/pest`
- Aset:      `npm run build`
- Sebelum menyatakan tugas selesai, jalankan pint --test, phpstan, pest, dan npm run build.

## Konvensi
- Validasi input WAJIB lewat Form Request (`app/Http/Requests`); gunakan `$request->validated()`.
- Otorisasi WAJIB lewat Policy/Gate (`Gate::authorize` / `$this->authorize`) di setiap aksi.
  Route model binding TIDAK otomatis memeriksa kepemilikan.
- Logika bisnis di `app/Services`; controller tetap tipis.
- Panggilan ke service Rust hanya lewat satu kelas `app/Services/ServiceClient.php`
  (base URL dari `config('services.internal.url')`, token dari `config('services.internal.token')`).
- Query lewat Eloquent/Query Builder. `DB::raw`/`whereRaw` hanya dengan binding, tanpa input mentah.
- Setiap model mendefinisikan `$fillable`.
- Setiap migrasi punya method `down()` yang benar.
- Teks UI dalam Bahasa Indonesia; gunakan `lang/` bila multi-bahasa.
- Auth admin memakai Laravel Fortify (registrasi & reset password via email dimatikan); route
  `/admin/*` wajib middleware `auth` + `EnsureTwoFactorEnabled`. Admin dibuat via `php artisan admin:create`.
- Markdown hanya dirender lewat `App\Services\MarkdownRenderer` (`html_input=strip`,
  `allow_unsafe_links=false`); simpan hasilnya di kolom `*_html`, tampilkan dengan `{!! !!}` HANYA untuk kolom ini.
- Upload gambar hanya lewat `App\Services\MediaService` (→ service Rust → simpan WebP dengan nama UUID di disk `public`).
- Panggilan ke service harus toleran gagal: tangkap error koneksi/timeout, jangan biarkan halaman publik error.
- Pencatatan kunjungan lewat middleware `RecordPageView` + `defer()`; jangan menyimpan IP di database web.
- Kolom data pribadi (`contact_messages.name/email/message`) memakai cast `encrypted`.
- Inline `<script>` wajib memakai nonce CSP (`Vite::cspNonce()`).
- Test yang menyentuh service memakai `Http::fake()`; jangan memanggil service sungguhan di Pest.

## Larangan
- `$guarded = []` atau `Model::create($request->all())`.
- `{!! !!}` untuk data pengguna (gunakan `{{ }}`).
- `dd()`, `dump()`, `ray()`, `var_dump()` di kode yang di-commit.
- `Log::*($request->all())` atau mencatat password/token/data pribadi di log.
- Menonaktifkan CSRF atau menghapus middleware `throttle` di route login/form publik.
- Menyimpan file upload dengan nama asli; gunakan `store()` + validasi `mimes`/`max`.

## Produksi
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` hanya di server.
- Kolom sensitif memakai cast `encrypted`.
