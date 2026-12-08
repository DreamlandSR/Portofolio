<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // CI menjalankan Pest sebelum `npm run build`, jadi manifest Vite belum ada.
        // Nonce CSP tetap berfungsi karena useCspNonce()/cspNonce() diwarisi dari Vite asli.
        $this->withoutVite();
    }
}
