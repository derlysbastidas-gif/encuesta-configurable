<?php

use App\Http\Controllers\Admin\PreguntaController;
use App\Http\Controllers\EncuestaController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::get('/preguntas', [EncuestaController::class, 'index']);
Route::post('/envios', [EncuestaController::class, 'store']);

Route::post('/login', [SesionController::class, 'store'])->middleware('throttle:10,1');

// El único usuario que existe es el administrador.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [SesionController::class, 'destroy']);
    Route::get('/usuario', [SesionController::class, 'show']);

    Route::get('/admin/preguntas', [PreguntaController::class, 'index']);
    Route::post('/admin/preguntas', [PreguntaController::class, 'store']);
    Route::put('/admin/preguntas/{pregunta}', [PreguntaController::class, 'update']);
    Route::patch('/admin/preguntas/{pregunta}/estado', [PreguntaController::class, 'cambiarEstado']);
});
