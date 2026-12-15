<?php

return [

    // Único administrador. Lo crea o actualiza AdministradorSeeder.
    'admin' => [
        'nombre' => env('ADMIN_NOMBRE', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
