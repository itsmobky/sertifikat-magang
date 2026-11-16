<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateEvaluationFormTest extends TestCase
{
    use RefreshDatabase;

    private function cert(string $status): Certificate
    {
        $p = Participant::create(['name'=>'Eval Uji','student_id'=>'EV-1','institution'=>'K','major'=>'TI','email'=>'e@v.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'EV-'.strtoupper($status),'status'=>$status,'participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K']);
    }

    public function test_evaluation_form_visible_for_draft_submitted_approved(): void
    {
        $u = User::factory()->create();
        foreach (['Draft','Diajukan','Disetujui'] as $status) {
            $this->actingAs($u)->get(route('certificates.show', $this->cert($status)))
                ->assertOk()
                ->assertSee('Komponen penilaian')
                ->assertSee('Simpan nilai evaluasi');
        }
    }

    public function test_evaluation_form_hidden_when_issued(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('certificates.show', $this->cert('Terbit')))
            ->assertOk()
            ->assertDontSee('Simpan nilai evaluasi');
    }

    public function test_legacy_direct_fields_are_ignored(): void
    {
        $u = User::factory()->create();
        $c = $this->cert('Disetujui');
        $c->update(['evaluation_items' => [['name'=>'Kedisiplinan','score'=>null], ['name'=>'Tanggung jawab','score'=>null]]]);
        // Coba kirim evaluation_final/predicate manual — harus diabaikan
        // sistem karena keduanya diturunkan dari komponen.
        $this->actingAs($u)->put(route('certificates.evaluation', $c), [
            'evaluation_final' => 99,
            'evaluation_predicate' => 'Numpang Lewat',
            'items' => [
                ['name'=>'Kedisiplinan','score'=>70],
                ['name'=>'Tanggung jawab','score'=>70],
            ],
            'evaluation_supervisor' => 'Evaluator Uji',
        ])->assertRedirect();

        $c->refresh();
        $this->assertSame(70.0, (float) $c->evaluation_final);
        $this->assertSame('Baik', $c->evaluation_predicate);
    }
}
