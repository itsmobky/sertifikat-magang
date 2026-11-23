<?php

namespace Tests\Feature;

use App\Models\{Certificate, Participant, Setting, User};
use App\Support\Evaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateSignerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_omits_signer_until_issuance_and_pdf_uses_issued_snapshot(): void
    {
        Setting::updateOrCreate(['key'=>'signatory_name'], ['value'=>'GLOBAL MUST NOT PRINT']);
        Setting::updateOrCreate(['key'=>'signatory_title'], ['value'=>'GLOBAL TITLE']);
        $p = Participant::create(['name'=>'Peserta Fixture Fiktif','student_id'=>'SIGNER-TEST','email'=>'fixture@example.test','institution'=>'Kampus Fiktif','major'=>'TI','unit'=>'Unit Fiktif','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        $this->actingAs(User::factory()->create(['role'=>'Admin']));
        $this->post(route('certificates.store'), ['participant_id'=>$p->id,'document_date'=>'2026-03-05'])->assertSessionHasNoErrors();
        $c = Certificate::firstOrFail();
        $this->assertNull($c->signatory_name);
        $this->assertNull($c->signatory_title);
        $this->get(route('certificates.show',$c))->assertOk()->assertDontSee('name="signatory_name"',false)->assertDontSee('Penandatangan');
        $this->get(route('certificates.preview',$c))->assertOk()->assertDontSee('Nama penandatangan belum diisi')->assertDontSee('GLOBAL MUST NOT PRINT');
        $this->put(route('certificates.update',$c), ['document_date'=>'2026-03-06','signatory_name'=>'Tampered','signatory_title'=>'Tampered'])->assertSessionHasNoErrors();
        $this->assertNull($c->fresh()->signatory_name);
        $items = array_map(fn($item)=>array_merge($item,['score'=>90]), Evaluation::normalizeItems(null));
        $this->put(route('certificates.evaluation',$c), ['items'=>$items,'evaluation_supervisor'=>'Evaluator Fiktif'])->assertSessionHasNoErrors();
        $this->post(route('certificates.submit',$c))->assertSessionHasNoErrors();
        $this->post(route('certificates.approve',$c))->assertSessionHasNoErrors();
        $this->get(route('certificates.show',$c))->assertOk()->assertSee('name="signatory_name"',false)->assertSee('name="signatory_title"',false)->assertSee('belum menggunakan TTE tersertifikasi');
        $this->post(route('certificates.issue',$c), ['number'=>'800/TEST/2026','signature_text'=>'Teks Demo Fiktif'])->assertSessionHasErrors(['signatory_name','signatory_title']);
        $this->assertSame('Disetujui',$c->fresh()->status);
        $this->assertNull($c->fresh()->number);
        foreach (['signatory_name','signatory_title'] as $field) {
            $this->post(route('certificates.issue',$c), array_merge(['signatory_name'=>'Raka Fixture Fiktif','signatory_title'=>'Koordinator Fixture'],[$field=>str_repeat('x',151)]))->assertSessionHasErrors($field);
            $this->assertSame('Disetujui',$c->fresh()->status);
        }
        $this->post(route('certificates.issue',$c), ['number'=>'800/TEST/2026','signatory_name'=>'Raka Fixture Fiktif','signatory_title'=>'Koordinator Fixture'])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame('Terbit',$c->status);
        $this->assertSame('Raka Fixture Fiktif',$c->signatory_name);
        $this->assertSame('Koordinator Fixture',$c->signatory_title);
        Setting::where('key','signatory_name')->update(['value'=>'CHANGED GLOBAL NAME']);
        $html = view('certificates.pdf',['certificate'=>$c])->render();
        $this->assertStringContainsString('Raka Fixture Fiktif',$html);
        $this->assertStringContainsString('Koordinator Fixture',$html);
        $this->assertNull($c->signature_text);
        $this->assertSame(1, substr_count($html, 'Raka Fixture Fiktif'));
        $this->assertStringNotContainsString('GLOBAL',$html);
        $pdf = new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'chroot'=>public_path()]);
        $pdf->loadHtml($html,'UTF-8');
        $pdf->setPaper('A4','landscape');
        $pdf->render();
        $this->assertSame(2,$pdf->getCanvas()->get_page_count());
        $response = $this->get(route('certificates.pdf',$c))->assertOk()->assertHeader('Content-Type','application/pdf');
        $bytes = $response->streamedContent();
        $this->assertStringStartsWith('%PDF-',$bytes);
        if ($path = getenv('SIGNER_PDF_ARTIFACT')) {
            file_put_contents($path,$bytes);
        }
    }
}
