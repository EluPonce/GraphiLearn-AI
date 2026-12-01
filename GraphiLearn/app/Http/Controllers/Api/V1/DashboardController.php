<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\FotoEjercicio;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $coursesQuery = $user->cursosAccesibles()->with(['docente:id,nombre,correo']);

        $courses = $coursesQuery->withCount('estudiantes')->get();
        $courseIds = $courses->pluck('id');
        $studentIds = Student::whereIn('id_curso', $courseIds)->pluck('id');
        $totalStudents = $studentIds->count();

        // Conteo de docentes de la institución
        $totalDocentes = ($user->esAdministrador() || $user->esDireccion())
            ? User::where('rol', 'docente')
                ->when($user->institution_id, fn ($q) => $q->where('institution_id', $user->institution_id))
                ->count()
            : 1;

        $photos = FotoEjercicio::whereIn('id_estudiante', $studentIds);
        $totalFotos = (clone $photos)->whereNotNull('ruta_imagen')->count();
        $totalValoradas = (clone $photos)->where('estado', 'valorado')->count();

        $countS = (clone $photos)->where('valoracion', 'S')->count();
        $countED = (clone $photos)->where('valoracion', 'ED')->count();
        $countNA = (clone $photos)->where('valoracion', 'NA')->count();

        $totalConValoracion = $countS + $countED + $countNA;
        $pctS = $totalConValoracion > 0 ? round(($countS / $totalConValoracion) * 100, 1) : 0;
        $pctED = $totalConValoracion > 0 ? round(($countED / $totalConValoracion) * 100, 1) : 0;
        $pctNA = $totalConValoracion > 0 ? round(($countNA / $totalConValoracion) * 100, 1) : 0;

        // Estudiantes con Alertas Tempranas (que tienen al menos 1 'NA' en sus ejercicios)
        $naCounts = FotoEjercicio::whereIn('id_estudiante', $studentIds)
            ->where('valoracion', 'NA')
            ->select('id_estudiante', DB::raw('count(*) as count_na'))
            ->groupBy('id_estudiante')
            ->pluck('count_na', 'id_estudiante');

        $studentsWithNA = Student::whereIn('id', $naCounts->keys())
            ->with(['curso.docente:id,nombre'])
            ->get();

        $alertas = $studentsWithNA->map(function (Student $student) use ($naCounts) {
            $count = (int) ($naCounts[$student->id] ?? 0);
            return [
                'id' => $student->id,
                'nombre' => $student->nombre,
                'curso_id' => $student->id_curso,
                'curso' => $student->curso?->nombre ?? 'Sin curso asignado',
                'nivel' => $student->curso?->nivel,
                'docente' => $student->curso?->docente?->nombre ?? 'Docente no asignado',
                'cantidad_na' => $count,
                'prioridad' => $count >= 2 ? 'alta' : 'media', // 2 o más NA requiere intervención prioritaria
            ];
        })->sortByDesc('cantidad_na')->values();

        // Resumen estructurado por curso
        $cursosResumen = $courses->map(function (Course $course) {
            $evaluation = $course->evaluaciones()->orderByDesc('trimestre')->first();
            $totalEst = (int) $course->estudiantes_count;
            $ratedPhotos = $evaluation ? $evaluation->fotos()->where('estado', 'valorado')->count() : 0;
            $allSlots = max(1, $totalEst * 4);
            $complete = $evaluation ? $evaluation->fotos()->select('id_estudiante')->where('estado', 'valorado')
                ->groupBy('id_estudiante')->havingRaw('COUNT(DISTINCT id_ejercicio) = 4')->count() : 0;

            return [
                'id' => $course->id,
                'nombre' => $course->nombre,
                'nivel' => $course->nivel,
                'gestion' => $course->gestion,
                'docente' => $course->docente?->nombre ?? 'Docente sin asignar',
                'docente_correo' => $course->docente?->correo ?? '',
                'total_estudiantes' => $totalEst,
                'estudiantes_completos' => $complete,
                'progreso_porcentaje' => round(100 * $ratedPhotos / $allSlots, 1),
                'trimestre_actual' => $evaluation?->trimestre ?? 1,
                'conteo_s' => $evaluation?->fotos()->where('valoracion', 'S')->count() ?? 0,
                'conteo_ed' => $evaluation?->fotos()->where('valoracion', 'ED')->count() ?? 0,
                'conteo_na' => $evaluation?->fotos()->where('valoracion', 'NA')->count() ?? 0,
            ];
        });

        return response()->json([
            'rol' => $user->rol,
            'stats' => [
                'total_cursos' => $courseIds->count(),
                'total_estudiantes' => $totalStudents,
                'total_docentes' => $totalDocentes,
                'total_fotos' => $totalFotos,
                'total_valoraciones' => $totalValoradas,
                // Claves compatibles con vistas anteriores
                'cursos' => $courseIds->count(),
                'estudiantes' => $totalStudents,
                'fotos' => $totalFotos,
                'valoraciones' => $totalValoradas,
                'evaluaciones_realizadas' => $totalValoradas,
                // Semáforo institucional
                'conteos' => [
                    'S' => $countS,
                    'ED' => $countED,
                    'NA' => $countNA,
                ],
                'porcentajes' => [
                    'S' => $pctS,
                    'ED' => $pctED,
                    'NA' => $pctNA,
                ],
                'total_alertas' => $alertas->count(),
                'total_alertas_altas' => $alertas->where('prioridad', 'alta')->count(),
            ],
            'alertas' => $alertas,
            'cursos' => $cursosResumen,
        ]);
    }
}
