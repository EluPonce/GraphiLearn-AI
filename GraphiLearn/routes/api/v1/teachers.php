<?php

use App\Http\Controllers\Api\V1\TeacherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas del Módulo de Docentes (Sprint 1)
| Solo accesibles por usuarios con rol 'administrador'
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'role:administrador'])->group(function () {
    Route::get('docentes', [TeacherController::class, 'index']);
    Route::post('docentes', [TeacherController::class, 'store']);
    Route::get('docentes/{docente}', [TeacherController::class, 'show']);
    Route::put('docentes/{docente}', [TeacherController::class, 'update']);
    Route::patch('docentes/{docente}', [TeacherController::class, 'update']);
    Route::delete('docentes/{docente}', [TeacherController::class, 'destroy']);
});
