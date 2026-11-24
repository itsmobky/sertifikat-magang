<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CertificateFilenameTest extends TestCase
{
    use RefreshDatabase;

    public static function names(): array
    {
        return [
            'snapshot' => ['Dina Putri', 'Nama Baru', 'Dina Putri'],
            'unsafe' => ["../Dina\\Putri\r\n\"<>:|?*\x00", 'Nama Baru', 'Dina Putri'],
            'unicode' => ['José 李', 'Nama Baru', 'José 李'],
            'missing snapshot' => [null, 'Nama Peserta', 'Nama Peserta'],
            'blank snapshot' => ['   ', 'Nama Peserta', 'Nama Peserta'],
            'empty names' => ['../\\', '   ', 'Peserta'],
        ];
    }

    #[DataProvider('names')]
    public function test_pdf_filenames_are_safe_and_consistent(string|null $snapshot, string $current, string $expected): void
    {
        $participant = Participant::create(['name' => $current, 'student_id' => 'FN-1', 'email' => 'filename@example.test', 'institution' => 'Kampus', 'major' => 'TI', 'unit' => 'Unit', 'start_date' => '2026-01-01', 'end_date' => '2026-03-01']);
        $certificate = Certificate::create(['participant_id' => $participant->id, 'reference_code' => 'REF-FILENAME', 'status' => 'Terbit', 'participant_name' => $snapshot, 'number' => '123/MAGANG/2026']);
        $filename = 'Sertifikat Magang Diskominfotik '.$expected.'.pdf';
        $public = $this->get(route('verification.pdf', $certificate->reference_code));
        $public->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $header = $public->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment; ', $header);
        if ($expected === 'José 李') {
            $this->assertStringContainsString("filename*=utf-8''".rawurlencode($filename), $header);
            $this->assertMatchesRegularExpression('/^[\x20-\x7e]+$/', $header);
        } else {
            $this->assertSame('attachment; filename="'.$filename.'"', $header);
        }
        $this->assertStringStartsWith('%PDF-', $public->getContent());
        $inline = $this->get(route('verification.pdf', $certificate->reference_code).'?inline=1');
        $inline->assertOk()->assertHeader('Content-Disposition', preg_replace('/^attachment/', 'inline', $header));
        $this->actingAs(User::factory()->create());
        $admin = $this->get(route('certificates.pdf', $certificate));
        $admin->assertOk()->assertHeader('Content-Disposition', $header);
        $this->assertStringStartsWith('%PDF-', $admin->streamedContent());
        $this->assertSame('123/MAGANG/2026', $certificate->fresh()->number);
        $this->assertSame($snapshot, $certificate->fresh()->participant_name);
        $certificate->update(['status' => 'Draft']);
        $this->get(route('certificates.pdf', $certificate))->assertOk()->assertHeader('Content-Disposition', $header);
    }
}
