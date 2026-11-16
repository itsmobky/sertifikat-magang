<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantDeleteTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    private function user(): User { return User::factory()->create(); }

    private function participant(): Participant
    {
        return Participant::create(['name'=>'Hapus Uji','student_id'=>'HD-'.(++self::$seq),'institution'=>'K','major'=>'TI','email'=>'h'.self::$seq.'@d.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
    }

    private function cert(Participant $p, string $status): Certificate
    {
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'HD-'.strtoupper($status).'-'.$p->id.'-'.(++self::$seq),'status'=>$status,'participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K']);
    }

    public function test_participant_without_certificates_deletable(): void
    {
        $p = $this->participant();
        $this->actingAs($this->user())->delete(route('peserta.destroy', $p))->assertRedirect();
        $this->assertSoftDeleted('participants', ['id' => $p->id]);
    }

    public function test_participant_with_only_drafts_deletable_and_drafts_removed(): void
    {
        $p = $this->participant();
        $d1 = $this->cert($p, 'Draft');
        $d2 = $this->cert($p, 'Draft');
        $this->actingAs($this->user())->delete(route('peserta.destroy', $p))->assertRedirect();
        $this->assertSoftDeleted('participants', ['id' => $p->id]);
        // Certificate tanpa SoftDeletes: draft harus benar-benar hilang dari tabel.
        $this->assertSame(0, Certificate::where('participant_id', $p->id)->count());
    }

    public function test_participant_with_submitted_certificate_not_deletable(): void
    {
        $p = $this->participant();
        $this->cert($p, 'Diajukan');
        $this->actingAs($this->user())->delete(route('peserta.destroy', $p))->assertRedirect();
        $this->assertFalse($p->fresh()->trashed());
    }

    public function test_participant_with_issued_certificate_not_deletable(): void
    {
        $p = $this->participant();
        $this->cert($p, 'Terbit');
        $this->actingAs($this->user())->delete(route('peserta.destroy', $p))->assertRedirect();
        $this->assertFalse($p->fresh()->trashed());
    }

    public function test_participant_with_revoked_certificate_not_deletable(): void
    {
        $p = $this->participant();
        $this->cert($p, 'Dicabut');
        $this->actingAs($this->user())->delete(route('peserta.destroy', $p))->assertRedirect();
        $this->assertFalse($p->fresh()->trashed());
    }
}
