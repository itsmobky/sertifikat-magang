<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenizedLinkTest extends TestCase
{
    use RefreshDatabase;

    private function cert(string $status, ?string $token = null): Certificate
    {
        $p = Participant::create(['name'=>'Token Uji','student_id'=>'TK-1','institution'=>'K','major'=>'TI','email'=>'t@k.test','unit'=>'U','start_date'=>'2026-01-01','end_date'=>'2026-03-01','completed_at'=>now()]);
        return Certificate::create(['participant_id'=>$p->id,'reference_code'=>'TK-'.strtoupper($status).'-'.uniqid(),'status'=>$status,'access_token'=>$token,'participant_name'=>$p->name,'signatory_name'=>'D','signatory_title'=>'K']);
    }

    public function test_token_link_shows_issued_certificate(): void
    {
        $this->cert('Terbit', 'tokensecret123');
        $this->get('/verifikasi/t/tokensecret123')
            ->assertOk()
            ->assertSee('Token Uji');
    }

    public function test_invalid_token_shows_not_found_result(): void
    {
        $this->cert('Terbit', 'tokensecret123');
        $this->get('/verifikasi/t/wrong-token')
            ->assertOk()
            ->assertDontSee('Token Uji');
    }

    public function test_token_of_revoked_certificate_is_dead(): void
    {
        $this->cert('Dicabut', 'revokedtoken');
        $this->get('/verifikasi/t/revokedtoken')
            ->assertOk()
            ->assertDontSee('Token Uji');
    }

    public function test_token_of_draft_certificate_is_invalid(): void
    {
        $this->cert('Draft', 'drafttoken');
        $this->get('/verifikasi/t/drafttoken')
            ->assertOk()
            ->assertDontSee('Token Uji');
    }

    public function test_share_url_uses_token_not_reference(): void
    {
        $u = \App\Models\User::factory()->create();
        $this->cert('Terbit', 'sharetoken42');
        $html = $this->actingAs($u)->get(route('certificates.show', Certificate::where('access_token', 'sharetoken42')->first()))->getContent();
        $this->assertStringContainsString('/verifikasi/t/sharetoken42', $html);
    }
}
