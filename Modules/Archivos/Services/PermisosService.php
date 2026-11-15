<?php

namespace Modules\Archivos\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;
use Modules\Archivos\Entities\Permiso;
use Modules\Archivos\Entities\Vinculo;

/**
 * Quién puede ver o cambiar elementos y carpetas. Siempre en el servidor, con los usuarios, roles y permisos de GSK,
 * y por lotes (los listados no hacen una consulta por archivo):
 * - Solo usuarios activos.
 * - Personal: el dueño administra; los demás, según lo compartido con ellos o con sus roles (directo o en una carpeta
 *   que lo contiene). En la papelera (o dentro de una carpeta borrada) solo lo ve el dueño.
 * - De un módulo: lo ve quien tiene acceso al módulo (permiso del tipo) y el módulo dice que ve el registro. Lo
 *   compartido de un archivo de módulo solo cuenta si además tiene acceso a ese módulo. Nunca se edita desde aquí.
 *   Los tipos ocultos (fotos de perfil, stickers) no dan acceso: esos los sirve su propio módulo.
 */
class PermisosService
{
    /** @var array<int, ?User> */
    private array $usuarios = [];

    public function __construct(private TiposVinculo $tipos)
    {
    }

    /** ver, editar, administrar o null si no lo puede ver */
    public function nivel(int $userId, Elemento $elemento): ?string
    {
        return $this->visibles($userId, collect([$elemento]))->get($elemento->id);
    }

    public function puedeVer(int $userId, Elemento $elemento): bool
    {
        return $this->nivel($userId, $elemento) !== null;
    }

    /** Renombrar, mover, reemplazar o borrar desde el explorador: solo personales */
    public function puedeEditar(int $userId, Elemento $elemento): bool
    {
        return $elemento->esPersonal() && in_array($this->nivel($userId, $elemento), ['editar', 'administrar'], true);
    }

    /**
     * De $elementos, los que el usuario puede ver, con su nivel.
     *
     * @param  Collection<int, Elemento>  $elementos
     * @return Collection<int, string> elemento_id => nivel
     */
    public function visibles(int $userId, Collection $elementos): Collection
    {
        $user = $this->usuario($userId);
        if (! $user || $elementos->isEmpty()) {
            return collect();
        }

        $niveles = [];
        $rutas = $this->rutasDeCarpetas($elementos->pluck('carpeta_id')->filter()->unique());
        $compartidos = $this->nivelesCompartidos($user, $elementos->pluck('id'), collect($rutas)->flatten()->unique());

        // Personales
        foreach ($elementos->filter->esPersonal() as $e) {
            $enPapelera = $e->eliminado_at || ($e->carpeta_id && ($rutas[$e->carpeta_id] ?? null) === null);
            if ($e->dueno_id === $userId) {
                $niveles[$e->id] = 'administrar';
            } elseif (! $enPapelera && ($nivel = $this->nivelMayor($compartidos, $e->id, $rutas[$e->carpeta_id] ?? []))) {
                $niveles[$e->id] = $nivel;
            }
        }

        // De un módulo
        $deModulo = $elementos->reject->esPersonal()->keyBy('id');
        if ($deModulo->isNotEmpty()) {
            $vinculos = Vinculo::vigentes()->whereIn('elemento_id', $deModulo->keys())->get(['elemento_id', 'tipo', 'registro_id']);
            $conAcceso = $vinculos->filter(fn ($v) => $this->tipoConAcceso($user, $v->tipo));

            foreach ($conAcceso->groupBy('tipo') as $tipo => $grupo) {
                $vistos = array_flip($this->tipos->resolvedor($tipo)->visibles($userId, $grupo->pluck('registro_id')->unique()->values()->all()));
                foreach ($grupo as $v) {
                    if (isset($vistos[$v->registro_id])) {
                        $niveles[$v->elemento_id] = 'ver';
                    }
                }
            }

            // Compartido a mano: cuenta solo con acceso al módulo
            foreach ($conAcceso->pluck('elemento_id')->unique() as $id) {
                if (! isset($niveles[$id]) && $this->nivelMayor($compartidos, $id, [])) {
                    $niveles[$id] = 'ver';
                }
            }
        }

        return collect($niveles);
    }

    /** Nivel en una carpeta: el dueño administra; los demás, lo compartido en ella o en una que la contiene */
    public function nivelCarpeta(int $userId, Carpeta $carpeta): ?string
    {
        $user = $this->usuario($userId);
        if (! $user) {
            return null;
        }
        if ($carpeta->dueno_id === $userId) {
            return 'administrar';
        }

        $ruta = $this->rutasDeCarpetas(collect([$carpeta->id]))[$carpeta->id] ?? null;
        if ($ruta === null) {
            return null;   // borrada o dentro de una borrada
        }

        return $this->nivelMayor($this->nivelesCompartidos($user, collect(), collect($ruta)), null, $ruta);
    }

    /** Roles del usuario (ids), para buscar lo compartido con ellos */
    public function roles(int $userId): array
    {
        return $this->usuario($userId)?->roles->pluck('id')->all() ?? [];
    }

    public function tipoConAcceso(User|int $user, string $tipo): bool
    {
        $user = is_int($user) ? $this->usuario($user) : $user;

        return $user && $this->tipos->existe($tipo)
            && ! $this->tipos->tipo($tipo)['oculto']
            && $user->can($this->tipos->tipo($tipo)['permiso']);
    }

    /**
     * Ruta (ids de la raíz a la carpeta) de cada carpeta; null si ella o una que la contiene está en la papelera.
     *
     * @return array<int, ?array<int>>
     */
    private function rutasDeCarpetas(Collection $ids): array
    {
        if ($ids->isEmpty()) {
            return [];
        }

        $carpetas = Carpeta::whereIn('id', $ids)->get(['id', 'ruta']);
        $rutas = $carpetas->mapWithKeys(fn (Carpeta $c) => [$c->id => $c->idsRuta()]);
        $borradas = Carpeta::whereIn('id', $rutas->flatten()->unique())->whereNotNull('eliminado_at')->pluck('id')->flip();

        return $rutas->map(fn ($ruta) => collect($ruta)->contains(fn ($id) => $borradas->has($id)) ? null : $ruta)->all();
    }

    /** Permisos vigentes del usuario o sus roles sobre esos elementos y carpetas */
    private function nivelesCompartidos(User $user, Collection $elementoIds, Collection $carpetaIds): Collection
    {
        if ($elementoIds->isEmpty() && $carpetaIds->isEmpty()) {
            return collect();
        }
        $roles = $user->roles->pluck('id')->all();

        return Permiso::vigentes()
            ->where(fn ($q) => $q->whereIn('elemento_id', $elementoIds->all() ?: [0])->orWhereIn('carpeta_id', $carpetaIds->all() ?: [0]))
            ->where(fn ($q) => $q->where('usuario_id', $user->id)->when($roles, fn ($q) => $q->orWhereIn('rol_id', $roles)))
            ->get(['elemento_id', 'carpeta_id', 'nivel']);
    }

    /** El nivel más alto entre lo compartido en el elemento y en las carpetas de su ruta */
    private function nivelMayor(Collection $compartidos, ?int $elementoId, array $ruta): ?string
    {
        $niveles = $compartidos
            ->filter(fn ($p) => ($elementoId && $p->elemento_id === $elementoId) || ($p->carpeta_id && in_array($p->carpeta_id, $ruta, true)))
            ->pluck('nivel');

        return collect(Permiso::NIVELES)->last(fn ($nivel) => $niveles->contains($nivel));
    }

    private function usuario(int $userId): ?User
    {
        if (! array_key_exists($userId, $this->usuarios)) {
            $user = User::find($userId);
            $this->usuarios[$userId] = $user?->activo ? $user : null;
        }

        return $this->usuarios[$userId];
    }
}
