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

    public function test_admin_can_create_and_update_exercise(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();

        // Crear ejercicio
        $response = $this->actingAs($admin)->postJson('/api/v1/exercises', [
            'nombre'      => 'Trazos en Ondas',
            'tipo_trazo'  => 'linea',
            'descripcion' => 'Ejercicio de motricidad fina ondulada.',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('exercises', ['nombre' => 'Trazos en Ondas', 'tipo_trazo' => 'linea']);

        $exerciseId = $response->json('data.id');

        // Actualizar ejercicio
        $updateResponse = $this->actingAs($admin)->putJson("/api/v1/exercises/{$exerciseId}", [
            'nombre'      => 'Trazos en Ondas Modificado',
            'tipo_trazo'  => 'linea',
            'descripcion' => 'Descripción actualizada.',
            'activo'      => true,
        ]);
        $updateResponse->assertOk();
        $this->assertDatabaseHas('exercises', ['id' => $exerciseId, 'nombre' => 'Trazos en Ondas Modificado']);
    }

    public function test_courses_index_returns_docente_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();
        $teacher = User::where('rol', 'docente')->firstOrFail();

        $course = Course::create([
            'nombre'         => 'Pre-Kinder C',
            'nivel'          => 'Inicial',
            'gestion'        => '2026',
            'id_docente'     => $teacher->id,
            'institution_id' => $teacher->institution_id,
            'active'         => true,
        ]);

        $response = $this->actingAs($admin)->getJson('/api/v1/cursos');
        $response->assertOk();

        $courseData = collect($response->json('data'))->firstWhere('id', $course->id);
        $this->assertNotNull($courseData);
        $this->assertNotNull($courseData['docente']);
        $this->assertEquals($teacher->nombre, $courseData['docente']['nombre']);
        $this->assertEquals('2026', $courseData['gestion']);
    }

    public function test_admin_can_bulk_import_students(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();
        $course = Course::firstOrFail();

        // 1. Bulk import vía JSON
        $response = $this->actingAs($admin)->postJson('/api/v1/students/bulk', [
            'id_curso'    => $course->id,
            'estudiantes' => [
                ['nombre' => 'Valentina Ríos', 'fecha_nacimiento' => '2020-02-14'],
                ['nombre' => 'Lucas Méndez', 'fecha_nacimiento' => '2020-07-21'],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertEquals(2, $response->json('total_importados'));
        $this->assertDatabaseHas('students', ['nombre' => 'Valentina Ríos', 'id_curso' => $course->id]);
        $this->assertDatabaseHas('students', ['nombre' => 'Lucas Méndez', 'id_curso' => $course->id]);

        // 2. Bulk import vía archivo CSV simulado
        $csvContent = "Nombre,Apellido,Fecha_Nacimiento\nJoaquin,Flores Pinto,2020-04-10\nCamila,Torrico Paz,15/09/2020\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('alumnos.csv', $csvContent);

        $csvResponse = $this->actingAs($admin)->post('/api/v1/students/bulk', [
            'id_curso' => $course->id,
            'archivo'  => $file,
        ]);

        $csvResponse->assertStatus(201);
        $this->assertEquals(2, $csvResponse->json('total_importados'));
        $this->assertDatabaseHas('students', ['nombre' => 'Joaquin Flores Pinto', 'id_curso' => $course->id]);
        $this->assertDatabaseHas('students', ['nombre' => 'Camila Torrico Paz', 'id_curso' => $course->id]);

        // 3. Prueba con 4 columnas (con "Curso asignado" y nota al pie)
        $userCsv = "Nombre,Apellido,Curso asignado,Fecha de nacimiento\nMateo,Rojas Vaca,Kinder A (Nivel Inicial),2020-03-12\nValentina,Gutiérrez Suárez,Kinder A (Nivel Inicial),2020-07-24\nSantiago,Mendoza Arce,Kinder A (Nivel Inicial),2020-10-05\nCamila,Flores Justiniano,Kinder A (Nivel Inicial),2021-01-18\nThiago,Paz Antelo,Kinder A (Nivel Inicial),2020-05-30\n,,,\nDatos ficticios de prueba para cargar en GraphiLearn AI (no corresponden a niños reales).,,,\n";
        $userFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('alumnos_kinder.csv', $userCsv);

        $userCsvResponse = $this->actingAs($admin)->post('/api/v1/students/bulk', [
            'id_curso' => $course->id,
            'archivo'  => $userFile,
        ]);

        $userCsvResponse->assertStatus(201);
        $this->assertEquals(5, $userCsvResponse->json('total_importados'));
        $this->assertDatabaseHas('students', ['nombre' => 'Mateo Rojas Vaca', 'id_curso' => $course->id]);
        $this->assertDatabaseHas('students', ['nombre' => 'Thiago Paz Antelo', 'id_curso' => $course->id]);
    }

    public function test_admin_can_access_dashboard_with_institutional_metrics_and_alerts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();

        $response = $this->actingAs($admin)->getJson('/api/v1/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'rol',
                'stats' => [
                    'total_cursos',
                    'total_estudiantes',
                    'total_docentes',
                    'total_valoraciones',
                    'conteos' => ['S', 'ED', 'NA'],
                    'porcentajes' => ['S', 'ED', 'NA'],
                    'total_alertas',
                ],
                'alertas',
                'cursos',
            ]);
    }

    public function test_admin_can_access_reports_and_student_sheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('rol', 'administrador')->firstOrFail();
        $course = Course::firstOrFail();
        $student = Student::where('id_curso', $course->id)->firstOrFail();

        // Acceso al reporte del curso
        $reportResponse = $this->actingAs($admin)->getJson("/api/v1/informes/curso/{$course->id}?trimestre=1");
        $reportResponse->assertOk()
            ->assertJsonPath('data.curso_id', $course->id)
            ->assertJsonPath('data.trimestre', 1);

        // Acceso a la ficha pedagógica del estudiante
        $sheetResponse = $this->actingAs($admin)->getJson("/api/v1/estudiantes/{$student->id}/ficha");
        $sheetResponse->assertOk()
            ->assertJsonPath('data.estudiante.id', $student->id);
    }
}
