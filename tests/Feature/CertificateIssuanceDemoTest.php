<?php
namespace Tests\Feature;
use App\Models\{Certificate,Participant,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CertificateIssuanceDemoTest extends TestCase {
 use RefreshDatabase;
 private function c($status='Disetujui'){ $p=Participant::create(['name'=>'Peserta Dummy Demo','student_id'=>'DUMMY-001','institution'=>'Institusi Fiktif','major'=>'Teknologi Demo','email'=>'dummy@example.test','unit'=>'Unit Demo','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]); return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DRAFT-X','status'=>$status,'participant_name'=>$p->name,'participant_institution'=>$p->institution,'participant_major'=>$p->major,'participant_unit'=>$p->unit,'participant_start_date'=>$p->start_date,'participant_end_date'=>$p->end_date,'document_date'=>'2026-03-02','signatory_name'=>'Raka Demo Fiktif','signatory_title'=>'Penandatangan Demo','evaluation_final'=>90,'evaluation_predicate'=>'Baik Sekali','evaluation_supervisor'=>'Evaluator Demo']); }
 public function test_issue_form_starts_blank_and_restores_only_submitted_values(): void {
  $c=$this->c();
  $c->update(['signatory_name'=>'Legacy default name','signatory_title'=>'Legacy default title']);
  $this->actingAs(User::factory()->create());
  $response=$this->get(route('certificates.show',$c))->assertOk()->assertDontSee('name="signature_text"',false)->assertDontSee('Teks tanda tangan demo')->assertDontSee('sig-pad')->assertDontSee('sig-clear')->assertDontSee('Canvas opsional')->assertDontSee('signature_data')->assertDontSee('toDataURL')->assertSee('belum menggunakan TTE tersertifikasi');
  $dom=new \DOMDocument(); @$dom->loadHTML($response->getContent()); $xpath=new \DOMXPath($dom);
  foreach (['signatory_name','signatory_title'] as $field) {
   $input=$xpath->query('//form[@id="issue-form"]//input[@name="'.$field.'"]')->item(0);
   $this->assertNotNull($input); $this->assertSame('', $input->getAttribute('value')); $this->assertFalse($input->hasAttribute('placeholder')); $this->assertTrue($input->hasAttribute('required'));
   $this->assertSame(1,$xpath->query('//label[@for="'.$input->getAttribute('id').'"]')->length);
  }
  $this->from(route('certificates.show',$c))->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Nama diketik'])->assertSessionHasErrors('signatory_title');
  $this->get(route('certificates.show',$c))->assertSee('value="Nama diketik"',false);
 }
 public function test_authenticated_officer_can_issue_with_demo_signature(){ $u=User::factory()->create(['role'=>'Petugas']); $c=$this->c(); $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'TANDA TANGAN DEMO FIKTIF'])->assertRedirect(); $c->refresh(); $this->assertSame('Terbit',$c->status); $this->assertNotNull($c->issued_at); $this->assertStringStartsWith('CERT-',$c->reference_code); }
 public function test_draft_pdf_has_no_signature_and_issued_pdf_has_signature(){ $u=User::factory()->create(); $c=$this->c(); $draftHtml=view('certificates.pdf',['certificate'=>$c])->render(); $this->assertStringNotContainsString('TANDA TANGAN DEMO FIKTIF',$draftHtml); $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'TANDA TANGAN DEMO FIKTIF']); $issued=$this->actingAs($u)->get(route('certificates.pdf',$c->fresh())); $this->assertSame('application/pdf',$issued->headers->get('Content-Type')); $this->assertNull($c->fresh()->signature_text); $html=view('certificates.pdf',['certificate'=>$c->fresh()])->render(); $this->assertStringNotContainsString('TANDA TANGAN DEMO FIKTIF',$html); }
 public function test_public_only_finds_issued(){ $c=$this->c(); $this->get('/verifikasi/'.$c->reference_code)->assertSee('Sertifikat tidak ditemukan'); $c->update(['status'=>'Terbit','issued_at'=>now(),'reference_code'=>'CERT-DEMO-001']); $this->get('/verifikasi/CERT-DEMO-001')->assertSee('Peserta Dummy Demo')->assertSee('Terbit'); }
 public function test_issue_requires_signer_and_cannot_repeat(){ $u=User::factory()->create(); $c=$this->c(); $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026',])->assertSessionHasErrors(['signatory_name','signatory_title']); $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertRedirect(); $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertForbidden(); }
}
