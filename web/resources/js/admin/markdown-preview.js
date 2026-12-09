// Pratinjau Markdown: <div data-pratinjau="URL"> berisi textarea, tombol mode,
// dan wadah [data-hasil-pratinjau]. HTML berasal dari server (MarkdownRenderer,
// tersanitasi sama seperti saat disimpan).
document.querySelectorAll('[data-pratinjau]').forEach((wadah) => {
    const textarea = wadah.querySelector('textarea');
    const hasil = wadah.querySelector('[data-hasil-pratinjau]');
    const tombol = wadah.querySelectorAll('[data-mode]');
    const token = wadah.closest('form')?.querySelector('input[name="_token"]')?.value;

    if (!textarea || !hasil || !token) {
        return;
    }

    const setMode = (mode) => {
        tombol.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mode === mode)));
        textarea.hidden = mode !== 'tulis';
        hasil.hidden = mode === 'tulis';
    };

    tombol.forEach((b) => b.addEventListener('click', async () => {
        if (b.dataset.mode === 'tulis') {
            setMode('tulis');
            textarea.focus();

            return;
        }

        setMode('pratinjau');
        hasil.textContent = 'Memuat pratinjau…';

        try {
            const respons = await fetch(wadah.dataset.pratinjau, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ markdown: textarea.value }),
            });

            if (!respons.ok) {
                throw new Error(String(respons.status));
            }

            const data = await respons.json();
            hasil.innerHTML = data.html || '<p>(kosong)</p>';
        } catch (e) {
            hasil.textContent = e.message === '429'
                ? 'Terlalu sering. Tunggu sebentar lalu coba lagi.'
                : 'Pratinjau gagal dimuat. Isi tetap aman; coba lagi.';
        }

        hasil.focus();
    }));
});
