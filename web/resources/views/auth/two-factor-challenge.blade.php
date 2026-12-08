<x-layouts.auth title="Verifikasi dua langkah">
    <h1 class="text-xl font-bold">Verifikasi dua langkah</h1>
    <p class="mt-2 text-sm text-muted">Masukkan kode 6 digit dari aplikasi authenticator Anda.</p>

    <form method="POST" action="{{ route('two-factor.login') }}" class="mt-6 space-y-4">
        @csrf
        <x-form.field
            name="code"
            label="Kode autentikasi"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="6"
            autocomplete="one-time-code"
            autofocus
        />

        <details class="rounded-md border border-line p-3 text-sm" @if ($errors->has('recovery_code')) open @endif>
            <summary class="cursor-pointer font-medium">Tidak bisa membuka aplikasi authenticator?</summary>
            <div class="mt-3">
                <x-form.field
                    name="recovery_code"
                    label="Kode pemulihan"
                    hint="Setiap kode pemulihan hanya bisa dipakai sekali."
                    autocomplete="off"
                />
            </div>
        </details>

        <x-form.button class="w-full">Verifikasi</x-form.button>
    </form>
</x-layouts.auth>
