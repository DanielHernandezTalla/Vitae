<?php

namespace Modules\Archivos\Contratos;

/**
 * Lo implementa cada módulo para decir qué registros suyos puede ver un usuario. Archivos nunca lee las tablas de los
 * módulos: solo pregunta por aquí. Responde por lotes para que los listados no hagan una consulta por archivo.
 */
interface Resolvedor
{
    /**
     * De $registroIds, los que el usuario puede ver.
     *
     * @param  array<int, string>  $registroIds
     * @return array<int, string>
     */
    public function visibles(int $userId, array $registroIds): array;
}
