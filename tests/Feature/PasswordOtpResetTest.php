<?php

namespace Tests\Feature;

use App\Mail\EmailOtpMail;
use App\Models\EmailOtpChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Forgot-password via OTP for Admin/Petugas:
 * request OTP by email -> form with OTP + new password (min 12, no
 * current_password rule) -> password updated, all challenges consumed,
 * audit log recorded.
 */
class PasswordOtpResetTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'Admin'): User
    {
        $u = User::factory()->create([
            'email' => 'reset.sertika@example.test',
            'password' => 'kata-sandi-lama-123',
        ]);
        $u->forceFill(['role' => $role])->save();

        return $u;
    }

    private function enableOtp(): void
    {
        config(['otp.enabled' => true]);
    }

    private function requestOtp(User $u)
    {
        return $this->post(route('password.otp.email'), ['email' => $u->email]);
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

    public function test_reset_flow_sends_otp_and_shows_form(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();

        $this->requestOtp($u)
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        $code = $this->otpFromMail($u);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->get(route('password.otp.form'))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi');
    }

    public function test_reset_password_success_updates_hash_consumes_challenges_and_audits(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();

        $this->requestOtp($u)->assertRedirect(route('password.otp.form'));
        $code = $this->otpFromMail($u);
        // A second active challenge must also be consumed on success.
        EmailOtpChallenge::create([
            'user_id' => $u->id,
            'email' => $u->email,
            'code_hash' => Hash::make('654321'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->post(route('password.otp.reset'), [
            'code' => $code,
            'password' => 'kata-sandi-baru-kuat-12',
            'password_confirmation' => 'kata-sandi-baru-kuat-12',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $u->refresh();
        $this->assertTrue(Hash::check('kata-sandi-baru-kuat-12', $u->password));
        $this->assertFalse(Hash::check('kata-sandi-lama-123', $u->password));
        $this->assertSame(0, EmailOtpChallenge::where('user_id', $u->id)->whereNull('consumed_at')->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Reset kata sandi via OTP',
            'user_id' => $u->id,
        ]);
        $this->assertGuest();
    }

    public function test_reset_rejects_short_password(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->requestOtp($u)->assertRedirect(route('password.otp.form'));
        $code = $this->otpFromMail($u);

        $this->post(route('password.otp.reset'), [
            'code' => $code,
            'password' => 'pendek-123',
            'password_confirmation' => 'pendek-123',
        ])->assertSessionHasErrors(['password']);

        $u->refresh();
        $this->assertTrue(Hash::check('kata-sandi-lama-123', $u->password));
    }

    public function test_reset_rejects_wrong_code(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->requestOtp($u)->assertRedirect(route('password.otp.form'));
        $code = $this->otpFromMail($u);
        $c = EmailOtpChallenge::firstOrFail();

        $this->post(route('password.otp.reset'), [
            'code' => $this->otherCode($code),
            'password' => 'kata-sandi-baru-kuat-12',
            'password_confirmation' => 'kata-sandi-baru-kuat-12',
        ])->assertSessionHasErrors(['code']);

        $this->assertGuest();
        $this->assertSame(1, $c->fresh()->attempts);
        $u->refresh();
        $this->assertTrue(Hash::check('kata-sandi-lama-123', $u->password));
    }

    public function test_reset_rejects_expired_code(): void
    {
        $u = $this->user();
        $this->enableOtp();
        Mail::fake();
        $this->requestOtp($u)->assertRedirect(route('password.otp.form'));
        $code = $this->otpFromMail($u);
        $c = EmailOtpChallenge::firstOrFail();

        $c->update(['expires_at' => now()->subMinute()]);

        $this->post(route('password.otp.reset'), [
            'code' => $code,
            'password' => 'kata-sandi-baru-kuat-12',
            'password_confirmation' => 'kata-sandi-baru-kuat-12',
        ])->assertRedirect(route('password.otp.request'));

        $this->assertGuest();
        $u->refresh();
        $this->assertTrue(Hash::check('kata-sandi-lama-123', $u->password));
    }

    public function test_forgot_unknown_email_is_generic_and_sends_nothing(): void
    {
        $this->enableOtp();
        Mail::fake();

        $this->post(route('password.otp.email'), ['email' => 'tidak-ada@example.test'])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }

    public function test_forgot_otp_not_sent_to_roles_outside_admin_petugas(): void
    {
        $u = $this->user('Publik');
        $this->enableOtp();
        Mail::fake();

        $this->requestOtp($u)
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('success');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }

    public function test_forgot_flow_is_inactive_when_otp_disabled(): void
    {
        $u = $this->user();
        Mail::fake();

        $this->requestOtp($u)->assertRedirect(route('login'))->assertSessionHasErrors();
        Mail::assertNothingSent();
    }
}
