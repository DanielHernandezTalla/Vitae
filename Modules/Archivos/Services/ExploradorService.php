<?php

namespace Modules\Archivos\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Archivos\Contratos\ConContextos;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;
use Modules\Archivos\Entities\Permiso;
use Modules\Archivos\Entities\Vinculo;

/**
 * Lo que muestra el explorador de MTISS Archivos. Todo pasa por PermisosService en el servidor: nunca se lista algo que
 * el usuario no puede ver, aunque la pantalla lo oculte.
 * - Mis archivos: carpetas y archivos personales (los suyos, o los de una carpeta compartida con él).
 * - Compartidos conmigo: lo que otros le compartieron a él o a sus roles.
 * - Por origen: archivos de los módulos a los que tiene acceso (el chat agrupado por conversación).
 * - Buscar: por nombre, en todo lo anterior.
 */
class ExploradorService
{
    // Máximo de resultados de una búsqueda o de un origen sin agrupar
    private const LIMITE = 300;

    /** @var array<int, string> */
    private array $nombres = [];

    public function __construct(private PermisosService $permisos, private TiposVinculo $tipos)
    {
    }

    /** Carpeta por uuid con el nivel del usuario; 404 si no existe o no la puede ver */
    public function carpeta(int $userId, string $uuid): array
    {
        abort_unless(Str::isUuid($uuid), 404);
        $carpeta = Carpeta::vigentes()->where('uuid', $uuid)->firstOrFail();
        $nivel = $this->permisos->nivelCarpeta($userId, $carpeta);
        abort_unless($nivel, 404);

        return [$carpeta, $nivel];
    }

    /** Mis archivos: la raíz del usuario o el contenido de una carpeta (propia o compartida) */
    public function contenido(int $userId, ?string $carpetaUuid = null): array
    {
        if (! $carpetaUuid) {
            $carpetas = Carpeta::vigentes()->whereNull('padre_id')->where('dueno_id', $userId)->orderBy('nombre')->get();
            $elementos = Elemento::with('archivo')->vigentes()->whereNull('modulo')->whereNull('carpeta_id')->where('dueno_id', $userId)->orderBy('nombre')->get();

            return [
                'carpeta' => null,
                'nivel' => 'administrar',
                'migas' => [],
                'carpetas' => $this->carpetasJson($carpetas, fn () => 'administrar'),
                'archivos' => $this->archivosJson($elementos, $elementos->mapWithKeys(fn ($e) => [$e->id => 'administrar'])),
            ];
        }

        [$carpeta, $nivel] = $this->carpeta($userId, $carpetaUuid);
        $carpetas = Carpeta::vigentes()->where('padre_id', $carpeta->id)->orderBy('nombre')->get();
        $elementos = Elemento::with('archivo')->vigentes()->where('carpeta_id', $carpeta->id)->orderBy('nombre')->get();

        // Lo de adentro hereda el nivel de la carpeta; el dueño de cada cosa siempre la administra
        return [
            'carpeta' => $this->carpetaJson($carpeta, $nivel),
            'nivel' => $nivel,
            'migas' => $this->migas($userId, $carpeta),
            'carpetas' => $this->carpetasJson($carpetas, fn (Carpeta $c) => $c->dueno_id === $userId ? 'administrar' : $nivel),
            'archivos' => $this->archivosJson($elementos, $this->permisos->visibles($userId, $elementos)),
        ];
    }

    /** Lo que otros compartieron con el usuario o con sus roles (directo; lo de adentro se ve al abrir la carpeta) */
    public function compartidos(int $userId): array
    {
        $roles = $this->permisos->roles($userId);
        $permisos = Permiso::vigentes()
            ->where(fn ($q) => $q->where('usuario_id', $userId)->when($roles, fn ($q) => $q->orWhereIn('rol_id', $roles)))
            ->get(['elemento_id', 'carpeta_id']);

        $carpetas = Carpeta::vigentes()->whereIn('id', $permisos->pluck('carpeta_id')->filter()->unique())
            ->where('dueno_id', '<>', $userId)->orderBy('nombre')->get()
            ->map(fn (Carpeta $c) => [$c, $this->permisos->nivelCarpeta($userId, $c)])
            ->filter(fn ($par) => $par[1]);

        $elementos = Elemento::with('archivo')->vigentes()->whereIn('id', $permisos->pluck('elemento_id')->filter()->unique())
            ->where('dueno_id', '<>', $userId)->orderBy('nombre')->get();

        return [
            'carpetas' => $carpetas->map(fn ($par) => $this->carpetaJson($par[0], $par[1]))->values()->all(),
            'archivos' => $this->archivosJson($elementos, $this->permisos->visibles($userId, $elementos)),
        ];
    }

    /** Módulos con archivos que el usuario puede ver (los tipos ocultos no salen) */
    public function origenes(int $userId): array
    {
        return collect($this->tipos->todos())
            ->filter(fn ($t) => $this->permisos->tipoConAcceso($userId, $t['tipo']))
            ->map(fn ($t) => ['tipo' => $t['tipo'], 'nombre' => $t['etiqueta'], 'agrupado' => $this->tipos->resolvedor($t['tipo']) instanceof ConContextos])
            ->values()->all();
    }

    /**
     * Archivos de un origen. Si el tipo se agrupa (chat) y no se pide un grupo, devuelve los grupos que tienen archivos.
     * $de: 'todos', 'mios' (los que subió el usuario) u 'otros'.
     */
    public function origen(int $userId, string $tipo, ?string $contexto = null, string $de = 'todos'): array
    {
        abort_unless($this->permisos->tipoConAcceso($userId, $tipo), 404);
        $resolvedor = $this->tipos->resolvedor($tipo);
        $agrupado = $resolvedor instanceof ConContextos;

        if ($agrupado && $contexto === null) {
            $suyos = $resolvedor->contextos($userId);
            $conArchivos = Vinculo::vigentes()->where('tipo', $tipo)->whereIn('contexto_id', array_map('strval', array_keys($suyos)) ?: ['-'])
                ->distinct()->pluck('contexto_id');

            return [
                'grupos' => $conArchivos->map(fn ($id) => ['id' => $id, 'nombre' => $suyos[$id]])->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
                'archivos' => [],
            ];
        }

        $vinculos = Vinculo::vigentes()->where('tipo', $tipo)
            ->when($agrupado, fn ($q) => $q->where('contexto_id', $contexto))
            ->orderByDesc('id')->limit(self::LIMITE * 4)
            ->get(['elemento_id', 'registro_id']);

        $vistos = array_flip($resolvedor->visibles($userId, $vinculos->pluck('registro_id')->unique()->values()->all()));
        $ids = $vinculos->filter(fn ($v) => isset($vistos[$v->registro_id]))->pluck('elemento_id')->unique();

        $elementos = Elemento::with('archivo')->vigentes()->whereIn('id', $ids)
            ->when($de === 'mios', fn ($q) => $q->where('dueno_id', $userId))
            ->when($de === 'otros', fn ($q) => $q->where('dueno_id', '<>', $userId))
            ->orderByDesc('creado_at')->limit(self::LIMITE)->get();

        return [
            'grupo' => $agrupado ? ['id' => $contexto, 'nombre' => $resolvedor->contextos($userId)[$contexto] ?? null] : null,
            'archivos' => $this->archivosJson($elementos, $this->permisos->visibles($userId, $elementos)),
        ];
    }

    /**
     * Papelera del usuario: lo que él tiene borrado. Lo que está dentro de una carpeta borrada no sale aparte: vuelve
     * con ella. Cada cosa dice cuándo se borra para siempre.
     */
    public function papelera(int $userId): array
    {
        $carpetas = Carpeta::whereNotNull('eliminado_at')->where('dueno_id', $userId)->orderByDesc('eliminado_at')->get();
        $elementos = Elemento::with('archivo')->whereNotNull('eliminado_at')->whereNull('modulo')->where('dueno_id', $userId)->orderByDesc('eliminado_at')->get();

        // Carpetas borradas (también las que no son suyas) dentro de las que podría estar algo
        $rutas = $carpetas->pluck('ruta', 'id')->all()
            + Carpeta::whereIn('id', $elementos->pluck('carpeta_id')->filter()->unique())->pluck('ruta', 'id')->all();
        $borradas = Carpeta::whereIn('id', collect($rutas)->flatMap(fn ($r) => array_filter(explode('/', (string) $r)))->unique())
            ->whereNotNull('eliminado_at')->pluck('id')->flip();
        $dentroDeBorrada = fn (?int $carpetaId, ?int $excepto = null) => $carpetaId
            && collect(array_filter(explode('/', (string) ($rutas[$carpetaId] ?? ''))))->contains(fn ($id) => (int) $id !== $excepto && $borradas->has((int) $id));

        $dias = config('archivos.papelera_dias');
        $extra = fn ($registro) => [
            'eliminado' => $registro->eliminado_at->toIso8601String(),
            'se_borra' => $registro->eliminado_at->copy()->addDays($dias)->toDateString(),
        ];

        $carpetas = $carpetas->reject(fn (Carpeta $c) => $dentroDeBorrada($c->id, $c->id));
        $elementos = $elementos->reject(fn (Elemento $e) => $dentroDeBorrada($e->carpeta_id));
        $archivos = collect($this->archivosJson($elementos, $elementos->mapWithKeys(fn ($e) => [$e->id => 'administrar'])))->keyBy('uuid');

        return [
            'carpetas' => $carpetas->map(fn (Carpeta $c) => [...$this->carpetaJson($c, 'administrar'), ...$extra($c), 'editable' => false])->values()->all(),
            'archivos' => $elementos->map(fn (Elemento $e) => [...$archivos[$e->uuid], ...$extra($e), 'editable' => false])->values()->all(),
            'dias' => $dias,
        ];
    }

    /** Busca por nombre en carpetas y archivos que el usuario puede ver */
    public function buscar(int $userId, string $texto): array
    {
        $texto = trim($texto);
        if (mb_strlen($texto) < 2) {
            return ['carpetas' => [], 'archivos' => []];
        }
        $like = '%' . str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $texto) . '%';

        $elementos = Elemento::with('archivo', 'carpeta')->vigentes()->where('nombre', 'like', $like)
            ->orderByDesc('creado_at')->limit(self::LIMITE * 2)->get();
        $carpetas = Carpeta::vigentes()->where('nombre', 'like', $like)->orderBy('nombre')->limit(self::LIMITE)->get();

        // Lo que está dentro de una carpeta en la papelera tampoco sale (el dueño lo ve en la Papelera)
        $borradas = Carpeta::whereIn('id', $elementos->pluck('carpeta.ruta')->merge($carpetas->pluck('ruta'))
            ->flatMap(fn ($r) => array_filter(explode('/', (string) $r)))->unique())
            ->whereNotNull('eliminado_at')->pluck('id')->flip();
        $enPapelera = fn (?string $ruta) => collect(array_filter(explode('/', (string) $ruta)))->contains(fn ($id) => $borradas->has((int) $id));
        $elementos = $elementos->reject(fn (Elemento $e) => $e->carpeta && $enPapelera($e->carpeta->ruta));
        $carpetas = $carpetas->reject(fn (Carpeta $c) => $enPapelera($c->ruta));

        $niveles = $this->permisos->visibles($userId, $elementos);
        $elementos = $elementos->filter(fn ($e) => $niveles->has($e->id))->take(self::LIMITE);
        $carpetas = $carpetas->map(fn (Carpeta $c) => [$c, $this->permisos->nivelCarpeta($userId, $c)])
            ->filter(fn ($par) => $par[1])->take(50);

        return [
            'carpetas' => $carpetas->map(fn ($par) => $this->carpetaJson($par[0], $par[1]))->values()->all(),
            'archivos' => $this->archivosJson($elementos, $niveles),
        ];
    }

    // ---------- Formato para la pantalla ----------

    /** Camino de migas hasta la carpeta, empezando en la primera que el usuario puede ver */
    private function migas(int $userId, Carpeta $carpeta): array
    {
        $ruta = Carpeta::whereIn('id', $carpeta->idsRuta())->get()->sortBy(fn ($c) => array_search($c->id, $carpeta->idsRuta(), true));

        return $ruta->filter(fn (Carpeta $c) => $this->permisos->nivelCarpeta($userId, $c))
            ->map(fn (Carpeta $c) => ['uuid' => $c->uuid, 'nombre' => $c->nombre])->values()->all();
    }

    private function carpetasJson(Collection $carpetas, callable $nivel): array
    {
        return $carpetas->map(fn (Carpeta $c) => $this->carpetaJson($c, $nivel($c)))->values()->all();
    }

    private function carpetaJson(Carpeta $c, string $nivel): array
    {
        $this->cargarNombres(collect([$c->dueno_id]));

        return [
            'tipo' => 'carpeta',
            'uuid' => $c->uuid,
            'nombre' => $c->nombre,
            'dueno' => ['id' => $c->dueno_id, 'nombre' => $this->nombres[$c->dueno_id] ?? 'Usuario'],
            'modificado' => ($c->actualizado_at ?? $c->creado_at)?->toIso8601String(),
            'nivel' => $nivel,
            'editable' => in_array($nivel, ['editar', 'administrar'], true),
        ];
    }

    /** Solo los elementos con nivel (los que no puede ver se quedan fuera) */
    private function archivosJson(Collection $elementos, Collection $niveles): array
    {
        $elementos = $elementos->filter(fn (Elemento $e) => $niveles->has($e->id));
        $this->cargarNombres($elementos->pluck('dueno_id'));

        return $elementos->map(fn (Elemento $e) => [
            'tipo' => 'archivo',
            'uuid' => $e->uuid,
            'nombre' => $e->nombre,
            'extension' => $e->extension,
            'mime' => $e->archivo->mime,
            'tamano' => $e->archivo->tamano,
            'imagen' => str_starts_with($e->archivo->mime, 'image/') && $e->archivo->ancho,
            'dueno' => ['id' => $e->dueno_id, 'nombre' => $this->nombres[$e->dueno_id] ?? 'Usuario'],
            'modificado' => ($e->actualizado_at ?? $e->creado_at)?->toIso8601String(),
            'modulo' => $e->modulo,
            'url_ver' => route('archivos.ver', $e->uuid),
            'url_descargar' => route('archivos.descargar', $e->uuid),
            'nivel' => $niveles[$e->id],
            // Los de un módulo nunca se cambian desde el explorador
            'editable' => $e->esPersonal() && in_array($niveles[$e->id], ['editar', 'administrar'], true),
        ])->values()->all();
    }

    private function cargarNombres(Collection $ids): void
    {
        $faltan = $ids->unique()->reject(fn ($id) => isset($this->nombres[$id]))->values();
        if ($faltan->isNotEmpty()) {
            $this->nombres += User::whereIn('id', $faltan)->pluck('name', 'id')->all();
        }
    }
}
