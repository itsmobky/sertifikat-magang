<?php
namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User { return User::factory()->create(); }

    private function draft(): Certificate
    {
        $p = Participant::create(['name'=>'Approval Uji','student_id'=>'AP-1','institution'=>'Kampus','major'=>'TI','email'=>'a@p.test','unit'=>'Unit','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DRAFT-AP','status'=>'Draft','participant_name'=>$p->name,'signatory_name'=>'Demo','signatory_title'=>'K','evaluation_final'=>90,'evaluation_predicate'=>'Baik Sekali','evaluation_supervisor'=>'Evaluator Uji']);
    }

    public function test_full_approval_flow(): void
    {
        $c = $this->draft();
        $u = $this->admin();
        $this->actingAs($u)->post(route('certificates.submit',$c))->assertRedirect();
        $this->assertSame('Diajukan',$c->fresh()->status);
        $this->actingAs($u)->post(route('certificates.approve',$c))->assertRedirect();
        $this->assertSame('Disetujui',$c->fresh()->status);
        $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertRedirect();
        $this->assertSame('Terbit',$c->fresh()->status);
        $this->assertNotNull($c->fresh()->number);
    }

    public function test_cannot_issue_before_approved(): void
    {
        $c = $this->draft();
        $this->actingAs($this->admin())->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertForbidden();
        $this->assertSame('Draft',$c->fresh()->status);
    }

    public function test_cannot_approve_before_submitted(): void
    {
        $c = $this->draft();
        $this->actingAs($this->admin())->post(route('certificates.approve',$c))->assertForbidden();
        $this->assertSame('Draft',$c->fresh()->status);
    }

    public function test_cannot_submit_twice(): void
    {
        $c = $this->draft();
        $c->update(['status'=>'Diajukan']);
        $this->actingAs($this->admin())->post(route('certificates.submit',$c))->assertForbidden();
    }

    public function test_guest_cannot_approve(): void
    {
        $c = $this->draft();
        $this->post(route('certificates.submit',$c))->assertRedirect('/login');
    }
}
