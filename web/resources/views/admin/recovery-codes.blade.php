<x-layouts.admin title="Kode pemulihan">
    <p class="text-muted">Simpan kode berikut di tempat yang aman. Setiap kode hanya bisa dipakai sekali untuk masuk bila aplikasi authenticator tidak tersedia.</p>
    <x-admin.recovery-codes :kode="$kodePemulihan" class="mt-4" />
    <p class="mt-6">
        <a href="{{ route('admin.keamanan') }}" class="underline underline-offset-4 hover:text-accent">Kembali ke Keamanan</a>
    </p>
</x-layouts.admin>
