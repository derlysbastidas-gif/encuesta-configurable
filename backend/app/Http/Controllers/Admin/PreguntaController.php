<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarPreguntaRequest;
use App\Models\Pregunta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PreguntaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Pregunta::query()->with('opciones')->orderBy('id')->get()
        );
    }

    public function store(GuardarPreguntaRequest $request): JsonResponse
    {
        $pregunta = $this->guardar(new Pregunta, $request->validated());

        return response()->json($pregunta, 201);
    }

    public function update(GuardarPreguntaRequest $request, Pregunta $pregunta): JsonResponse
    {
        return response()->json($this->guardar($pregunta, $request->validated()));
    }

    public function cambiarEstado(Request $request, Pregunta $pregunta): JsonResponse
    {
        $datos = $request->validate(
            ['activa' => ['required', 'boolean']],
            ['activa.*' => 'Indica si la pregunta está activa.'],
        );

        $pregunta->update($datos);

        return response()->json($pregunta->load('opciones'));
    }

    /**
     * Guarda la pregunta y deja sus opciones igual que la lista recibida.
     * Las opciones con id se actualizan, las nuevas se crean y las ausentes se borran.
     */
    private function guardar(Pregunta $pregunta, array $datos): Pregunta
    {
        return DB::transaction(function () use ($pregunta, $datos) {
            $pregunta->fill($datos)->save();

            $conservadas = [];
            foreach ($datos['opciones'] as $indice => $opcion) {
                $valores = [
                    'texto' => $opcion['texto'],
                    'sugerencia' => $opcion['sugerencia'],
                    'orden' => $indice + 1,
                ];

                if (isset($opcion['id'])) {
                    $pregunta->opciones()->findOrFail($opcion['id'])->update($valores);
                    $conservadas[] = $opcion['id'];
                } else {
                    $conservadas[] = $pregunta->opciones()->create($valores)->id;
                }
            }

            $pregunta->opciones()->whereNotIn('id', $conservadas)->delete();

            return $pregunta->load('opciones');
        });
    }
}
