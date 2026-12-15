<?php

namespace Tests;

use App\Models\Pregunta;

trait CreaPreguntas
{
    /**
     * Pregunta activa y opcional con las opciones A y B.
     */
    private function crearPregunta(array $cambios = []): Pregunta
    {
        $pregunta = Pregunta::create([
            'texto' => 'Pregunta', 'activa' => true, 'obligatoria' => false, ...$cambios,
        ]);
        $pregunta->opciones()->createMany([
            ['texto' => 'A', 'sugerencia' => 'Sugerencia A', 'orden' => 1],
            ['texto' => 'B', 'sugerencia' => 'Sugerencia B', 'orden' => 2],
        ]);

        return $pregunta;
    }
}
