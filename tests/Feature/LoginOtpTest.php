<?php

namespace Tests\Feature;

use App\Mail\EmailOtpMail;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Email-OTP two-step login for Admin/Petugas.
 *
 * Test env keeps OTP_ENABLED=false (phpunit.xml), so the default suite
 * exercises the fail-open one-step login. Each OTP test flips
 * config('otp.enabled') explicitly.
 */
class LoginOtpTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'Admin'): User
    {
        $u = User::factory()->create([
            'email' => 'admin.sertika@example.test',
            'password' => 'rahasia-tahan-lama',
        ]);
        $u->forceFill(['role' => $role])->save();

        return $u;
    }

    private function enableOtp(): void
    {
        config(['otp.enabled' => true]);
    }

    private function step1(User $u)
    {
        return $this->post(route('login.store'), [
            'email' => $u->email,
            'password' => 'rahasia-tahan-lama',
        ]);
    }

    private function otpFromMail(User $u): string
    {
        $code = '';
        Mail::assertSent(EmailOtpMail::class, function (EmailOtpMail $m) use ($u, &$code) {
            if ($m->hasTo($u->email)) {
                $code = $m->code;

                return true;
            }

            return false;
        });

        return $code;
    }

    private function otherCode(string $code): string
    {
        do {
            $alt = (string) random_int(100000, 999999);
        } while ($alt === $code);

        return $alt;
    }

    public function test_otp_disabled_keeps_single_step_login(): void
    {
        $u = $this->user();

        $this->step1($u)->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }

    public function test_otp_enabled_step1_does_not_login_and_sends_code(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();

        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $this->assertGuest();

        Mail::assertSent(EmailOtpMail::class, 1);
        $this->assertDatabaseHas('email_otp_challenges', [
            'user_id' => $u->id,
            'email' => $u->email,
        ]);

        $this->get(route('login.otp.form'))
            ->assertOk()
            ->assertSee('Masukkan kode OTP');
    }

    public function test_otp_is_stored_as_hash_not_plaintext(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();

        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $code = $this->otpFromMail($u);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $c = EmailOtpChallenge::firstOrFail();
        $this->assertNotSame($code, $c->code_hash);
        $this->assertTrue(Hash::check($code, $c->code_hash));
        $this->assertSame(0, $c->attempts);
        $this->assertNull($c->consumed_at);
        $this->assertTrue($c->expires_at->isFuture());
    }

    public function test_wrong_code_is_rejected_and_attempts_increment(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $code = $this->otpFromMail($u);
        $c = EmailOtpChallenge::firstOrFail();

        $this->post(route('login.otp.verify'), ['code' => $this->otherCode($code)])
            ->assertSessionHasErrors(['code']);
        $this->assertGuest();
        $this->assertSame(1, $c->fresh()->attempts);
        $this->assertNull($c->fresh()->consumed_at);
    }

    public function test_five_wrong_attempts_lock_the_challenge(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $code = $this->otpFromMail($u);
        $c = EmailOtpChallenge::firstOrFail();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.otp.verify'), ['code' => $this->otherCode($code)])
                ->assertSessionHasErrors(['code']);
        }

        $this->assertGuest();
        $this->assertSame(5, $c->fresh()->attempts);
        $this->assertNotNull($c->fresh()->consumed_at);

        // Challenge is locked: even the correct code is rejected now.
        $this->post(route('login.otp.verify'), ['code' => $code])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_correct_code_logs_in_and_regenerates_session(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $code = $this->otpFromMail($u);
        $c = EmailOtpChallenge::firstOrFail();
        $regeneratedBefore = session()->getId();

        $this->post(route('login.otp.verify'), ['code' => $code])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($u);
        $before = session()->getId();
        $this->assertNotSame($regeneratedBefore, $before);
        $this->assertNotNull($c->fresh()->consumed_at);
        $this->assertNull(session('otp_challenge_id'));
    }

    public function test_expired_code_is_rejected(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $code = $this->otpFromMail($u);
        $c = EmailOtpChallenge::firstOrFail();

        $c->update(['expires_at' => now()->subMinute()]);

        $this->post(route('login.otp.verify'), ['code' => $code])
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotNull($c->fresh()->consumed_at);
    }

    public function test_resend_within_60_seconds_is_rejected(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $c = EmailOtpChallenge::firstOrFail();

        $this->post(route('login.otp.resend'))
            ->assertSessionHasErrors(['code']);

        Mail::assertSent(EmailOtpMail::class, 1);
        $this->assertNull($c->fresh()->consumed_at);
        $this->assertSame($c->id, session('otp_challenge_id'));
        $this->assertGuest();
    }

    public function test_resend_after_60_seconds_issues_new_challenge(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->step1($u)->assertRedirect(route('login.otp.form'));
        $old = EmailOtpChallenge::firstOrFail();
        $old->update(['created_at' => now()->subSeconds(61)]);

        $this->post(route('login.otp.resend'))
            ->assertRedirect(route('login.otp.form'))
            ->assertSessionHas('success');

        Mail::assertSent(EmailOtpMail::class, 2);
        $this->assertNotNull($old->fresh()->consumed_at);
        $new = EmailOtpChallenge::whereNull('consumed_at')->latest('id')->firstOrFail();
        $this->assertNotSame($old->id, $new->id);
        $this->assertSame($new->id, session('otp_challenge_id'));

        $newCode = $this->otpFromMail($u);
        $this->assertTrue(Hash::check($newCode, $new->code_hash));

        $this->post(route('login.otp.verify'), ['code' => $newCode])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
    }

    public function test_rate_limit_blocks_after_five_active_challenges(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            EmailOtpChallenge::create([
                'user_id' => $u->id,
                'email' => $u->email,
                'code_hash' => Hash::make((string) (100000 + $i)),
                'expires_at' => now()->addMinutes(5),
            ]);
        }

        $this->step1($u)->assertSessionHasErrors();
        $this->assertGuest();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('email_otp_challenges', 5);
    }

    public function test_otp_is_not_sent_to_roles_outside_admin_petugas(): void
    {
        $u = $this->user('Publik');
        $this->enableOtp();
        Mail::fake();

        $this->step1($u)->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        Mail::assertNothingSent();
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }

    public function test_mail_failure_shows_clear_error_and_creates_no_challenge(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Log::shouldReceive('error')->once();
        Mail::shouldReceive('to')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP down'));

        $this->step1($u)->assertSessionHasErrors();
        $this->assertGuest();
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }
}
