<?php

namespace App\Console\Commands;

use App\Models\EmailOtpChallenge;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class OtpLast extends Command
{
    protected $signature = 'otp:last';

    protected $description = 'Menampilkan kode OTP terakhir (khusus lingkungan lokal/debug)';

    public function handle(): int
    {
        if (! (app()->environment('local') || config('app.debug'))) {
            $this->error('Perintah ini hanya tersedia di lingkungan lokal (APP_ENV=local) atau saat APP_DEBUG aktif.');

            return self::FAILURE;
        }

        $challenge = EmailOtpChallenge::query()->latest('created_at')->latest('id')->first();
        if (! $challenge) {
            $this->info('Belum ada challenge OTP.');

            return self::SUCCESS;
        }

        $this->info('Email        : '.$challenge->email);
        $this->info('Dibuat       : '.$challenge->created_at->format('Y-m-d H:i:s'));
        $this->info('Kedaluwarsa  : '.$challenge->expires_at->format('Y-m-d H:i:s'));

        $code = Cache::get('otp.dev_last_code');
        if (is_string($code) && $code !== '' && Hash::check($code, $challenge->code_hash)) {
            $this->info('Kode OTP     : '.$code);
        } else {
            $this->warn('Kode OTP tidak tersedia di cache dev (kode hanya disimpan saat APP_ENV=local).');
        }

        return self::SUCCESS;
    }
}
