<?php

namespace Modules\Archivos\Services;

use GdImage;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modules\Archivos\Contratos\Archivos;
use Modules\Archivos\Entities\Acceso;
use Modules\Archivos\Entities\Archivo;
use Modules\Archivos\Entities\Carpeta;
use Modules\Archivos\Entities\Elemento;
use Modules\Archivos\Entities\Version;
use Modules\Archivos\Entities\Vinculo;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Único punto para guardar y servir archivos. Los demás módulos lo usan por el contrato Archivos y nunca leen sus tablas.
 * - El contenido vive en la base ARCHIVOS, en bloques (Almacen). Los archivos anteriores a la fase 1 pueden seguir en
 *   un disco de Laravel (archivos.disco) hasta correr archivos:mover-a-bd.
 * - Sin duplicados: el contenido se identifica por su SHA-256; subir algo que ya existe reutiliza el archivo físico.
 *   Lo que ve el usuario es un elemento (nombre, carpeta, dueño); dos elementos pueden compartir el mismo archivo.
 * - Las imágenes se comprimen al subirlas (ancho máximo y calidad de config('archivos.imagenes')).
 * - Compartir es dar permiso o vincular, no copiar. Quién ve el registro de un módulo lo decide ese módulo.
 * - guardar() / darAcceso() son el modelo anterior que usa el chat; se quitan cuando el chat pase a elementos y vínculos.
 */
class ArchivosService implements Archivos
{
    // Imágenes más grandes que esto no se procesan (GD necesita ~4 bytes por pixel en memoria)
    private const MAX_PIXELES = 40_000_000;

    private const EN_LINEA = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

    public function __construct(
        private Almacen $almacen,
        private TiposVinculo $tipos,
        private PermisosService $permisos,
        private ActividadService $actividad,
        private CuotasService $cuotas,
    ) {
    }

    // ---------- Contrato: elementos y vínculos ----------

    public function subir(UploadedFile $archivo, int $userId, ?string $modulo = null, ?Carpeta $carpeta = null): Elemento
    {
        $this->cuotas->validarSubida($userId, $modulo, (int) $archivo->getSize());

        return $this->crearElemento($this->guardarConMiniatura($archivo, $userId), $archivo->getClientOriginalName(), $userId, $modulo, $carpeta);
    }

    public function nuevaVersion(Elemento $elemento, UploadedFile $archivo, int $userId): Elemento
    {
        $this->cuotas->validarSubida($elemento->dueno_id, $elemento->modulo, (int) $archivo->getSize());

        return $this->cambiarContenido($elemento, $this->guardarConMiniatura($archivo, $userId), $userId, 'Versión ' . ($elemento->version + 1));
    }

    /** Vuelve a una versión anterior: queda como la más nueva y la actual pasa a las anteriores */
    public function restaurarVersion(Elemento $elemento, int $numero, int $userId): Elemento
    {
        $version = Version::where('elemento_id', $elemento->id)->where('numero', $numero)->firstOrFail();

        return $this->cambiarContenido($elemento, $version->archivo, $userId, "Restauró la versión {$numero}");
    }

    /**
     * Versiones del elemento, de la más nueva (la actual) a la más vieja.
     *
     * @return array<int, array{numero: int, actual: bool, nombre: string, tamano: int, fecha: ?string, subido_por: int, archivo_id: int}>
     */
    public function versiones(Elemento $elemento): array
    {
        $actual = [
            'numero' => $elemento->version, 'actual' => true, 'nombre' => $elemento->nombre, 'tamano' => $elemento->archivo->tamano,
            'fecha' => ($elemento->actualizado_at ?? $elemento->creado_at)?->toIso8601String(), 'subido_por' => $elemento->archivo->subido_por,
            'archivo_id' => $elemento->archivo_id,
        ];

        return [$actual, ...Version::with('archivo')->where('elemento_id', $elemento->id)->orderByDesc('numero')->get()
            ->map(fn (Version $v) => [
                'numero' => $v->numero, 'actual' => false, 'nombre' => $v->nombre, 'tamano' => $v->archivo->tamano,
                'fecha' => $v->creado_at?->toIso8601String(), 'subido_por' => $v->subido_por, 'archivo_id' => $v->archivo_id,
            ])->all()];
    }

    /** Respuesta HTTP de una versión anterior (con el nombre que tenía) */
    public function servirVersion(Elemento $elemento, int $numero, bool $enLinea = false): StreamedResponse
    {
        $version = Version::with('archivo')->where('elemento_id', $elemento->id)->where('numero', $numero)->firstOrFail();

        return $this->respuesta($version->archivo, $version->nombre, $enLinea);
    }

    public function crearElemento(Archivo $archivo, string $nombre, int $userId, ?string $modulo = null, ?Carpeta $carpeta = null): Elemento
    {
        if ($modulo !== null && $carpeta) {
            throw new InvalidArgumentException('Los archivos de un módulo no van en carpetas.');
        }

        $nombre = $this->nombreLimpio($nombre);
        if ($modulo === null) {
            $nombre = $this->nombreDisponible($nombre, $userId, $carpeta);
        }

        return Elemento::create([
            'archivo_id' => $archivo->id,
            'nombre' => $nombre,
            'extension' => $this->extension($nombre, $archivo->mime),
            'carpeta_id' => $carpeta?->id,
            'dueno_id' => $userId,
            'modulo' => $modulo !== null ? strtoupper($modulo) : null,
        ]);
    }

    public function vincular(Elemento $elemento, string $tipo, string $registroId, int $userId, ?string $contextoId = null, ?string $etiqueta = null): Vinculo
    {
        $this->tipos->tipo($tipo);   // falla si el módulo no registró el tipo
        $datos = ['elemento_id' => $elemento->id, 'tipo' => $tipo, 'registro_id' => $registroId];

        return Vinculo::vigentes()->where($datos)->first()
            ?? Vinculo::create([...$datos, 'contexto_id' => $contextoId, 'etiqueta' => $etiqueta, 'vinculado_por' => $userId]);
    }

    public function desvincular(string $tipo, string $registroId, int $userId): int
    {
        return Vinculo::vigentes()->where('tipo', $tipo)->where('registro_id', $registroId)
            ->update(['eliminado_at' => now(), 'eliminado_por' => $userId]);
    }

    public function elementosDe(string $tipo, string $registroId): \Illuminate\Support\Collection
    {
        return Elemento::with('archivo')
            ->whereIn('id', Vinculo::vigentes()->where('tipo', $tipo)->where('registro_id', $registroId)->select('elemento_id'))
            ->orderBy('id')
            ->get();
    }

    public function elemento(int|string $id): Elemento
    {
        if (is_int($id) || ctype_digit($id)) {
            return Elemento::findOrFail((int) $id);
        }
        abort_unless(Str::isUuid($id), 404);

        return Elemento::where('uuid', $id)->firstOrFail();
    }

    public function nivel(int $userId, Elemento $elemento): ?string
    {
        return $this->permisos->nivel($userId, $elemento);
    }

    public function puedeVer(int $userId, Elemento $elemento): bool
    {
        return $this->permisos->puedeVer($userId, $elemento);
    }

    public function registrarActividad(Elemento $elemento, string $accion, int $userId, ?string $modulo = null, ?string $detalle = null): void
    {
        $this->actividad->registrar($accion, $userId, $elemento, $modulo, $detalle);
    }

    public function servir(Elemento $elemento, bool $enLinea = false, bool $miniatura = false): StreamedResponse
    {
        $archivo = $elemento->archivo;
        if ($miniatura && $archivo->miniatura_id) {
            $archivo = Archivo::findOrFail($archivo->miniatura_id);
        }

        return $this->respuesta($archivo, $elemento->nombre, $enLinea);
    }

    /**
     * El contenido actual pasa a las versiones anteriores y $archivo queda como el actual. Si es el mismo contenido
     * no cambia nada. Se quedan solo las últimas config('archivos.versiones').
     */
    private function cambiarContenido(Elemento $elemento, Archivo $archivo, int $userId, string $detalle): Elemento
    {
        if ($archivo->id === $elemento->archivo_id) {
            return $elemento;
        }

        DB::connection('ARCHIVOS')->transaction(function () use ($elemento, $archivo) {
            Version::create([
                'elemento_id' => $elemento->id,
                'archivo_id' => $elemento->archivo_id,
                'numero' => $elemento->version,
                'nombre' => $elemento->nombre,
                'subido_por' => $elemento->archivo->subido_por,
            ]);
            $elemento->update(['archivo_id' => $archivo->id, 'version' => $elemento->version + 1]);

            // Las más viejas salen; su contenido lo borra la limpieza si ya nadie lo usa
            $sobran = Version::where('elemento_id', $elemento->id)->orderByDesc('numero')->skip(config('archivos.versiones'))->take(1000)->pluck('id');
            Version::whereIn('id', $sobran)->delete();
        });

        $this->actividad->registrar('version', $userId, $elemento->fresh(), $elemento->modulo, $detalle);

        return $elemento->fresh('archivo');
    }

    private function guardarConMiniatura(UploadedFile $archivo, int $userId): Archivo
    {
        $guardado = $this->guardar($archivo, $userId);
        if (! $guardado->miniatura_id && ($miniatura = $this->miniatura($guardado, $userId))) {
            $guardado->update(['miniatura_id' => $miniatura->id]);
        }

        return $guardado;
    }

    // ---------- Contenido físico ----------

    /** Guarda un archivo subido y devuelve su registro (nuevo o el que ya existía con el mismo contenido) */
    public function guardar(UploadedFile $archivo, int $userId): Archivo
    {
        $this->validar($archivo);

        $ruta = $archivo->getRealPath();
        $hashOriginal = hash_file('sha256', $ruta);
        $nombre = $this->nombreLimpio($archivo->getClientOriginalName());
        $mime = $archivo->getMimeType() ?: 'application/octet-stream';

        // Ya se había subido (tal cual, o es la misma foto antes de comprimirla)
        $existente = Archivo::where('hash', $hashOriginal)->orWhere('hash_original', $hashOriginal)->first();
        if ($existente) {
            return $existente;
        }

        $contenido = null;
        $ancho = $alto = null;
        if ($this->esImagenProcesable($mime)) {
            [$contenido, $ancho, $alto] = $this->comprimir($ruta, $mime, config('archivos.imagenes.ancho_max'));
        }

        // Si comprimir no ayudó, se guarda el original
        $comprimido = $contenido !== null && strlen($contenido) < $archivo->getSize();
        if (! $comprimido) {
            $contenido = file_get_contents($ruta);
            if (str_starts_with($mime, 'image/') && ($medidas = @getimagesize($ruta))) {
                [$ancho, $alto] = $medidas;
            }
        }

        return $this->registrar($contenido, [
            'hash_original' => $comprimido ? $hashOriginal : null,
            'nombre_original' => $nombre,
            'extension' => $this->extension($nombre, $mime),
            'mime' => $mime,
            'tamano_original' => $comprimido ? $archivo->getSize() : null,
            'ancho' => $ancho,
            'alto' => $alto,
            'subido_por' => $userId,
        ]);
    }

    /** Guarda un contenido que no viene de una subida (p. ej. la foto de perfil de GSK). Sin duplicados. */
    public function guardarContenido(string $contenido, string $nombre, string $mime, int $userId): Archivo
    {
        $existente = Archivo::where('hash', hash('sha256', $contenido))->first();
        if ($existente) {
            return $existente;
        }

        $medidas = str_starts_with($mime, 'image/') ? @getimagesizefromstring($contenido) : false;

        return $this->registrar($contenido, [
            'nombre_original' => $this->nombreLimpio($nombre),
            'extension' => $this->extension($nombre, $mime),
            'mime' => $mime,
            'ancho' => $medidas[0] ?? null,
            'alto' => $medidas[1] ?? null,
            'subido_por' => $userId,
        ]);
    }

    /** Miniatura de una imagen (también sin duplicados). Null si no es imagen o ya es pequeña. */
    public function miniatura(Archivo $archivo, int $userId): ?Archivo
    {
        $lado = config('archivos.imagenes.miniatura');
        if (! $this->esImagenProcesable($archivo->mime) || ($archivo->ancho && $archivo->ancho <= $lado * 2)) {
            return null;
        }

        $temporal = tempnam(sys_get_temp_dir(), 'min');
        try {
            file_put_contents($temporal, $this->contenido($archivo));
            [$contenido, $ancho, $alto] = $this->comprimir($temporal, $archivo->mime, $lado * 2);   // * 2: pantallas retina
        } finally {
            @unlink($temporal);
        }

        if ($contenido === null) {
            return null;
        }

        return Archivo::where('hash', hash('sha256', $contenido))->first() ?? $this->registrar($contenido, [
            'nombre_original' => 'min_' . $archivo->nombre_original,
            'extension' => $archivo->extension,
            'mime' => $archivo->mime,
            'ancho' => $ancho,
            'alto' => $alto,
            'subido_por' => $userId,
        ]);
    }

    /** Registra que un recurso de un módulo usa el archivo (p. ej. CHAT / conversacion / 15) */
    public function darAcceso(Archivo $archivo, string $modulo, string $recursoTipo, string $recursoId, int $userId): void
    {
        $datos = ['archivo_id' => $archivo->id, 'modulo' => $modulo, 'recurso_tipo' => $recursoTipo, 'recurso_id' => $recursoId];

        if (! Acceso::vigentes()->where($datos)->exists()) {
            Acceso::create([...$datos, 'otorgado_por' => $userId]);
        }
    }

    public function buscar(int $id): Archivo
    {
        return Archivo::whereNull('eliminado_at')->findOrFail($id);
    }

    /**
     * Respuesta HTTP con el archivo. $enLinea = true para verlo en el navegador (imágenes, PDF);
     * false para descargarlo. $nombre es el que verá el usuario.
     */
    public function respuesta(Archivo $archivo, string $nombre, bool $enLinea = false): StreamedResponse
    {
        // Solo se muestran en el navegador tipos que no pueden ejecutar código (un SVG o HTML se descarga)
        $enLinea = $enLinea && in_array($archivo->mime, self::EN_LINEA, true);

        $cabeceras = [
            'Content-Type' => $archivo->mime,
            'Cache-Control' => 'private, max-age=31536000, immutable',   // el contenido de un id nunca cambia
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($archivo->disco !== Almacen::DISCO) {
            return $this->respuestaDisco($archivo, $nombre, $enLinea, $cabeceras);
        }

        // El nombre alterno (solo ASCII) es para navegadores que no entienden filename*
        $disposicion = HeaderUtils::makeDisposition($enLinea ? 'inline' : 'attachment', $nombre, str_replace('%', '', Str::ascii($nombre)));

        return new StreamedResponse(function () use ($archivo) {
            foreach ($this->almacen->leer($archivo->id, $archivo->bloques) as $bloque) {
                echo $bloque;
                flush();
            }
        }, 200, [...$cabeceras, 'Content-Length' => $archivo->tamano, 'Content-Disposition' => $disposicion]);
    }

    public function contenido(Archivo $archivo): string
    {
        return $archivo->disco === Almacen::DISCO
            ? $this->almacen->contenido($archivo->id, $archivo->bloques)
            : Storage::disk($archivo->disco)->get($archivo->ruta);
    }

    // ---------- Internos ----------

    private function validar(UploadedFile $archivo): void
    {
        $max = config('archivos.max_mb');

        if (! $archivo->isValid()) {
            throw ValidationException::withMessages(['archivo' => "No se pudo subir el archivo (máximo {$max} MB)."]);
        }
        if ($archivo->getSize() > $max * 1024 * 1024) {
            throw ValidationException::withMessages(['archivo' => "El archivo pesa más de {$max} MB."]);
        }

        $extension = strtolower($archivo->getClientOriginalExtension());
        if (in_array($extension, config('archivos.extensiones_bloqueadas'), true)) {
            throw ValidationException::withMessages(['archivo' => "No se permiten archivos .{$extension}."]);
        }
    }

    /** Crea el registro y guarda el contenido en la misma transacción. Si otro proceso guardó lo mismo al mismo tiempo, lo reutiliza. */
    private function registrar(string $contenido, array $datos): Archivo
    {
        $hash = hash('sha256', $contenido);

        try {
            return DB::connection('ARCHIVOS')->transaction(function () use ($contenido, $datos, $hash) {
                $archivo = Archivo::create([
                    ...$datos,
                    'hash' => $hash,
                    'disco' => Almacen::DISCO,
                    'tamano' => strlen($contenido),
                    'bloques' => $this->almacen->bloques(strlen($contenido)),
                ]);
                $this->almacen->guardar($archivo->id, $contenido);

                return $archivo;
            });
        } catch (QueryException $e) {
            return Archivo::where('hash', $hash)->first() ?? throw $e;
        }
    }

    /** Archivos anteriores a la fase 1 que siguen en un disco de Laravel */
    private function respuestaDisco(Archivo $archivo, string $nombre, bool $enLinea, array $cabeceras): StreamedResponse
    {
        $disco = Storage::disk($archivo->disco);
        // El registro existe pero el archivo no está en este servidor (p. ej. subido desde otro con la misma base)
        abort_unless($disco->exists($archivo->ruta), 404);

        return $enLinea
            ? $disco->response($archivo->ruta, $nombre, $cabeceras, 'inline')
            : $disco->download($archivo->ruta, $nombre, $cabeceras);
    }

    private function esImagenProcesable(?string $mime): bool
    {
        return in_array($mime, config('archivos.imagenes.tipos'), true);
    }

    /**
     * Reduce la imagen a $anchoMax (sin agrandarla), la endereza según su EXIF y la vuelve a codificar.
     *
     * @return array{0: ?string, 1: ?int, 2: ?int} contenido, ancho, alto (null si no se pudo procesar)
     */
    private function comprimir(string $ruta, string $mime, int $anchoMax): array
    {
        $medidas = @getimagesize($ruta);
        if (! $medidas || $medidas[0] * $medidas[1] > self::MAX_PIXELES) {
            return [null, $medidas[0] ?? null, $medidas[1] ?? null];
        }

        $imagen = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($ruta),
            'image/png' => @imagecreatefrompng($ruta),
            'image/webp' => @imagecreatefromwebp($ruta),
            default => false,
        };
        if (! $imagen) {
            return [null, $medidas[0], $medidas[1]];
        }

        if ($mime === 'image/jpeg') {
            $imagen = $this->enderezar($imagen, $this->orientacionExif($ruta));
        } else {
            // PNG y WebP: conservar la transparencia al volver a codificar
            imagealphablending($imagen, false);
            imagesavealpha($imagen, true);
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        if ($ancho > $anchoMax) {
            $nuevoAlto = (int) round($alto * $anchoMax / $ancho);
            $reducida = imagecreatetruecolor($anchoMax, $nuevoAlto);
            if ($mime !== 'image/jpeg') {
                imagealphablending($reducida, false);
                imagesavealpha($reducida, true);
            }
            imagecopyresampled($reducida, $imagen, 0, 0, 0, 0, $anchoMax, $nuevoAlto, $ancho, $alto);
            imagedestroy($imagen);
            [$imagen, $ancho, $alto] = [$reducida, $anchoMax, $nuevoAlto];
        }

        $calidad = config('archivos.imagenes.calidad');
        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($imagen, null, $calidad),
            'image/png' => imagepng($imagen, null, 9),
            'image/webp' => imagewebp($imagen, null, $calidad),
        };
        $contenido = ob_get_clean();
        imagedestroy($imagen);

        return [$contenido ?: null, $ancho, $alto];
    }

    /** Lee la orientación EXIF de un JPEG sin la extensión exif (las fotos de celular la usan en lugar de girar la imagen) */
    private function orientacionExif(string $ruta): int
    {
        $f = fopen($ruta, 'rb');
        $inicio = fread($f, 65536);
        fclose($f);

        $app1 = strpos($inicio, "Exif\0\0");
        if ($app1 === false) {
            return 1;
        }

        $tiff = $app1 + 6;
        $little = substr($inicio, $tiff, 2) === 'II';
        $u16 = fn ($pos) => unpack($little ? 'v' : 'n', substr($inicio, $pos, 2))[1] ?? 0;
        $u32 = fn ($pos) => unpack($little ? 'V' : 'N', substr($inicio, $pos, 4))[1] ?? 0;

        $ifd = $tiff + $u32($tiff + 4);
        $entradas = $u16($ifd);
        for ($i = 0; $i < $entradas; $i++) {
            $entrada = $ifd + 2 + $i * 12;
            if ($entrada + 12 > strlen($inicio)) {
                break;
            }
            if ($u16($entrada) === 0x0112) {
                return $u16($entrada + 8) ?: 1;
            }
        }

        return 1;
    }

    private function enderezar(GdImage $imagen, int $orientacion): GdImage
    {
        // 2 espejo, 3 de cabeza, 4 espejo vertical, 5 transpuesta, 6 girada a la izquierda, 7 transversa, 8 a la derecha
        if (in_array($orientacion, [2, 7], true)) {
            imageflip($imagen, IMG_FLIP_HORIZONTAL);
        } elseif (in_array($orientacion, [4, 5], true)) {
            imageflip($imagen, IMG_FLIP_VERTICAL);
        }

        $grados = match ($orientacion) {
            3 => 180,
            5, 6, 7 => -90,   // imagerotate gira en sentido contrario al reloj: -90 = a la derecha
            8 => 90,
            default => 0,
        };
        if ($grados === 0) {
            return $imagen;
        }

        $girada = imagerotate($imagen, $grados, 0);
        imagedestroy($imagen);

        return $girada;
    }

    /** Como en Windows: si el nombre ya existe en la carpeta, "Contrato (2).pdf", "Contrato (3).pdf"... */
    private function nombreDisponible(string $nombre, int $userId, ?Carpeta $carpeta): string
    {
        $extension = pathinfo($nombre, PATHINFO_EXTENSION);
        $base = $extension === '' ? $nombre : mb_substr($nombre, 0, -mb_strlen($extension) - 1);
        $like = str_replace(['[', '%', '_'], ['[[]', '[%]', '[_]'], $base) . '%';

        // La collation de la base no distingue mayúsculas: "contrato.pdf" choca con "Contrato.pdf"
        $ocupados = Elemento::vigentes()->whereNull('modulo')
            ->when($carpeta, fn ($q) => $q->where('carpeta_id', $carpeta->id), fn ($q) => $q->whereNull('carpeta_id')->where('dueno_id', $userId))
            ->where('nombre', 'like', $like)
            ->pluck('nombre')->map(fn ($n) => mb_strtolower($n))->flip();

        $candidato = $nombre;
        for ($i = 2; $ocupados->has(mb_strtolower($candidato)); $i++) {
            $candidato = "{$base} ({$i})" . ($extension === '' ? '' : ".{$extension}");
        }

        return $candidato;
    }

    private function nombreLimpio(string $nombre): string
    {
        $nombre = trim(preg_replace('/[\x00-\x1F\\\\\/:*?"<>|]+/u', '_', $nombre)) ?: 'archivo';

        return mb_strimwidth($nombre, 0, 200);
    }

    private function extension(string $nombre, string $mime): ?string
    {
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));

        return preg_match('/^[a-z0-9]{1,10}$/', $extension) ? $extension : (explode('/', $mime)[1] ?? null);
    }
}
