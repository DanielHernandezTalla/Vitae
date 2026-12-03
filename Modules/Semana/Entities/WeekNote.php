<?php

namespace Modules\Semana\Entities;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

/** Nota de la semana tipo ("Noches de visita", "Cocina"): una línea por punto. */
class WeekNote extends Model
{
    use BelongsToUser;

    protected $table = 'week_notes';

    protected $fillable = ['title', 'body', 'position'];

    protected $casts = ['position' => 'integer'];

    /** @return list<string> */
    public function lines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->body))));
    }
}
