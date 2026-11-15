<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class systems_has_users extends Model
{
    use HasFactory;

    protected $table = 'systems_has_users';
    public $timestamps = false;

    protected $fillable = [
        'system_id',
        'user_id',
        'serie_filial'
    ];
}
