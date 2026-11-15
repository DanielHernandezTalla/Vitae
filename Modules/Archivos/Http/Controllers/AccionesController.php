<?php

namespace Modules\Archivos\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Archivos\Contratos\Archivos;
use Modules\Archivos\Services\AccionesService;

/**
 * Acciones del explorador (JSON) y descarga de archivos. Los permisos se validan en AccionesService y en el contrato
 * Archivos, en el servidor; aquí solo se valida la forma de los datos.
 */
class AccionesController extends Controller
{
    public function __construct(private AccionesService $acciones, private Archivos $archivos)
    {
        $this->middleware('can:archivos.index');
    }

    /** Ver en el navegador (imágenes, PDF); ?miniatura=1 para la versión reducida de una imagen */
    public function ver(Request $request, string $uuid)
    {
        $elemento = $this->visible($uuid);
        // Las miniaturas de la lista no se anotan: serían ruido
        if (! $request->boolean('miniatura')) {
            $this->archivos->registrarActividad($elemento, 'ver', auth()->id());
        }

        return $this->archivos->servir($elemento, enLinea: true, miniatura: $request->boolean('miniatura'));
    }

    public function descargar(string $uuid)
    {
        $elemento = $this->visible($uuid);
        $this->archivos->registrarActividad($elemento, 'descargar', auth()->id());

        return $this->archivos->servir($elemento);
    }

    public function subir(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'archivo' => 'required|file|max:' . (config('archivos.max_mb') * 1024),
            'carpeta' => 'nullable|uuid',
        ], [
            // PHP lo rechazó antes de llegar aquí (upload_max_filesize / post_max_size del servidor)
            'archivo.uploaded' => 'No se pudo subir: pesa más de lo que acepta el servidor.',
            'archivo.max' => 'El archivo pesa más de ' . config('archivos.max_mb') . ' MB.',
        ], ['archivo' => 'archivo']);

        $elemento = $this->acciones->subir(auth()->id(), $request->file('archivo'), $datos['carpeta'] ?? null);

        return response()->json(['uuid' => $elemento->uuid, 'nombre' => $elemento->nombre], 201);
    }

    public function crearCarpeta(Request $request): JsonResponse
    {
        $datos = $request->validate(['nombre' => 'required|string|max:255', 'padre' => 'nullable|uuid']);

        $carpeta = $this->acciones->crearCarpeta(auth()->id(), $datos['nombre'], $datos['padre'] ?? null);

        return response()->json(['uuid' => $carpeta->uuid, 'nombre' => $carpeta->nombre], 201);
    }

    public function renombrar(Request $request): JsonResponse
    {
        $datos = $request->validate(['tipo' => 'required|in:carpeta,archivo', 'uuid' => 'required|uuid', 'nombre' => 'required|string|max:255']);

        $this->acciones->renombrar(auth()->id(), $datos['tipo'], $datos['uuid'], $datos['nombre']);

        return response()->json(['ok' => true]);
    }

    public function mover(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglasItems() + ['destino' => 'nullable|uuid']);

        $this->acciones->mover(auth()->id(), $datos['items'], $datos['destino'] ?? null);

        return response()->json(['ok' => true]);
    }

    public function borrar(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglasItems());

        $this->acciones->borrar(auth()->id(), $datos['items']);

        return response()->json(['ok' => true]);
    }

    public function versiones(string $uuid): JsonResponse
    {
        return response()->json($this->acciones->versiones(auth()->id(), $uuid));
    }

    public function subirVersion(Request $request, string $uuid): JsonResponse
    {
        $request->validate(['archivo' => 'required|file|max:' . (config('archivos.max_mb') * 1024)], [
            'archivo.uploaded' => 'No se pudo subir: pesa más de lo que acepta el servidor.',
            'archivo.max' => 'El archivo pesa más de ' . config('archivos.max_mb') . ' MB.',
        ]);
        $this->acciones->subirVersion(auth()->id(), $uuid, $request->file('archivo'));

        return response()->json($this->acciones->versiones(auth()->id(), $uuid), 201);
    }

    public function restaurarVersion(string $uuid, int $numero): JsonResponse
    {
        $this->acciones->restaurarVersion(auth()->id(), $uuid, $numero);

        return response()->json($this->acciones->versiones(auth()->id(), $uuid));
    }

    public function descargarVersion(string $uuid, int $numero)
    {
        return $this->acciones->descargarVersion(auth()->id(), $uuid, $numero);
    }

    /** Borra para siempre todo lo que el usuario tiene en su papelera */
    public function vaciarPapelera(): JsonResponse
    {
        return response()->json($this->acciones->vaciarPapelera(auth()->id()));
    }

    public function restaurar(Request $request): JsonResponse
    {
        $datos = $request->validate($this->reglasItems());

        $this->acciones->restaurar(auth()->id(), $datos['items']);

        return response()->json(['ok' => true]);
    }

    /** Con quién está compartida una carpeta o un archivo */
    public function compartidoCon(string $tipo, string $uuid): JsonResponse
    {
        abort_unless(in_array($tipo, ['carpeta', 'archivo'], true), 404);

        return response()->json($this->acciones->compartidoCon(auth()->id(), $tipo, $uuid));
    }

    public function compartir(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tipo' => 'required|in:carpeta,archivo',
            'uuid' => 'required|uuid',
            'quien' => 'required|in:usuario,rol',
            'quien_id' => 'required|integer',
            'nivel' => 'required|in:ver,editar',
            'vence' => 'nullable|date_format:Y-m-d|after_or_equal:today',
        ], [], ['quien_id' => 'persona o rol', 'vence' => 'vencimiento']);

        $this->acciones->compartir(auth()->id(), $datos['tipo'], $datos['uuid'], $datos['quien'], (int) $datos['quien_id'], $datos['nivel'], $datos['vence'] ?? null);

        return response()->json($this->acciones->compartidoCon(auth()->id(), $datos['tipo'], $datos['uuid']));
    }

    public function dejarDeCompartir(int $permiso): JsonResponse
    {
        $this->acciones->dejarDeCompartir(auth()->id(), $permiso);

        return response()->json(['ok' => true]);
    }

    /** Personas y roles para el diálogo de compartir */
    public function candidatos(Request $request): JsonResponse
    {
        $datos = $request->validate(['q' => 'required|string|min:2|max:100']);

        return response()->json($this->acciones->candidatos($datos['q']));
    }

    private function visible(string $uuid)
    {
        $elemento = $this->archivos->elemento($uuid);
        // Lo que está en la papelera solo lo ve su dueño (las reglas de PermisosService ya lo cubren)
        abort_unless($this->archivos->puedeVer(auth()->id(), $elemento), 404);

        return $elemento;
    }

    private function reglasItems(): array
    {
        return [
            'items' => 'required|array|min:1|max:200',
            'items.*.tipo' => 'required|in:carpeta,archivo',
            'items.*.uuid' => 'required|uuid',
        ];
    }
}
