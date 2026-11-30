<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeacherController extends Controller
{
    private function admin(Request $request): int
    {
        abort_unless($request->user()->esAdministrador(), 403);
        $institutionId = $request->user()->institution_id ?? Institution::first()?->id ?? 1;

        return (int) $institutionId;
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $institutionId = $this->admin($request);
        $docentes = User::where('institution_id', $institutionId)
            ->where('rol', 'docente')
            ->latest()
            ->get();

        return UserResource::collection($docentes);
    }

    public function store(Request $request): JsonResponse
    {
        $institutionId = $this->admin($request);
        $data = $request->validate([
            'nombre'   => ['required', 'string', 'max:255'],
            'correo'   => ['required', 'email', 'max:255', 'unique:users,correo'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $teacher = User::create([
            'nombre'         => $data['nombre'],
            'correo'         => $data['correo'],
            'password'       => $data['password'],
            'institution_id' => $institutionId,
            'rol'            => 'docente',
            'active'         => true,
        ]);

        return response()->json(['data' => new UserResource($teacher)], 201);
    }

    public function show(Request $request, User $docente): JsonResponse
    {
        $institutionId = $this->admin($request);
        abort_unless($docente->esDocente() && (int) $docente->institution_id === $institutionId, 404);

        return response()->json(['data' => new UserResource($docente)]);
    }

    public function update(Request $request, User $docente): JsonResponse
    {
        $this->show($request, $docente);
        $data = $request->validate([
            'nombre'   => ['sometimes', 'required', 'string', 'max:255'],
            'correo'   => ['sometimes', 'required', 'email', 'max:255', 'unique:users,correo,' . $docente->id],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'active'   => ['sometimes', 'boolean'],
        ]);

        $docente->update($data);

        return response()->json(['data' => new UserResource($docente->fresh())]);
    }

    public function destroy(Request $request, User $docente): JsonResponse
    {
        $this->show($request, $docente);
        $docente->update(['active' => false]);

        return response()->json(['message' => 'Docente desactivado.']);
    }
}
