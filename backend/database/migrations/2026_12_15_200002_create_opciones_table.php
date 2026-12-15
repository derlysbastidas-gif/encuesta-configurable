<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregunta_id')->constrained('preguntas')->cascadeOnDelete();
            $table->string('texto');
            $table->text('sugerencia');
            $table->unsignedInteger('orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opciones');
    }
};
