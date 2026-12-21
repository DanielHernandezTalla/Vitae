<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Un celular o navegador con las notificaciones activadas (Web Push). */
class PushSubscription extends Model
{
    use BelongsToUser;

    protected $table = 'push_subscriptions';

    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'device', 'last_used_at'];

    protected $hidden = ['endpoint', 'p256dh', 'auth'];

    protected $casts = ['last_used_at' => 'datetime'];
}
