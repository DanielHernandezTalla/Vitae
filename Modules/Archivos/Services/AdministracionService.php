<?php

namespace Modules\Archivos\Services;

use App\Support\Sql;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Archivos\Entities\Actividad;
use Modules\Archivos\Entities\Cuota;
use Spatie\Permission\Models\Role;

/**
 * Pantallas de Administración de MTISS Archivos (permiso archivos.admin): cuotas con su uso y alertas, y el registro
 * de actividad con filtros.
 */
class AdministracionService
{
    private const POR_PAGINA = 50;

    public function __construct(private CuotasService $cuotas, private TiposVinculo $tipos)
    {
    }

    public function cuotas(): array
    {
        $filas = Cuota::orderByRaw("CASE ambito WHEN 'general' THEN 0 WHEN 'modulo' THEN 1 WHEN 'rol' THEN 2 ELSE 3 END")->orderBy('id')->get();
        $roles = Role::whereIn('id', $filas->where('ambito', 'rol')->pluck('ambito_id'))->pluck('name', 'id');
        $usuarios = User::whereIn('id', $filas->where('ambito', 'usuario')->pluck('ambito_id'))->pluck('name', 'id');

        $cuotas = $filas->map(function (Cuota $c) use ($roles, $usuarios) {
            $uso = match ($c->ambito) {
                'modulo' => $this->cuotas->usoModulo($c->ambito_id),
                'usuario' => $this->cuotas->usoPersonal((int) $c->ambito_id),
                default => null,
            };

            return [
                'id' => $c->id,
                'ambito' => $c->ambito,
                'ambito_id' => $c->ambito_id,
                'nombre' => match ($c->ambito) {
                    'general' => 'Todos los usuarios',
                    'rol' => $roles[$c->ambito_id] ?? "Rol #{$c->ambito_id}",
                    'usuario' => $usuarios[$c->ambito_id] ?? "Usuario #{$c->ambito_id}",
                    default => $this->nombreModulo($c->ambito_id),
                },
                'limite' => $c->limite_bytes,
                'modo' => $c->modo,
                'uso' => $uso,
                'porcentaje' => $uso !== null ? $this->cuotas->porcentaje($uso, $c->limite_bytes) : null,
            ];
        })->values();

        return [
            'cuotas' => $cuotas->all(),
            'usuarios' => $this->usuariosConMasUso(),
            // Módulos al 80 %, 95 % o más del 100 %
            'alertas' => $cuotas->where('ambito', 'modulo')->filter(fn ($c) => $c['porcentaje'] !== null && $c['porcentaje'] >= CuotasService::AVISOS_MODULO[0])->values()->all(),
            'modulos' => collect($this->tipos->todos())->reject(fn ($t) => $t['oculto'])
                ->map(fn ($t) => ['codigo' => strtoupper(explode('.', $t['tipo'])[0]), 'nombre' => $t['etiqueta']])->unique('codigo')->values()->all(),
        ];
    }

    /** Crea o cambia una cuota. $limiteGb null = sin límite. */
    public function guardarCuota(string $ambito, ?string $ambitoId, ?float $limiteGb, string $modo, int $userId): void
    {
        if ($ambito === 'usuario' && ! User::whereKey($ambitoId)->exists()) {
            throw ValidationException::withMessages(['ambito_id' => 'El usuario no existe.']);
        }
        if ($ambito === 'rol' && ! Role::whereKey($ambitoId)->exists()) {
            throw ValidationException::withMessages(['ambito_id' => 'El rol no existe.']);
        }
        if ($ambito === 'modulo') {
            $ambitoId = strtoupper((string) $ambitoId);
        }

        Cuota::updateOrCreate(
            ['ambito' => $ambito, 'ambito_id' => $ambito === 'general' ? null : $ambitoId],
            [
                'limite_bytes' => $limiteGb === null ? null : (int) round($limiteGb * 1073741824),
                // Las personales siempre bloquean; el modo aviso es para módulos críticos
                'modo' => $ambito === 'modulo' ? $modo : 'bloqueo',
                'actualizado_por' => $userId,
            ]
        );
    }

    public function borrarCuota(int $id): void
    {
        $cuota = Cuota::findOrFail($id);
        if ($cuota->ambito === 'general') {
            throw ValidationException::withMessages(['cuota' => 'La cuota general no se borra: cámbiale el límite.']);
        }
        $cuota->delete();
    }

    /** Registro de actividad, del más nuevo al más viejo, con filtros */
    public function actividad(array $filtros): array
    {
        $consulta = Actividad::query()
            ->when($filtros['usuario'] ?? null, fn ($q, $id) => $q->where('usuario_id', $id))
            ->when($filtros['accion'] ?? null, fn ($q, $accion) => $q->where('accion', $accion))
            ->when($filtros['modulo'] ?? null, fn ($q, $m) => $m === 'EXPLORADOR' ? $q->whereNull('modulo') : $q->where('modulo', $m))
            ->when($filtros['desde'] ?? null, fn ($q, $d) => $q->where('creado_at', '>=', now()->parse($d)->startOfDay()))
            ->when($filtros['hasta'] ?? null, fn ($q, $d) => $q->where('creado_at', '<=', now()->parse($d)->endOfDay()))
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->where('nombre', 'like', '%' . Sql::escaparLike($t, 'ARCHIVOS') . '%'));

        $pagina = max(1, (int) ($filtros['pagina'] ?? 1));
        $total = (clone $consulta)->count();
        $filas = $consulta->orderByDesc('id')->skip(($pagina - 1) * self::POR_PAGINA)->take(self::POR_PAGINA)->get();
        $usuarios = User::whereIn('id', $filas->pluck('usuario_id')->unique())->pluck('name', 'id');

        return [
            'filas' => $filas->map(fn (Actividad $a) => [
                'id' => $a->id,
                'fecha' => $a->creado_at?->toIso8601String(),
                'usuario_id' => $a->usuario_id,
                'usuario' => $usuarios[$a->usuario_id] ?? "Usuario #{$a->usuario_id}",
                'accion' => Actividad::ACCIONES[$a->accion] ?? $a->accion,
                'nombre' => $a->nombre,
                'tipo' => $a->carpeta_id ? 'carpeta' : 'archivo',
                'origen' => $a->modulo ? $this->nombreModulo($a->modulo) : 'Explorador',
                'detalle' => $a->detalle,
                'ip' => $a->ip,
            ])->all(),
            'pagina' => $pagina,
            'paginas' => max(1, (int) ceil($total / self::POR_PAGINA)),
            'total' => $total,
            'acciones' => Actividad::ACCIONES,
        ];
    }

    /** Los 20 usuarios que más espacio personal usan, con su límite */
    private function usuariosConMasUso(): array
    {
        $db = DB::connection('ARCHIVOS');
        $vigentes = fn ($q) => $q->whereNull('e.modulo')->whereNull('e.eliminado_at');
        $tamanos = $db->table('elementos as e')->join('archivos as a', 'a.id', '=', 'e.archivo_id')
            ->tap($vigentes)->select('e.dueno_id', 'a.tamano')
            ->unionAll(
                $db->table('versiones as v')->join('elementos as e', 'e.id', '=', 'v.elemento_id')->join('archivos as a', 'a.id', '=', 'v.archivo_id')
                    ->tap($vigentes)->select('e.dueno_id', 'a.tamano')
            );
        // El query builder pone TOP (SQL Server) o LIMIT (MySQL)
        $usos = $db->query()->fromSub($tamanos, 't')
            ->selectRaw('dueno_id, SUM(tamano) AS uso')->groupBy('dueno_id')
            ->orderByRaw('SUM(tamano) DESC')->limit(20)->get();
        $nombres = User::whereIn('id', $usos->pluck('dueno_id'))->pluck('name', 'id');

        return $usos->map(function ($u) use ($nombres) {
            $limite = $this->cuotas->limitePersonal((int) $u->dueno_id);

            return [
                'id' => (int) $u->dueno_id,
                'nombre' => $nombres[$u->dueno_id] ?? "Usuario #{$u->dueno_id}",
                'uso' => (int) $u->uso,
                'limite' => $limite['limite'],
                'origen' => $limite['origen'],
                'porcentaje' => $this->cuotas->porcentaje((int) $u->uso, $limite['limite']),
            ];
        })->all();
    }

    private function nombreModulo(string $codigo): string
    {
        $tipo = collect($this->tipos->todos())->first(fn ($t) => ! $t['oculto'] && strtoupper(explode('.', $t['tipo'])[0]) === strtoupper($codigo));

        return $tipo['etiqueta'] ?? ucfirst(strtolower($codigo));
    }
}
