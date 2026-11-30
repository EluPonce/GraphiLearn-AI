<?php

namespace App\Policies;

use App\Models\Exercise;
use App\Models\User;

class ExercisePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esDocente() || $user->esDireccion();
    }

    public function view(User $user, Exercise $exercise): bool
    {
        return $user->esAdministrador() || (($user->esDocente() || $user->esDireccion()) && $exercise->activo);
    }

    /**
     * Docente y administrador pueden crear ejercicios.
     */
    public function create(User $user): bool
    {
        return $user->esAdministrador() || $user->esDocente();
    }

    /**
     * Docente y administrador pueden editar ejercicios.
     */
    public function update(User $user, Exercise $exercise): bool
    {
        return $user->esAdministrador() || $user->esDocente();
    }

    /**
     * Solo el administrador puede desactivar ejercicios.
     */
    public function delete(User $user, Exercise $exercise): bool
    {
        return $user->esAdministrador();
    }
}
