<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // CI menjalankan Pest sebelum `npm run build`, jadi manifest Vite belum ada.
        // Nonce CSP tetap berfungsi karena useCspNonce()/cspNonce() diwarisi dari Vite asli.
        $this->withoutVite();

        // Test tidak boleh memanggil service sungguhan (web/AGENTS.md): request HTTP keluar
        // yang tidak dipalsukan lewat Http::fake() langsung gagal, bukan ke jaringan.
        Http::preventStrayRequests();
    }
}
