{{-- Dijalankan sebelum CSS dimuat agar tema langsung benar (tanpa kedipan). Wajib ber-nonce (CSP). --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var root = document.documentElement;
        var tersimpan = null;
        root.classList.add('js');
        try { tersimpan = localStorage.getItem('portofolio-tema'); } catch (e) {}
        var gelap = tersimpan ? tersimpan === 'gelap' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        root.classList.toggle('dark', gelap);
    })();
</script>
