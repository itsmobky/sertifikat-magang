<?php

namespace App\Http\Controllers;

use App\Mail\EmailOtpMail;
use App\Models\AuditLog;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $v = $r->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (config('otp.enabled')) {
            $user = User::where('email', $v['email'])->first();
            if (! $user || ! Hash::check($v['password'], $user->password)) {
                throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
            }
            if (in_array($user->role, config('otp.roles'), true)) {
                [$ok, $message, $challenge] = $this->issueOtpChallenge($user, 'login');
                if (! $ok) {
                    return back()->withErrors(['email' => $message]);
                }
                $r->session()->put('otp_challenge_id', $challenge->id);

                return redirect()->route('login.otp.form');
            }
            // Role di luar Admin/Petugas tidak menerima OTP: login satu langkah.
            Auth::login($user);
            $r->session()->regenerate();

            return redirect()->intended('/admin');
        }

        // OTP_ENABLED=false/empty: perilaku lama, login satu langkah (fail-open).
        if (! Auth::attempt($v)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/admin');
    }

    public function showOtpForm(Request $r)
    {
        $challenge = $this->activeChallengeFromSession($r, 'otp_challenge_id');
        if (! $challenge) {
            return redirect()->route('login');
        }

        return view('auth.login-otp', ['email' => $this->maskEmail($challenge->email)]);
    }

    public function verifyOtp(Request $r)
    {
        $v = $r->validate(['code' => ['required', 'digits:6']]);
        $challenge = $this->activeChallengeFromSession($r, 'otp_challenge_id');
        if (! $challenge) {
            return redirect()->route('login')->withErrors(['code' => 'Sesi kode OTP tidak ditemukan. Silakan login dari awal.']);
        }
        if ($challenge->expires_at->isPast()) {
            $this->consumeChallenge($r, $challenge, 'otp_challenge_id');

            return redirect()->route('login')->withErrors(['code' => 'Kode OTP sudah kedaluwarsa. Silakan login dari awal.']);
        }
        if ($challenge->attempts >= config('otp.max_attempts')) {
            $this->consumeChallenge($r, $challenge, 'otp_challenge_id');

            return redirect()->route('login')->withErrors(['code' => 'Terlalu banyak percobaan. Silakan login dari awal.']);
        }
        if (! Hash::check($v['code'], $challenge->code_hash)) {
            $challenge->increment('attempts');
            $fresh = $challenge->fresh();
            if ($fresh->attempts >= config('otp.max_attempts')) {
                $fresh->update(['consumed_at' => now()]);
                $r->session()->forget('otp_challenge_id');

                return redirect()->route('login')->withErrors(['code' => 'Kode OTP salah '.config('otp.max_attempts').' kali. Sesi kode dinonaktifkan; silakan login dari awal.']);
            }

            return back()->withErrors(['code' => 'Kode OTP salah. Percobaan '.$fresh->attempts.' dari '.config('otp.max_attempts').'.']);
        }

        $challenge->update(['consumed_at' => now()]);
        $r->session()->forget('otp_challenge_id');
        Auth::login($challenge->user);
        $r->session()->regenerate();

        return redirect()->intended('/admin');
    }

    public function resendOtp(Request $r)
    {
        $challenge = $this->activeChallengeFromSession($r, 'otp_challenge_id');
        if (! $challenge) {
            return redirect()->route('login')->withErrors(['code' => 'Sesi kode OTP tidak ditemukan. Silakan login dari awal.']);
        }
        $elapsed = max(0, now()->getTimestamp() - $challenge->created_at->getTimestamp());
        if ($elapsed < config('otp.resend_after_seconds')) {
            $wait = config('otp.resend_after_seconds') - $elapsed;

            return back()->withErrors(['code' => 'Kode baru dapat dikirim dalam '.$wait.' detik lagi.']);
        }
        $user = $challenge->user;
        $challenge->update(['consumed_at' => now()]);
        [$ok, $message, $new] = $this->issueOtpChallenge($user, 'login');
        if (! $ok) {
            $r->session()->forget('otp_challenge_id');

            return redirect()->route('login')->withErrors(['email' => $message]);
        }
        $r->session()->put('otp_challenge_id', $new->id);

        return redirect()->route('login.otp.form')->with('success', 'Kode OTP baru telah dikirim.');
    }

    public function showForgotForm()
    {
        return view('auth.password-forgot');
    }

    public function sendForgotOtp(Request $r)
    {
        if (! config('otp.enabled')) {
            return redirect()->route('login')->withErrors(['email' => 'Fitur reset kata sandi via OTP sedang tidak aktif.']);
        }
        $v = $r->validate(['email' => 'required|email']);
        $user = User::where('email', $v['email'])->first();
        if ($user && in_array($user->role, config('otp.roles'), true)) {
            [$ok, $message, $challenge] = $this->issueOtpChallenge($user, 'reset');
            if (! $ok) {
                return back()->withErrors(['email' => $message]);
            }
            $r->session()->put(['otp_reset_challenge_id' => $challenge->id, 'otp_reset_email' => $user->email]);
        }

        // Respons generik: email yang tidak terdaftar tidak dapat dibedakan.
        return redirect()->route('password.otp.form')->with('success', 'Jika email terdaftar pada akun Admin/Petugas, kode OTP telah dikirim. Periksa kotak masuk Anda.');
    }

    public function showResetForm(Request $r)
    {
        if (! $r->session()->has('otp_reset_challenge_id')) {
            return redirect()->route('password.otp.request');
        }

        return view('auth.password-reset', ['email' => $this->maskEmail((string) $r->session()->get('otp_reset_email'))]);
    }

    public function resetPassword(Request $r)
    {
        $v = $r->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        $challengeId = $r->session()->get('otp_reset_challenge_id');
        $challenge = $challengeId ? EmailOtpChallenge::find($challengeId) : null;
        if (! $challenge || $challenge->consumed_at !== null) {
            $r->session()->forget('otp_reset_challenge_id');

            return redirect()->route('password.otp.request')->withErrors(['code' => 'Sesi reset tidak ditemukan. Silakan minta kode baru.']);
        }
        if ($challenge->expires_at->isPast()) {
            $this->consumeChallenge($r, $challenge, 'otp_reset_challenge_id');

            return redirect()->route('password.otp.request')->withErrors(['code' => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.']);
        }
        if ($challenge->attempts >= config('otp.max_attempts')) {
            $this->consumeChallenge($r, $challenge, 'otp_reset_challenge_id');

            return redirect()->route('password.otp.request')->withErrors(['code' => 'Terlalu banyak percobaan. Silakan minta kode baru.']);
        }
        if (! Hash::check($v['code'], $challenge->code_hash)) {
            $challenge->increment('attempts');
            $fresh = $challenge->fresh();
            if ($fresh->attempts >= config('otp.max_attempts')) {
                $fresh->update(['consumed_at' => now()]);
                $r->session()->forget('otp_reset_challenge_id');

                return redirect()->route('password.otp.request')->withErrors(['code' => 'Kode OTP salah '.config('otp.max_attempts').' kali. Sesi reset dinonaktifkan; silakan minta kode baru.']);
            }

            return back()->withErrors(['code' => 'Kode OTP salah. Percobaan '.$fresh->attempts.' dari '.config('otp.max_attempts').'.']);
        }

        $user = $challenge->user;
        $user->update(['password' => $v['password']]);
        EmailOtpChallenge::where('user_id', $user->id)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        AuditLog::record('Reset kata sandi via OTP', $user, 'Kata sandi diatur ulang melalui kode OTP.', $user->id);
        $r->session()->forget(['otp_reset_challenge_id', 'otp_reset_email']);

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diatur ulang. Silakan login dengan kata sandi baru.');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Buat challenge OTP baru: cek rate limit, kirim email (kegagalan kiriman
     * tidak boleh crash — tampilkan pesan jelas, challenge tidak dibuat),
     * simpan kode sebagai HASH.
     *
     * @return array{0: bool, 1: string, 2: EmailOtpChallenge|null}
     */
    private function issueOtpChallenge(User $user, string $purpose): array
    {
        $active = EmailOtpChallenge::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->where('created_at', '>=', now()->subHour())
            ->count();
        if ($active >= config('otp.max_active_per_hour')) {
            return [false, 'Terlalu banyak permintaan kode OTP untuk akun ini. Coba lagi dalam satu jam.', null];
        }
        $code = (string) random_int(100000, 999999);
        try {
            Mail::to($user->email)->send(new EmailOtpMail($code, $purpose));
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email OTP: '.$e->getMessage());

            return [false, 'Gagal mengirim email kode OTP. Silakan coba lagi beberapa saat.', null];
        }
        $challenge = EmailOtpChallenge::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes((int) config('otp.ttl_minutes')),
        ]);
        if (app()->environment('local')) {
            Cache::put('otp.dev_last_code', $code, now()->addMinutes(10));
        }

        return [true, '', $challenge];
    }

    private function activeChallengeFromSession(Request $r, string $key): ?EmailOtpChallenge
    {
        $id = $r->session()->get($key);
        if (! $id) {
            return null;
        }
        $challenge = EmailOtpChallenge::find($id);
        if (! $challenge || $challenge->consumed_at !== null) {
            $r->session()->forget($key);

            return null;
        }

        return $challenge;
    }

    private function consumeChallenge(Request $r, EmailOtpChallenge $challenge, string $key): void
    {
        $challenge->update(['consumed_at' => now()]);
        $r->session()->forget($key);
    }

    private function maskEmail(string $email): string
    {
        $at = strpos($email, '@');
        if ($at === false || $at === 0) {
            return $email;
        }

        return substr($email, 0, 1).str_repeat('*', max(3, $at - 1)).substr($email, $at);
    }
}
