<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Deskripsi default
    |--------------------------------------------------------------------------
    |
    | Dipakai untuk meta description bila halaman tidak menentukan sendiri.
    |
    */

    'deskripsi_default' => env(
        'SITE_DESCRIPTION',
        'Portofolio dan blog seputar Quality Assurance dan IT Support.',
    ),

    /*
    |--------------------------------------------------------------------------
    | Email tujuan notifikasi pesan kontak
    |--------------------------------------------------------------------------
    |
    | Kosong = pesan tetap tersimpan, tetapi tidak ada email notifikasi.
    |
    */

    'admin_notify_email' => env('ADMIN_NOTIFY_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Menu utama
    |--------------------------------------------------------------------------
    |
    | Menu hanya ditampilkan bila route-nya sudah terdaftar, sehingga halaman
    | yang belum dibangun tidak menghasilkan tautan rusak.
    |
    */

    'navigasi' => [
        ['label' => 'Beranda', 'route' => 'beranda'],
        ['label' => 'Tentang', 'route' => 'tentang'],
        ['label' => 'Proyek', 'route' => 'proyek.index'],
        ['label' => 'Blog', 'route' => 'blog.index'],
        ['label' => 'Kontak', 'route' => 'kontak'],
    ],

];
