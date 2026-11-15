<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class category_type_permissions extends Model
{
    use HasFactory;

    protected $table = 'category_type_permissions';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
        'route_name',
        'modulo_id',
        'icono',
        'color',
        'orden',
    ];

    public function type_permissions()
    {
        return $this->belongsTo(type_permissions::class, 'id', 'category_type_permissions_id');
    }
}
