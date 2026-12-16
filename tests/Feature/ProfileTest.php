<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_guests_cannot_reach_the_profile(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/api/profile/photo')->assertRedirect('/login');
        $this->put('/api/profile', ['name' => 'X'])->assertRedirect('/login');
    }

    public function test_profile_page_renders(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')
            ->assertInertia(fn (Assert $page) => $page->component('Profile/Edit'));
    }

    public function test_each_form_has_its_own_limit_and_exceeding_it_shows_a_warning(): void
    {
        $this->actingAs(User::factory()->create())->from('/profile');
        $inertia = ['X-Inertia' => 'true'];

        foreach (range(1, 6) as $attempt) {
            $this->delete('/api/profile/sessions', ['current_password' => 'errada'], $inertia);
        }

        $this->delete('/api/profile/sessions', ['current_password' => 'password'], $inertia)
            ->assertRedirect('/profile')
            ->assertSessionHas('warning');

        $this->put('/api/profile/password', ['current_password' => 'errada'], $inertia)
            ->assertSessionMissing('warning')
            ->assertSessionHasErrors('current_password');
    }

    public function test_success_message_is_shared_with_the_toast(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/profile')->followingRedirects()
            ->put('/api/profile', ['name' => 'Novo', 'email' => $user->email])
            ->assertInertia(fn (Assert $page) => $page->where('flash.success', 'Dados atualizados.'));
    }

    public function test_name_changes_without_password_but_email_requires_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put('/api/profile', ['name' => 'Novo Nome', 'email' => $user->email])->assertSessionHasNoErrors();
        $this->assertSame('Novo Nome', $user->fresh()->name);

        $this->put('/api/profile', ['name' => 'Novo Nome', 'email' => 'novo@example.com'])
            ->assertSessionHasErrors('current_password');

        $this->put('/api/profile', ['name' => 'Novo Nome', 'email' => 'novo@example.com', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame('novo@example.com', $user->fresh()->email);
    }

    public function test_email_of_another_user_is_rejected(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->put('/api/profile', ['name' => 'X', 'email' => $other->email, 'current_password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_password_change_requires_the_current_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $data = ['password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'];

        $this->put('/api/profile/password', [...$data, 'current_password' => 'errada'])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->put('/api/profile/password', [...$data, 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nova-senha-123', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_photo_can_be_uploaded_replaced_and_removed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/api/profile/photo', ['photo' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $first = $user->fresh()->avatar_path;
        Storage::disk('local')->assertExists($first);
        $this->get('/api/profile/photo')->assertOk();

        $this->post('/api/profile/photo', ['photo' => UploadedFile::fake()->image('b.png')]);
        $second = $user->fresh()->avatar_path;
        Storage::disk('local')->assertMissing($first);

        $this->delete('/api/profile/photo');
        Storage::disk('local')->assertMissing($second);
        $this->assertNull($user->fresh()->avatar_path);
        $this->get('/api/profile/photo')->assertNotFound();
    }

    public function test_invalid_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('x.svg', 10, 'image/svg+xml'),
            UploadedFile::fake()->image('grande.jpg')->size(3000),
        ] as $file) {
            $this->post('/api/profile/photo', ['photo' => $file])->assertSessionHasErrors('photo');
        }
    }

    public function test_sessions_are_listed_and_the_others_can_be_ended(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        $token = $user->remember_token;

        foreach (['meu-outro' => $user, 'de-outra-pessoa' => $other] as $id => $owner) {
            DB::table('sessions')->insert([
                'id' => str_pad($id, 40, 'x'),
                'user_id' => $owner->id,
                'ip_address' => '10.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0 Safari/537.36 Edg/130.0',
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ]);
        }

        $this->actingAs($user)->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->has('sessions', 1)
            ->where('sessions.0.device', 'Edge no Windows')
            ->missing('sessions.0.id'));

        $this->delete('/api/profile/sessions', ['current_password' => 'errada'])
            ->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id, 'ip_address' => '10.0.0.1']);

        $this->delete('/api/profile/sessions', ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => str_pad('meu-outro', 40, 'x')]);
        $this->assertDatabaseHas('sessions', ['id' => str_pad('de-outra-pessoa', 40, 'x')]);
        $this->assertNotSame($token, $user->fresh()->remember_token);
    }
}
