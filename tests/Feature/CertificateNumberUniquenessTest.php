<?php
namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateNumberUniquenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_sequential_numbers_increment(): void
    {
        $p = Participant::create(['name'=>'No Uji','student_id'=>'NU-1','institution'=>'K','major'=>'TI','email'=>'n@u.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        $a = Certificate::create(['participant_id'=>$p->id,'reference_code'=>'A','status'=>'Draft','participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K','number'=>Certificate::nextNumber()]);
        $b = Certificate::create(['participant_id'=>$p->id,'reference_code'=>'B','status'=>'Draft','participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K','number'=>Certificate::nextNumber()]);
        $this->assertNotSame($a->number,$b->number);
        $this->assertSame('DEMO/MAGANG/'.now()->year.'/0001',$a->number);
        $this->assertSame('DEMO/MAGANG/'.now()->year.'/0002',$b->number);
    }

    public function test_number_column_has_unique_constraint(): void
    {
        $p = Participant::create(['name'=>'No Uji 2','student_id'=>'NU-2','institution'=>'K','major'=>'TI','email'=>'n2@u.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        $num = 'DEMO/MAGANG/'.now()->year.'/0001';
        Certificate::create(['participant_id'=>$p->id,'reference_code'=>'U1','status'=>'Draft','participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K','number'=>$num]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        Certificate::create(['participant_id'=>$p->id,'reference_code'=>'U2','status'=>'Draft','participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K','number'=>$num]);
    }
}
