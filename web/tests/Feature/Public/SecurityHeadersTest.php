<?php

it('mengirim header keamanan di halaman publik', function () {
    $response = $this->get(route('privasi'));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

    expect($response->headers->get('Permissions-Policy'))
        ->toContain('camera=()')
        ->toContain('geolocation=()');
});

it('memakai CSP ketat tanpa unsafe-inline dan unsafe-eval', function () {
    $csp = (string) $this->get(route('beranda'))->headers->get('Content-Security-Policy');

    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'/")
        ->not->toContain('unsafe-inline')
        ->not->toContain('unsafe-eval');
});

it('memberi skrip inline nonce yang sama dengan header CSP', function () {
    $response = $this->get(route('beranda'));

    preg_match("/'nonce-([A-Za-z0-9]+)'/", (string) $response->headers->get('Content-Security-Policy'), $match);

    expect($match[1] ?? null)->not->toBeNull();
    expect($response->getContent())->toContain('<script nonce="'.$match[1].'">');
});

it('membuat nonce baru untuk setiap request', function () {
    $nonceOf = fn ($response): string => (string) preg_replace(
        "/.*'nonce-([A-Za-z0-9]+)'.*/",
        '$1',
        (string) $response->headers->get('Content-Security-Policy'),
    );

    expect($nonceOf($this->get(route('beranda'))))
        ->not->toBe($nonceOf($this->get(route('beranda'))));
});

it('tetap mengirim header keamanan pada halaman 404', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy');
});
