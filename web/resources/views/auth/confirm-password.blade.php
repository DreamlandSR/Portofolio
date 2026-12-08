<x-layouts.auth title="Konfirmasi password">
    <h1 class="text-xl font-bold">Konfirmasi password</h1>
    <p class="mt-2 text-sm text-muted">Demi keamanan, masukkan kembali password Anda sebelum melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-4">
        @csrf
        <x-form.field name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <x-form.button class="w-full">Konfirmasi</x-form.button>
    </form>
</x-layouts.auth>
