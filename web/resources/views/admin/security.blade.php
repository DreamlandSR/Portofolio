<x-layouts.admin title="Keamanan">
    <div class="space-y-8">
        {{-- Verifikasi dua langkah --}}
        <section aria-labelledby="judul-2fa" class="rounded-xl border border-line bg-surface p-6">
            <h2 id="judul-2fa" class="text-lg font-semibold">Verifikasi dua langkah (2FA)</h2>

            @if ($user->hasConfirmedTwoFactor())
                <p class="mt-2"><span class="font-medium text-accent">Aktif.</span> Login memerlukan kode dari aplikasi authenticator.</p>

                @if ($kodePemulihan !== [])
                    <x-admin.recovery-codes :kode="$kodePemulihan" class="mt-4" />
                @endif

                @if ($passwordTerkonfirmasi)
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('admin.keamanan.kode-pemulihan') }}" class="inline-flex min-h-11 items-center rounded-md border border-line px-4 font-medium hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            Lihat kode pemulihan
                        </a>
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <x-form.button variant="secondary">Buat kode pemulihan baru</x-form.button>
                        </form>
                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <x-form.button variant="danger">Nonaktifkan 2FA</x-form.button>
                        </form>
                    </div>
                @endif
            @elseif ($menungguKonfirmasi)
                <p class="mt-2">Pindai kode QR ini dengan aplikasi authenticator (mis. Google Authenticator atau Aegis), lalu masukkan kode 6 digit yang muncul.</p>

                <div class="mt-4 inline-block rounded-lg bg-white p-3">
                    {{-- SVG dibuat server oleh Fortify dari secret milik user ini, bukan input pengguna. --}}
                    {!! $user->twoFactorQrCodeSvg() !!}
                </div>

                <p class="mt-3 text-sm text-muted">
                    Tidak bisa memindai? Masukkan kunci ini secara manual:
                    <code class="break-all rounded bg-surface-muted px-1 py-0.5 font-mono text-ink">{{ decrypt((string) $user->two_factor_secret) }}</code>
                </p>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-4 max-w-xs space-y-3">
                    @csrf
                    <x-form.field
                        name="code"
                        label="Kode autentikasi"
                        bag="confirmTwoFactorAuthentication"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="6"
                        autocomplete="one-time-code"
                        required
                    />
                    <x-form.button>Konfirmasi dan aktifkan</x-form.button>
                </form>
            @else
                <p class="mt-2">Belum aktif. Verifikasi dua langkah <strong>wajib</strong> untuk memakai panel admin.</p>

                @if ($passwordTerkonfirmasi)
                    <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4">
                        @csrf
                        <x-form.button>Aktifkan 2FA</x-form.button>
                    </form>
                @endif
            @endif

            @if (! $passwordTerkonfirmasi && ($user->hasConfirmedTwoFactor() || ! $menungguKonfirmasi))
                <p class="mt-4 text-sm text-muted">
                    Untuk mengubah pengaturan 2FA, <a href="{{ route('password.confirm') }}" class="font-medium text-accent underline underline-offset-4">konfirmasi password Anda</a> terlebih dahulu.
                </p>
            @endif
        </section>

        {{-- Ganti password --}}
        <section aria-labelledby="judul-password" class="rounded-xl border border-line bg-surface p-6">
            <h2 id="judul-password" class="text-lg font-semibold">Ganti password</h2>

            <form method="POST" action="{{ route('user-password.update') }}" class="mt-4 max-w-sm space-y-4">
                @csrf
                @method('PUT')
                <x-form.field name="current_password" label="Password saat ini" type="password" bag="updatePassword" autocomplete="current-password" required />
                <x-form.field name="password" label="Password baru" type="password" bag="updatePassword" hint="Minimal 12 karakter." autocomplete="new-password" required />
                <x-form.field name="password_confirmation" label="Ulangi password baru" type="password" bag="updatePassword" autocomplete="new-password" required />
                <x-form.button>Simpan password</x-form.button>
            </form>
        </section>
    </div>
</x-layouts.admin>
