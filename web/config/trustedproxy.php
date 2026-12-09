<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxy tepercaya
    |--------------------------------------------------------------------------
    |
    | Dibaca middleware TrustProxies bawaan Laravel. Di produksi isi `127.0.0.1`
    | (Nginx di VM yang sama) agar IP klien diambil dari X-Forwarded-For. Kosong =
    | tidak ada proxy yang dipercaya (header X-Forwarded-* diabaikan).
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
