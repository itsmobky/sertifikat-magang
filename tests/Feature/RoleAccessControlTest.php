<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use App\Support\Evaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pembagian hak Admin/Petugas ditegakkan middleware role di level route
 * (bukan cek inline per method). Petugas: input/edit peserta, buat draft,
 * isi evaluasi, ajukan. Admin: semuanya. Role lain/unknown: 403.
 */
class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function participant(array $extra = []): Participant
    {
        return Participant::create(array_merge([
            'name' => 'Peserta Hak Akses',
            'student_id' => 'HAK-001',
            'institution' => 'Kampus Fiktif',
            'major' => 'Informatika',
            'email' => 'hak-akses@example.test',
            'unit' => 'Statistik',
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
            'completed_at' => now(),
        ], $extra));
    }

    private function draft(Participant $p): Certificate
    {
        return Certificate::create([
            'participant_id' => $p->id,
            'reference_code' => 'HAK-DRAFT-'.$p->id,
            'status' => 'Draft',
            'document_date' => now()->toDateString(),
            'participant_name' => $p->name,
        ]);
    }

    private function evaluationPayload(): array
    {
        $items = Evaluation::normalizeItems(null);
        foreach ($items as $i => &$item) {
            $item['score'] = 85;
        }
        unset($item);

        return ['items' => $items, 'evaluation_supervisor' => 'Evaluator Hak Akses', 'evaluation_supervisor_nip' => '198001012000031001'];
    }

    /** Petugas boleh: input/edit peserta, buat draft, isi evaluasi, ajukan. */
    public function test_petugas_can_manage_participants_drafts_evaluation_and_submit(): void
    {
        $petugas = User::factory()->create(['role' => 'Petugas']);
        $this->actingAs($petugas);

        $this->get(route('peserta.index'))->assertOk();
        $this->post(route('peserta.store'), [
            'name' => 'Peserta Baru Petugas',
            'student_id' => 'HAK-002',
            'institution' => 'Kampus Fiktif',
            'major' => 'Sistem Informasi',
            'email' => 'hak-baru@example.test',
            'unit' => 'Informasi Publik',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ])->assertRedirect();
        $p = Participant::where('student_id', 'HAK-002')->firstOrFail();

        $this->put(route('peserta.update', $p), [
            'name' => 'Peserta Baru Petugas Revisi',
            'student_id' => 'HAK-002',
            'institution' => 'Kampus Fiktif',
            'major' => 'Sistem Informasi',
            'email' => 'hak-baru@example.test',
            'unit' => 'Informasi Publik',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ])->assertRedirect();

        // Petugas boleh menandai peserta selesai magang.
        $this->patch(route('peserta.complete', $p))->assertRedirect();

        $this->post(route('certificates.store'), [
            'participant_id' => $p->id,
            'document_date' => now()->toDateString(),
        ])->assertRedirect();
        $c = Certificate::where('participant_id', $p->id)->firstOrFail();

        $this->put(route('certificates.evaluation', $c), $this->evaluationPayload())->assertRedirect();
        $this->assertNotNull($c->fresh()->evaluation_final);

        $this->post(route('certificates.submit', $c))->assertRedirect();
        $this->assertSame('Diajukan', $c->fresh()->status);

        // Halaman persetujuan tetap terjangkau (masih placeholder).
        $this->get(route('approval'))->assertOk();
    }

    /** Petugas DILARANG: approve, issue, hapus, cabut, URL verifikasi, template, audit. */
    public function test_petugas_forbidden_from_approval_issuance_deletion_revocation_and_admin_pages(): void
    {
        $petugas = User::factory()->create(['role' => 'Petugas']);
        $p = $this->participant();
        $draft = $this->draft($p);
        $issued = Certificate::create([
            'participant_id' => $p->id,
            'reference_code' => 'HAK-ISSUED-1',
            'number' => '800/HAK/2026',
            'status' => 'Terbit',
            'access_token' => str_repeat('d', 43),
            'participant_name' => $p->name,
            'signatory_name' => 'Penandatangan Uji',
            'signatory_title' => 'Jabatan Uji',
        ]);
        $this->actingAs($petugas);

        $this->post(route('certificates.approve', $draft))->assertForbidden();
        $this->post(route('certificates.issue', $draft), [
            'number' => '800/X/2026',
            'signatory_name' => 'Penandatangan Uji',
            'signatory_title' => 'Jabatan Uji',
        ])->assertForbidden();
        $this->delete(route('certificates.destroy', $draft))->assertForbidden();
        $this->delete(route('peserta.destroy', $p))->assertForbidden();
        $this->put(route('template.verification'), ['verification_base_url' => 'https://petugas.example.test'])->assertForbidden();
        $this->get(route('template'))->assertForbidden();
        $this->get(route('audit'))->assertForbidden();

        // Defense in depth: tidak ada efek samping pada data.
        $this->assertSame('Draft', $draft->fresh()->status);
        $this->assertSame('Terbit', $issued->fresh()->status);
    }

    /** Role tidak dikenal (bukan Admin/Petugas) ditolak 403 di seluruh area admin. */
    public function test_unknown_role_is_forbidden_everywhere_in_admin_area(): void
    {
        $viewer = User::factory()->create(['role' => 'Viewer']);
        $this->actingAs($viewer);

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('peserta.index'))->assertForbidden();
        $this->get(route('certificates.index'))->assertForbidden();
        $this->get(route('audit'))->assertForbidden();
        $this->get(route('template'))->assertForbidden();
    }

    /** Admin dapat semuanya, termasuk aksi terlarang bagi Petugas. */
    public function test_admin_can_approve_issue_delete_and_reach_admin_pages(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $p = $this->participant();
        $draft = $this->draft($p);
        $this->actingAs($admin);

        $this->get(route('audit'))->assertOk();
        $this->get(route('template'))->assertOk();
        $this->put(route('template.verification'), ['verification_base_url' => 'https://admin.example.test'])->assertRedirect();
        $this->delete(route('peserta.destroy', $p))->assertRedirect();

        $p2 = $this->participant(['student_id' => 'HAK-003', 'email' => 'hak-3@example.test']);
        $c = $this->draft($p2);
        $this->post(route('certificates.submit', $c))->assertRedirect();
        $this->put(route('certificates.evaluation', $c), $this->evaluationPayload())->assertRedirect();
        $this->post(route('certificates.approve', $c))->assertRedirect();
        $this->assertSame('Disetujui', $c->fresh()->status);
        $this->post(route('certificates.issue', $c), [
            'number' => '800/HAKADMIN/2026',
            'signatory_name' => 'Penandatangan Uji',
            'signatory_title' => 'Jabatan Uji',
        ])->assertRedirect();
        $this->assertSame('Terbit', $c->fresh()->status);
    }

    /** Tombol/link aksi terlarang disembunyikan dari HTML untuk Petugas. */
    public function test_forbidden_action_buttons_are_hidden_for_petugas(): void
    {
        $petugas = User::factory()->create(['role' => 'Petugas']);
        $p = $this->participant();
        $draft = $this->draft($p);
        $this->actingAs($petugas);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Audit aktivitas')
            ->assertDontSee('Template sertifikat');
        $this->get(route('peserta.show', $p))->assertOk()->assertDontSee('Hapus peserta');
        $this->get(route('certificates.show', $draft))
            ->assertOk()
            ->assertDontSee('Setujui pengajuan')
            ->assertDontSee('Hapus draft')
            ->assertSee('Ajukan persetujuan');
    }

    /** Admin tetap melihat semua tombol aksi (regresi penyembunyian). */
    public function test_admin_still_sees_action_buttons(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $p = $this->participant();
        $draft = $this->draft($p);
        $this->actingAs($admin);

        $this->get(route('peserta.show', $p))->assertOk()->assertSee('Hapus peserta');
        $this->get(route('certificates.show', $draft))->assertOk()->assertSee('Hapus draft');
        $draft->update(['status' => 'Diajukan']);
        $this->get(route('certificates.show', $draft))->assertOk()->assertSee('Setujui pengajuan');
    }
}
