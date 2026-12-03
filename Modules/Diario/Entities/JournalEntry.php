<?php

namespace Modules\Diario\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Una entrada por día: ánimo de 1 a 5 y texto, ambos opcionales. El texto se guarda cifrado con APP_KEY. */
class JournalEntry extends Model
{
    use BelongsToUser;

    public const ANIMOS = [
        1 => ['Muy mal', '#C2483F'],
        2 => ['Mal', '#E08A4F'],
        3 => ['Regular', '#D9B84A'],
        4 => ['Bien', '#79B88E'],
        5 => ['Excelente', '#2F8A68'],
    ];

    protected $table = 'journal_entries';

    protected $fillable = ['date', 'mood', 'body'];

    protected $casts = [
        'date' => 'date',
        'mood' => 'integer',
        'body' => 'encrypted',
    ];
}
