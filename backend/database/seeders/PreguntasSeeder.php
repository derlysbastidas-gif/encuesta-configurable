<?php

namespace Database\Seeders;

use App\Models\Pregunta;
use Illuminate\Database\Seeder;

class PreguntasSeeder extends Seeder
{
    /**
     * Preguntas de ejemplo. Solo se crean si todavía no hay ninguna.
     */
    public function run(): void
    {
        if (Pregunta::query()->exists()) {
            return;
        }

        foreach ($this->ejemplos() as $ejemplo) {
            $pregunta = Pregunta::create([
                'texto' => $ejemplo['texto'],
                'activa' => true,
                'obligatoria' => $ejemplo['obligatoria'],
            ]);

            $orden = 1;
            foreach ($ejemplo['opciones'] as $texto => $sugerencia) {
                $pregunta->opciones()->create([
                    'texto' => $texto,
                    'sugerencia' => $sugerencia,
                    'orden' => $orden++,
                ]);
            }
        }
    }

    private function ejemplos(): array
    {
        return [
            [
                'texto' => '¿En qué etapa está tu idea de negocio?',
                'obligatoria' => true,
                'opciones' => [
                    'Solo tengo la idea' => 'Descríbela en una frase: qué ofreces, a quién y qué problema resuelve. Después cuéntasela a cinco posibles clientes.',
                    'Ya hablé con posibles clientes' => 'Anota lo que más se repite en esas conversaciones y prepara una versión mínima para probarla.',
                    'Ya tengo ventas' => 'Registra cada venta y su costo para saber qué producto te deja más ganancia.',
                ],
            ],
            [
                'texto' => '¿Cómo piensas financiar el inicio?',
                'obligatoria' => true,
                'opciones' => [
                    'Con ahorros propios' => 'Define un monto máximo que puedas arriesgar y conserva aparte un fondo para tus gastos personales.',
                    'Con un préstamo' => 'Compara el costo total de varias ofertas, no solo la cuota mensual, antes de firmar.',
                    'Todavía no lo sé' => 'Haz una lista de los gastos iniciales y de los tres primeros meses: ese total te dirá cuánto necesitas buscar.',
                ],
            ],
            [
                'texto' => '¿Dónde planeas vender?',
                'obligatoria' => false,
                'opciones' => [
                    'En un local' => 'Visita la zona a distintas horas y cuenta cuántas personas pasan antes de comprometerte con un alquiler.',
                    'Por internet' => 'Empieza con un solo canal de venta y calcula el costo de envío antes de fijar los precios.',
                    'En ambos' => 'Comienza por el canal más barato de probar y abre el segundo cuando el primero funcione.',
                ],
            ],
        ];
    }
}
