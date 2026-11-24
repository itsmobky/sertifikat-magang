<?php
namespace Tests\Feature;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CertificateDraftTest extends TestCase
{
 use RefreshDatabase;
 public function test_create_draft_route_renders_current_save_button_label(): void
 {
     $response = $this->actingAs(User::factory()->create())->get(route('certificates.create'));

     $response->assertOk()->assertDontSee('Simpan Draft Demo');
     $document = new \DOMDocument();
     @$document->loadHTML($response->getContent());
     $xpath = new \DOMXPath($document);
     $buttons = $xpath->query('//form[@action="'.route('certificates.store').'"]//button[@type="submit"]');

     $this->assertCount(1, $buttons);
     $this->assertSame('Simpan draft', trim($buttons->item(0)->textContent));
 }
 private function participant(): Participant { return Participant::create(['name'=>'Dina Uji','student_id'=>'D-1','institution'=>'Kampus','major'=>'TI','email'=>'dina@test.test','unit'=>'Statistik','start_date'=>'2026-01-01','end_date'=>'2026-03-01']); }
 public function test_officer_can_create_view_and_edit_demo_draft(): void { $u=User::factory()->create(); $p=$this->participant(); $p->update(['completed_at'=>now()]); $this->actingAs($u)->post('/admin/sertifikat/draft',['participant_id'=>$p->id,'document_date'=>'2026-03-05','signatory_name'=>'Dr. Demo','signatory_title'=>'Kepala Dinas (Demo)'])->assertRedirect(); $c=Certificate::firstOrFail(); $this->assertSame('Draft',$c->status); $this->assertSame('Dina Uji',$c->participant_name); $this->get(route('certificates.show',$c))->assertOk()->assertSee('DOKUMEN DRAFT'); $this->put(route('certificates.update',$c),['document_date'=>'2026-03-06','signatory_name'=>'Prof. Revisi','signatory_title'=>'Pejabat Demo'])->assertRedirect(); $this->assertDatabaseHas('certificates',['id'=>$c->id,'signatory_name'=>null,'signatory_title'=>null,'document_date'=>'2026-03-06 00:00:00']); }
 public function test_guests_and_public_cannot_access_drafts(): void { $p=$this->participant(); $c=Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DRAFT-PRIVATE','status'=>'Draft','participant_name'=>$p->name]); $this->get(route('certificates.show',$c))->assertRedirect('/login'); $this->get('/verifikasi/DRAFT-PRIVATE')->assertSee('Sertifikat tidak ditemukan')->assertDontSee('Dina Uji'); }
 public function test_issued_draft_cannot_be_edited(): void { $u=User::factory()->create(); $p=$this->participant(); $c=Certificate::create(['participant_id'=>$p->id,'reference_code'=>'ISSUED-1','status'=>'Terbit']); $this->actingAs($u)->put(route('certificates.update',$c),['document_date'=>'2026-03-06'])->assertForbidden(); }
 public function test_officer_can_open_professional_draft_preview_with_certificate_fields(): void { $u=User::factory()->create(); $p=$this->participant(); $c=Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DRAFT-PREVIEW','status'=>'Draft','participant_name'=>$p->name,'participant_institution'=>$p->institution,'participant_major'=>$p->major,'participant_unit'=>$p->unit,'participant_start_date'=>$p->start_date,'participant_end_date'=>$p->end_date,'document_date'=>'2026-03-05','signatory_name'=>'Dr. Laras Wibowo','signatory_title'=>'Kepala Bidang Aplikasi']); $this->actingAs($u)->get(route('certificates.preview',$c))->assertOk()->assertSee('SERTIFIKAT MAGANG')->assertSee('Dina Uji')->assertSee('Dr. Laras Wibowo')->assertSee('Draft')->assertDontSee('DEMO'); }
 public function test_officer_can_download_a_draft_pdf_with_status_and_signature(): void { $u=User::factory()->create(); $p=$this->participant(); $c=Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DRAFT-PDF-1','status'=>'Draft','participant_name'=>$p->name,'participant_institution'=>$p->institution,'participant_major'=>$p->major,'participant_unit'=>$p->unit,'participant_start_date'=>$p->start_date,'participant_end_date'=>$p->end_date,'document_date'=>'2026-03-05','signatory_name'=>'Dr. Laras Wibowo','signatory_title'=>'Kepala Bidang Aplikasi']); $response=$this->actingAs($u)->get(route('certificates.pdf',$c)); $response->assertOk()->assertHeader('Content-Type','application/pdf')->assertHeader('Content-Disposition','attachment; filename="Sertifikat Magang Diskominfotik Dina Uji.pdf"'); $this->assertStringStartsWith('%PDF-', $response->streamedContent()); $this->assertStringContainsString('/MediaBox [0.000 0.000 841.890 595.280]', $response->streamedContent()); $this->assertGreaterThan(10000, strlen($response->streamedContent())); }
 public function test_issued_certificate_can_download_final_pdf(): void { $u=User::factory()->create(); $p=$this->participant(); $c=Certificate::create(['participant_id'=>$p->id,'reference_code'=>'TERBIT-PDF','status'=>'Terbit','participant_name'=>$p->name,'signature_text'=>'TANDA TANGAN DEMO']); $this->actingAs($u)->get(route('certificates.pdf',$c))->assertOk()->assertHeader('Content-Type','application/pdf'); }
}
