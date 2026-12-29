<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Security hardening batch 1 (invisible changes).
 *
 * - Certificate mass-assignment: fillable matches exactly the columns the
 *   app writes (status/number/access_token remain writable via create(),
 *   matching pre-existing behavior; unknown fields are silently dropped).
 * - updateVerification records an audit entry with old -> new URL.
 * - Global security headers on public and admin responses.
 * - Issuance reference code uses a 16-character random suffix.
 * - Search inputs are bounded (max:100) while normal search still works.
 * - Profile email change requires the current password.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function participant(): Participant
    {
        return Participant::create([
            'name' => 'Peserta Uji Keamanan',
            'student_id' => 'SEC-001',
            'institution' => 'Institusi Uji',
            'major' => 'Jurusan Uji',
            'email' => 'sec@example.test',
            'unit' => 'Unit Uji',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-01',
            'completed_at' => now(),
        ]);
    }

    private function approvedCertificate(): Certificate
    {
        $p = $this->participant();

        return Certificate::create([
            'participant_id' => $p->id,
            'reference_code' => 'SEC-HARD-1',
            'status' => 'Disetujui',
            'participant_name' => $p->name,
            'document_date' => '2026-03-02',
            'evaluation_final' => 90,
            'evaluation_predicate' => 'Baik Sekali',
            'evaluation_supervisor' => 'Evaluator Uji',
        ]);
    }

    /** Certificate fillable must keep the columns the app actually writes. */
    public function test_certificate_mass_assignment_matches_current_write_paths(): void
    {
        $p = $this->participant();

        // status/number/access_token were mass-assignable before ($guarded=['id'])
        // and remain so, because workflow endpoints and the seeder write them.
        $c = Certificate::create([
            'participant_id' => $p->id,
            'reference_code' => 'FILL-1',
            'status' => 'Draft',
            'number' => '800.1.12.8/0999/DISKOMINFOTIK/XII/2026',
            'access_token' => str()->random(43),
            'participant_name' => $p->name,
            'content_version' => 2,
        ]);
        $c->refresh();
        $this->assertSame('Draft', $c->status);
        $this->assertSame('800.1.12.8/0999/DISKOMINFOTIK/XII/2026', $c->number);
        $this->assertNotNull($c->access_token);
        $this->assertSame(2, $c->content_version);

        // Unknown/foreign attributes must be silently dropped (previously they
        // produced a SQL error because $guarded only excluded id).
        $dropped = Certificate::create([
            'participant_id' => $p->id,
            'reference_code' => 'FILL-2',
            'status' => 'Draft',
            'is_admin' => true,
            'not_a_column' => 'x',
        ]);
        $this->assertDatabaseHas('certificates', ['id' => $dropped->id, 'reference_code' => 'FILL-2']);
        $this->assertNull($dropped->is_admin);
        $this->assertArrayNotHasKey('not_a_column', $dropped->getAttributes());

        // id stays protected.
        $forced = new Certificate(['id' => 99999]);
        $this->assertNull($forced->id);
    }

    /** Changing the verification URL must be audited with old and new value. */
    public function test_verification_url_update_is_audited(): void
    {
        $u = \App\Models\User::factory()->create(['role' => 'Admin']);
        Setting::updateOrCreate(['key' => 'verification_base_url'], ['value' => 'https://lama.example.test']);

        $this->actingAs($u)
            ->put(route('template.verification'), ['verification_base_url' => 'https://baru.example.test'])
            ->assertRedirect(route('template'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Perbarui URL verifikasi',
            'subject_type' => 'Setting',
            'description' => 'https://lama.example.test -> https://baru.example.test',
        ]);
    }

    /** Global security headers apply to public and authenticated responses. */
    public function test_security_headers_on_public_and_admin_responses(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $u = \App\Models\User::factory()->create();
        $this->actingAs($u)->get(route('admin.dashboard'))->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /** Issued reference codes keep the CERT-DEMO-{id}-{random} style with >=16 chars. */
    public function test_issue_reference_code_random_suffix_is_at_least_16_characters(): void
    {
        $u = \App\Models\User::factory()->create(['role' => 'Petugas']);
        $c = $this->approvedCertificate();

        $this->actingAs($u)
            ->post(route('certificates.issue', $c), [
                'number' => '800.1.12.8/0777/DISKOMINFOTIK/XII/2026',
                'signatory_name' => 'Penandatangan Uji',
                'signatory_title' => 'Jabatan Uji',
                'signatory_nip' => '',
            ])->assertRedirect();

        $c->refresh();
        $this->assertSame('Terbit', $c->status);
        // Nomor sertifikat resmi tidak berubah format; hanya kode referensi.
        $this->assertMatchesRegularExpression('/^CERT-DEMO-\d+-[A-Z0-9]{16}$/', $c->reference_code);
    }

    /** Search inputs are bounded but normal searches still work. */
    public function test_search_inputs_are_limited_to_100_characters(): void
    {
        $u = \App\Models\User::factory()->create();
        $this->actingAs($u);
        $long = str_repeat('a', 101);

        $this->get('/admin/peserta?q='.$long)->assertSessionHasErrors('q');
        $this->get('/admin/sertifikat?q='.$long)->assertSessionHasErrors('q');
        $this->get('/admin/peserta?q='.str_repeat('a', 100))->assertOk();
    }

    public function test_search_filters_still_match_normal_input(): void
    {
        $u = \App\Models\User::factory()->create();
        $p = $this->participant();
        $this->actingAs($u);
        $this->get('/admin/peserta?q=Peserta')->assertSee('Peserta Uji Keamanan');
        $this->get('/admin/peserta?q=nomatch')->assertDontSee('Peserta Uji Keamanan');
        Certificate::create(['participant_id' => $p->id, 'reference_code' => 'SEC-SRC-1', 'status' => 'Terbit']);
        $this->get('/admin/sertifikat?q=SEC-SRC-1')->assertSee('SEC-SRC-1');
    }

    /** Changing email requires the current password; same-email save does not. */
    public function test_email_change_requires_current_password(): void
    {
        $u = \App\Models\User::factory()->create();
        $this->actingAs($u);

        // Email unchanged: no password needed.
        $this->put('/admin/profile', ['name' => 'Nama Baru', 'email' => $u->email])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $u->id, 'name' => 'Nama Baru']);

        // Email changed without password: rejected on current_password.
        $this->put('/admin/profile', ['name' => $u->name, 'email' => 'baru@example.test'])
            ->assertSessionHasErrors('current_password');

        // Wrong password: rejected.
        $this->put('/admin/profile', ['name' => $u->name, 'email' => 'baru@example.test', 'current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');

        // Correct password: allowed.
        $this->put('/admin/profile', ['name' => $u->name, 'email' => 'baru@example.test', 'current_password' => 'password'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $u->id, 'email' => 'baru@example.test']);
    }
}
