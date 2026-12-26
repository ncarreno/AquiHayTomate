<?php

namespace App\Console\Commands;

use App\Actions\CreateAdministrator;
use App\Models\Administrator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('administrator:create {--name= : Nombre del administrador} {--email= : Correo del administrador} {--password= : Clave del administrador}')]
#[Description('Crea un administrador del panel interno')]
class CreateAdministratorCommand extends Command
{
    public function handle(CreateAdministrator $createAdministrator): int
    {
        $name = $this->stringOptionOrAsk('name', 'Nombre');
        $email = Str::lower($this->stringOptionOrAsk('email', 'Correo'));
        $password = $this->passwordOptionOrAsk();

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique(Administrator::class, 'email')],
            'password' => ['required', 'string', Password::min(8)],
        ], [
            'name.required' => 'El administrador necesita un nombre.',
            'email.required' => 'El administrador necesita un correo.',
            'email.email' => 'El correo no es válido.',
            'email.unique' => 'Ya existe un administrador con ese correo.',
            'password.required' => 'El administrador necesita una clave.',
            'password.min' => 'La clave debe tener al menos 8 caracteres.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $administrator = $createAdministrator->handle($validator->validated());

        $this->info("Administrador {$administrator->email} creado.");

        return self::SUCCESS;
    }

    private function stringOptionOrAsk(string $option, string $question): string
    {
        $value = $this->option($option);

        if (is_string($value) && $value !== '') {
            return $value;
        }

        if (! $this->input->isInteractive()) {
            return '';
        }

        return (string) $this->ask($question);
    }

    private function passwordOptionOrAsk(): string
    {
        $value = $this->option('password');

        if (is_string($value) && $value !== '') {
            return $value;
        }

        if (! $this->input->isInteractive()) {
            return '';
        }

        return (string) $this->secret('Clave');
    }
}
