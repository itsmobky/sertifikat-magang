<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Sengaja dikosongkan: aplikasi tidak boleh membawa akun bawaan
     * agar anggota kelompok lain tidak mengimpor kredensial demo.
     * Akun admin/petugas dibuat manual oleh admin melalui registrasi.
     */
    public function run(): void
    {
        //
    }
}
