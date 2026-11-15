<?php

namespace Modules\Notas\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un usuario ve una nota: como dueño, o porque se la compartieron (ver / editar). Fijada, archivada y orden son de
 * cada usuario.
 */
class Acceso extends Model
{
    protected $connection = 'NOTAS';

    protected $table = 'accesos';

    const CREATED_AT = 'creado_at';

    const UPDATED_AT = null;

    public const DUENO = 'dueno';

    public const EDITAR = 'editar';

    public const VER = 'ver';

    protected $fillable = ['nota_id', 'usuario_id', 'nivel', 'fijada', 'archivada', 'orden', 'otorgado_por', 'carpeta_id'];

    protected $casts = [
        'carpeta_id' => 'integer',
        'id' => 'integer',
        'nota_id' => 'integer',
        'usuario_id' => 'integer',
        'otorgado_por' => 'integer',
        'orden' => 'integer',
        'fijada' => 'boolean',
        'archivada' => 'boolean',
    ];

    public function nota(): BelongsTo
    {
        return $this->belongsTo(Nota::class);
    }

    public function puedeEditar(): bool
    {
        return $this->nivel !== self::VER;
    }
}
