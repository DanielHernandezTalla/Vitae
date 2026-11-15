<?php

/*
|--------------------------------------------------------------------------
| Apps instalables (PWA) de GSK
|--------------------------------------------------------------------------
|
| La fuente es resources/brand/apps.json: de ahí salen también los íconos, favicons y manifests
| (npm run iconos). Al cambiar el ícono de una app, súbele "version" para que el navegador no use el viejo.
|
*/

return json_decode(file_get_contents(resource_path('brand/apps.json')), true, flags: JSON_THROW_ON_ERROR);
