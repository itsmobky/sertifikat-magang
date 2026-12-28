<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Setting;
use App\Models\User;
use App\Support\Evaluation;
use Database\Seeders\DummyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DummyDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_fictitious_participants_with_all_workflow_statuses_and_no_users(): void
    {
        $this->seed(DummyDataSeeder::class);

        // Tidak ada akun pengguna yang di-seed.
        $this->assertSame(0, User::count());

        // Enam peserta contoh; tidak ada penanda fiktif eksplisit.
        $this->assertSame(6, Participant::count());
        foreach (Participant::all() as $p) {
            $this->assertDoesNotMatchRegularExpression('/dummy/i', $p->name);
            $this->assertMatchesRegularExpression('/^\d{10}$/', $p->student_id);
            $this->assertMatchesRegularExpression('/@student\.[a-z]+\.ac\.id$/', $p->email);
            $this->assertDoesNotMatchRegularExpression('/dummy/i', $p->notes ?? '');
            $this->assertDoesNotMatchRegularExpression('/dummy/i', $p->institution);
            $this->assertStringNotContainsString('example.test', $p->email);
        }

        // Lima sertifikat: satu untuk setiap status alur persetujuan.
        $this->assertSame(5, Certificate::count());
        foreach (['Draft', 'Diajukan', 'Disetujui', 'Terbit', 'Dicabut'] as $status) {
            $this->assertSame(1, Certificate::where('status', $status)->count(), "Status {$status}");
        }

        // Tidak ada penanda fiktif pada seluruh sertifikat.
        foreach (Certificate::all() as $c) {
            foreach ([$c->participant_name, $c->participant_student_id, $c->reference_code, $c->number, $c->revocation_reason] as $field) {
                $this->assertDoesNotMatchRegularExpression('/dummy/i', (string) $field);
            }
        }

        // Semua sertifikat memakai versi konten template resmi saat ini.
        $this->assertSame(0, Certificate::where('content_version', '!=', 2)->count());

        // Peserta aktif (belum selesai magang) tidak punya sertifikat.
        $active = Participant::whereNull('completed_at')->firstOrFail();
        $this->assertSame(0, $active->certificates()->count());
        $this->assertFalse((bool) $active->archived);

        // Peserta dengan sertifikat dicabut sudah diarsipkan.
        $this->assertTrue(
            Participant::where('archived', true)
                ->whereHas('certificates', fn ($q) => $q->where('status', 'Dicabut'))
                ->exists()
        );
    }

    public function test_issued_fictitious_certificate_is_complete_and_publicly_verifiable(): void
    {
        $this->seed(DummyDataSeeder::class);

        $issued = Certificate::where('status', 'Terbit')->firstOrFail();
        $this->assertNotNull($issued->number);
        $this->assertMatchesRegularExpression(
            '/^800\.1\.12\.8\/\d{4}\/DISKOMINFOTIK\/[IVX]+\/\d{4}$/',
            (string) $issued->number
        );
        $this->assertNotNull($issued->issued_at);
        $this->assertNotNull($issued->document_date);
        $this->assertStringStartsWith('CERT-DEMO-', $issued->reference_code);
        $this->assertNotNull($issued->access_token);
        $this->assertNotSame('', $issued->access_token);

        // Penandatangan mengikuti nilai default pengaturan, bukan nama nyata.
        $this->assertSame(Setting::getValue('signatory_name'), $issued->signatory_name);
        $this->assertSame(Setting::getValue('signatory_title'), $issued->signatory_title);
        $this->assertNotSame('Nama Penandatangan', $issued->signatory_name);
        $this->assertNotSame('Jabatan Penandatangan', $issued->signatory_title);

        // Evaluasi lengkap dan konsisten dengan logika rubrik resmi.
        $this->assertCount(10, $issued->evaluation_items);
        $this->assertNotNull($issued->evaluation_final);
        $this->assertSame(Evaluation::predicate($issued->evaluation_final), $issued->evaluation_predicate);
        $this->assertSame(Evaluation::finalAverage($issued->evaluation_items), (float) $issued->evaluation_final);

        // Verifikasi publik via kode referensi dan token shareable.
        $this->get('/verifikasi/'.$issued->reference_code)
            ->assertOk()
            ->assertSee($issued->participant_name)
            ->assertSee('Terbit');
        $this->get('/verifikasi/t/'.$issued->access_token)
            ->assertOk()
            ->assertSee($issued->participant_name);

        // Draft tidak dapat diverifikasi publik.
        $draft = Certificate::where('status', 'Draft')->firstOrFail();
        $this->get('/verifikasi/'.$draft->reference_code)->assertSee('Sertifikat tidak ditemukan');

        // Dicabut: dikenali lewat referensi manual, tetapi token shareable mati.
        $revoked = Certificate::where('status', 'Dicabut')->firstOrFail();
        $this->assertNotNull($revoked->revoked_at);
        $this->assertNotNull($revoked->revocation_reason);
        $this->assertMatchesRegularExpression(
            '/^800\.1\.12\.8\/\d{4}\/DISKOMINFOTIK\/[IVX]+\/\d{4}$/',
            (string) $revoked->number
        );
        $this->get('/verifikasi/'.$revoked->reference_code)
            ->assertOk()
            ->assertSee('Sertifikat dicabut');
        $this->get('/verifikasi/t/'.$revoked->access_token)->assertSee('Sertifikat tidak ditemukan');
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(DummyDataSeeder::class);
        $this->seed(DummyDataSeeder::class);

        $this->assertSame(6, Participant::count());
        $this->assertSame(5, Certificate::count());
        $this->assertSame(0, User::count());
        foreach (['Draft', 'Diajukan', 'Disetujui', 'Terbit', 'Dicabut'] as $status) {
            $this->assertSame(1, Certificate::where('status', $status)->count(), "Status {$status}");
        }
    }
}
