<?php

namespace Tests\Feature;

use App\Models\Pregunta;
use App\Models\Respuesta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\CreaPreguntas;
use Tests\TestCase;

class EnvioTest extends TestCase
{
    use CreaPreguntas, RefreshDatabase;

    public function test_la_encuesta_muestra_solo_las_preguntas_activas(): void
    {
        $activa = $this->crearPregunta(['texto' => 'Activa', 'obligatoria' => true]);
        $this->crearPregunta(['texto' => 'Inactiva', 'activa' => false]);

        $this->getJson('/api/preguntas')
            ->assertOk()
            ->assertExactJson([[
                'id' => $activa->id,
                'texto' => 'Activa',
                'obligatoria' => true,
                'opciones' => [
                    ['id' => $activa->opciones[0]->id, 'texto' => 'A', 'sugerencia' => 'Sugerencia A'],
                    ['id' => $activa->opciones[1]->id, 'texto' => 'B', 'sugerencia' => 'Sugerencia B'],
                ],
            ]]);
    }

    public function test_un_envio_valido_guarda_las_respuestas_con_sus_textos(): void
    {
        $obligatoria = $this->crearPregunta(['texto' => 'Obligatoria', 'obligatoria' => true]);
        $opcional = $this->crearPregunta(['texto' => 'Opcional']);
        $this->crearPregunta(['texto' => 'Opcional sin responder']);

        $respuesta = $this->enviar([
            $this->responder($obligatoria, 0),
            $this->responder($opcional, 1),
        ])->assertCreated();

        $this->assertDatabaseCount('envios', 1);
        $this->assertDatabaseCount('respuestas', 2);
        $this->assertDatabaseHas('respuestas', [
            'envio_id' => $respuesta->json('id'),
            'pregunta_id' => $obligatoria->id,
            'texto_pregunta' => 'Obligatoria',
            'valor' => 'A',
        ]);
        $this->assertDatabaseHas('respuestas', [
            'envio_id' => $respuesta->json('id'),
            'pregunta_id' => $opcional->id,
            'texto_pregunta' => 'Opcional',
            'valor' => 'B',
        ]);
    }

    public function test_si_falta_una_obligatoria_no_se_guarda_nada(): void
    {
        $obligatoria = $this->crearPregunta(['obligatoria' => true]);
        $opcional = $this->crearPregunta();

        $this->enviar([$this->responder($opcional)])
            ->assertUnprocessable()
            ->assertExactJsonStructure(['message', 'errors' => ["preguntas.{$obligatoria->id}"]]);

        $this->assertNadaGuardado();
    }

    public function test_responder_una_pregunta_inactiva_se_rechaza_sin_guardar_nada(): void
    {
        $activa = $this->crearPregunta();
        $inactiva = $this->crearPregunta(['activa' => false]);

        $this->enviar([$this->responder($activa), $this->responder($inactiva)])
            ->assertUnprocessable()
            ->assertExactJsonStructure(['message', 'errors' => ["preguntas.{$inactiva->id}"]]);

        $this->assertNadaGuardado();
    }

    public function test_una_obligatoria_inactiva_no_impide_el_envio(): void
    {
        $activa = $this->crearPregunta();
        $this->crearPregunta(['obligatoria' => true, 'activa' => false]);

        $this->enviar([$this->responder($activa)])->assertCreated();
    }

    public function test_rechaza_una_opcion_de_otra_pregunta(): void
    {
        $pregunta = $this->crearPregunta();
        $otra = $this->crearPregunta();

        $this->enviar([[
            'pregunta_id' => $pregunta->id,
            'opcion_id' => $otra->opciones[0]->id,
        ]])
            ->assertUnprocessable()
            ->assertExactJsonStructure(['message', 'errors' => ["preguntas.{$pregunta->id}"]]);

        $this->assertNadaGuardado();
    }

    public function test_rechaza_una_pregunta_respondida_dos_veces(): void
    {
        $pregunta = $this->crearPregunta();

        $this->enviar([$this->responder($pregunta, 0), $this->responder($pregunta, 1)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('respuestas.0.pregunta_id');

        $this->assertNadaGuardado();
    }

    public function test_rechaza_un_envio_sin_respuestas_o_mal_formado(): void
    {
        $this->crearPregunta();

        $this->enviar([])->assertUnprocessable()->assertJsonValidationErrors('respuestas');
        $this->postJson('/api/envios')->assertUnprocessable()->assertJsonValidationErrors('respuestas');
        $this->enviar([['pregunta_id' => 'x']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['respuestas.0.pregunta_id', 'respuestas.0.opcion_id']);

        $this->assertNadaGuardado();
    }

    public function test_si_falla_a_mitad_del_guardado_se_revierte_todo(): void
    {
        $primera = $this->crearPregunta();
        $segunda = $this->crearPregunta();

        $guardadas = 0;
        Respuesta::creating(function () use (&$guardadas) {
            if ($guardadas++ === 1) {
                throw new RuntimeException('Fallo simulado');
            }
        });

        $this->enviar([$this->responder($primera), $this->responder($segunda)])->assertServerError();

        $this->assertSame(2, $guardadas);
        $this->assertNadaGuardado();
    }

    public function test_editar_y_desactivar_una_pregunta_conserva_el_historial(): void
    {
        $pregunta = $this->crearPregunta(['texto' => 'Texto original']);
        $this->enviar([$this->responder($pregunta)])->assertCreated();

        $this->actingAs(User::factory()->create());
        $this->putJson("/api/admin/preguntas/{$pregunta->id}", [
            'texto' => 'Texto nuevo',
            'activa' => true,
            'obligatoria' => false,
            'opciones' => [
                ['texto' => 'C', 'sugerencia' => 'Sugerencia C'],
                ['texto' => 'D', 'sugerencia' => 'Sugerencia D'],
            ],
        ])->assertOk();
        $this->patchJson("/api/admin/preguntas/{$pregunta->id}/estado", ['activa' => false])->assertOk();

        $this->assertDatabaseCount('respuestas', 1);
        $this->assertDatabaseHas('respuestas', [
            'pregunta_id' => $pregunta->id,
            'texto_pregunta' => 'Texto original',
            'valor' => 'A',
        ]);
    }

    private function enviar(array $respuestas)
    {
        return $this->postJson('/api/envios', ['respuestas' => $respuestas]);
    }

    private function responder(Pregunta $pregunta, int $opcion = 0): array
    {
        return [
            'pregunta_id' => $pregunta->id,
            'opcion_id' => $pregunta->opciones[$opcion]->id,
        ];
    }

    private function assertNadaGuardado(): void
    {
        $this->assertDatabaseCount('envios', 0);
        $this->assertDatabaseCount('respuestas', 0);
    }
}
