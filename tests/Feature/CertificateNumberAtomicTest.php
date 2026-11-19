<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateNumberAtomicTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_number_increments_monotonically(): void
    {
        $this->assertSame('DEMO/MAGANG/2026/0001', Certificate::nextNumber());

        $p = Participant::create(['name'=>'N Uji','student_id'=>'NA-1','institution'=>'K','major'=>'TI','email'=>'n@u.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        Certificate::create(['participant_id'=>$p->id,'reference_code'=>'NUM-1','status'=>'Terbit','participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K','number'=>'DEMO/MAGANG/2026/0001']);

        $this->assertSame('DEMO/MAGANG/2026/0002', Certificate::nextNumber());
    }

    public function test_next_number_pads_sequence(): void
    {
        $p = Participant::create(['name'=>'P Uji','student_id'=>'PU-1','institution'=>'K','major'=>'TI','email'=>'p@u.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        Certificate::create(['participant_id'=>$p->id,'reference_code'=>'NUM-2','status'=>'Terbit','participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K','number'=>'DEMO/MAGANG/2026/0041']);

        $this->assertSame('DEMO/MAGANG/2026/0042', Certificate::nextNumber());
    }
}
