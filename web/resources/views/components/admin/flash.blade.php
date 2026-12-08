@php
    // Status bawaan Fortify → pesan berbahasa Indonesia.
    $pesanStatus = [
        'password-updated' => 'Password berhasil diganti.',
        'two-factor-authentication-enabled' => 'Pindai kode QR di bawah, lalu masukkan kode dari aplikasi authenticator untuk menyelesaikan aktivasi.',
        'two-factor-authentication-confirmed' => 'Verifikasi dua langkah aktif. Simpan kode pemulihan di bawah di tempat yang aman.',
        'two-factor-authentication-disabled' => 'Verifikasi dua langkah dinonaktifkan. Aktifkan kembali untuk memakai panel admin.',
        'recovery-codes-generated' => 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.',
    ];
    $sukses = $pesanStatus[session('status')] ?? session('sukses');
    $peringatan = session('peringatan');
@endphp
@if ($sukses)
    <div role="status" {{ $attributes->merge(['class' => 'rounded-lg border border-accent/40 bg-surface p-4 text-sm']) }}>
        {{ $sukses }}
    </div>
@endif
@if ($peringatan)
    <div role="alert" {{ $attributes->merge(['class' => 'rounded-lg border border-danger/50 bg-surface p-4 text-sm']) }}>
        {{ $peringatan }}
    </div>
@endif
