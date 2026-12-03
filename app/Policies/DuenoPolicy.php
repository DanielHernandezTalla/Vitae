<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy de los modelos privados con user_id (pasos de rutina, Mi semana, diario, finanzas): solo su dueño los ve,
 * edita o borra. BelongsToUser ya impide encontrar los de otros (404); esta es la segunda capa para cualquier camino
 * que llegue con el modelo ya cargado. Se registra por modelo en el ServiceProvider de cada módulo.
 */
class DuenoPolicy
{
    public function view(User $usuario, Model $modelo): bool
    {
        return (int) $modelo->getAttribute('user_id') === (int) $usuario->id;
    }

    public function update(User $usuario, Model $modelo): bool
    {
        return $this->view($usuario, $modelo);
    }

    public function delete(User $usuario, Model $modelo): bool
    {
        return $this->view($usuario, $modelo);
    }
}
