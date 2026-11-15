<?php

namespace Modules\Archivos\Contratos;

use Illuminate\Http\UploadedFile;
use Modules\Archivos\Entities\Archivo;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;
use Modules\Archivos\Entities\Vinculo;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lo único que los demás módulos usan de Archivos (lo implementa ArchivosService). Si el módulo se separa a otro
 * servidor, se implementa este mismo contrato con llamadas a su API y los módulos no cambian.
 */
interface Archivos
{
    /** Sube un archivo y crea su elemento. $modulo = módulo dueño (CHAT...); null = archivo personal del explorador. */
    public function subir(UploadedFile $archivo, int $userId, ?string $modulo = null, ?Carpeta $carpeta = null): Elemento;

    /**
     * Nueva versión de un elemento: la actual pasa a las anteriores (se guardan las últimas config('archivos.versiones')).
     * Para un archivo de módulo, solo la llama el módulo dueño.
     */
    public function nuevaVersion(Elemento $elemento, UploadedFile $archivo, int $userId): Elemento;

    /** Elemento para un contenido ya guardado (p. ej. la foto de perfil de GSK) */
    public function crearElemento(Archivo $archivo, string $nombre, int $userId, ?string $modulo = null, ?Carpeta $carpeta = null): Elemento;

    /** Liga el elemento a un registro de un módulo (p. ej. chat.mensaje / 1520, contexto = la conversación) */
    public function vincular(Elemento $elemento, string $tipo, string $registroId, int $userId, ?string $contextoId = null, ?string $etiqueta = null): Vinculo;

    /** El módulo borró su registro: sus vínculos dejan de dar acceso. Devuelve cuántos se quitaron. */
    public function desvincular(string $tipo, string $registroId, int $userId): int;

    /**
     * Elementos ligados hoy a un registro (p. ej. los archivos de una asignación de inventario).
     *
     * @return \Illuminate\Support\Collection<int, Elemento>
     */
    public function elementosDe(string $tipo, string $registroId): \Illuminate\Support\Collection;

    /** Por id o uuid. 404 si no existe. */
    public function elemento(int|string $id): Elemento;

    /** ver, editar, administrar o null si no lo puede ver */
    public function nivel(int $userId, Elemento $elemento): ?string;

    public function puedeVer(int $userId, Elemento $elemento): bool;

    /**
     * Anota en el registro de actividad (p. ej. el chat, cuando alguien descarga un adjunto). Acciones en
     * Entities\Actividad::ACCIONES; $modulo = el módulo desde donde se hizo (CHAT).
     */
    public function registrarActividad(Elemento $elemento, string $accion, int $userId, ?string $modulo = null, ?string $detalle = null): void;

    /**
     * Respuesta HTTP con el contenido y el nombre del elemento. No valida permisos: quien la llama ya lo hizo
     * (el módulo con sus reglas, el explorador con puedeVer).
     */
    public function servir(Elemento $elemento, bool $enLinea = false, bool $miniatura = false): StreamedResponse;
}
