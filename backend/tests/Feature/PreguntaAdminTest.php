<?php

namespace Tests\Feature;

use App\Models\Pregunta;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreguntaAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_sesion_no_se_puede_gestionar_preguntas(): void
    {
        $pregunta = $this->crearPregunta();

        $this->getJson('/api/admin/preguntas')->assertUnauthorized();
        $this->postJson('/api/admin/preguntas', $this->datos())->assertUnauthorized();
        $this->putJson("/api/admin/preguntas/{$pregunta->id}", $this->datos())->assertUnauthorized();
        $this->patchJson("/api/admin/preguntas/{$pregunta->id}/estado", ['activa' => false])->assertUnauthorized();

        $this->assertDatabaseCount('preguntas', 1);
        $this->assertTrue($pregunta->refresh()->activa);
    }

    public function test_sin_sesion_responde_401_aunque_no_se_pida_json(): void
    {
        $this->get('/api/admin/preguntas')->assertUnauthorized();
    }

    public function test_lista_activas_e_inactivas_con_sus_opciones(): void
    {
        $this->crearPregunta(['texto' => 'Activa']);
        $this->crearPregunta(['texto' => 'Inactiva', 'activa' => false]);

        $this->comoAdministrador()->getJson('/api/admin/preguntas')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.activa', true)
            ->assertJsonPath('1.activa', false)
            ->assertJsonPath('0.opciones.0.sugerencia', 'Sugerencia A');
    }

    public function test_crea_una_pregunta_con_opciones_en_orden(): void
    {
        $this->comoAdministrador()->postJson('/api/admin/preguntas', $this->datos())
            ->assertCreated()
            ->assertJsonPath('texto', '¿Tienes un plan?')
            ->assertJsonPath('obligatoria', true)
            ->assertJsonPath('opciones.0.texto', 'Sí')
            ->assertJsonPath('opciones.1.texto', 'No');

        $this->assertDatabaseHas('preguntas', ['texto' => '¿Tienes un plan?', 'obligatoria' => true]);
        $this->assertDatabaseHas('opciones', ['texto' => 'No', 'sugerencia' => 'Escribe uno.', 'orden' => 2]);
    }

    public function test_al_editar_actualiza_crea_y_borra_opciones(): void
    {
        $pregunta = $this->crearPregunta();
        [$a, $b] = $pregunta->opciones->all();

        $this->comoAdministrador()->putJson("/api/admin/preguntas/{$pregunta->id}", $this->datos([
            'texto' => 'Texto nuevo',
            'opciones' => [
                ['texto' => 'C', 'sugerencia' => 'Sugerencia C'],
                ['id' => $a->id, 'texto' => 'A editada', 'sugerencia' => 'Otra'],
            ],
        ]))
            ->assertOk()
            ->assertJsonPath('texto', 'Texto nuevo')
            ->assertJsonCount(2, 'opciones')
            ->assertJsonPath('opciones.0.texto', 'C')
            ->assertJsonPath('opciones.1.id', $a->id)
            ->assertJsonPath('opciones.1.texto', 'A editada');

        $this->assertDatabaseMissing('opciones', ['id' => $b->id]);
    }

    public function test_no_acepta_opciones_de_otra_pregunta(): void
    {
        $pregunta = $this->crearPregunta();
        $ajena = $this->crearPregunta()->opciones->first();
        $datos = $this->datos(['opciones' => [
            ['id' => $ajena->id, 'texto' => 'Robada', 'sugerencia' => 'X'],
            ['texto' => 'Nueva', 'sugerencia' => 'Y'],
        ]]);

        $this->comoAdministrador();
        $this->putJson("/api/admin/preguntas/{$pregunta->id}", $datos)
            ->assertUnprocessable()->assertJsonValidationErrors('opciones.0.id');
        $this->postJson('/api/admin/preguntas', $datos)
            ->assertUnprocessable()->assertJsonValidationErrors('opciones.0.id');

        $this->assertSame('A', $ajena->refresh()->texto);
        $this->assertDatabaseCount('preguntas', 2);
    }

    public function test_activa_y_desactiva(): void
    {
        $pregunta = $this->crearPregunta();
        $this->comoAdministrador();

        $this->patchJson("/api/admin/preguntas/{$pregunta->id}/estado", ['activa' => false])
            ->assertOk()->assertJsonPath('activa', false);
        $this->assertFalse($pregunta->refresh()->activa);

        $this->patchJson("/api/admin/preguntas/{$pregunta->id}/estado", ['activa' => true])
            ->assertOk()->assertJsonPath('activa', true);
        $this->assertTrue($pregunta->refresh()->activa);
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos(array $cambios, string $campo): void
    {
        $this->comoAdministrador()->postJson('/api/admin/preguntas', $this->datos($cambios))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($campo);

        $this->assertDatabaseCount('preguntas', 0);
        $this->assertDatabaseCount('opciones', 0);
    }

    public static function datosInvalidos(): array
    {
        $opcion = ['texto' => 'Sí', 'sugerencia' => 'Bien.'];

        return [
            'texto vacío' => [['texto' => '  '], 'texto'],
            'obligatoria no booleana' => [['obligatoria' => 'quizás'], 'obligatoria'],
            'una sola opción' => [['opciones' => [$opcion]], 'opciones'],
            'opciones repetidas' => [['opciones' => [$opcion, $opcion]], 'opciones.1.texto'],
            'opción sin sugerencia' => [['opciones' => [$opcion, ['texto' => 'No']]], 'opciones.1.sugerencia'],
        ];
    }

    public function test_el_seeder_no_duplica_datos_y_el_administrador_puede_entrar(): void
    {
        config(['encuesta.admin' => [
            'nombre' => 'Demo', 'email' => 'demo@example.com', 'password' => 'clave-de-prueba',
        ]]);

        $this->seed(DatabaseSeeder::class);
        $preguntas = Pregunta::count();
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertGreaterThan(0, $preguntas);
        $this->assertDatabaseCount('preguntas', $preguntas);

        $this->withHeader('Origin', 'http://localhost:5173')
            ->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'clave-de-prueba'])
            ->assertOk()
            ->assertExactJson(['nombre' => 'Demo', 'email' => 'demo@example.com']);
    }

    private function comoAdministrador(): static
    {
        return $this->actingAs(User::factory()->create());
    }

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

    private function datos(array $cambios = []): array
    {
        return [
            'texto' => '¿Tienes un plan?',
            'activa' => true,
            'obligatoria' => true,
            'opciones' => [
                ['texto' => 'Sí', 'sugerencia' => 'Revísalo cada mes.'],
                ['texto' => 'No', 'sugerencia' => 'Escribe uno.'],
            ],
            ...$cambios,
        ];
    }
}
