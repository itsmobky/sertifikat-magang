<?php
namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateDraftDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $status): Certificate
    {
        $p = Participant::create(['name'=>'Hapus Uji','student_id'=>'HP-1','institution'=>'K','major'=>'TI','email'=>'h@p.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'DEL-'.$status,'status'=>$status,'participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K']);
    }

    public function test_admin_can_delete_draft(): void
    {
        $c = $this->make('Draft');
        $this->actingAs(User::factory()->create())->delete(route('certificates.destroy',$c))->assertRedirect();
        $this->assertDatabaseMissing('certificates',['id'=>$c->id]);
    }

    public function test_cannot_delete_issued(): void
    {
        $c = $this->make('Terbit');
        $this->actingAs(User::factory()->create())->delete(route('certificates.destroy',$c))->assertForbidden();
        $this->assertDatabaseHas('certificates',['id'=>$c->id]);
    }

    public function test_guest_cannot_delete(): void
    {
        $c = $this->make('Draft');
        $this->delete(route('certificates.destroy',$c))->assertRedirect('/login');
    }
}
