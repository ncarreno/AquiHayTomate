<?php

namespace Tests\Feature;

use App\Models\Administrator;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdministratorCommandTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_command_creates_an_administrator_with_a_hashed_password(): void
    {
        $this->artisan('administrator:create', [
            '--name' => 'Ana López',
            '--email' => 'Ana@Example.com',
            '--password' => 'clave-segura',
        ])
            ->expectsOutput('Administrador ana@example.com creado.')
            ->assertSuccessful();

        $administrator = Administrator::query()->where('email', 'ana@example.com')->first();

        $this->assertNotNull($administrator);
        $this->assertSame('Ana López', $administrator->name);
        $this->assertTrue(Hash::check('clave-segura', $administrator->password));
        $this->assertNotSame('clave-segura', $administrator->password);
    }

    public function test_command_rejects_a_duplicate_email(): void
    {
        Administrator::factory()->create([
            'email' => 'ana@example.com',
        ]);

        $this->artisan('administrator:create', [
            '--name' => 'Otra Ana',
            '--email' => 'ana@example.com',
            '--password' => 'clave-segura',
        ])
            ->expectsOutput('Ya existe un administrador con ese correo.')
            ->assertFailed();

        $this->assertSame(1, Administrator::query()->count());
    }

    public function test_command_rejects_a_short_password(): void
    {
        $this->artisan('administrator:create', [
            '--name' => 'Ana López',
            '--email' => 'ana@example.com',
            '--password' => 'corta',
        ])
            ->assertFailed();

        $this->assertSame(0, Administrator::query()->count());
    }
}
