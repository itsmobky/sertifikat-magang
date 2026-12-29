<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fitur cabut sertifikat: Admin-only, alasan wajib, audit, dan
 * tautan publik otomatis mati setelah pencabutan.
 */
class RevokeCertificateTest extends TestCase
{
    use RefreshDatabase;

    private function issuedCertificate(array $extra = []): Certificate
    {
        $p = Participant::create([
            'name' => 'Peserta Dicabut Uji',
            'student_id' => 'CABUT-001',
            'institution' => 'Kampus Fiktif',
            'major' => 'Informatika',
            'email' => 'cabut@example.test',
            'unit' => 'Statistik',
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
            'completed_at' => now(),
        ]);

        return Certificate::create(array_merge([
            'participant_id' => $p->id,
            'reference_code' => 'CABUT-REF-1',
            'number' => '800/CABUT/2026',
            'status' => 'Terbit',
            'access_token' => str_repeat('e', 43),
            'issued_at' => now()->subDays(5),
            'participant_name' => $p->name,
            'signatory_name' => 'Penandatangan Uji',
            'signatory_title' => 'Jabatan Uji',
        ], $extra));
    }

    private function revoke(Certificate $c, array $extra = [])
    {
        return $this->post('/admin/sertifikat/'.$c->id.'/cabut', array_merge(['revocation_reason' => 'Dokumen diterbitkan dengan data yang salah.'], $extra));
    }

    /** Admin mencabut sertifikat Terbit: status, revoked_at, alasan, dan audit terisi. */
    public function test_admin_can_revoke_issued_certificate_with_audit_trail(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $c = $this->issuedCertificate();
        $this->actingAs($admin);

        $this->revoke($c)->assertRedirect(route('certificates.show', $c));

        $c->refresh();
        $this->assertSame('Dicabut', $c->status);
        $this->assertNotNull($c->revoked_at);
        $this->assertSame('Dokumen diterbitkan dengan data yang salah.', $c->revocation_reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Cabut sertifikat', 'subject_type' => 'Certificate', 'subject_id' => $c->id]);
    }

    /** Halaman referensi publik menampilkan Dicabut + alasan, tanpa tombol unduh. */
    public function test_public_reference_page_shows_revoked_status_and_reason(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $c = $this->issuedCertificate();
        $this->actingAs($admin)->revoke($c);

        $this->post('/logout');
        auth()->logout();

        $this->get(route('verification.show', $c->reference_code))
            ->assertOk()
            ->assertSee('Sertifikat dicabut')
            ->assertSee('Dokumen tidak berlaku')
            ->assertSee('Dokumen diterbitkan dengan data yang salah.')
            ->assertDontSee('Unduh sertifikat');
    }

    /** Setelah dicabut: token link mati, PDF publik 404. */
    public function test_tokenized_link_dies_and_public_pdf_404_after_revocation(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $c = $this->issuedCertificate();

        $this->get('/verifikasi/t/'.$c->access_token)->assertOk()->assertViewHas('certificate', fn ($v) => $v !== null);
        $this->get('/verifikasi/'.$c->reference_code.'/pdf')->assertOk();

        $this->actingAs($admin)->revoke($c);

        $this->get('/verifikasi/t/'.$c->access_token)->assertOk()->assertViewHas('certificate', null);
        $this->get('/verifikasi/'.$c->reference_code.'/pdf')->assertNotFound();
    }

    /** Alasan pencabutan wajib; kosong/lebih dari 500 karakter ditolak validasi. */
    public function test_revocation_reason_is_required_and_bounded(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $c = $this->issuedCertificate();
        $this->actingAs($admin);

        $this->revoke($c, ['revocation_reason' => ''])->assertSessionHasErrors('revocation_reason');
        $this->revoke($c, ['revocation_reason' => null])->assertSessionHasErrors('revocation_reason');
        $this->revoke($c, ['revocation_reason' => str_repeat('x', 501)])->assertSessionHasErrors('revocation_reason');

        $this->assertSame('Terbit', $c->fresh()->status);
        $this->assertNull($c->fresh()->revoked_at);

        $this->revoke($c, ['revocation_reason' => str_repeat('y', 500)])->assertRedirect();
        $this->assertSame('Dicabut', $c->fresh()->status);
    }

    /** Petugas tidak boleh mencabut. */
    public function test_petugas_cannot_revoke_certificate(): void
    {
        $petugas = User::factory()->create(['role' => 'Petugas']);
        $c = $this->issuedCertificate();
        $this->actingAs($petugas);

        $this->revoke($c)->assertForbidden();
        $this->assertSame('Terbit', $c->fresh()->status);
        $this->assertNull($c->fresh()->revoked_at);
    }

    /** Hanya status Terbit yang dapat dicabut; Draft/Dicabut ditolak 403. */
    public function test_only_issued_certificates_can_be_revoked(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $p = Participant::create([
            'name' => 'Peserta Draft Uji',
            'student_id' => 'CABUT-002',
            'institution' => 'Kampus Fiktif',
            'major' => 'Informatika',
            'email' => 'draft-cabut@example.test',
            'unit' => 'Statistik',
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]);
        $draft = Certificate::create([
            'participant_id' => $p->id,
            'reference_code' => 'CABUT-DRAFT-1',
            'status' => 'Draft',
            'document_date' => now()->toDateString(),
            'participant_name' => $p->name,
        ]);
        $revoked = $this->issuedCertificate(['reference_code' => 'CABUT-REF-2', 'status' => 'Dicabut', 'revoked_at' => now()->subDay(), 'revocation_reason' => 'Sudah dicabut sebelumnya.']);
        $this->actingAs($admin);

        $this->revoke($draft)->assertForbidden();
        $this->assertSame('Draft', $draft->fresh()->status);
        $this->revoke($revoked)->assertForbidden();
        $this->assertSame('Sudah dicabut sebelumnya.', $revoked->fresh()->revocation_reason);
    }

    /** Double revoke idempotent-safety: percobaan kedua 403 dan data tidak berubah. */
    public function test_double_revoke_does_not_change_data(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $c = $this->issuedCertificate();
        $this->actingAs($admin);

        $this->revoke($c)->assertRedirect();
        $revokedAt = $c->fresh()->revoked_at;
        $reason = $c->fresh()->revocation_reason;

        $this->revoke($c, ['revocation_reason' => 'Alasan kedua berbeda.'])->assertForbidden();

        $c->refresh();
        $this->assertSame('Dicabut', $c->status);
        $this->assertTrue($revokedAt->equalTo($c->revoked_at));
        $this->assertSame($reason, $c->revocation_reason);
        $this->assertSame(1, AuditLog::where('action', 'Cabut sertifikat')->where('subject_id', $c->id)->count());
    }

    /** Tombol Cabut hanya tampil untuk Admin pada sertifikat Terbit. */
    public function test_revoke_button_visible_only_for_admin_on_issued_certificates(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $petugas = User::factory()->create(['role' => 'Petugas']);
        $c = $this->issuedCertificate();

        $this->actingAs($admin)->get(route('certificates.show', $c))
            ->assertOk()
            ->assertSee('Cabut sertifikat')
            ->assertSee('revocation_reason');
        $this->actingAs($admin)->get(route('certificates.index'))
            ->assertOk()
            ->assertSee('Cabut sertifikat');

        $this->actingAs($petugas)->get(route('certificates.show', $c))
            ->assertOk()
            ->assertDontSee('Cabut sertifikat')
            ->assertDontSee('revocation_reason');
        $this->actingAs($petugas)->get(route('certificates.index'))->assertOk()->assertDontSee('Cabut sertifikat');
    }
}
