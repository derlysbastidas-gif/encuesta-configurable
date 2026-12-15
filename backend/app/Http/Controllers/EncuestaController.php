<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarEnvioRequest;
use App\Models\Opcion;
use App\Models\Pregunta;
use App\Services\RegistrarEnvio;
use Illuminate\Http\JsonResponse;

class EncuestaController extends Controller
{
    /**
     * Preguntas activas, solo con los datos que necesita el participante.
     */
    public function index(): JsonResponse
    {
        $preguntas = Pregunta::query()
            ->where('activa', true)
            ->with('opciones')
            ->orderBy('id')
            ->get();

        return response()->json($preguntas->map(fn (Pregunta $pregunta) => [
            'id' => $pregunta->id,
            'texto' => $pregunta->texto,
            'obligatoria' => $pregunta->obligatoria,
            'opciones' => $pregunta->opciones->map(
                fn (Opcion $opcion) => $opcion->only(['id', 'texto', 'sugerencia'])
            ),
        ]));
    }

    public function store(GuardarEnvioRequest $request, RegistrarEnvio $registrarEnvio): JsonResponse
    {
        $envio = $registrarEnvio->ejecutar($request->validated('respuestas'));

        return response()->json(['id' => $envio->id], 201);
    }
}
