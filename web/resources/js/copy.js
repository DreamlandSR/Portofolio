// Tombol salin: <button data-salin="#id-input">. Status diumumkan lewat [data-status-salin].
document.addEventListener('click', async (event) => {
    const tombol = event.target instanceof Element ? event.target.closest('[data-salin]') : null;
    if (!tombol) {
        return;
    }

    const input = document.querySelector(tombol.dataset.salin);
    const status = tombol.closest('section')?.querySelector('[data-status-salin]');
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    try {
        await navigator.clipboard.writeText(input.value);
        if (status) status.textContent = 'Alamat disalin.';
    } catch {
        input.select();
        if (status) status.textContent = 'Tidak bisa menyalin otomatis. Alamat sudah dipilih; tekan Ctrl+C.';
    }
});
