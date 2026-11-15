<?php

namespace Modules\Core\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoryTypePermission extends Model
{
    use HasFactory;

    protected $table = 'category_type_permissions';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
        'route_name',
    ];

    public function typePermissions(): HasMany
    {
        return $this->hasMany(TypePermission::class, 'category_type_permissions_id', 'id');
    }
}
