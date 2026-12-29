<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RealApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return ['name' => 'Peserta Uji', 'student_id' => '12345', 'institution' => 'Kampus', 'major' => 'Informatika', 'email' => 'peserta@example.test', 'unit' => 'Statistik', 'start_date' => '2026-07-01', 'end_date' => '2026-09-30', 'supervisor' => 'Pembimbing', 'notes' => 'Catatan rahasia'];
    }

    public function test_authentication_and_logout(): void
    {
        $u = User::factory()->create();
        $this->post('/login', ['email' => $u->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_participant_crud_and_audit(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/peserta', $this->data())->assertRedirect();
        $p = Participant::firstOrFail();
        $this->get('/admin/peserta/'.$p->id)->assertOk()->assertSee('Catatan rahasia');
        $this->put('/admin/peserta/'.$p->id, [...$this->data(), 'name' => 'Nama Revisi'])->assertRedirect();
        $this->assertDatabaseHas('participants', ['name' => 'Nama Revisi']);
        $this->patch('/admin/peserta/'.$p->id.'/archive')->assertRedirect();
        $this->assertTrue($p->fresh()->archived);
        $this->delete('/admin/peserta/'.$p->id)->assertRedirect();
        $this->assertSoftDeleted('participants', ['id' => $p->id]);
        $this->assertDatabaseCount('audit_logs', 4);
    }

    public function test_validation_and_guest_protection(): void
    {
        $this->post('/admin/peserta', $this->data())->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->post('/admin/peserta', [...$this->data(), 'end_date' => '2025-01-01', 'email' => 'invalid'])->assertSessionHasErrors(['end_date', 'email']);
        $this->assertDatabaseCount('participants', 0);
    }

    public function test_real_reference_lookup_excludes_private_data_and_drafts(): void
    {
        $p = Participant::create($this->data());
        $c = Certificate::create(['participant_id' => $p->id, 'reference_code' => 'REF-TEST-123', 'status' => 'Terbit', 'number' => 'TEST-001']);
        $this->post('/verifikasi', ['reference_code' => $c->reference_code])->assertOk()->assertSee('Peserta Uji')->assertDontSee('Catatan rahasia')->assertDontSee('peserta@example.test')->assertSee('belum diterapkan');
        $c->update(['status' => 'Dicabut', 'revocation_reason' => 'Koreksi identitas']);
        $this->get('/verifikasi/REF-TEST-123')->assertSee('Dokumen tidak berlaku');
        $c->update(['status' => 'Draft']);
        $this->get('/verifikasi/REF-TEST-123')->assertDontSee('Peserta Uji')->assertSee('Sertifikat tidak ditemukan');
    }

    public function test_profile_password_and_unavailable_workflow(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u);
        foreach (['/admin', '/admin/peserta', '/admin/peserta/create', '/admin/sertifikat', '/admin/persetujuan', '/admin/template', '/admin/audit', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }$this->put('/admin/password', ['current_password' => 'wrong', 'password' => 'new-password-long', 'password_confirmation' => 'new-password-long'])->assertSessionHasErrors('current_password');
        $this->put('/admin/password', ['current_password' => 'password', 'password' => 'new-password-long', 'password_confirmation' => 'new-password-long'])->assertRedirect();
        $this->assertTrue(Hash::check('new-password-long', $u->fresh()->password));
        $this->get('/admin/persetujuan')->assertSee('disabled', false)->assertSee('belum tersedia');
        $this->post('/admin/sertifikat/1/publish')->assertNotFound();
    }

    public function test_profile_unique_email_certificate_delete_guard_and_filters(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($u);
        $this->put('/admin/profile', ['name' => 'Revised', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->put('/admin/profile', ['name' => 'Revised', 'email' => 'revised@example.test', 'current_password' => 'password'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $u->id, 'name' => 'Revised']);
        $p = Participant::create($this->data());
        Certificate::create(['participant_id' => $p->id, 'reference_code' => 'GUARD', 'status' => 'Terbit']);
        $this->delete('/admin/peserta/'.$p->id)->assertSessionHasErrors('participant');
        $this->assertNotSoftDeleted('participants', ['id' => $p->id]);
        $this->get('/admin/peserta?q=Peserta')->assertSee('Peserta Uji');
        $this->get('/admin/peserta?q=nomatch')->assertDontSee('Peserta Uji');
        $this->get('/admin/sertifikat?q=GUARD')->assertSee('GUARD');
        $this->get('/admin/audit?action=Ubah%20profil')->assertSee('Ubah profil');
        $this->get('/admin/peserta/999999')->assertNotFound();
    }

    public function test_certificate_details_and_history(): void
    {
        $u = User::factory()->create();
        $p = Participant::create($this->data());
        $c = Certificate::create(['participant_id' => $p->id, 'reference_code' => 'REF-DETAIL', 'status' => 'Terbit', 'number' => 'TEST']);
        $this->actingAs($u)->get('/admin/sertifikat/'.$c->id)->assertOk()->assertSee('Riwayat audit')->assertSee('Unduh PDF final');
        $c->update(['status' => 'Dicabut', 'revocation_reason' => 'Koreksi']);
        $this->actingAs($u)->get('/admin/sertifikat/'.$c->id)->assertOk()->assertSee('Dokumen tidak berlaku');
    }
}
