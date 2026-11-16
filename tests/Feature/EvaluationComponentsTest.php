<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use App\Support\Evaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationComponentsTest extends TestCase
{
    use RefreshDatabase;

    private function cert(string $status = 'Disetujui'): Certificate
    {
        $p = Participant::create(['name'=>'Komponen Uji','student_id'=>'KP-1','institution'=>'K','major'=>'TI','email'=>'k@p.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'KP-'.strtoupper($status),'status'=>$status,'participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K']);
    }

    public function test_predicate_mapping(): void
    {
        $this->assertSame('Baik Sekali', Evaluation::predicate(85));
        $this->assertSame('Baik Sekali', Evaluation::predicate(100));
        $this->assertSame('Baik', Evaluation::predicate(84.99));
        $this->assertSame('Baik', Evaluation::predicate(70));
        $this->assertSame('Cukup', Evaluation::predicate(69.9));
        $this->assertSame('Cukup', Evaluation::predicate(55));
        $this->assertSame('Kurang', Evaluation::predicate(54.99));
        $this->assertSame('Kurang', Evaluation::predicate(0));
        $this->assertSame('-', Evaluation::predicate(null));
    }

    public function test_average_is_simple_mean(): void
    {
        $this->assertSame(80.0, Evaluation::average([
            ['name'=>'A','score'=>80], ['name'=>'B','score'=>80],
            ['name'=>'C','score'=>80], ['name'=>'D','score'=>80],
        ]));
        $this->assertSame(81.25, Evaluation::average([
            ['name'=>'A','score'=>75], ['name'=>'B','score'=>80],
            ['name'=>'C','score'=>85], ['name'=>'D','score'=>85],
        ]));
        $this->assertNull(Evaluation::average([]));
    }

    public function test_save_components_computes_final_and_predicate(): void
    {
        $u = User::factory()->create();
        $c = $this->cert();
        $this->actingAs($u)->put(route('certificates.evaluation', $c), [
            'items' => [
                ['name'=>'Kedisiplinan','score'=>85],
                ['name'=>'Tanggung jawab','score'=>80],
                ['name'=>'Kerja sama','score'=>90],
                ['name'=>'Kualitas hasil kerja','score'=>85],
            ],
            'evaluation_supervisor' => 'Evaluator Uji',
        ])->assertRedirect();

        $c->refresh();
        $this->assertSame(85.0, (float) $c->evaluation_final);
        $this->assertSame('Baik Sekali', $c->evaluation_predicate);
        $this->assertCount(4, $c->evaluation_items);
    }

    public function test_incomplete_components_rejected(): void
    {
        $u = User::factory()->create();
        $c = $this->cert();
        $this->actingAs($u)->put(route('certificates.evaluation', $c), [
            'items' => [
                ['name'=>'Kedisiplinan','score'=>85],
                ['name'=>'Tanggung jawab','score'=>''],
            ],
            'evaluation_supervisor' => 'Evaluator Uji',
        ])->assertSessionHasErrors('items.1.score');
    }

    public function test_pdf_shows_component_predicate_derived_from_score(): void
    {
        $c = $this->cert('Draft');
        $c->update(['evaluation_items'=>[['name'=>'Kedisiplinan','score'=>60],['name'=>'Tanggung jawab','score'=>90]], 'evaluation_final'=>75, 'evaluation_predicate'=>'Baik', 'evaluation_supervisor'=>'E', 'number'=>'DEMO/MAGANG/2026/0099']);
        // streamDownload tidak mengisi body pada test, jadi render view-nya langsung.
        $html = view('certificates.pdf', ['certificate' => $c->fresh()])->render();
        $this->assertStringContainsString('Cukup', $html);        // turunan dari 60
        $this->assertStringContainsString('Baik Sekali', $html); // turunan dari 90
    }
}
