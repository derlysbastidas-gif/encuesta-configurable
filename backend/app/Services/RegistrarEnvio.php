<?php

namespace App\Services;

use App\Models\Envio;
use App\Models\Pregunta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarEnvio
{
    /**
     * Guarda el envío completo o no guarda nada.
     *
     * @param  list<array{pregunta_id: int, opcion_id: int}>  $respuestas
     *
     * @throws ValidationException
     */
    public function ejecutar(array $respuestas): Envio
    {
        return DB::transaction(function () use ($respuestas) {
            // El bloqueo impide que el administrador cambie las preguntas a mitad del envío.
            $preguntas = Pregunta::query()
                ->where('activa', true)
                ->with('opciones')
                ->sharedLock()
                ->get()
                ->keyBy('id');

            $elegidas = array_column($respuestas, 'opcion_id', 'pregunta_id');

            $this->validar($preguntas, $elegidas);

            $envio = Envio::create(['fecha_envio' => now()]);

            foreach ($elegidas as $preguntaId => $opcionId) {
                $pregunta = $preguntas[$preguntaId];

                $envio->respuestas()->create([
                    'pregunta_id' => $pregunta->id,
                    'texto_pregunta' => $pregunta->texto,
                    'valor' => $pregunta->opciones->find($opcionId)->texto,
                ]);
            }

            return $envio;
        });
    }

    /**
     * Los errores usan la clave "preguntas.{id}" para poder mostrarlos junto a cada pregunta.
     *
     * @param  Collection<int, Pregunta>  $preguntas
     * @param  array<int, int>  $elegidas  id de la opción por cada id de pregunta
     */
    private function validar(Collection $preguntas, array $elegidas): void
    {
        $errores = [];

        foreach ($elegidas as $preguntaId => $opcionId) {
            if (! $preguntas->has($preguntaId)) {
                $errores["preguntas.$preguntaId"] = 'Esta pregunta ya no está disponible.';
            } elseif (! $preguntas[$preguntaId]->opciones->contains('id', $opcionId)) {
                $errores["preguntas.$preguntaId"] = 'La opción elegida ya no está disponible.';
            }
        }

        foreach ($preguntas->where('obligatoria', true) as $pregunta) {
            if (! isset($elegidas[$pregunta->id])) {
                $errores["preguntas.{$pregunta->id}"] = 'Esta pregunta es obligatoria.';
            }
        }

        if ($errores === [] && $elegidas === []) {
            $errores['respuestas'] = 'Responde al menos una pregunta.';
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }
}
