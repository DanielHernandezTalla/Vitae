<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Datos privados por usuario. Toda consulta del modelo se limita al usuario en sesión (global scope "user"),
 * también para el administrador, y al crear se asigna su user_id.
 *
 * Sin sesión (consola, scheduler, colas) el scope no regresa nada: un proceso que de verdad necesite
 * los datos de todos los usuarios lo pide explícito con withoutGlobalScope('user') o el scope deUsuario().
 */
trait BelongsToUser
{
    public static function bootBelongsToUser(): void
    {
        static::addGlobalScope('user', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('user_id'), auth()->id() ?? 0);
        });

        static::creating(function ($model) {
            if (empty($model->user_id)) {
                $model->user_id = auth()->id()
                    ?? throw new LogicException('No hay usuario en sesión para asignar el user_id de ' . static::class . '.');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Los registros de otro usuario, sin la sesión (siembra inicial, scheduler, comandos). */
    public function scopeDeUsuario(Builder $query, User|int $usuario): Builder
    {
        return $query->withoutGlobalScope('user')
            ->where($this->qualifyColumn('user_id'), $usuario instanceof User ? $usuario->getKey() : $usuario);
    }
}
