<?php

namespace Modules\Core\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Events\UsuarioActualizado;
use RuntimeException;

/**
 * Foto de perfil de un usuario de GSK (la misma en GSK y en el chat): recorte cuadrado al centro, 320×320, JPG,
 * en el disco public (avatars/{id}.jpg). Avisa a los módulos con copia del usuario (UsuarioActualizado).
 */
class FotoPerfilService
{
    /** Lado (px) de la foto guardada */
    public const LADO = 320;

    /** @throws RuntimeException con un mensaje para el usuario */
    public function guardar(User $user, UploadedFile $archivo): void
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Falta la extensión GD de PHP en el servidor (php.ini: extension=gd).');
        }

        $origen = @imagecreatefromstring(file_get_contents($archivo->getRealPath()));
        if (! $origen) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $lado = min($ancho, $alto);

        $destino = imagecreatetruecolor(self::LADO, self::LADO);
        // Fondo blanco para PNG/WebP con transparencia (JPG no la soporta)
        imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
        imagecopyresampled(
            $destino, $origen,
            0, 0, intdiv($ancho - $lado, 2), intdiv($alto - $lado, 2),
            self::LADO, self::LADO, $lado, $lado
        );

        ob_start();
        imagejpeg($destino, null, 85);
        $jpg = ob_get_clean();

        imagedestroy($origen);
        imagedestroy($destino);

        // El disco public tiene 'throw' => false: put() devuelve false en vez de lanzar error (p. ej. sin permiso de escritura)
        $disco = Storage::disk('public');
        if (! $disco->put($user->rutaFoto(), $jpg)) {
            Log::error('Perfil: no se pudo escribir la foto', ['user' => $user->id, 'ruta' => $disco->path($user->rutaFoto())]);

            throw new RuntimeException('No se pudo guardar la foto: el servidor no tiene permiso de escritura en ' . $disco->path('avatars') . '.');
        }

        UsuarioActualizado::dispatch($user->id);
    }

    public function eliminar(User $user): void
    {
        Storage::disk('public')->delete($user->rutaFoto());
        UsuarioActualizado::dispatch($user->id);
    }
}
