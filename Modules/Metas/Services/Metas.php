<?php

namespace Modules\Metas\Services;

use App\Services\UserClock;
use App\Support\Dinero;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Modules\Finanzas\Entities\AccountPocket;
use Modules\Metas\Entities\Goal;
use Modules\Rutina\Entities\Habit;
use Modules\Rutina\Entities\HabitLog;

/**
 * Metas (fase R5): el avance de cada meta según cómo se mide (a mano, por pasos, con un apartado o con un paso de la
 * rutina), la forma JSON para las pantallas y las opciones para ligarla. Un apartado o un paso de la rutina solo se
 * leen si el usuario tiene el permiso de Finanzas o de Rutina.
 */
class Metas
{
    public function __construct(private readonly UserClock $reloj) {}

    /** ['actual', 'meta', 'pct' (0–100, entero hacia abajo), 'texto'] */
    public function avance(Goal $meta): array
    {
        [$actual, $total, $texto] = match ($meta->kind) {
            'count' => [$meta->progress, (int) $meta->target, 'La avanzas a mano: '.$meta->progress.' de '.$meta->target],
            'steps' => $this->porPasos($meta),
            'pocket' => $this->porApartado($meta),
            'habit' => $this->porRutina($meta),
        };
        $pct = $total > 0 ? (int) min(100, intdiv(min($actual, $total) * 100, $total)) : 0;

        return ['actual' => $actual, 'meta' => $total, 'pct' => $pct, 'texto' => $texto];
    }

    /** Metas en curso y logradas, en el orden del usuario. */
    public function lista(): array
    {
        $metas = Goal::with('steps')->orderBy('position')->orderBy('id')->get()->map(fn (Goal $m) => $this->json($m));

        return [
            'enCurso' => $metas->where('logrado', false)->values()->all(),
            'logradas' => $metas->where('logrado', true)->values()->all(),
        ];
    }

    public function json(Goal $meta): array
    {
        $avance = $this->avance($meta);
        $logrado = $avance['meta'] > 0 && $avance['actual'] >= $avance['meta'];
        $hoy = $this->reloj->today();

        return [
            'id' => $meta->id,
            'nombre' => $meta->name,
            'icono' => $meta->icon,
            'tipo' => $meta->kind,
            'pct' => $avance['pct'],
            'actual' => $avance['actual'],
            'meta' => $avance['meta'],
            'sub' => $avance['texto'],
            'logrado' => $logrado,
            'fecha' => $meta->due_on ? $this->fecha($meta->due_on, $hoy, $logrado) : null,
            'atrasada' => ! $logrado && $meta->due_on && $meta->due_on->endOfMonth()->lt($hoy),
            'url' => route('metas.show', $meta),
            'pasos' => $meta->steps->map(fn ($p) => ['id' => $p->id, 'titulo' => $p->title, 'hecho' => $p->done_at !== null])->all(),
            'editar' => [
                'id' => $meta->id,
                'name' => $meta->name,
                'icon' => $meta->icon,
                'kind' => $meta->kind,
                'target' => $meta->target,
                'amount' => $meta->target_cents ? Dinero::aTexto($meta->target_cents) : '',
                'pocket_id' => $meta->pocket_id,
                'habit_id' => $meta->habit_id,
                'due_on' => $meta->due_on?->format('Y-m'),
            ],
        ];
    }

    /** Apartados y pasos de la rutina que se pueden ligar (vacío sin el permiso del módulo). */
    public function opciones(): array
    {
        $usuario = Auth::user();

        return [
            'apartados' => $usuario?->can('finanzas') ? AccountPocket::with('account')->orderBy('position')->get()
                ->map(fn ($a) => ['id' => $a->id, 'nombre' => trim($a->icon.' '.$a->name).' · '.$a->account->name])->values()->all() : [],
            'habitos' => $usuario?->can('rutina') ? Habit::active()->orderBy('position')->get()
                ->map(fn ($h) => ['id' => $h->id, 'nombre' => $h->name.' · '.$h->blockLabel()])->values()->all() : [],
        ];
    }

    /** "Para julio de 2027" (o "Era para…" si ya pasó el mes sin lograrla). */
    private function fecha(CarbonImmutable $cuando, CarbonImmutable $hoy, bool $logrado): string
    {
        $texto = $cuando->locale('es')->monthName.' de '.$cuando->year;

        return (! $logrado && $cuando->endOfMonth()->lt($hoy) ? 'Era para ' : 'Para ').$texto;
    }

    private function porPasos(Goal $meta): array
    {
        $total = $meta->steps->count();
        $hechos = $meta->steps->whereNotNull('done_at')->count();

        return [$hechos, $total, $total ? "$hechos de $total pasos" : 'Agrégale sus pasos'];
    }

    private function porApartado(Goal $meta): array
    {
        $apartado = Auth::user()?->can('finanzas') && $meta->pocket_id ? AccountPocket::find($meta->pocket_id) : null;
        if (! $apartado) {
            return [0, (int) $meta->target_cents, 'El apartado ya no existe: edítala para ligar otro'];
        }

        return [(int) $apartado->amount_cents, (int) $meta->target_cents,
            'Ligada a tu apartado '.$apartado->name.': '.Dinero::formato((int) $apartado->amount_cents).' de '.Dinero::formato((int) $meta->target_cents)];
    }

    private function porRutina(Goal $meta): array
    {
        $paso = Auth::user()?->can('rutina') && $meta->habit_id ? Habit::find($meta->habit_id) : null;
        if (! $paso) {
            return [0, (int) $meta->target, 'El paso de la rutina ya no existe: edítala para ligar otro'];
        }
        $veces = HabitLog::where('habit_id', $paso->id)->where('date', '>=', $meta->starts_on->toDateString())->count();
        $unidad = $paso->isWeekly() ? 'semanas' : 'días';

        return [$veces, (int) $meta->target, "Ligada a tu rutina ({$paso->name}): $veces de {$meta->target} $unidad"];
    }
}
