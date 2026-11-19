<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;
    public function test_guest_sees_login_link(): void
    {
        $this->get('/')->assertOk()->assertSee('Login Petugas')->assertSee('href="'.route('login').'"', false);
    }
    public function test_authenticated_user_sees_dashboard_link(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()->assertSee('Dashboard')->assertDontSee('Login Petugas')
            ->assertSee('href="'.route('admin.dashboard').'"', false);
    }
    public function test_authenticated_user_visiting_login_reaches_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/admin');
    }
}
