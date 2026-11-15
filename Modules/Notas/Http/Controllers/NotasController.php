<?php

namespace Modules\Notas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Notas\Services\NotasService;
use Modules\Notas\Services\Pantallas;

/**
 * Tablero de notas y sus acciones (JSON). Los permisos sobre cada nota se validan en NotasService; aquí solo se
 * valida la forma de los datos.
 */
class NotasController extends Controller
{
    public function __construct(private NotasService $notas)
    {
        $this->middleware('can:notas.index');
    }

    public function index()
    {
        return view('notas::tablero.index');
    }

    /** ?ruta= limita a las notas de una pantalla de GSK (pestaña "En esta pantalla" del panel) */
    public function listar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'vista' => ['nullable', Rule::in(['activas', 'archivadas'])],
            'q' => ['nullable', 'string', 'max:100'],
            'ruta' => ['nullable', 'string', 'max:150'],
            'carpeta' => ['nullable', 'integer'],
        ]);

        return response()->json($this->notas->listar(auth()->id(), $datos['vista'] ?? 'activas', $datos['q'] ?? null, $datos['ruta'] ?? null,
            isset($datos['carpeta']) ? (int) $datos['carpeta'] : null));
    }

    /** Mover a una carpeta (carpeta_id null = sin carpeta) */
    public function mover(Request $request, int $nota): JsonResponse
    {
        $carpeta = $request->validate(['carpeta_id' => ['present', 'nullable', 'integer']])['carpeta_id'];

        return response()->json($this->notas->mover(auth()->id(), $nota, $carpeta !== null ? (int) $carpeta : null));
    }

    /** Globito del botón de notas de una pantalla */
    public function contar(Request $request): JsonResponse
    {
        $ruta = $request->validate(['ruta' => ['required', 'string', 'max:150']])['ruta'];

        return response()->json(['total' => $this->notas->contar(auth()->id(), $ruta)]);
    }

    /** Con "pantalla" (desde el panel de GSK) la nota nace ligada a esa pantalla */
    public function store(Request $request, Pantallas $pantallas): JsonResponse
    {
        $datos = $this->validarNota($request);
        $pantalla = $request->filled('pantalla') ? $this->pantalla($request, $pantallas) : null;
        $carpeta = $request->validate(['carpeta_id' => ['nullable', 'integer']])['carpeta_id'] ?? null;

        return response()->json($this->notas->crear(auth()->id(), $datos, $pantalla, $carpeta !== null ? (int) $carpeta : null), 201);
    }

    /** Ligar a la pantalla actual */
    public function ligar(Request $request, Pantallas $pantallas, int $nota): JsonResponse
    {
        return response()->json($this->notas->cambiarPantalla(auth()->id(), $nota, $this->pantalla($request, $pantallas)));
    }

    /** Quitarle la pantalla (queda como nota normal) */
    public function desligar(int $nota): JsonResponse
    {
        return response()->json($this->notas->cambiarPantalla(auth()->id(), $nota, null));
    }

    public function update(Request $request, int $nota): JsonResponse
    {
        $datos = $this->validarNota($request);
        $resultado = $this->notas->actualizar(auth()->id(), $nota, $datos, $request->input('version'));

        if ($resultado['conflicto']) {
            return response()->json(['message' => 'Alguien más cambió esta nota mientras la editabas.', 'nota' => $resultado['nota']], 409);
        }

        return response()->json($resultado['nota']);
    }

    /** Palomear un elemento del checklist */
    public function marcar(Request $request, int $nota, string $elemento): JsonResponse
    {
        $hecho = $request->validate(['hecho' => ['required', 'boolean']])['hecho'];

        return response()->json($this->notas->marcar(auth()->id(), $nota, $elemento, (bool) $hecho));
    }

    public function preferencias(Request $request, int $nota): JsonResponse
    {
        $datos = $request->validate([
            'fijada' => ['sometimes', 'boolean'],
            'archivada' => ['sometimes', 'boolean'],
        ]);

        return response()->json($this->notas->preferencias(auth()->id(), $nota, $datos));
    }

    public function ordenar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $this->notas->ordenar(auth()->id(), $datos['ids']);

        return response()->json(['ok' => true]);
    }

    public function destroy(int $nota): JsonResponse
    {
        $this->notas->borrar(auth()->id(), $nota);

        return response()->json(['ok' => true]);
    }

    public function compartidaCon(int $nota): JsonResponse
    {
        return response()->json($this->notas->compartidaCon(auth()->id(), $nota));
    }

    public function compartir(Request $request, int $nota): JsonResponse
    {
        $datos = $request->validate([
            'usuario_id' => ['required', 'integer'],
            'nivel' => ['required', Rule::in(['ver', 'editar'])],
        ]);

        return response()->json($this->notas->compartir(auth()->id(), $nota, (int) $datos['usuario_id'], $datos['nivel']));
    }

    public function dejarDeCompartir(int $nota, int $usuario): JsonResponse
    {
        return response()->json($this->notas->dejarDeCompartir(auth()->id(), $nota, $usuario));
    }

    public function candidatos(Request $request): JsonResponse
    {
        $q = (string) $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q'];

        return response()->json($this->notas->candidatos(auth()->id(), $q));
    }

    private function pantalla(Request $request, Pantallas $pantallas): array
    {
        $datos = $request->validate([
            'pantalla' => ['required', 'array'],
            'pantalla.ruta' => ['required', 'string', 'max:150'],
            'pantalla.url' => ['required', 'string', 'max:2000'],
            'pantalla.titulo' => ['nullable', 'string', 'max:200'],
        ])['pantalla'];

        return $pantallas->resolver($datos['ruta'], $datos['url'], $datos['titulo'] ?? null, $request->getHost());
    }

    private function validarNota(Request $request): array
    {
        return $request->validate([
            'titulo' => ['sometimes', 'nullable', 'string', 'max:200'],
            'contenido' => ['sometimes', 'nullable', 'string', 'max:'.config('notas.max_contenido')],
            'color' => ['sometimes', Rule::in(array_keys(config('notas.colores')))],
            'hoja' => ['sometimes', Rule::in(array_keys(config('notas.hojas')))],
            'lista' => ['sometimes', 'nullable', 'array', 'max:'.config('notas.max_elementos')],
            'lista.*.id' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'lista.*.texto' => ['nullable', 'string', 'max:'.config('notas.max_elemento')],
            'lista.*.hecho' => ['boolean'],
        ], [
            'lista.max' => 'La lista no puede tener más de :max elementos.',
            'lista.*.texto.max' => 'Cada elemento de la lista puede tener hasta :max caracteres.',
        ]);
    }
}
