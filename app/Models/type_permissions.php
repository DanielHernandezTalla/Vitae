<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;

class type_permissions extends Model
{
    use HasFactory;

    protected $table = 'type_permissions';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'category_type_permissions_id',
        'name',
        'title',
        'description',
        'route_name',
        'icon',
        'is_link',
        'color',
        'orden',
        'target',
    ];

    public function permissions()
    {
        return $this->belongsTo(Permission::class, 'id', 'type_permissions_id');
    }
}
