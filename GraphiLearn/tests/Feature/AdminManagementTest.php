<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_course(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();
        $teacher = User::where('rol', 'docente')->firstOrFail();

        // Crear curso
        $response = $this->actingAs($admin)->postJson('/api/v1/cursos', [
            'nombre'     => 'Kinder B',
            'nivel'      => 'Inicial',
            'gestion'    => '2026',
            'id_docente' => $teacher->id,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('courses', ['nombre' => 'Kinder B', 'id_docente' => $teacher->id]);

        $courseId = $response->json('data.id');

        // Actualizar curso
        $updateResponse = $this->actingAs($admin)->putJson("/api/v1/cursos/{$courseId}", [
            'nombre'  => 'Kinder B - Turno Mañana',
            'nivel'   => 'Inicial',
            'gestion' => '2026',
        ]);
        $updateResponse->assertOk();
        $this->assertDatabaseHas('courses', ['id' => $courseId, 'nombre' => 'Kinder B - Turno Mañana']);

        // Desactivar / Eliminar curso
        $deleteResponse = $this->actingAs($admin)->deleteJson("/api/v1/cursos/{$courseId}");
        $deleteResponse->assertOk();
        $this->assertDatabaseHas('courses', ['id' => $courseId, 'active' => false]);
    }

    public function test_admin_can_create_update_and_delete_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();
        $course = Course::firstOrFail();

        // Crear estudiante
        $response = $this->actingAs($admin)->postJson('/api/v1/students', [
            'nombre'           => 'Mateo Camacho',
            'fecha_nacimiento' => '2020-05-15',
            'id_curso'         => $course->id,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('students', ['nombre' => 'Mateo Camacho', 'id_curso' => $course->id]);

        $studentId = $response->json('data.id');

        // Actualizar estudiante
        $updateResponse = $this->actingAs($admin)->putJson("/api/v1/students/{$studentId}", [
            'nombre'           => 'Mateo Camacho Pérez',
            'fecha_nacimiento' => '2020-05-15',
            'id_curso'         => $course->id,
        ]);
        $updateResponse->assertOk();
        $this->assertDatabaseHas('students', ['id' => $studentId, 'nombre' => 'Mateo Camacho Pérez']);

        // Eliminar (soft delete)
        $deleteResponse = $this->actingAs($admin)->deleteJson("/api/v1/students/{$studentId}");
        $deleteResponse->assertOk();
        $this->assertSoftDeleted('students', ['id' => $studentId]);

        // Restaurar
        $restoreResponse = $this->actingAs($admin)->patchJson("/api/v1/students/{$studentId}/restore");
        $restoreResponse->assertOk();
        $this->assertDatabaseHas('students', ['id' => $studentId, 'deleted_at' => null]);
    }
}
