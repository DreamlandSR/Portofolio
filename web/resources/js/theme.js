// Toggle mode gelap/terang. Tema awal sudah dipasang oleh skrip inline di <head>
// (lihat components/layouts/public.blade.php) agar tidak berkedip.
const KUNCI = 'portofolio-tema';
const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

function simpan(tema) {
    try {
        localStorage.setItem(KUNCI, tema);
    } catch {
        // Penyimpanan diblokir (mis. mode privat ketat): tema tetap berlaku untuk halaman ini.
    }
}

function adaPilihanTersimpan() {
    try {
        return localStorage.getItem(KUNCI) !== null;
    } catch {
        return false;
    }
}

function sinkronkanTombol() {
    const gelap = root.classList.contains('dark');
    document.querySelectorAll('[data-theme-toggle]').forEach((tombol) => {
        tombol.setAttribute('aria-pressed', String(gelap));
    });
}

document.querySelectorAll('[data-theme-toggle]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        const gelap = !root.classList.contains('dark');
        root.classList.toggle('dark', gelap);
        simpan(gelap ? 'gelap' : 'terang');
        sinkronkanTombol();
    });
});

// Ikuti perubahan tema sistem selama pengguna belum memilih sendiri.
media.addEventListener('change', (event) => {
    if (!adaPilihanTersimpan()) {
        root.classList.toggle('dark', event.matches);
        sinkronkanTombol();
    }
});

sinkronkanTombol();
