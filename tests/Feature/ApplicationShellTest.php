<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portal_is_the_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Periksa sertifikat')
            ->assertSee('Login Petugas');
    }

    public function test_public_verification_form_requires_a_reference_code(): void
    {
        $this->post('/verifikasi', [])
            ->assertSessionHasErrors('reference_code');
    }

    public function test_unknown_certificate_returns_not_found_state(): void
    {
        $this->post('/verifikasi', ['reference_code' => 'KODE-TIDAK-ADA'])
            ->assertOk()
            ->assertSee('Sertifikat tidak ditemukan');
    }

    public function test_login_page_uses_the_sertika_identity(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login petugas')
            ->assertSee('Sertika');
    }

    public function test_admin_dashboard_requires_authentication(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }
}
