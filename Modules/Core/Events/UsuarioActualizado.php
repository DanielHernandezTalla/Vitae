<?php

namespace Modules\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se creó, editó, desactivó o reactivó un usuario de GSK, o cambió su foto de perfil. Los módulos que guardan una copia de los usuarios
 * (p. ej. el chat) la actualizan con este aviso, sin consultar las tablas del Core.
 */
class UsuarioActualizado
{
    use Dispatchable;

    public function __construct(public int $userId)
    {
    }
}
