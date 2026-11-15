<?php

namespace Modules\Archivos\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Archivos\Entities\Cuota;

/**
 * Cuotas de espacio (tabla cuotas):
 * - Personal: solo lo que el usuario tiene en sus carpetas (vigente) y sus versiones; los archivos de módulos no
 *   cuentan. Límite: el del usuario si tiene uno; si no, el mayor de sus roles; si no, el general.
 * - Por módulo (CHAT...): todo lo que el módulo tiene vigente. Modo bloqueo (no deja subir) o aviso (deja pasar).
 * Se cuenta el tamaño de cada elemento aunque el contenido físico se comparta (es lo que el usuario ve).
 */
class CuotasService
{
    // Porcentaje al que se avisa al usuario y, para los módulos, a los administradores
    public const AVISO_USUARIO = 90;

    public const AVISOS_MODULO = [80, 95, 100];

    /** @return array{limite: ?int, modo: string, origen: string} */
    public function limitePersonal(int $userId): array
    {
        $propia = Cuota::where('ambito', 'usuario')->where('ambito_id', (string) $userId)->first();
        if ($propia) {
            return ['limite' => $propia->limite_bytes, 'modo' => $propia->modo, 'origen' => 'usuario'];
        }

        $roles = User::find($userId)?->roles->pluck('id')->map(fn ($id) => (string) $id)->all() ?? [];
        $deRoles = $roles ? Cuota::where('ambito', 'rol')->whereIn('ambito_id', $roles)->get() : collect();
        if ($deRoles->isNotEmpty()) {
            // La más grande; sin límite gana
            $mayor = $deRoles->contains(fn ($c) => $c->limite_bytes === null) ? null : $deRoles->max('limite_bytes');

            return ['limite' => $mayor, 'modo' => 'bloqueo', 'origen' => 'rol'];
        }

        $general = Cuota::where('ambito', 'general')->first();

        return ['limite' => $general?->limite_bytes, 'modo' => $general->modo ?? 'bloqueo', 'origen' => 'general'];
    }

    public function usoPersonal(int $userId): int
    {
        return (int) DB::connection('ARCHIVOS')->selectOne('
            SELECT ISNULL((SELECT SUM(a.tamano) FROM dbo.elementos e JOIN dbo.archivos a ON a.id = e.archivo_id
                           WHERE e.dueno_id = ? AND e.modulo IS NULL AND e.eliminado_at IS NULL), 0)
                 + ISNULL((SELECT SUM(a.tamano) FROM dbo.versiones v JOIN dbo.elementos e ON e.id = v.elemento_id JOIN dbo.archivos a ON a.id = v.archivo_id
                           WHERE e.dueno_id = ? AND e.modulo IS NULL AND e.eliminado_at IS NULL), 0) AS uso
        ', [$userId, $userId])->uso;
    }

    /** @return array{limite: ?int, modo: string} */
    public function limiteModulo(string $modulo): array
    {
        $cuota = Cuota::where('ambito', 'modulo')->where('ambito_id', strtoupper($modulo))->first();

        return ['limite' => $cuota?->limite_bytes, 'modo' => $cuota->modo ?? 'aviso'];
    }

    public function usoModulo(string $modulo): int
    {
        return (int) DB::connection('ARCHIVOS')->selectOne('
            SELECT ISNULL(SUM(a.tamano), 0) AS uso FROM dbo.elementos e JOIN dbo.archivos a ON a.id = e.archivo_id
            WHERE e.modulo = ? AND e.eliminado_at IS NULL
        ', [strtoupper($modulo)])->uso;
    }

    /** Uso y límite del usuario, para la barra de la pantalla */
    public function resumen(int $userId): array
    {
        $limite = $this->limitePersonal($userId)['limite'];
        $uso = $this->usoPersonal($userId);

        return ['uso' => $uso, 'limite' => $limite, 'porcentaje' => $this->porcentaje($uso, $limite), 'aviso' => self::AVISO_USUARIO];
    }

    /** Porcentaje usado (null = sin límite; un límite de 0 cuenta como lleno) */
    public function porcentaje(int $uso, ?int $limite): ?int
    {
        return $limite === null ? null : ($limite === 0 ? 100 : (int) round($uso / $limite * 100));
    }

    /**
     * Antes de subir $bytes: si se pasa del límite y el modo es bloqueo, no deja. Los módulos en modo aviso siempre pasan
     * (los administradores lo ven en Administración).
     */
    public function validarSubida(int $userId, ?string $modulo, int $bytes): void
    {
        [$cuota, $uso] = $modulo === null
            ? [$this->limitePersonal($userId), $this->usoPersonal($userId)]
            : [$this->limiteModulo($modulo), $this->usoModulo($modulo)];

        if ($cuota['limite'] === null || $cuota['modo'] !== 'bloqueo' || $uso + $bytes <= $cuota['limite']) {
            return;
        }

        $mensaje = $modulo === null
            ? 'No te alcanza el espacio: usas ' . $this->legible($uso) . ' de ' . $this->legible($cuota['limite']) . '. Borra lo que ya no uses o pide más espacio a Sistemas.'
            : 'El módulo llegó a su límite de espacio (' . $this->legible($cuota['limite']) . '). Avísale a Sistemas.';

        throw ValidationException::withMessages(['archivo' => $mensaje]);
    }

    public function legible(int $bytes): string
    {
        return match (true) {
            $bytes >= 1073741824 => round($bytes / 1073741824, 1) . ' GB',
            $bytes >= 1048576 => round($bytes / 1048576, 1) . ' MB',
            default => max(1, round($bytes / 1024)) . ' KB',
        };
    }
}
