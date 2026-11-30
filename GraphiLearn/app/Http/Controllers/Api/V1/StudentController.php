<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Requests\Student\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    /**
     * Listado paginado de estudiantes con filtro de visibilidad por rol.
     *
     * GET /api/v1/students
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Student::class);

        $user = $request->user();
        $query = Student::query()->with('curso')
            ->whereIn('id_curso', $user->cursosAccesibles()->select('id'));

        if ($user->esAdministrador() && $request->boolean('include_inactive')) {
            $query->withTrashed();
        }

        if ($request->filled('id_curso')) {
            $query->where('id_curso', $request->query('id_curso'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where('nombre', 'like', "%{$search}%");
        }

        $perPage = min((int) $request->query('per_page', 15), 50);
        $students = $query->latest()->paginate($perPage);

        return StudentResource::collection($students);
    }

    /**
     * Registrar un nuevo estudiante.
     *
     * POST /api/v1/students
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        Gate::authorize('create', Student::class);

        $user = $request->user();
        $course = Course::findOrFail($request->validated('id_curso'));

        if (! $course->active || ! $user->puedeAccederAlCurso($course)) {
            return response()->json([
                'message' => 'No tiene permisos para asignar estudiantes a este curso.',
            ], 403);
        }

        // Si es docente, solo puede agregar estudiantes a sus propios cursos
        if ($user->esDocente() && (int) $course->id_docente !== (int) $user->id) {
            return response()->json([
                'message' => 'No tiene permisos para asignar estudiantes a este curso.',
            ], 403);
        }

        // Si es administrador, solo puede agregar en su institución
        if ($user->esAdministrador() && $user->institution_id && (int) $course->institution_id !== (int) $user->institution_id) {
            return response()->json([
                'message' => 'El curso no pertenece a su institución.',
            ], 403);
        }

        $student = Student::create($request->validated());
        $student->load('curso');

        return response()->json([
            'message' => 'Estudiante registrado exitosamente.',
            'data'    => new StudentResource($student),
        ], 201);
    }

    /**
     * Consultar detalle de un estudiante.
     *
     * GET /api/v1/students/{student}
     */
    public function show(Student $student): JsonResponse
    {
        $student->load('curso');
        Gate::authorize('view', $student);

        return response()->json([
            'data' => new StudentResource($student),
        ]);
    }

    /**
     * Actualizar datos del estudiante.
     *
     * PUT/PATCH /api/v1/students/{student}
     */
    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $student->load('curso');
        Gate::authorize('update', $student);

        if ($request->validated('id_curso')) {
            $targetCourse = Course::findOrFail($request->validated('id_curso'));
            if (! $targetCourse->active || ! $request->user()->puedeAccederAlCurso($targetCourse)) {
                return response()->json([
                    'message' => 'No tiene permisos para mover este estudiante al curso indicado.',
                ], 403);
            }
        }

        $student->update($request->validated());

        return response()->json([
            'message' => 'Estudiante actualizado exitosamente.',
            'data'    => new StudentResource($student->fresh(['curso'])),
        ]);
    }

    /**
     * Eliminar (soft delete) un estudiante.
     *
     * DELETE /api/v1/students/{student}
     */
    public function destroy(Student $student): JsonResponse
    {
        $student->load('curso');
        Gate::authorize('delete', $student);

        $student->delete();

        return response()->json([
            'message' => 'Estudiante eliminado exitosamente.',
        ]);
    }

    public function restore(Request $request, int $studentId): JsonResponse
    {
        $student = Student::withTrashed()->with('curso')->findOrFail($studentId);
        Gate::authorize('restore', $student);
        $student->restore();

        return response()->json([
            'message' => 'Inscripción reactivada exitosamente.',
            'data' => new StudentResource($student->fresh('curso')),
        ]);
    }

    /**
     * Importación masiva de estudiantes para un curso (vía CSV, XLSX o JSON).
     *
     * POST /api/v1/students/bulk
     */
    public function bulkStore(Request $request): JsonResponse
    {
        Gate::authorize('create', Student::class);

        try {
            $user = $request->user();
            $courseId = $request->input('id_curso');
            abort_unless($courseId, 422, 'El curso es obligatorio.');

            $course = Course::findOrFail($courseId);
            if (! $course->active || ! $user->puedeAccederAlCurso($course)) {
                return response()->json(['message' => 'No tiene permisos para asignar estudiantes a este curso.'], 403);
            }

            if ($user->esDocente() && (int) $course->id_docente !== (int) $user->id) {
                return response()->json(['message' => 'No tiene permisos para asignar estudiantes a este curso.'], 403);
            }

            $studentsToInsert = [];

            if ($request->hasFile('archivo')) {
                $file = $request->file('archivo');
                $ext = strtolower($file->getClientOriginalExtension());
                $path = $file->getRealPath();

                $rows = [];
                if ($ext === 'xlsx' || $ext === 'xls') {
                    $rows = $this->parseXlsxFile($path);
                }

                // Si no se extrajeron filas de XLSX o el archivo es CSV/texto plano
                if (empty($rows)) {
                    $content = @file_get_contents($path);
                    if ($content !== false) {
                        // Eliminar BOM UTF-8 si existe
                        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
                        $lines = preg_split('/\r\n|\r|\n/', $content);
                        foreach ($lines as $line) {
                            if (trim($line) === '') {
                                continue;
                            }
                            $delimiter = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
                            $rows[] = str_getcsv($line, $delimiter);
                        }
                    }
                }

                $nameCol = 0;
                $lastNameCol = 1;
                $dateCol = null;

                // Detectar cabecera y posiciones de columnas dinámicamente
                if (! empty($rows) && preg_match('/nombre|alumno|estudiante/i', implode(' ', $rows[0]))) {
                    $header = array_map(fn ($x) => strtolower(trim((string) $x)), $rows[0]);
                    array_shift($rows);

                    foreach ($header as $idx => $colName) {
                        if (str_contains($colName, 'nacimiento') || str_contains($colName, 'fecha')) {
                            $dateCol = $idx;
                        } elseif (str_contains($colName, 'apellido')) {
                            $lastNameCol = $idx;
                        } elseif (str_contains($colName, 'nombre') && ! str_contains($colName, 'curso')) {
                            $nameCol = $idx;
                        }
                    }
                }

                foreach ($rows as $row) {
                    if (empty($row) || empty(trim($row[0] ?? ''))) {
                        continue;
                    }

                    // Ignorar notas al pie como "Datos ficticios...", notas informativas o totales
                    $firstCell = trim($row[0]);
                    if (preg_match('/ficticio|nota|total|observaci|resumen/i', $firstCell) || mb_strlen($firstCell) > 80) {
                        continue;
                    }

                    $nombre = trim($row[$nameCol] ?? '');
                    if ($lastNameCol !== null && isset($row[$lastNameCol]) && ! empty(trim($row[$lastNameCol])) && $lastNameCol !== $nameCol) {
                        $nombre .= ' ' . trim($row[$lastNameCol]);
                    }

                    // Determinar columna de fecha
                    $rawDate = null;
                    if ($dateCol !== null && isset($row[$dateCol])) {
                        $rawDate = trim($row[$dateCol]);
                    } else {
                        // Buscar en reversa la primera celda con formato de fecha
                        for ($i = count($row) - 1; $i >= 0; $i--) {
                            $val = trim($row[$i]);
                            if (preg_match('/^\d{4}[\/\-]\d{1,2}[\/\-]\d{1,2}$|^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/', $val)) {
                                $rawDate = $val;
                                break;
                            }
                        }
                    }

                    if (empty($rawDate)) {
                        $rawDate = '2020-01-01';
                    }

                    $fechaNacimiento = $this->normalizeDate($rawDate);

                    $studentsToInsert[] = [
                        'nombre' => mb_substr($nombre, 0, 255),
                        'fecha_nacimiento' => $fechaNacimiento,
                        'id_curso' => $course->id,
                    ];
                }
            } elseif ($request->has('estudiantes') && is_array($request->input('estudiantes'))) {
                $data = $request->validate([
                    'id_curso' => ['required', 'integer', 'exists:courses,id'],
                    'estudiantes' => ['required', 'array', 'min:1'],
                    'estudiantes.*.nombre' => ['required', 'string', 'max:255'],
                    'estudiantes.*.fecha_nacimiento' => ['required', 'date', 'before:today'],
                ]);

                foreach ($data['estudiantes'] as $item) {
                    $studentsToInsert[] = [
                        'nombre' => trim($item['nombre']),
                        'fecha_nacimiento' => $this->normalizeDate($item['fecha_nacimiento']),
                        'id_curso' => $course->id,
                    ];
                }
            } else {
                return response()->json(['message' => 'Debe adjuntar un archivo (CSV o Excel) o una lista de estudiantes.'], 422);
            }

            if (empty($studentsToInsert)) {
                return response()->json(['message' => 'No se encontraron registros de estudiantes en el archivo. Revise el formato.'], 422);
            }

            $created = \Illuminate\Support\Facades\DB::transaction(function () use ($studentsToInsert) {
                $results = [];
                foreach ($studentsToInsert as $data) {
                    $results[] = Student::create($data);
                }
                return $results;
            });

            return response()->json([
                'message' => sprintf('Se importaron %d estudiantes exitosamente.', count($created)),
                'total_importados' => count($created),
                'data' => StudentResource::collection(collect($created)->each->load('curso')),
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Error al procesar la lista: ' . $e->getMessage(),
            ], 422);
        }
    }

    private function normalizeDate(string $rawDate): string
    {
        $rawDate = trim($rawDate);

        // Número serial de fecha de Excel (ej: 43966)
        if (is_numeric($rawDate) && (float) $rawDate > 30000 && (float) $rawDate < 60000) {
            $unixDate = ($rawDate - 25569) * 86400;
            return gmdate('Y-m-d', (int) $unixDate);
        }

        // Formato DD/MM/AAAA o DD-MM-AAAA
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $rawDate, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        // Formato AAAA-MM-DD
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $rawDate, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }

        $timestamp = strtotime($rawDate);
        if ($timestamp && $timestamp < time()) {
            return date('Y-m-d', $timestamp);
        }

        return '2020-01-01';
    }

    private function parseXlsxFile(string $path): array
    {
        if (! class_exists('\ZipArchive')) {
            return [];
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($stringsXml) {
            $xml = @simplexml_load_string($stringsXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    $sharedStrings[] = (string) ($si->t ?? $si->r?->t ?? '');
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $rows = [];
        if ($sheetXml) {
            $xml = @simplexml_load_string($sheetXml);
            if ($xml && isset($xml->sheetData->row)) {
                foreach ($xml->sheetData->row as $row) {
                    $cells = [];
                    foreach ($row->c as $c) {
                        $val = (string) $c->v;
                        if ((string) $c['t'] === 's' && isset($sharedStrings[(int) $val])) {
                            $val = $sharedStrings[(int) $val];
                        }
                        $cells[] = trim($val);
                    }
                    if (! empty(array_filter($cells, fn ($x) => $x !== ''))) {
                        $rows[] = $cells;
                    }
                }
            }
        }
        $zip->close();

        return $rows;
    }
}
