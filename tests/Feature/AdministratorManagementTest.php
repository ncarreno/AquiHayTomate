<?php

namespace Tests\Feature;

use App\Models\Administrator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministratorManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_cannot_list_administrators(): void
    {
        Administrator::factory()->create();

        $this->confirmAge()
            ->get(route('admin.administrators.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_administrator_can_create_another_administrator(): void
    {
        $administrator = Administrator::factory()->create();

        $this->confirmAge();
        $this->actingAs($administrator, 'admin');

        $this->get(route('admin.administrators.index'))
            ->assertOk()
            ->assertSee($administrator->email);

        $this->post(route('admin.administrators.store'), [
            'name' => 'Luis Pérez',
            'email' => 'Luis@Example.com',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
        ])
            ->assertRedirect(route('admin.administrators.index'))
            ->assertSessionHas('status', 'Administrador creado.');

        $created = Administrator::query()->where('email', 'luis@example.com')->first();

        $this->assertNotNull($created);
        $this->assertSame('Luis Pérez', $created->name);
        $this->assertTrue(Hash::check('clave-segura', $created->password));
        $this->assertNotSame('clave-segura', $created->password);

        $this->post(route('admin.logout'));

        $this->confirmAge()
            ->post(route('admin.login.store'), [
                'email' => 'luis@example.com',
                'password' => 'clave-segura',
            ])
            ->assertRedirect(route('admin.games.index'));

        $this->assertAuthenticatedAs($created, 'admin');
    }

    public function test_administrator_cannot_reuse_an_existing_email(): void
    {
        $administrator = Administrator::factory()->create([
            'email' => 'ana@example.com',
        ]);

        $this->confirmAge();
        $this->actingAs($administrator, 'admin');

        $this->from(route('admin.administrators.create'))
            ->post(route('admin.administrators.store'), [
                'name' => 'Otra Ana',
                'email' => 'ana@example.com',
                'password' => 'clave-segura',
                'password_confirmation' => 'clave-segura',
            ])
            ->assertRedirect(route('admin.administrators.create'))
            ->assertSessionHasErrors([
                'email' => 'Ya existe un administrador con ese correo.',
            ]);

        $this->assertSame(1, Administrator::query()->count());
    }

    public function test_administrator_cannot_create_an_account_with_a_short_password(): void
    {
        $administrator = Administrator::factory()->create();

        $this->confirmAge();
        $this->actingAs($administrator, 'admin');

        $this->from(route('admin.administrators.create'))
            ->post(route('admin.administrators.store'), [
                'name' => 'Luis Pérez',
                'email' => 'luis@example.com',
                'password' => 'corta',
                'password_confirmation' => 'corta',
            ])
            ->assertRedirect(route('admin.administrators.create'))
            ->assertSessionHasErrors('password');

        $this->assertSame(1, Administrator::query()->count());
    }
}
