<?php
namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCertificateDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $status): Certificate
    {
        $p = Participant::create(['name'=>'Publik Unduh','student_id'=>'PU-1','institution'=>'Kampus Demo','major'=>'TI','email'=>'p@u.test','unit'=>'Unit Demo','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'REF-'.$status,'status'=>$status,'participant_name'=>$p->name,'signatory_name'=>'Demo','signatory_title'=>'K','signature_text'=>'Demo','number'=>'DEMO/MAGANG/2026/0001']);
    }

    public function test_public_can_download_issued_pdf(): void
    {
        $c = $this->make('Terbit');
        $this->get(route('verification.pdf', $c->reference_code))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_inline_mode_displays_pdf_in_browser(): void
    {
        $c = $this->make('Terbit');
        $res = $this->get(route('verification.pdf', $c->reference_code).'?inline=1');
        $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', $res->headers->get('Content-Disposition'));
    }

    public function test_public_cannot_download_draft(): void
    {
        $c = $this->make('Draft');
        $this->get(route('verification.pdf', $c->reference_code))->assertNotFound();
    }

    public function test_public_cannot_download_revoked(): void
    {
        $c = $this->make('Dicabut');
        $this->get(route('verification.pdf', $c->reference_code))->assertNotFound();
    }

    public function test_invalid_reference_returns_404(): void
    {
        $this->get(route('verification.pdf', 'TIDAK-ADA'))->assertNotFound();
    }

    public function test_issued_verification_page_shows_download_button(): void
    {
        $c = $this->make('Terbit');
        $this->get(route('verification.show', $c->reference_code))
            ->assertOk()->assertSee(route('verification.pdf', $c->reference_code), false);
    }
}
