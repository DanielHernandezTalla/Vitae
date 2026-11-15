<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class type_users extends Model
{
    use HasFactory;

    protected $table = 'type_users';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'name'
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'type_user_id', 'id');
    }
}
