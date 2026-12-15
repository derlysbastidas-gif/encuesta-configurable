<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdministradorSeeder extends Seeder
{
    /**
     * Hay un solo administrador: si ya existe, se actualiza con los datos de .env.
     */
    public function run(): void
    {
        $datos = config('encuesta.admin');

        if (blank($datos['email']) || blank($datos['password'])) {
            throw new RuntimeException('Define ADMIN_EMAIL y ADMIN_PASSWORD en backend/.env.');
        }

        $administrador = User::query()->oldest('id')->first() ?? new User;

        $administrador->fill([
            'name' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => $datos['password'],
        ])->save();
    }
}
