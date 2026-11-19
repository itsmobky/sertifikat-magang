<?php

return [
    /*
    | Awalan nomor sertifikat. Formatnya sementara: AWALAN/TAHUN/URUTAN,
    | misalnya SERT/2026/0001. Sesuaikan setelah instansi menetapkan penomoran resmi.
    */
    'number_prefix' => env('SERTIKA_NUMBER_PREFIX', 'SERT'),

    /*
    | Jika true, sertifikat hanya dapat dibuat setelah tanggal akhir magang terlewati.
    | Ubah ke false di .env lokal bila perlu menguji dengan data periode masa depan.
    */
    'require_finished' => env('SERTIKA_REQUIRE_FINISHED', true),
];
