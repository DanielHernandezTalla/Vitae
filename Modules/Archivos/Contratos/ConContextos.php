<?php

namespace Modules\Archivos\Contratos;

/**
 * Para los tipos cuyos registros se agrupan (los mensajes del chat, por conversación): en el explorador, "Por origen"
 * muestra primero los grupos como carpetas y dentro sus archivos. El contexto de cada vínculo es vinculos.contexto_id.
 */
interface ConContextos
{
    /**
     * Grupos donde participa el usuario, con el nombre que él ve (p. ej. el nombre del grupo o de la otra persona).
     *
     * @return array<string, string> contexto_id => nombre
     */
    public function contextos(int $userId): array;
}
