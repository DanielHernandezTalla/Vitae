<?php

namespace Modules\Archivos\Services;

use InvalidArgumentException;
use Modules\Archivos\Contratos\Resolvedor;

/**
 * Tipos de vínculo que registra cada módulo en su ServiceProvider, p. ej.:
 *   app(TiposVinculo::class)->registrar('chat.mensaje', etiqueta: 'Chat', permiso: 'chat.index', resolvedor: ChatResolvedor::class);
 * - permiso: el de spatie que hace falta para ver cualquier archivo del tipo (sin acceso al módulo no se ve nada de él).
 * - resolvedor: dice qué registros puede ver cada usuario.
 * - oculto: tiene vínculo (no se purga) pero no aparece en el explorador (fotos de perfil, stickers).
 * - sensible: su texto no se indexa para la búsqueda dentro de documentos.
 */
class TiposVinculo
{
    /** @var array<string, array> */
    private array $tipos = [];

    /** @var array<string, Resolvedor> */
    private array $resolvedores = [];

    public function registrar(string $tipo, string $etiqueta, string $permiso, string $resolvedor, bool $oculto = false, bool $sensible = false): void
    {
        if (! is_subclass_of($resolvedor, Resolvedor::class)) {
            throw new InvalidArgumentException("El resolvedor de {$tipo} debe implementar " . Resolvedor::class . '.');
        }

        $this->tipos[$tipo] = compact('tipo', 'etiqueta', 'permiso', 'resolvedor', 'oculto', 'sensible');
    }

    public function existe(string $tipo): bool
    {
        return isset($this->tipos[$tipo]);
    }

    public function tipo(string $tipo): array
    {
        return $this->tipos[$tipo] ?? throw new InvalidArgumentException("El tipo de vínculo {$tipo} no está registrado.");
    }

    /** @return array<string, array> */
    public function todos(): array
    {
        return $this->tipos;
    }

    public function resolvedor(string $tipo): Resolvedor
    {
        return $this->resolvedores[$tipo] ??= app($this->tipo($tipo)['resolvedor']);
    }
}
