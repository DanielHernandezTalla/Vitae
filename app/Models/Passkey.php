<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Llave de acceso (passkey) de un celular o equipo: "Entrar con huella". Ver App\Services\LlavesDeAcceso. */
class Passkey extends Model
{
    use BelongsToUser;

    protected $table = 'user_passkeys';

    protected $fillable = ['name', 'credential_id', 'public_key', 'sign_count', 'last_used_at'];

    protected $hidden = ['public_key'];

    protected function casts(): array
    {
        return ['sign_count' => 'integer', 'last_used_at' => 'datetime'];
    }
}
