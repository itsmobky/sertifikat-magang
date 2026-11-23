<?php
namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function participant(array $extra = []): Participant
    {
        return Participant::create(array_merge([
            'name'=>'Peserta Alur','student_id'=>'777','institution'=>'Kampus','major'=>'Informatika',
            'email'=>'alur@example.test','unit'=>'Statistik','start_date'=>now()->subMonths(3)->toDateString(),
            'end_date'=>now()->subDay()->toDateString(),'completed_at'=>now(),
        ], $extra));
    }

    private function draft(Participant $p): Certificate
    {
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'CERT-DRAFT-'.$p->id,'status'=>'Draft',
            'document_date'=>now()->toDateString(),'participant_name'=>$p->name,'signatory_name'=>'Demo','signatory_title'=>'Koordinator','evaluation_final'=>90,'evaluation_predicate'=>'Baik Sekali','evaluation_supervisor'=>'Evaluator Uji']);
    }

    public function test_full_lifecycle_draft_submit_approve_issue_and_public_verify(): void
    {
        $admin = User::factory()->create(['role'=>'Admin']);
        $p = $this->participant();
        $this->actingAs($admin);
        $this->post(route('certificates.store'), [
            'participant_id'=>$p->id,'document_date'=>now()->toDateString(),'signatory_name'=>'Demo','signatory_title'=>'Koordinator',
        ])->assertRedirect();
        $c = Certificate::firstOrFail();
        $this->assertSame('Draft',$c->status);
        $this->post(route('certificates.submit',$c))->assertRedirect();
        $this->assertSame('Diajukan',$c->fresh()->status);
        $this->post(route('certificates.approve',$c))->assertRedirect();
        $this->assertSame('Disetujui',$c->fresh()->status);
        $c->update(['evaluation_final'=>90,'evaluation_predicate'=>'Baik Sekali','evaluation_supervisor'=>'Evaluator Uji']);
        $png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $this->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo','signature_data'=>$png])->assertRedirect();
        $c->refresh();
        $this->assertSame('Terbit',$c->status);
        $this->assertNotNull($c->number);
        $this->assertNotNull($c->signature_image);
        $this->get(route('verification.show',$c->reference_code))->assertOk()->assertSee($p->name)->assertSee($c->number);
        $this->assertDatabaseHas('audit_logs',['action'=>'Buat draft sertifikat']);
        $this->assertDatabaseHas('audit_logs',['action'=>'Terbitkan sertifikat demo']);
    }

    public function test_creation_requires_completed_participant(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Admin']));
        $p=$this->participant(['completed_at'=>null]);
        $this->post(route('certificates.store'),['participant_id'=>$p->id,'document_date'=>now()->toDateString(),'signatory_name'=>'Demo','signatory_title'=>'Koordinator'])->assertSessionHasErrors('participant_id');
    }

    public function test_status_guards_and_draft_deletion(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'Admin']));
        $p=$this->participant(); $c=$this->draft($p);
        $this->post(route('certificates.approve',$c))->assertForbidden();
        $this->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertForbidden();
        $this->delete(route('certificates.destroy',$c))->assertRedirect();
        $this->assertDatabaseMissing('certificates',['id'=>$c->id]);
        $this->assertSame(1,AuditLog::where('action','Hapus draft')->count());
    }

    public function test_guest_cannot_use_certificate_actions(): void
    {
        $p=$this->participant(); $c=$this->draft($p);
        $this->post(route('certificates.store'))->assertRedirect('/login');
        $this->post(route('certificates.submit',$c))->assertRedirect('/login');
        $this->post(route('certificates.approve',$c))->assertRedirect('/login');
        $this->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertRedirect('/login');
        $this->delete(route('certificates.destroy',$c))->assertRedirect('/login');
    }
}
