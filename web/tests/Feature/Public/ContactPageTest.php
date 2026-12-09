<?php

use App\Models\ContactMessage;
use App\Models\Profile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * @param  array<string, mixed>  $ganti
 * @return array<string, mixed>
 */
function dataKontak(array $ganti = []): array
{
    return array_merge([
        'name' => 'Budi Pengunjung',
        'email' => 'budi.pengunjung@contoh.test',
        'message' => 'Halo, saya tertarik bekerja sama untuk proyek pengujian.',
        'website' => '',
    ], $ganti);
}

describe('halaman kontak', function () {
    it('menampilkan form yang aksesibel dengan teks persetujuan dan tautan privasi', function () {
        $this->get(route('kontak'))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('action="'.route('kontak.kirim').'"', false)
            ->assertSee('<label for="name"', false)
            ->assertSee('autocomplete="name"', false)
            ->assertSee('type="email"', false)
            ->assertSee('autocomplete="email"', false)
            ->assertSee('<label for="message"', false)
            ->assertSee('maxlength="5000"', false)
            ->assertSee('href="'.route('privasi').'"', false)
            ->assertSeeText('Dengan mengirim pesan, Anda setuju');
    });

    it('menyembunyikan honeypot dari pengguna dan pembaca layar', function () {
        $html = (string) $this->get(route('kontak'))->getContent();

        expect($html)->toMatch('/<div[^>]*aria-hidden="true"[^>]*class="[^"]*\bhp\b[^"]*"[^>]*>.*?name="website"[^>]*tabindex="-1"/s');
    });

    it('menampilkan tautan email, LinkedIn, dan GitHub dari profil', function () {
        Profile::factory()->create([
            'public_email' => 'halo@contoh.test',
            'linkedin_url' => 'https://www.linkedin.com/in/contoh',
            'github_url' => 'https://github.com/contoh',
        ]);

        $this->get(route('kontak'))
            ->assertSee('href="mailto:halo@contoh.test"', false)
            ->assertSee('href="https://www.linkedin.com/in/contoh" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee('href="https://github.com/contoh" target="_blank" rel="noopener noreferrer"', false);
    });

    it('tidak menampilkan bagian tautan bila profil kosong', function () {
        $this->get(route('kontak'))->assertOk()->assertDontSee('mailto:', false)->assertDontSeeText('Tautan lain');
    });
});

describe('kirim pesan', function () {
    it('menyimpan pesan terenkripsi dan menampilkan pesan sukses', function () {
        $this->from(route('kontak'))
            ->post(route('kontak.kirim'), dataKontak())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('kontak'))
            ->assertSessionHas('terkirim', true);

        $pesan = ContactMessage::query()->sole();
        expect($pesan->name)->toBe('Budi Pengunjung')
            ->and($pesan->email)->toBe('budi.pengunjung@contoh.test')
            ->and($pesan->read_at)->toBeNull();

        $mentah = DB::table('contact_messages')->first();
        foreach (['name' => 'Budi Pengunjung', 'email' => 'budi.pengunjung@contoh.test', 'message' => 'Halo, saya tertarik'] as $kolom => $plain) {
            expect($mentah->{$kolom})->not->toContain($plain)->and(decrypt($mentah->{$kolom}, false))->toContain($plain);
        }

        $this->get(route('kontak'))->assertSee('role="status"', false)->assertSeeText('Terima kasih, pesan Anda sudah terkirim.');
    });

    it('menolak input tidak valid dengan galat per field yang terhubung ke input', function (array $ganti, string $field) {
        $this->from(route('kontak'))->post(route('kontak.kirim'), dataKontak($ganti))->assertSessionHasErrors($field);
        expect(ContactMessage::query()->count())->toBe(0);

        $this->from(route('kontak'))->followingRedirects()->post(route('kontak.kirim'), dataKontak($ganti))
            ->assertSee('role="alert"', false)
            ->assertSee('id="'.$field.'"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="'.$field.'-galat"', false)
            ->assertSeeHtml('aria-describedby="')
            ->tap(fn ($r) => expect((string) $r->getContent())->toMatch('/id="'.$field.'"[^>]*aria-describedby="[^"]*\b'.$field.'-galat\b/'));
    })->with([
        'nama kosong' => [['name' => ''], 'name'],
        'nama > 100' => [['name' => str_repeat('a', 101)], 'name'],
        'email kosong' => [['email' => ''], 'email'],
        'email rusak' => [['email' => 'bukan-email'], 'email'],
        'email > 150' => [['email' => str_repeat('a', 140).'@contoh.test'], 'email'],
        'pesan < 10' => [['message' => 'pendek'], 'message'],
        'pesan > 5000' => [['message' => str_repeat('a', 5001)], 'message'],
    ]);

    it('pura-pura sukses tetapi tidak menyimpan bila honeypot terisi', function () {
        $this->from(route('kontak'))
            ->post(route('kontak.kirim'), dataKontak(['website' => 'https://spam.test']))
            ->assertRedirect(route('kontak'))
            ->assertSessionHas('terkirim', true)
            ->assertSessionHasNoErrors();

        expect(ContactMessage::query()->count())->toBe(0);
    });

    it('membatasi 3 pesan terkirim per 10 menit per IP; percobaan ke-4 mendapat 429', function () {
        foreach (range(1, 3) as $i) {
            $this->post(route('kontak.kirim'), dataKontak())->assertRedirect();
        }

        $this->post(route('kontak.kirim'), dataKontak())->assertStatus(429);
        expect(ContactMessage::query()->count())->toBe(3);

        $this->travel(11)->minutes();
        $this->post(route('kontak.kirim'), dataKontak())->assertRedirect();
    });

    it('menghitung kiriman honeypot ke batas yang sama', function () {
        foreach (range(1, 3) as $i) {
            $this->post(route('kontak.kirim'), dataKontak(['website' => 'x']));
        }

        $this->post(route('kontak.kirim'), dataKontak())->assertStatus(429);
    });

    it('tidak mengunci pengunjung yang salah isi form', function () {
        foreach (range(1, 5) as $i) {
            $this->post(route('kontak.kirim'), dataKontak(['email' => 'salah']))->assertSessionHasErrors('email');
        }

        $this->post(route('kontak.kirim'), dataKontak())->assertSessionHasNoErrors();
        expect(ContactMessage::query()->count())->toBe(1);
    });

    it('tetap menahan bot yang terus mengirim data tidak valid', function () {
        foreach (range(1, 20) as $i) {
            $this->post(route('kontak.kirim'), dataKontak(['email' => 'salah']));
        }

        $this->post(route('kontak.kirim'), dataKontak())->assertStatus(429);
    });

    it('tidak menulis data pribadi ke log', function () {
        $log = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$log) {
            $log[] = $e->message.' '.json_encode($e->context);
        });

        $this->post(route('kontak.kirim'), dataKontak());
        $this->post(route('kontak.kirim'), dataKontak(['website' => 'spam']));
        $this->post(route('kontak.kirim'), dataKontak(['email' => 'salah']));

        $semua = implode("\n", $log);
        expect($semua)->not->toContain('Budi')
            ->and($semua)->not->toContain('budi.pengunjung')
            ->and($semua)->not->toContain('tertarik bekerja sama');
    });
});
