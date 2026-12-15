<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Se puede ejecutar varias veces sin duplicar datos.
     */
    public function run(): void
    {
        $this->call([
            AdministradorSeeder::class,
            PreguntasSeeder::class,
        ]);
    }
}
