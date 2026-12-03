<?php

namespace Modules\Diario\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Diario\Entities\JournalEntry;
use Modules\Diario\Services\Journal;

/** Diario: el editor de un día (con autoguardado) y la lista de entradas anteriores. */
class JournalController extends Controller
{
    public function __construct(private readonly Journal $diario) {}

    public function show(Request $request, ?string $date = null): View|RedirectResponse
    {
        $reloj = $this->diario->reloj();
        // ?ir=Y-m-d (buscar por fecha sin JS) lleva al día
        if (! $date && $request->filled('ir') && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('ir'))) {
            return redirect()->route('diario.index', $request->query('ir'));
        }
        $dia = $reloj->deRuta($date) ?? $reloj->today();
        $hoy = $reloj->today();
        if ($dia->greaterThan($hoy)) {
            return redirect()->route('diario.index');
        }

        $antesDe = $request->query('antes');

        return view('diario::index', [
            'datos' => $this->diario->json($this->diario->entrada($dia), $dia) + [
                'hoy' => $hoy->toDateString(),
                'url' => route('diario.guardar', $dia->toDateString()),
                'animos' => collect(JournalEntry::ANIMOS)->map(fn ($a, $n) => ['valor' => $n, 'nombre' => $a[0], 'color' => $a[1]])->values(),
                'tira' => $this->diario->tira($hoy),
            ],
            'dia' => $dia,
            'esHoy' => $dia->equalTo($hoy),
            'anterior' => $dia->subDay()->toDateString(),
            'siguiente' => $dia->lessThan($hoy) ? $dia->addDay()->toDateString() : null,
            'lista' => $this->diario->lista(20, is_string($antesDe) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $antesDe) ? $antesDe : null),
            'animos' => JournalEntry::ANIMOS,
        ]);
    }

    /** Autoguardado: ánimo y/o texto del día. Sin ánimo ni texto, la entrada se borra. */
    public function upsert(Request $request, string $date): JsonResponse|RedirectResponse
    {
        $datos = $request->validate([
            'mood' => ['sometimes', 'nullable', 'integer', 'between:1,5'],
            'body' => ['sometimes', 'nullable', 'string', 'max:100000'],
        ]);

        $dia = $this->diario->reloj()->deRuta($date);
        $entrada = $this->diario->guardar($dia, $datos);

        return $request->wantsJson()
            ? response()->json(['entrada' => $this->diario->json($entrada, $dia), 'borrada' => $entrada === null])
            : redirect()->route('diario.index', $dia->toDateString())->with('success', 'Diario guardado.');
    }
}
