<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email OTP dua langkah (login & lupa kata sandi)
    |--------------------------------------------------------------------------
    |
    | enabled: true = login Admin/Petugas dua langkah via kode OTP email.
    |          false/kosong = login satu langkah (perilaku lama, fail-open).
    |
    */

    'enabled' => filter_var(env('OTP_ENABLED', false), FILTER_VALIDATE_BOOL),

    // Hanya role berikut yang menerima OTP; role lain login satu langkah.
    'roles' => ['Admin', 'Petugas'],

    'ttl_minutes' => 5,
    'max_attempts' => 5,
    'resend_after_seconds' => 60,
    'max_active_per_hour' => 5,
];
