<?php

namespace App\Actions;

use App\Models\Administrator;
use Illuminate\Support\Str;

class CreateAdministrator
{
    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function handle(array $attributes): Administrator
    {
        return Administrator::query()->create([
            'name' => $attributes['name'],
            'email' => Str::lower($attributes['email']),
            'password' => $attributes['password'],
        ]);
    }
}
