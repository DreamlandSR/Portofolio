<?php

it('menampilkan halaman Kebijakan Privasi', function () {
    $this->get('/kebijakan-privasi')
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSeeText('Kebijakan Privasi');
});

it('menjelaskan data form kontak dan masa simpannya', function () {
    $this->get(route('privasi'))
        ->assertSeeText('nama, alamat email, dan isi pesan')
        ->assertSeeText('dihapus otomatis setelah 12 bulan');
});

it('menjelaskan statistik kunjungan tanpa cookie pelacak dan tanpa menyimpan IP', function () {
    $this->get(route('privasi'))
        ->assertSeeText('tidak memakai cookie pelacak')
        ->assertSeeText('Alamat IP Anda tidak disimpan');
});

it('menjelaskan hak pemilik data dan cara mengajukannya', function () {
    $this->get(route('privasi'))
        ->assertSeeText('Undang-Undang Nomor 27 Tahun 2022')
        ->assertSeeText('penghapusan');
});
