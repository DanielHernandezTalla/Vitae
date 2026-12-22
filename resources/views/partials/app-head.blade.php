{{--
    <head> de una app instalable (PWA): favicon, ícono de Apple, manifest, color de la barra y service worker.
    Uso: @include('partials.app-head', ['pwa' => 'chat'])   — la clave es la de resources/brand/apps.json.
    Los archivos los genera `npm run iconos`; el ?v= es la "version" de la app en apps.json.
--}}
@php
    $datosApp = config('apps.' . ($pwa ?? 'gsk'));
    $carpetaApp = 'images/apps/' . ($pwa ?? 'gsk') . '/';
    $versionApp = '?v=' . $datosApp['version'];
@endphp
<link rel="icon" href="{{ asset($carpetaApp . 'favicon.ico') . $versionApp }}" sizes="32x32">
<link rel="icon" href="{{ asset($carpetaApp . 'favicon.svg') . $versionApp }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset($carpetaApp . 'apple-touch-icon.png') . $versionApp }}">
<link rel="manifest" href="{{ '/apps/' . ($pwa ?? 'gsk') . '.manifest.json' . $versionApp }}">
<meta name="theme-color" content="{{ $datosApp['tema'] }}">
{{-- iPhone: al agregarla a la pantalla de inicio abre como app, con este nombre --}}
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $datosApp['corto'] }}">
@if ($datosApp['sw'])
    {{-- Service worker de la app (requiere HTTPS o localhost), limitado a su alcance. Ruta relativa al sitio, no
         asset(): si APP_URL apunta a otro host o puerto, el navegador rechaza un service worker de otro origen. --}}
    <script>
        // ?v= cambia con el contenido: el CDN de Hostinger guarda los .js hasta 7 días y entregaba un sw.js viejo
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register(@js('/' . ltrim($datosApp['sw'], '/') . '?v=' . substr((string) @md5_file(public_path($datosApp['sw'])), 0, 10)), { scope: @js($datosApp['alcance']) }).catch(() => {}));
        }
    </script>
@endif
<script>
    // Instalar como app: Chrome / Edge / Android avisan que se puede instalar. Se guarda el aviso en
    // window.instalarPwa para mostrarlo con un botón "Instalar" (menú de la barra superior, chat...).
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        window.instalarPwa = e;
        window.dispatchEvent(new Event('pwa:instalable'));
    });
    window.addEventListener('appinstalled', () => {
        window.instalarPwa = null;
        window.dispatchEvent(new Event('pwa:instalada'));
    });
</script>
