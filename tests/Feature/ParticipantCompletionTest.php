<?php
namespace Tests\Feature;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ParticipantCompletionTest extends TestCase
{
    use RefreshDatabase;
    private function admin(): User { return User::factory()->create(); }
    public function test_admin_can_mark_participant_completed(): void
    {
        $p = Participant::create(['name'=>'Uji Selesai','student_id'=>'X1','institution'=>'U','major'=>'M','email'=>'a@b.c','unit'=>'Aplikasi Informatika','start_date'=>'2026-01-01','end_date'=>'2026-02-01']);
        $this->actingAs($this->admin())->patch("/admin/peserta/{$p->id}/selesai")->assertRedirect();
        $this->assertTrue((bool)$p->fresh()->completed_at);
    }
    public function test_draft_creation_blocked_for_incomplete_participant(): void
    {
        $p = Participant::create(['name'=>'Belum','student_id'=>'X2','institution'=>'U','major'=>'M','email'=>'a@b.c','unit'=>'Aplikasi Informatika','start_date'=>'2026-01-01','end_date'=>'2026-02-01']);
        $this->actingAs($this->admin())->post('/admin/sertifikat/draft', ['participant_id'=>$p->id,'document_date'=>'2026-02-01'])->assertSessionHasErrors('participant_id');
        $this->assertDatabaseCount('certificates', 0);
    }
    public function test_draft_creation_allowed_for_completed_participant(): void
    {
        $p = Participant::create(['name'=>'Sudah','student_id'=>'X3','institution'=>'U','major'=>'M','email'=>'a@b.c','unit'=>'Aplikasi Informatika','start_date'=>'2026-01-01','end_date'=>'2026-02-01','completed_at'=>now()]);
        $this->actingAs($this->admin())->post('/admin/sertifikat/draft', ['participant_id'=>$p->id,'document_date'=>'2026-02-01','signatory_name'=>'Demo','signatory_title'=>'Koordinator'])->assertRedirect();
        $this->assertDatabaseHas('certificates', ['participant_id'=>$p->id,'status'=>'Draft']);
    }
    public function test_issue_blocked_for_incomplete_participant(): void
    {
        $p = Participant::create(['name'=>'Belum Terbit','student_id'=>'X4','institution'=>'U','major'=>'M','email'=>'a@b.c','unit'=>'Aplikasi Informatika','start_date'=>'2026-01-01','end_date'=>'2026-02-01']);
        $c = \App\Models\Certificate::create(['participant_id'=>$p->id,'reference_code'=>'REF-X4','status'=>'Disetujui','document_date'=>'2026-02-01','participant_name'=>$p->name,'signatory_name'=>'Demo','signatory_title'=>'K']);
        $this->actingAs($this->admin())->post("/admin/sertifikat/{$c->id}/terbitkan", ['signature_text'=>'Demo'])->assertSessionHasErrors();
        $this->assertSame('Disetujui', $c->fresh()->status);
    }
}
