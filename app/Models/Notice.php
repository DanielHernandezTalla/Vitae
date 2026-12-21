<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Un aviso del centro de avisos (campana de Hoy). Uno por tipo y día; también se manda como push. */
class Notice extends Model
{
    use BelongsToUser;

    public const TIPOS = [
        'pagos' => 'Pagos de tarjeta',
        'fijos' => 'Gastos fijos',
        'tareas' => 'Pendientes de hoy',
        'rutina' => 'Rutina',
        'prueba' => 'Prueba',
    ];

    protected $table = 'notices';

    protected $fillable = ['user_id', 'kind', 'title', 'body', 'url', 'day', 'read_at'];

    protected $casts = ['day' => 'immutable_date', 'read_at' => 'datetime'];
}
