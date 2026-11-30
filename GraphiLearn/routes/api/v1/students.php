<?php

use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\StudentProgressController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del Módulo de Estudiantes (API v1)
|--------------------------------------------------------------------------
*/

// Lectura: docentes, dirección y administrador pueden listar y ver estudiantes
Route::middleware(['auth:sanctum', 'role:docente,direccion,administrador'])->group(function () {
    Route::get('students', [StudentController::class, 'index']);
    Route::get('students/{student}', [StudentController::class, 'show']);
});

// Escritura: administrador y docente pueden crear, editar, eliminar y restaurar
Route::middleware(['auth:sanctum', 'role:administrador,docente'])->group(function () {
    Route::post('students', [StudentController::class, 'store']);
    Route::post('students/bulk', [StudentController::class, 'bulkStore']);
    Route::put('students/{student}', [StudentController::class, 'update']);
    Route::delete('students/{student}', [StudentController::class, 'destroy']);
    Route::patch('students/{student}/restore', [StudentController::class, 'restore']);
});
