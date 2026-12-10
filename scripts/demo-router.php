<?php

/*
 * Router server PHP bawaan untuk mode demo (dipakai scripts/demo-tunnel.ps1).
 *
 * Situs lokal dibuka ke internet lewat Cloudflare Quick Tunnel, jadi router ini
 * menutup bagian yang tidak perlu dilihat publik SEBELUM permintaan sampai ke Laravel:
 *   - berkas tersembunyi (.htaccess, .env, ...) dan rute internal berawalan "_" -> 404
 *   - panel admin (/admin...)                     -> 404, kecuali DEMO_IZINKAN_ADMIN=1
 *   - semua permintaan tulis (POST/PUT/...)       -> 403, kecuali form kontak bila
 *     DEMO_IZINKAN_KONTAK=1 dan admin bila DEMO_IZINKAN_ADMIN=1
 * Selebihnya diteruskan ke router bawaan Laravel (vendor/.../server.php).
 *
 * Server dijalankan dengan direktori kerja web/public (server.php memakai getcwd()).
 */

$jalur = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$metode = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$izinkanAdmin = getenv('DEMO_IZINKAN_ADMIN') === '1';
$izinkanKontak = getenv('DEMO_IZINKAN_KONTAK') === '1';

// Segmen jalur dinormalisasi seperti yang akan dilihat Laravel: "//admin", "/./admin",
// "/index.php/admin" dan "/ADMIN" semuanya dianggap "admin".
$segmen = array_values(array_filter(
    explode('/', str_replace('\\', '/', $jalur)),
    fn (string $s): bool => $s !== '' && $s !== '.',
));
while (($segmen[0] ?? null) !== null && strtolower($segmen[0]) === 'index.php') {
    array_shift($segmen);
}
$pertama = strtolower($segmen[0] ?? '');

$tolak = function (int $kode, string $pesan): bool {
    http_response_code($kode);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $teks = htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
        .'<meta name="viewport" content="width=device-width, initial-scale=1">'
        .'<title>Mode demo</title></head><body style="font-family:sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem">'
        .'<h1>Mode demo</h1><p>'.$teks.'</p><p><a href="/">Kembali ke beranda</a></p></body></html>';

    return true;
};

foreach ($segmen as $s) {
    if ($s === '..' || str_starts_with($s, '.')) {
        return $tolak(404, 'Halaman tidak ditemukan.');
    }
}

if (str_starts_with($pertama, '_')) {
    return $tolak(404, 'Halaman tidak ditemukan.');
}

if ($pertama === 'admin' && ! $izinkanAdmin) {
    return $tolak(404, 'Halaman tidak ditemukan.');
}

if (! in_array($metode, ['GET', 'HEAD'], true)) {
    $diizinkan = ($pertama === 'kontak' && $izinkanKontak) || ($pertama === 'admin' && $izinkanAdmin);
    if (! $diizinkan) {
        return $tolak(403, $pertama === 'kontak'
            ? 'Form kontak dinonaktifkan selama demo. Silakan hubungi pemilik situs lewat kanal lain.'
            : 'Perubahan data dinonaktifkan selama demo.');
    }
}

return require getenv('DEMO_SERVER_PHP') ?: dirname(__DIR__).'/web/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
