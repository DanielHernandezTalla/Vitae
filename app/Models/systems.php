<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class systems extends Model
{
    use HasFactory;

    protected $table = 'systems';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name',
        'db_name'
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'systems_has_roles', 'system_id', 'role_id');
    }
}
