<?php
namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateGuardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User { return User::factory()->create(); }

    private function draftWithNoEvaluation(): Certificate
    {
        $p = Participant::create(['name'=>'Guard Uji','student_id'=>'GU-1','institution'=>'Kampus','major'=>'TI','email'=>'g@u.test','unit'=>'Unit','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DRAFT-GU','status'=>'Draft','participant_name'=>$p->name,'signatory_name'=>'Demo','signatory_title'=>'K']);
    }

    public function test_cannot_issue_without_evaluation_values(): void
    {
        $c = $this->draftWithNoEvaluation();
        $u = $this->admin();
        // Tambahkan status yang diperlukan agar bisa submit & approve dulu
        $c->update(['status'=>'Diajukan']);
        $c->update(['status'=>'Disetujui']);
        $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertRedirect()
          ->assertSessionHasErrors(['issue' => 'Lengkapi nilai evaluasi (nilai akhir, predikat, nama evaluator) sebelum menerbitkan.']);
    }

    public function test_can_issue_with_full_evaluation_values(): void
    {
        $c = $this->draftWithNoEvaluation();
        $c->update(['status'=>'Diajukan']);
        $c->update(['status'=>'Disetujui']);
        $c->update(['evaluation_final'=>90,'evaluation_predicate'=>'Baik Sekali','evaluation_supervisor'=>'Evaluator Valid']);
        $u = $this->admin();
        $this->actingAs($u)->post(route('certificates.issue',$c),['number'=>'800/TEST/2026','signatory_name'=>'Signer Fixture Fiktif','signatory_title'=>'Jabatan Fixture','signature_text'=>'Demo'])->assertRedirect()
          ->assertSessionHasNoErrors(['issue']);
    }
}