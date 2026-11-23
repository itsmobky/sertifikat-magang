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

    public function test_issue_with_drawn_signature_stores_image(): void
    {
        Storage::fake('local');
        $c = $this->make();
        $this->actingAs(User::factory()->create())->post(route('certificates.issue',$c),['number'=>'800/TEST/2026',
            'signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture',
            'signature_data'=>$this->pngData(),
        ])->assertRedirect();
        $c->refresh();
        $this->assertSame('Terbit',$c->status);
        $this->assertNotNull($c->signature_image);
        Storage::disk('local')->assertExists($c->signature_image);
    }

    public function test_issue_rejects_invalid_signature_data(): void
    {
        Storage::fake('local');
        $c = $this->make();
        $this->actingAs(User::factory()->create())->post(route('certificates.issue',$c),['number'=>'800/TEST/2026',
            'signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture',
            'signature_data'=>'data:image/png;base64,NOT-BASE64!!!',
        ]);
        $this->assertNull($c->fresh()->signature_image);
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
}
