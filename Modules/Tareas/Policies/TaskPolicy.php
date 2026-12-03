<?php

namespace Modules\Tareas\Policies;

use App\Models\User;
use Modules\Tareas\Entities\Task;

/**
 * Una tarea solo la toca su dueño. BelongsToUser ya impide encontrar tareas de otros (404); esto es la segunda capa
 * para cualquier camino que llegue con el modelo ya cargado.
 */
class TaskPolicy
{
    public function update(User $usuario, Task $tarea): bool
    {
        return (int) $tarea->user_id === (int) $usuario->id;
    }

    public function delete(User $usuario, Task $tarea): bool
    {
        return $this->update($usuario, $tarea);
    }

    public function restore(User $usuario, Task $tarea): bool
    {
        return $this->update($usuario, $tarea);
    }
}
