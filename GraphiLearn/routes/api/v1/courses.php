<?php

use App\Http\Controllers\Api\V1\CourseController;
use App\Http\Controllers\Api\V1\CourseProgressController;
use App\Http\Controllers\Api\V1\TeacherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del Módulo de Cursos (API v1)
|--------------------------------------------------------------------------
*/

// Lectura: docentes, dirección y administrador pueden ver detalle de un curso
// (GET cursos se define en evaluaciones.php para no duplicar)
Route::middleware(['auth:sanctum', 'role:docente,direccion,administrador'])->group(function () {
    Route::get('cursos/{course}', [CourseController::class, 'show']);
});

// Escritura: solo el administrador puede crear, editar y eliminar cursos
Route::middleware(['auth:sanctum', 'role:administrador'])->group(function () {
    Route::post('cursos', [CourseController::class, 'store']);
    Route::put('cursos/{course}', [CourseController::class, 'update']);
    Route::delete('cursos/{course}', [CourseController::class, 'destroy']);
});
