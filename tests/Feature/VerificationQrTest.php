<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Setting;
use App\Models\User;
use App\Support\Evaluation;
use App\Support\QrPng;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_issued_pdf_contains_qr_above_snapshot_name_and_title(): void
    {
        Setting::updateOrCreate(['key' => 'verification_base_url'], ['value' => 'http://127.0.0.1:8099']);
        $certificate = new Certificate(['status' => 'Terbit', 'access_token' => str_repeat('a', 43), 'signatory_name' => 'Pejabat Fiktif', 'signatory_title' => 'Kepala Fiktif']);
        $html = view('certificates.pdf', compact('certificate'))->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//img[@class="qr"]')->length);
        $this->assertSame(1, $xpath->query('//div[@class="barcode-reserved"]/following-sibling::div[@class="sign-title"]')->length);
    }

    public function test_settings_authorization_and_safe_unset(): void
    {
        $this->put('/admin/template/verifikasi', ['verification_base_url' => 'https://example.test'])->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'Viewer']));
        $this->put('/admin/template/verifikasi', ['verification_base_url' => 'https://example.test'])->assertForbidden();
        // Batch 3: URL verifikasi global kini Admin-only (middleware role).
        $this->actingAs(User::factory()->create(['role' => 'Petugas']));
        $this->put('/admin/template/verifikasi', ['verification_base_url' => 'https://example.test'])->assertForbidden();
        $this->assertSame(null, Setting::getValue('verification_base_url'));
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->put('/admin/template/verifikasi', ['verification_base_url' => 'https://example.test'])->assertSessionHasNoErrors();
        $this->put('/admin/template/verifikasi', ['verification_base_url' => ''])->assertSessionHasNoErrors();
        $this->assertSame('', Setting::getValue('verification_base_url'));
        $certificate = new Certificate(['status' => 'Terbit', 'access_token' => str_repeat('a', 43)]);
        $this->assertStringNotContainsString('<img class="qr"', view('certificates.pdf', compact('certificate'))->render());
    }

    public function test_token_status_base_changes_and_actual_pdf_artifacts(): void
    {
        $participant = Participant::create(['name' => 'Peserta Fiktif QR', 'student_id' => 'QR-001', 'institution' => 'Universitas Fiktif', 'major' => 'Informatika', 'unit' => 'Bidang Fiktif', 'email' => 'qr@example.test', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        $items = Evaluation::normalizeItems(null);
        foreach ($items as &$item) {
            $item['score'] = 85;
        }
        unset($item);
        $certificate = Certificate::create(['participant_id' => $participant->id, 'reference_code' => 'QR-FIXTURE', 'number' => '800/QR/2026', 'content_version' => 2, 'status' => 'Terbit', 'access_token' => str_repeat('a', 43), 'participant_name' => $participant->name, 'participant_student_id' => 'QR-001', 'participant_institution' => $participant->institution, 'participant_major' => $participant->major, 'participant_unit' => $participant->unit, 'participant_birth_place' => 'Banjarmasin', 'participant_birth_date' => '2005-03-02', 'participant_start_date' => '2026-01-01', 'participant_end_date' => '2026-03-01', 'document_date' => '2026-03-05', 'signatory_name' => 'Pejabat Fiktif', 'signatory_title' => 'Kepala Dinas Fiktif', 'evaluation_items' => $items, 'evaluation_final' => 85, 'evaluation_predicate' => 'Baik Sekali']);
        $this->get('/verifikasi/t/'.$certificate->access_token)->assertOk()->assertViewHas('certificate', fn ($c) => $c->id === $certificate->id);
        foreach (['Draft', 'Dicabut'] as $status) {
            $certificate->update(['status' => $status]);
            $this->get('/verifikasi/t/'.$certificate->access_token)->assertOk()->assertViewHas('certificate', null);
            $this->get('/verifikasi/'.$certificate->reference_code.'/pdf')->assertNotFound();
            $this->assertStringNotContainsString('<img class="qr"', view('certificates.pdf', compact('certificate'))->render());
        }
        $certificate->update(['status' => 'Terbit']);
        $this->get('/verifikasi/t/unknown')->assertOk()->assertViewHas('certificate', null);
        foreach (['https://first.example.test/app', 'https://second.example.test'] as $base) {
            Setting::updateOrCreate(['key' => 'verification_base_url'], ['value' => $base]);
            $this->assertStringContainsString(QrPng::base64($base.'/verifikasi/t/'.$certificate->access_token), view('certificates.pdf', compact('certificate'))->render());
        }
        if ($dir = getenv('QR_ARTIFACT_DIR')) {
            Setting::updateOrCreate(['key' => 'verification_base_url'], ['value' => 'https://verification.example.test']);
            $response = $this->get('/verifikasi/'.$certificate->reference_code.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
            file_put_contents($dir.'/endpoint.pdf', $response->getContent());
            app('view')->addNamespace('baseline', $dir);
            foreach (['normal', 'long', 'legacy'] as $variant) {
                if ($variant === 'long') {
                    $certificate->participant_name = 'Muhammad Abdurrahman Pratama Wiranegara Putra Banjarmasin';
                    $certificate->participant_institution = 'Universitas Negeri Fiktif Kalimantan Selatan Fakultas Teknologi Informasi';
                    $certificate->participant_major = 'Teknik Informatika dan Rekayasa Perangkat Lunak Terapan';
                }
                if ($variant === 'legacy') {
                    $certificate->content_version = 1;
                }
                foreach (['current' => 'certificates.pdf', 'baseline' => 'baseline::baseline'] as $kind => $view) {
                    $pdf = new Dompdf(['isRemoteEnabled' => false]);
                    $pdf->loadHtml(view($view, compact('certificate'))->render(), 'UTF-8');
                    $pdf->setPaper('A4', 'landscape');
                    $pdf->render();
                    $this->assertSame(2, $pdf->getCanvas()->get_page_count());
                    file_put_contents($dir.'/'.$variant.'-'.$kind.'.pdf', $pdf->output());
                }
            }
        }
    }

    public function test_base_rejects_credentials_query_fragment_and_non_http(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        foreach (['ftp://host.test', 'https://user:password@host.test', 'https://host.test?next=1', 'https://host.test#fragment'] as $url) {
            $this->put('/admin/template/verifikasi', ['verification_base_url' => $url])->assertSessionHasErrors('verification_base_url');
        }
        $this->assertNull(Setting::getValue('verification_base_url'));
    }

    public function test_issued_admin_share_link_uses_saved_verification_base_url(): void
    {
        Setting::updateOrCreate(['key' => 'verification_base_url'], ['value' => 'https://official.example/app']);
        $participant = Participant::create(['name' => 'Peserta Fiktif', 'student_id' => 'SHARE-1', 'institution' => 'Kampus', 'major' => 'TI', 'unit' => 'Unit', 'email' => 'share@example.test', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        $certificate = Certificate::create(['participant_id' => $participant->id, 'status' => 'Terbit', 'access_token' => str_repeat('b', 43), 'reference_code' => 'SHARE-001', 'participant_name' => 'Peserta Fiktif']);
        $this->actingAs(User::factory()->create(['role' => 'Admin']))
            ->get(route('certificates.show', $certificate))
            ->assertOk()
            ->assertSee('https://official.example/app/verifikasi/t/'.str_repeat('b', 43));
    }

    public function test_configured_issued_pdf_endpoints_and_revoked_admin_guard(): void
    {
        Setting::updateOrCreate(['key' => 'verification_base_url'], ['value' => 'https://official.example']);
        $participant = Participant::create(['name' => 'Peserta QR', 'student_id' => 'ENDPOINT-1', 'institution' => 'Kampus', 'major' => 'TI', 'unit' => 'Unit', 'email' => 'endpoint@example.test', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        $certificate = Certificate::create(['participant_id' => $participant->id, 'status' => 'Terbit', 'access_token' => str_repeat('c', 43), 'reference_code' => 'ENDPOINT-001', 'participant_name' => 'Peserta QR']);
        $public = $this->get(route('verification.pdf', $certificate->reference_code))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $public->getContent());
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $admin = $this->get(route('certificates.pdf', $certificate))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $admin->streamedContent());
        $certificate->update(['status' => 'Dicabut']);
        $this->get(route('certificates.pdf', $certificate))->assertForbidden();
    }

    public function test_officer_can_persist_verification_base_on_existing_template_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->put('/admin/template/verifikasi', ['verification_base_url' => 'https://sertifikat.example.test/app/'])
            ->assertRedirect(route('template'))->assertSessionHasNoErrors();
        $this->assertSame('https://sertifikat.example.test/app', Setting::getValue('verification_base_url'));
        $this->get(route('template'))->assertOk()->assertSee('https://sertifikat.example.test/app')
            ->assertSee('Jangan mencetak atau membagikan PDF final')->assertDontSee('Canvas, diisi saat penerbitan');
    }
}
