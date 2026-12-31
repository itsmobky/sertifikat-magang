<?php
namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateSignatureImageTest extends TestCase
{
    use RefreshDatabase;

    private function make(): Certificate
    {
        $p = Participant::create(['name'=>'TTD Uji','student_id'=>'TTD-1','institution'=>'K','major'=>'TI','email'=>'t@t.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'TTD','status'=>'Disetujui','participant_name'=>$p->name,'signatory_name'=>'Demo','signatory_title'=>'K','evaluation_final'=>90,'evaluation_predicate'=>'Baik Sekali','evaluation_supervisor'=>'Evaluator Uji']);
    }

    private function pngData(): string
    {
        // 1x1 transparent PNG
        $b64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        return 'data:image/png;base64,'.$b64;
    }

    public function test_issue_ignores_removed_signature_input(): void
    {
        Storage::fake('local');
        $c = $this->make();
        $this->actingAs(User::factory()->create())->post(route('certificates.issue',$c),['number'=>'800/TEST/2026',
            'signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture',
            'signature_data'=>$this->pngData(),
        ])->assertRedirect();
        $c->refresh();
        $this->assertSame('Terbit',$c->status);
        $this->assertNull($c->signature_image);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_issue_ignores_obsolete_malformed_signature_data(): void
    {
        Storage::fake('local');
        $c = $this->make();
        $this->actingAs(User::factory()->create())->post(route('certificates.issue',$c),['number'=>'800/TEST/2026',
            'signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture',
            'signature_data'=>'data:image/png;base64,NOT-BASE64!!!',
        ]);
        $this->assertNull($c->fresh()->signature_image);
        $this->assertSame('Terbit', $c->fresh()->status);
    }

    public function test_historical_signature_is_preserved_but_never_rendered(): void
    {
        Storage::fake('local');
        $path = 'signatures/historical.png';
        $binary = base64_decode(explode(',', $this->pngData())[1]);
        Storage::disk('local')->put($path, $binary);
        $c = $this->make();
        $c->update(['signature_image'=>$path, 'signature_text'=>'Historical signature']);
        $this->actingAs(User::factory()->create())->post(route('certificates.issue', $c), [
            'number'=>'800/HISTORY/2026', 'signatory_name'=>'Pejabat Fiktif', 'signatory_title'=>'Jabatan Fiktif',
            'signature_data'=>['obsolete input is not validated'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame($path, $c->signature_image);
        $this->assertSame('Historical signature', $c->signature_text);
        $this->assertSame($binary, Storage::disk('local')->get($path));
        $html = view('certificates.pdf', ['certificate'=>$c])->render();
        $dom = new \DOMDocument(); @$dom->loadHTML($html); $xpath = new \DOMXPath($dom);
        $this->assertSame(8, $xpath->query('//img')->length); // Two backgrounds plus three contact icons per page, never a signature.
        $this->assertSame(2, $xpath->query('//img[@class="template-bg"]')->length);
        $this->assertSame(1, $xpath->query('//div[@class="barcode-reserved" and not(*) and not(text())]')->length);
        $this->assertStringNotContainsString('Historical signature', $html);
        $this->assertStringNotContainsString(base64_encode($binary), $html);
    }

    public function test_issue_without_signature_data_still_works(): void
    {
        Storage::fake('local');
        $c = $this->make();
        $this->actingAs(User::factory()->create())->post(route('certificates.issue',$c),['number'=>'800/TEST/2026',
            'signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture',
        ])->assertRedirect();
        $this->assertSame('Terbit',$c->fresh()->status);
        $this->assertNull($c->fresh()->signature_image);
    }

    public function test_signature_zone_geometry_follows_official_proportions(): void
    {
        // Zona tanda tangan/QR proporsional mengikuti contoh resmi (erico):
        // tanggal+jabatan di atas, ruang QR ~92pt di antara jabatan dan nama,
        // nama+NIP turun memakai clearance bawah yang menganggur.
        $c = $this->make();
        $html = view('certificates.pdf', ['certificate'=>$c])->render();
        $this->assertStringContainsString('.sign-role{top:397pt}', $html);
        $this->assertStringContainsString('.barcode-reserved{height:92pt', $html);
        $this->assertStringContainsString('.sign-name{top:537pt}', $html);
        $this->assertStringNotContainsString('.sign-name{top:506pt}', $html);
        $this->assertStringNotContainsString('.sign-qr{', $html); // kelas mati yang tak pernah match DOM
    }
}
