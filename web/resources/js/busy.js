// Indikator proses untuk form yang lama (mis. unggah gambar ke service):
// <form data-proses="Memproses gambar…">. Mencegah kirim ganda dan mengumumkan
// status ke pembaca layar. Tanpa JS, form tetap berfungsi biasa.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.dataset.proses || event.defaultPrevented) {
        return;
    }

    const tombol = form.querySelector('button[type="submit"], button:not([type])');
    if (tombol) {
        tombol.disabled = true;
        tombol.setAttribute('aria-busy', 'true');
        tombol.textContent = form.dataset.proses;
    }

    const status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.className = 'text-sm text-muted';
    status.textContent = `${form.dataset.proses} Mohon tunggu.`;
    form.append(status);
});
