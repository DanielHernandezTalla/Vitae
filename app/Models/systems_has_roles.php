<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class systems_has_roles extends Model
{
    use HasFactory;

    protected $table = 'systems_has_roles';
    public $timestamps = false;

    protected $fillable = [
        'system_id',
        'role_id',
        'serie_filial'
    ];

    // public function roles()
    // {
    //     return $this->belongsTo(Permission::class, 'id', 'type_permissions_id');
    // }
}
