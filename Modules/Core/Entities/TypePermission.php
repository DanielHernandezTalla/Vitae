<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Permission;

class TypePermission extends Model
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
        'target'
    ];

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'type_permissions_id', 'id');
    }
}
