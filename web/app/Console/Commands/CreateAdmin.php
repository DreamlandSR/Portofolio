<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('admin:create')]
#[Description('Membuat akun admin (interaktif; password tidak ditampilkan)')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => text(label: 'Nama', required: true),
            'email' => Str::lower(text(label: 'Email', required: true)),
            'password' => password(label: 'Password (minimal 12 karakter)', required: true),
            'password_confirmation' => password(label: 'Ulangi password', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->components->error($pesan);
            }

            return self::FAILURE;
        }

        $admin = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash oleh cast 'hashed' di model
        ]);
        $admin->is_admin = true;
        $admin->save();

        $this->components->info("Admin {$admin->email} dibuat. Login di /admin/login lalu aktifkan verifikasi dua langkah.");

        return self::SUCCESS;
    }
}
