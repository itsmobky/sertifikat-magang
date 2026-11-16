<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateOfficer extends Command
{
    protected $signature = 'sertika:create-officer';

    protected $description = 'Buat akun petugas lokal dengan kata sandi tersembunyi';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan secara interaktif.');

            return 1;
        }$name = $this->ask('Nama petugas');
        $email = $this->ask('Email');
        $password = $this->secret('Kata sandi (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');
        $v = Validator::make(['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation], ['name' => 'required|string|max:150', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12|confirmed']);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

return 1;
        }User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
        $this->info('Akun petugas dibuat. Kata sandi tidak ditampilkan.');

        return 0;
    }
}
