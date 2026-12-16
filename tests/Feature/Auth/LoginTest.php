<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_landing_and_login_pages_render(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Landing'));
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/api/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/api/login', ['email' => $user->email, 'password' => 'errada'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/api/login', ['email' => $user->email, 'password' => 'errada']);
        }

        $this->post('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_cannot_open_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_shares_only_name_and_email_of_the_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user', ['name' => $user->name, 'email' => $user->email, 'photo_url' => null]));
    }

    public function test_there_is_no_registration(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_social_buttons_warn_that_login_is_unavailable(): void
    {
        foreach (['google', 'microsoft'] as $provider) {
            $this->get("/api/auth/{$provider}")
                ->assertRedirect('/login')
                ->assertSessionHas('info');
        }
    }
}
