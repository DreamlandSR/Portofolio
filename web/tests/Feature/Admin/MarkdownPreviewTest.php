<?php

use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;

it('mengembalikan HTML tersanitasi untuk admin', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)
        ->postJson(route('admin.markdown.pratinjau'), ['markdown' => "**tebal**\n\n<script>alert(1)</script>\n\n[x](javascript:alert(1))"])
        ->assertOk()
        ->assertJsonPath('html', fn (string $html) => str_contains($html, '<strong>tebal</strong>')
            && ! str_contains($html, '<script')
            && ! preg_match('/href="javascript/i', $html));
});

it('menerima isi kosong dan menolak isi terlalu panjang', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)->postJson(route('admin.markdown.pratinjau'), ['markdown' => ''])
        ->assertOk()->assertJsonPath('html', '');
    $this->actingAs($admin)->postJson(route('admin.markdown.pratinjau'), ['markdown' => str_repeat('a', 50001)])
        ->assertUnprocessable();
});

it('menolak tamu dan non-admin', function () {
    $this->postJson(route('admin.markdown.pratinjau'), ['markdown' => 'x'])->assertUnauthorized();

    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->postJson(route('admin.markdown.pratinjau'), ['markdown' => 'x'])
        ->assertForbidden();

    $this->withoutMiddleware(Authorize::class)
        ->actingAs(User::factory()->withTwoFactor()->create())
        ->postJson(route('admin.markdown.pratinjau'), ['markdown' => 'x'])
        ->assertForbidden();
});

it('membatasi laju pratinjau', function () {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    foreach (range(1, 30) as $i) {
        $this->actingAs($admin)->postJson(route('admin.markdown.pratinjau'), ['markdown' => 'x'])->assertOk();
    }

    $this->actingAs($admin)->postJson(route('admin.markdown.pratinjau'), ['markdown' => 'x'])->assertStatus(429);
});

it('hanya menerima POST dengan perlindungan CSRF dari grup web', function () {
    $route = app('router')->getRoutes()->getByName('admin.markdown.pratinjau');

    expect($route->methods())->toBe(['POST'])
        ->and($route->gatherMiddleware())->toContain('web');
});
