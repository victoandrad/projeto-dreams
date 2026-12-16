<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_pages_render(): void
    {
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/abc?email=a@b.com')->assertOk();
    }

    public function test_user_can_reset_password_with_emailed_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/api/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->assertStringContainsString('/reset-password/', $notification->toMail($user)->actionUrl);

            $this->post('/api/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'nova-senha-123',
                'password_confirmation' => 'nova-senha-123',
            ])->assertRedirect('/login');

            return true;
        });

        $this->assertTrue(Hash::check('nova-senha-123', $user->fresh()->password));
    }

    public function test_unknown_email_gets_the_same_answer(): void
    {
        Notification::fake();

        $this->post('/api/forgot-password', ['email' => 'ninguem@example.com'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_invalid_token_does_not_change_password(): void
    {
        $user = User::factory()->create();

        $this->post('/api/reset-password', [
            'token' => 'invalido',
            'email' => $user->email,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
