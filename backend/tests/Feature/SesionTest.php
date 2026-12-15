<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesionTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'clave-correcta',
        ]);

        // Sanctum solo abre sesión para el origen del frontend.
        $this->withHeader('Origin', 'http://localhost:5173');
    }

    public function test_entra_con_las_credenciales_correctas(): void
    {
        $this->entrar()
            ->assertOk()
            ->assertExactJson([
                'nombre' => $this->administrador->name,
                'email' => 'admin@example.com',
            ]);

        $this->assertAuthenticatedAs($this->administrador, 'web');
    }

    public function test_rechaza_credenciales_incorrectas_sin_revelar_cual_falla(): void
    {
        $claveMala = $this->entrar(['password' => 'otra'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $correoMalo = $this->entrar(['email' => 'nadie@example.com'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame($claveMala->json(), $correoMalo->json());
        $this->assertGuest('web');
    }

    public function test_exige_correo_y_contrasena(): void
    {
        $this->postJson('/api/login')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertGuest('web');
    }

    public function test_no_abre_sesion_desde_otro_origen(): void
    {
        $this->withHeader('Origin', 'http://otro-sitio.example');

        $this->entrar()->assertForbidden();

        $this->assertGuest('web');
    }

    public function test_bloquea_tras_diez_intentos_en_un_minuto(): void
    {
        foreach (range(1, 10) as $intento) {
            $this->entrar(['password' => 'otra'])->assertUnprocessable();
        }

        $this->entrar()->assertTooManyRequests();
        $this->assertGuest('web');
    }

    public function test_los_datos_del_usuario_exigen_sesion(): void
    {
        $this->getJson('/api/usuario')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();

        $this->actingAs($this->administrador)->getJson('/api/usuario')
            ->assertOk()
            ->assertJsonPath('email', 'admin@example.com')
            ->assertJsonMissingPath('password');
    }

    public function test_cierra_la_sesion(): void
    {
        $this->actingAs($this->administrador);

        $this->postJson('/api/logout')->assertNoContent();

        $this->assertGuest('web');
    }

    private function entrar(array $cambios = [])
    {
        return $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'clave-correcta',
            ...$cambios,
        ]);
    }
}
