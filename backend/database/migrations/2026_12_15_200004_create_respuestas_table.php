<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('envio_id')->constrained('envios')->cascadeOnDelete();
            // Sin borrado en cascada: una pregunta con respuestas no se puede eliminar.
            $table->foreignId('pregunta_id')->constrained('preguntas')->restrictOnDelete();
            // Copias del momento de responder, para que editar la pregunta no cambie el historial.
            $table->text('texto_pregunta');
            $table->string('valor');

            $table->unique(['envio_id', 'pregunta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respuestas');
    }
};
