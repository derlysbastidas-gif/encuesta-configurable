<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Comprueba la forma de los datos. Las reglas que dependen de las preguntas
 * guardadas están en RegistrarEnvio, dentro de la transacción.
 */
class GuardarEnvioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'respuestas' => ['present', 'array', 'list'],
            'respuestas.*.pregunta_id' => ['bail', 'required', 'integer', 'distinct'],
            'respuestas.*.opcion_id' => ['bail', 'required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'respuestas.present' => 'Faltan las respuestas.',
            'respuestas.array' => 'Las respuestas deben ser una lista.',
            'respuestas.list' => 'Las respuestas deben ser una lista.',
            'respuestas.*.pregunta_id.distinct' => 'Hay una pregunta respondida más de una vez.',
            'respuestas.*.pregunta_id.*' => 'La pregunta no es válida.',
            'respuestas.*.opcion_id.*' => 'La opción no es válida.',
        ];
    }
}
