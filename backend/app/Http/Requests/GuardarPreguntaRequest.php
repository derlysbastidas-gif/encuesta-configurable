<?php

namespace App\Http\Requests;

use App\Models\Pregunta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarPreguntaRequest extends FormRequest
{
    /**
     * El acceso ya lo limita el middleware auth:sanctum de la ruta.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Al crear no hay pregunta: con id 0 ninguna opción existente es aceptada.
        $preguntaId = $this->route('pregunta')?->id ?? 0;

        return [
            'texto' => ['required', 'string', 'max:'.Pregunta::MAX_TEXTO],
            'activa' => ['required', 'boolean'],
            'obligatoria' => ['required', 'boolean'],
            'opciones' => ['required', 'array', 'list', 'min:2'],
            'opciones.*.id' => [
                'bail', 'nullable', 'integer', 'distinct',
                Rule::exists('opciones', 'id')->where('pregunta_id', $preguntaId),
            ],
            'opciones.*.texto' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'opciones.*.sugerencia' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'texto.required' => 'Escribe el texto de la pregunta.',
            'texto.max' => 'El texto de la pregunta no puede superar :max caracteres.',
            'activa.required' => 'Indica si la pregunta está activa.',
            'obligatoria.required' => 'Indica si la pregunta es obligatoria.',
            'opciones.required' => 'La pregunta necesita al menos 2 opciones.',
            'opciones.min' => 'La pregunta necesita al menos 2 opciones.',
            'opciones.*.id.distinct' => 'Hay una opción repetida.',
            'opciones.*.id.exists' => 'La opción no pertenece a esta pregunta.',
            'opciones.*.texto.required' => 'Escribe el texto de la opción.',
            'opciones.*.texto.max' => 'El texto de la opción no puede superar :max caracteres.',
            'opciones.*.texto.distinct' => 'Hay dos opciones con el mismo texto.',
            'opciones.*.sugerencia.required' => 'Escribe la sugerencia de la opción.',
            'opciones.*.sugerencia.max' => 'La sugerencia no puede superar :max caracteres.',
            'string' => 'Este campo debe ser texto.',
            'boolean' => 'Este campo debe ser verdadero o falso.',
            'integer' => 'Este campo debe ser un número entero.',
            'array' => 'Este campo debe ser una lista.',
            'list' => 'Este campo debe ser una lista.',
        ];
    }
}
