<?php

namespace App\Support;

use Composer\Script\Event;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\PackageManifest;

/**
 * Scripts de Composer que corren dentro del mismo proceso. En el hosting compartido de Hostinger proc_open está
 * deshabilitado, así que "@php artisan ..." (que abre otro proceso) hace fallar el composer install del despliegue.
 */
class ComposerScripts
{
    /** Lo mismo que "php artisan package:discover": genera bootstrap/cache/packages.php */
    public static function descubrirPaquetes(Event $event): void
    {
        $vendor = $event->getComposer()->getConfig()->get('vendor-dir');
        require_once $vendor . '/autoload.php';

        $base = dirname($vendor);
        (new PackageManifest(new Filesystem, $base, $base . '/bootstrap/cache/packages.php'))->build();

        $event->getIO()->write('<info>Paquetes de Laravel descubiertos (bootstrap/cache/packages.php).</info>');
    }
}
