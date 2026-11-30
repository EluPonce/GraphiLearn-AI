<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador() || $user->esDocente() || $user->esDireccion();
    }

    public function view(User $user, Course $course): bool
    {
        return $user->esAdministrador() || $user->puedeAccederAlCurso($course);
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, Course $course): bool
    {
        return $user->esAdministrador();
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->esAdministrador();
    }
}
