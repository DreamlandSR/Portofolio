// Menu mobile. Tanpa JS, menu selalu terlihat (lihat .js di app.css).
const tombol = document.querySelector('[data-nav-toggle]');
const menu = document.getElementById(tombol?.getAttribute('aria-controls') ?? '');

if (tombol && menu) {
    const atur = (terbuka) => {
        tombol.setAttribute('aria-expanded', String(terbuka));
        menu.toggleAttribute('data-open', terbuka);
    };

    tombol.addEventListener('click', () => {
        atur(tombol.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && tombol.getAttribute('aria-expanded') === 'true') {
            atur(false);
            tombol.focus();
        }
    });

    // Tutup kembali saat layar melebar ke desktop agar state tidak tertinggal.
    window.matchMedia('(min-width: 48rem)').addEventListener('change', (event) => {
        if (event.matches) {
            atur(false);
        }
    });
}
