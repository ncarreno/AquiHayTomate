<?php

namespace Tests\Feature;

use App\Models\Administrator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_panel_is_hidden_when_there_are_no_administrators(): void
    {
        $this->confirmAge()
            ->get(route('admin.games.index'))
            ->assertNotFound();

        $this->confirmAge()
            ->get(route('admin.login'))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_the_admin_login(): void
    {
        Administrator::factory()->create();

        $this->confirmAge()
            ->get(route('admin.games.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_wrong_credentials_do_not_open_the_panel(): void
    {
        Administrator::factory()->create([
            'email' => 'ana@example.com',
        ]);

        $this->confirmAge()
            ->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'ana@example.com',
                'password' => 'clave-incorrecta',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors([
                'email' => 'El correo o la clave no son correctos.',
            ]);

        $this->assertGuest('admin');

        $this->confirmAge()
            ->get(route('admin.games.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_administrator_can_log_in_with_email_and_password(): void
    {
        $administrator = Administrator::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'clave-segura',
        ]);

        $this->confirmAge()
            ->post(route('admin.login.store'), [
                'email' => 'ana@example.com',
                'password' => 'clave-segura',
            ])
            ->assertRedirect(route('admin.games.index'));

        $this->assertAuthenticatedAs($administrator, 'admin');

        $this->confirmAge()
            ->get(route('admin.games.index'))
            ->assertOk();
    }

    public function test_each_administrator_can_log_in_with_their_own_password(): void
    {
        $first = Administrator::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'clave-de-ana',
        ]);
        $second = Administrator::factory()->create([
            'email' => 'luis@example.com',
            'password' => 'clave-de-luis',
        ]);

        $this->confirmAge()
            ->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'luis@example.com',
                'password' => 'clave-de-ana',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');

        $this->confirmAge()
            ->post(route('admin.login.store'), [
                'email' => 'luis@example.com',
                'password' => 'clave-de-luis',
            ])
            ->assertRedirect(route('admin.games.index'));

        $this->assertAuthenticatedAs($second, 'admin');
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_administrator_can_log_out(): void
    {
        $administrator = Administrator::factory()->create([
            'email' => 'ana@example.com',
            'password' => 'clave-segura',
        ]);

        $this->confirmAge()
            ->post(route('admin.login.store'), [
                'email' => 'ana@example.com',
                'password' => 'clave-segura',
            ]);

        $this->assertAuthenticatedAs($administrator, 'admin');

        $this->confirmAge()
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }
}
