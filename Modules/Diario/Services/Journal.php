<?php

namespace Modules\Diario\Services;

use App\Services\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Diario\Entities\JournalEntry;

/**
 * Reglas del diario: una entrada por día (ánimo 1–5 y texto, ambos opcionales), nunca un día futuro, y si se borran
 * el texto y el ánimo la entrada desaparece. El texto va cifrado (cast encrypted del modelo).
 */
class Journal
{
    public const TIRA = 28;

    public const EXTRACTO = 120;

    public function __construct(private readonly UserClock $reloj) {}

    public function reloj(): UserClock
    {
        return $this->reloj;
    }

    public function entrada(CarbonImmutable $dia): ?JournalEntry
    {
        return JournalEntry::where('date', $dia->toDateString())->first();
    }

    /**
     * Guarda solo lo que viene (mood y/o body). Si al final no queda ni texto ni ánimo, borra la entrada.
     *
     * @param  array{mood?: int|null, body?: string|null}  $cambios
     */
    public function guardar(CarbonImmutable $dia, array $cambios): ?JournalEntry
    {
        if ($this->reloj->isFuture($dia)) {
            throw ValidationException::withMessages(['date' => 'Ese día todavía no llega.']);
        }

        $entrada = $this->entrada($dia) ?? new JournalEntry(['date' => $dia->toDateString()]);
        if (array_key_exists('mood', $cambios)) {
            $entrada->mood = $cambios['mood'] ?: null;
        }
        if (array_key_exists('body', $cambios)) {
            $texto = $cambios['body'] ?? '';
            $entrada->body = trim($texto) === '' ? null : rtrim($texto);
        }

        if ($entrada->mood === null && $entrada->body === null) {
            if ($entrada->exists) {
                $entrada->delete();
            }

            return null;
        }

        $entrada->save();

        return $entrada;
    }

    /** Ánimo de los últimos 28 días (hasta $hasta): [{fecha, mood, escrita}] del más viejo al más nuevo. */
    public function tira(?CarbonImmutable $hasta = null): array
    {
        $hasta ??= $this->reloj->today();
        $desde = $hasta->subDays(self::TIRA - 1);
        $entradas = JournalEntry::whereBetween('date', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['date', 'mood', 'body'])
            ->keyBy(fn ($e) => $e->date->toDateString());

        $tira = [];
        for ($d = $desde; $d->lessThanOrEqualTo($hasta); $d = $d->addDay()) {
            $e = $entradas->get($d->toDateString());
            $tira[] = [
                'fecha' => $d->toDateString(),
                'numero' => $d->day,
                'inicial' => ['L', 'M', 'M', 'J', 'V', 'S', 'D'][$d->dayOfWeekIso - 1],
                'mood' => $e?->mood,
                'escrita' => (bool) $e?->body,
            ];
        }

        return $tira;
    }

    /** Entradas anteriores, de la más nueva a la más vieja, con extracto de 120 caracteres. */
    public function lista(int $cuantas = 20, ?string $antesDe = null): array
    {
        return JournalEntry::when($antesDe, fn ($q) => $q->where('date', '<', $antesDe))
            ->orderByDesc('date')
            ->limit($cuantas)
            ->get()
            ->map(fn (JournalEntry $e) => [
                'fecha' => $e->date->toDateString(),
                'titulo' => ucfirst($e->date->locale('es_MX')->isoFormat('dddd D [de] MMMM [de] YYYY')),
                'mood' => $e->mood,
                'extracto' => $e->body ? Str::limit(preg_replace('/\s+/u', ' ', $e->body), self::EXTRACTO) : '',
            ])->all();
    }

    public function json(?JournalEntry $e, CarbonImmutable $dia): array
    {
        return [
            'fecha' => $dia->toDateString(),
            'mood' => $e?->mood,
            'body' => $e?->body ?? '',
            'guardada' => $e?->updated_at?->toIso8601String(),
        ];
    }
}
