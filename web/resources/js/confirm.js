// Konfirmasi sebelum aksi berbahaya: <form data-konfirmasi="Pesan?">.
// Tanpa JS, form tetap terkirim (server tetap memeriksa otorisasi).
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form instanceof HTMLFormElement && form.dataset.konfirmasi && !window.confirm(form.dataset.konfirmasi)) {
        event.preventDefault();
    }
});
