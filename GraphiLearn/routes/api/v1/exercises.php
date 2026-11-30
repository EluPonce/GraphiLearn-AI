<?php

use App\Http\Controllers\Api\V1\ExerciseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del Catálogo de Ejercicios Grafomotores (API v1)
|--------------------------------------------------------------------------
*/

// Lectura: docentes, dirección y administradores pueden listar y ver ejercicios
Route::middleware(['auth:sanctum', 'role:docente,direccion,administrador'])->group(function () {
    Route::get('exercises', [ExerciseController::class, 'index']);
    Route::get('exercises/{exercise}', [ExerciseController::class, 'show']);
});

// Escritura: administrador y docente pueden crear y editar; administrador puede eliminar
Route::middleware(['auth:sanctum', 'role:administrador,docente'])->group(function () {
    Route::post('exercises', [ExerciseController::class, 'store']);
    Route::put('exercises/{exercise}', [ExerciseController::class, 'update']);
    Route::patch('exercises/{exercise}', [ExerciseController::class, 'update']);
    Route::delete('exercises/{exercise}', [ExerciseController::class, 'destroy']);
});
