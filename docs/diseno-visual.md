# Vitae — Diseño visual

2 de diciembre de 2026 · Daniel

Prototipo navegable de referencia: https://claude.ai/artifact/BnFHjwBCVYvUgTXgHpEgik

**Vigente:** "Diseño de computadora (v1.2)" y "Diseño móvil", al final. Donde choquen con lo demás, mandan ellos. El Diseño híbrido del 2 de diciembre (https://claude.ai/artifact/9yogFNdrhFK3GXZ5fZNYhP) quedó retirado en la fase E4 y se conserva solo como historia.

## Dirección y principios

La app se ve como tus hojas "Mi rutina diaria" y "Mi semana organizada": azul marino, fondos gris azulado suaves, tarjetas redondeadas y destellos dorados como detalle. Se siente ordenada y tranquila, como una libreta bien cuidada.

- **Calma primero.** Fondos claros, mucho espacio y pocas cosas a la vez. Nada grita.
- **El dorado se gana.** El color de acento solo aparece en logros: un paso cumplido, una racha, un día al 100%, el botón principal.
- **Los números mandan en Finanzas.** Cifras grandes y claras; verde solo para dinero que entra o ganancia, rojo solo para lo que sale, deuda o pérdida.
- **Tarjetas como tus hojas.** Cada bloque es una tarjeta blanca con esquinas redondeadas y su encabezado en forma de etiqueta, igual que "MAÑANA" o "NOCHE" en tu hoja.
- **Celular primero.** Todo se diseña para una mano: lo que más usas, abajo y al alcance del pulgar.

## Colores

Son 8 colores base, definidos como variables CSS y conectados a Tailwind, para que el modo oscuro cambie solo con la clase `dark`.

| Token | Uso | Claro | Oscuro |
| --- | --- | --- | --- |
| `ink` | Títulos, texto principal, barra de pestañas activa | `#1E2A44` | `#E6EBF3` |
| `muted` | Texto secundario, fechas, etiquetas | `#5F6B80` | `#98A3B8` |
| `bg` | Fondo de la app | `#F2F5F9` | `#0E1422` |
| `surface` | Tarjetas y hojas | `#FFFFFF` | `#172033` |
| `soft` | Encabezados de tarjeta, casillas vacías, campos | `#E1E7F0` | `#243049` |
| `gold` | Acento: logros, rachas, botón principal | `#E5A93B` | `#F0BC55` |
| `gain` | Ingresos, ganancias, plusvalía | `#2F8A68` | `#4DB38C` |
| `loss` | Gastos, deudas, minusvalía, atrasos | `#C2483F` | `#E2756C` |

**Colores de etiquetas** (Mi semana, igual que tu leyenda): Gym `#E5A93B`, Trabajo `#8A94A6`, Cocinar `#2FA37C`, Novia `#E0566B`, Dejar listo `#2E9BD6`, Pendientes `#8B6FD6`, Descanso `#7C8CE0`.

**Escala de ánimo** (de Muy mal a Excelente): `#C2483F`, `#E08A4F`, `#D9B84A`, `#79B88E`, `#2F8A68`.

Texto sobre dorado siempre en `ink`, nunca en blanco, para que se lea bien.

## Tipografía

Tres fuentes de Google Fonts, cada una con un trabajo, como en tus hojas: letras altas y firmes para títulos, una fuente amable para leer, y un toque escrito a mano solo en detalles.

| Fuente | Rol | Dónde |
| --- | --- | --- |
| **Barlow Condensed** 600 | Títulos y etiquetas de bloque | "Hoy", "MAÑANA", "NOCHE", nombres de sección |
| **Nunito Sans** 400 / 600 / 700 | Texto y números | Todo lo demás: listas, formularios, cifras |
| **Caveat** 600 | Toque a mano | Solo la frase del día y el saludo; nunca en datos |

**Escala** (celular / escritorio):

| Estilo | Tamaño | Uso |
| --- | --- | --- |
| Título de pantalla | 32 / 40 px, Barlow Condensed | Encabezado grande de cada sección |
| Cifra grande | 34 / 44 px, Nunito Sans 700, números tabulares | Patrimonio, saldo, balance |
| Encabezado de tarjeta | 15 px, Barlow Condensed, mayúsculas, espaciado 0.08em | Etiquetas tipo "MAÑANA" |
| Texto | 16 px, interlineado 1.5 | Pasos, tareas, movimientos |
| Secundario | 13 px, `muted` | Fechas, notas, categorías |
| Pestañas | 11 px, 600 | Barra inferior |

Las cifras de dinero usan `font-variant-numeric: tabular-nums` para que las columnas se alineen.

## Logo e ícono de la app

El logo es el destello dorado de tus hojas: una estrella de cuatro puntas con un destello pequeño al lado, sobre un cuadro azul marino redondeado. Simple, se reconoce en pequeño y no depende de texto.

- **Ícono de la app:** cuadro `#1E2A44` con esquinas de 22%, destello grande `#E5A93B` al centro y uno pequeño arriba a la derecha.
- **Logo completo:** el destello + "Vitae" en Barlow Condensed 600, color `ink`.
- **Versiones:** clara (fondo marino), oscura (fondo `#0E1422`) y monocromática para la barra de estado.
- **Archivos para la PWA:** SVG maestro, PNG de 192 y 512 px, `maskable` de 512 px con margen de seguridad del 20%, `apple-touch-icon` de 180 px y `favicon.svg`.
- **Prompt para Ideogram** (si quieres una versión más pulida): "Minimal app icon, four-pointed golden sparkle star with a small secondary sparkle, on a deep navy rounded square, flat vector, no text, soft and calm, centered".

SVG de referencia del destello (viewBox 40×40), el mismo del prototipo:

```svg
<svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
  <path d="M18 6 C19 15 22 18 31 19 C22 20 19 23 18 32 C17 23 14 20 5 19 C14 18 17 15 18 6Z" fill="#E5A93B"/>
  <path d="M32 3 C32.4 6.4 33.4 7.4 36 7.8 C33.4 8.2 32.4 9.2 32 12 C31.6 9.2 30.6 8.2 28 7.8 C30.6 7.4 31.6 6.4 32 3Z" fill="#E5A93B"/>
</svg>
```

## Componentes

Cada componente se construye una vez como componente Blade y se reutiliza en toda la app.

| Componente | Cómo se ve | Detalles |
| --- | --- | --- |
| Tarjeta | Fondo `surface`, esquinas 20 px, borde 1 px `soft`, sin sombra | Padding 18 px en celular, 24 px en escritorio |
| Encabezado de tarjeta | Etiqueta tipo pestaña en `soft` con texto en mayúsculas, como "MAÑANA" en tu hoja | Puede llevar ícono a la izquierda y avance a la derecha ("7 de 11") |
| Botón principal | Fondo `gold`, texto `ink` 700, esquinas 14 px, alto 48 px | Uno por pantalla como máximo |
| Botón secundario | Fondo `ink`, texto `surface` | Guardar, agregar |
| Botón suave | Fondo transparente, borde `soft`, texto `ink` | Cancelar, opciones |
| Casilla de paso | Círculo de 28 px con borde 2 px `muted`; marcada: relleno `gold` con palomita `ink` | Toda la fila es tocable, mínimo 48 px de alto |
| Círculo de semana | Igual que tus hojas: círculo vacío, marcado en `gold`, gris tenue si no aplica ese día | Hoy con anillo `ink` |
| Chip de etiqueta | Punto de color + texto, fondo con el color al 12% | Mi semana y categorías |
| Campo de texto | Fondo `bg`, borde `soft`, esquinas 12 px, 16 px de letra | Foco: borde `gold` de 2 px |
| Cifra de dinero | Nunito Sans 700 tabular; `+` en `gain`, `−` en `loss` | Formato `$1,250.50` |
| Barra de avance | 8 px de alto, fondo `soft`, relleno `gold` | Rutina, plazo de inversiones, categorías |
| Hoja inferior | Sube desde abajo, esquinas superiores 24 px, asa gris arriba, fondo oscurecido detrás | Todos los formularios en celular |
| Botón "+" | Círculo de 56 px `gold` con "+" `ink`, flotando sobre la barra de pestañas a la derecha | Abre captura rápida |
| Barra de pestañas | Fondo `surface`, borde superior `soft`, 5 íconos con texto | Activa: ícono `ink` dentro de una píldora `gold` al 20% |
| Barra lateral (escritorio) | 248 px, fondo `surface`, logo arriba, secciones, Ajustes al pie | Activa: fondo `soft` y texto `ink` 700 |
| Aviso (toast) | Píldora `ink` con texto `surface`, arriba al centro, 2.5 s | Con "Deshacer" cuando aplica |
| Estado vacío | Destello dorado pequeño, una línea que explica y un botón para empezar | Nunca una pantalla en blanco |

## Pantallas

En celular todo va en una columna con la barra de pestañas abajo; en escritorio, barra lateral a la izquierda y contenido en 2 columnas con ancho máximo de 1200 px.

| Pantalla | Celular | Escritorio |
| --- | --- | --- |
| Hoy | Encabezado marino curvo con saludo en Caveat, fecha grande y un destello dorado; debajo, tarjetas: ánimo, rutina del momento, lo que sigue en Mi semana, pendientes y finanzas | Encabezado igual a lo ancho; columna izquierda ánimo y rutina, derecha agenda, pendientes y finanzas |
| Rutina de hoy | Tarjetas por bloque con encabezado tipo etiqueta e ícono (sol, botella, luna, calendario), como tu hoja; el bloque del momento abierto | Los 4 bloques en cuadrícula de 2 × 2 |
| Rutina semanal | Tabla de tu hoja: pasos a la izquierda, círculos L–D a la derecha, un bloque a la vez | La hoja completa, todos los bloques |
| Mi semana | Fila de 7 días arriba (el de hoy en píldora `ink`); agenda del día en lista con hora, chip de etiqueta y casilla | Cuadrícula como tu hoja: filas × 7 días, la columna de hoy con fondo `gold` al 8%; notas de la semana abajo |
| Tareas | Grupos en tarjetas; Atrasadas con encabezado `loss` | Lista a la izquierda, detalle a la derecha |
| Diario | Tira de ánimo arriba, editor a pantalla completa con fondo `surface` | Editor al centro, calendario de ánimo a la derecha |
| Patrimonio | Cifra grande del patrimonio neto, cambio del mes en `gain` o `loss`, gráfica de línea pequeña, barra apilada por grupo y lista de cuentas | Cifra y gráfica grande arriba; grupos y cuentas en 2 columnas; vencimientos y pagos a la derecha |
| Cuenta | Saldo grande, botones Gasto / Ingreso / Transferir / Conciliar, movimientos por día | Igual, con filtros por fecha y categoría |
| Inversión a plazo | Barra de avance del plazo, días restantes, ganado a la fecha y estimado al vencer | Igual, con historial de pagos mensuales |
| Acciones | Resultado total arriba en `gain` o `loss`; tarjeta por posición con títulos, costo, valor, % y fecha del precio | Tabla de posiciones con columnas ordenables y gráfica del instrumento seleccionado |

**Gráficas:** línea de 2 px en `ink`, área debajo al 8%, sin cuadrícula pesada; el último punto en `gold`. Ganancia o pérdida siempre con signo y color.

## Íconos, movimiento, modo oscuro y accesibilidad

**Íconos:** Lucide (`blade-lucide-icons`), trazo de 1.75 px, 22 px en pestañas y 20 px en listas. Bloques de rutina: sol (Mañana), botella (Durante el día), luna (Noche), calendario (Semanal). El destello del logo se usa como ícono de logro.

**Movimiento:** solo cuando responde a lo que haces.

- Marcar un paso: la casilla se llena de dorado con un pequeño rebote (150 ms).
- Completar un bloque al 100%: un destello dorado breve junto al encabezado.
- Hojas inferiores: suben en 250 ms y se cierran deslizando hacia abajo.
- Sin animaciones de entrada en cada tarjeta. Con `prefers-reduced-motion`, todo se desactiva.

**Modo oscuro:** sigue al sistema por defecto, con opción en Ajustes (Automático / Claro / Oscuro). Usa los valores oscuros de la tabla de colores; el encabezado de Hoy pasa a `surface` con el destello dorado.

**Accesibilidad y celular:**

- Zonas táctiles de mínimo 44 × 44 px.
- Contraste mínimo 4.5:1 en texto.
- Foco visible con anillo `gold` de 2 px en teclado.
- Respetar la muesca y la barra de inicio con `env(safe-area-inset-*)`.
- `theme-color` `#1E2A44` en claro y `#0E1422` en oscuro, para que la barra de estado combine.
- Campos de monto con `inputmode="decimal"` para abrir el teclado numérico.

## Diseño híbrido (retirado el 22 de diciembre de 2026)

Decidido el 2 de diciembre: Vitae no pierde el diseño del proyecto base, lo extiende. **En computadora se queda el esqueleto de la base con la identidad de Vitae; en celular se queda la app de Vitae con piezas de la base.** Maqueta: canvas "Vitae híbrido" (enlace arriba), con la hoja "Sistema híbrido" que marca el origen de cada pieza.

| Pieza | Origen | Cómo queda |
| --- | --- | --- |
| Menú en computadora | Base | `x-navegacion.lateral`: riel de secciones (72 px, `#172033`) + panel marino (`#1E2A44`) con las pantallas por categoría, favoritos, recientes y filtro. Sustituye a la barra lateral de 248 px. |
| Pantalla actual / sección elegida | Híbrido | Dorado sólido con texto ink (antes rojo MTISS). |
| Buscador Ctrl K | Base | `x-navegacion.buscador`; en celular, lupa en la barra superior. |
| Encabezado de pantalla | Base | `x-page-header variante="oscuro"`: marino con cuadrícula y anillo dorado (`x-fondo-mtiss`), migas Sección › Pantalla, ícono en pastilla dorada, título en Barlow Condensed y botón principal dorado. Hoy usa el mismo fondo con el saludo en Caveat. |
| Área de trabajo | Base | Cuadrícula clara (`.mtiss-cuadricula-clara`, `#F2F5F9`); en oscuro, `#0E1422`. |
| Tarjetas, etiquetas, botones, casillas, avance | Vitae | Igual que en Componentes. |
| Tablas | Híbrido | `dsh-table` con encabezado marino y línea dorada; cifras con signo y color de Vitae. En celular se vuelven tarjetas por día. |
| Filtros, chips, KPIs | Base | Patrón de catálogo y reporte de la base, con tarjetas de 20 px. KPIs solo en reportes. |
| Celular: barra superior | Híbrido | Marino con cuadrícula: logo, buscador y cuenta. |
| Celular: pestañas, botón "+", hojas inferiores | Vitae | Igual que en Componentes. |
| Celular: pantallas de una sección | Base | El carrusel de módulos de la base se vuelve el selector de pantallas de la sección (Patrimonio, Cuentas, Movimientos…), pegado arriba. |

Navegación y pantallas salen de la base de datos, como en la base: cada pantalla nueva de un módulo se registra en `type_permissions` (en el script SQL del módulo) para aparecer en el panel, en el carrusel del celular, en el buscador y en favoritos. Los módulos de Vitae y el Core tienen el color `#E5A93B` en `modulos`.

## Marca final y patrones

Decidido el 2 de diciembre en el canvas "Logo de Vitae" (https://claude.ai/artifact/VouGmAat777ZNcZaafVLzg). Sustituye al destello suelto como logo (el destello sigue siendo el ícono de logro).

- **Isotipo: "Anillo del día"** (variante A de la vuelta 3). Una pincelada que empieza delgada y engrosa hasta el destello dorado, cierra el 75 % de la vuelta y lleva un destello chico de acompañante. En 16–32 px se usa la versión simplificada (trazo parejo, un solo destello).
- **Logotipo:** "Vitae" escrito a mano (Caveat 700) con el destello dorado como punto de la i. Componente `<x-vitae-logo>` (`tono="claro"` sobre oscuro, `tono="oscuro"` sobre claro, `:texto="false"` solo el isotipo).
- **Archivos:** `npm run marca` (resources/brand/vitae-marca.mjs) genera los SVG en `public/images/brand/vitae-*.svg`; después `npm run iconos -- gsk` genera los íconos de la app (PNG, maskable, favicon, insignia) y el manifest. No se editan a mano.

| Patrón | Dónde | Archivo |
| --- | --- | --- |
| Constelación (destellos y puntos tenues) | Encabezados oscuros (`x-fondo-mtiss`, `x-page-header variante="oscuro"`) | `vitae-constelacion.svg`, mosaico de 140 px |
| Órbitas (pinceladas alrededor del sol o la luna) | Encabezado de Hoy: sol de 5:00 a 19:00, luna el resto | `vitae-orbitas-manana.svg`, `vitae-orbitas-noche.svg` |
| Puntos de la semana (7 × 7 con destellos dorados) | Estados vacíos de pantalla completa (`<x-estado-vacio ilustracion>`) | `vitae-puntos.svg`, mosaico de 196 px |
| Cielo según la hora: amanecer (5–9), día (9–17), atardecer (17–19) y noche; el sol o la luna recorre el anillo | Login y pantallas de autenticación (`x-auth.shell`) | `<x-auth.cielo>` y `resources/css/cielo.css` |
| Escena de noche (luna, anillo tenue, destello perdido) | Páginas de error (`x-error-card`) | `vitae-noche.svg` |

Cada lugar tiene su propio fondo para que la app no se vea igual en todos lados; todos salen de las mismas piezas (destello, pincelada del anillo y puntos de la semana). Todo es ilustración propia en SVG, sin imágenes de internet.

## Diseño de computadora (v1.2)

Aprobado el 21 de diciembre de 2026 (prototipo "Vitae móvil", fila Computadora). En 1024 px o más **reemplaza al Diseño
híbrido** en todas las pantallas, también las de administración del Core (fase E4). Mismos colores, letra y
piezas que el Diseño móvil (abajo), sin cortes por media query.

- **Barra lateral** (`x-navegacion.lateral-vitae`, 248 px): fondo `#E9E9EE` (oscuro `#161618`) con línea a la derecha. Logo,
  buscador (Ctrl K), las secciones Hoy, Plan, Finanzas, Diario y Administración (solo con el Core) con ícono Lucide de 18 px, y debajo de la sección abierta
  sus pantallas (las de `type_permissions`). Renglones de 34 px (`.v-lado-item`); la pantalla actual en óvalo blanco con
  sombra leve (`.v-lado-actual`; oscuro `#2E2E32`) y el ícono de la sección abierta en azul. Abajo, la
  cuenta: inicial en círculo azul, nombre, enlace a Ajustes y Cerrar sesión.
- **Encabezado** (`x-encabezado-escritorio`): renglón chico gris (la sección, la fecha en Hoy, o "‹ Regresar" en un
  detalle), título de 34 px semibold y subtítulo. Acciones a la derecha: píldoras con texto (la primera azul,
  `.v-btn-principal`; las demás `.v-btn-secundario`) y la campana como botón redondo.
- **Contenido:** fondo liso `canvas`, ancho máximo 1080 px, márgenes de 40 px. Tarjetas de 20 px de radio.
- **Hojas:** ventana centrada de 480 px, radio 22 px, título de 20 px y botón cerrar redondo.
- **Pantallas (fase E2), una sola vista para los dos tamaños:** Hoy en dos columnas (izquierda Rutina con todos sus
  pasos y Pendientes completos; derecha Lo que sigue, Ánimo con las cinco caritas y Dinero con Patrimonio neto). Tareas y
  Rutina con las listas agrupadas del celular; Tareas lleva el panel de detalle a la derecha desde 1280 px y, entre 1024 y
  1280, abre la misma hoja como ventana. Rutina en cuadrícula de 2 × 2. Mi semana: el mapa de los 7 días en grande a la
  izquierda (22 px por hora, con el nombre de cada actividad) y la agenda del día a la derecha. Diario: editor a la
  izquierda, tira de 28 días y entradas a la derecha.
- **Finanzas (fase E3), también una sola vista:** Patrimonio en dos columnas (izquierda neto con su gráfica, las cuentas
  como tarjetas de color en cuadrícula de 3, Todo tu dinero y Últimos movimientos; derecha Pendiente, Este mes,
  Presupuesto / Ingresos / Gastos fijos y Próximos vencimientos). El detalle de cuenta usa la tarjeta del color de la
  cuenta y los botones redondeados del celular, con las demás cuentas a la izquierda. Inversiones y Acciones: el total
  y la lista a la izquierda, Por atender o Resultado a la derecha; las posiciones de Acciones siguen como tabla en
  computadora. Las pantallas de una sola columna (Presupuesto, Ingresos, Gastos fijos, detalles) miden 768 px y van
  alineadas a la izquierda, con el título. Las barras de avance que no son de la rutina son azules (`.v-avance-azul`).
- **Ajustes, Avisos y login (fase E4):** Ajustes en dos columnas (izquierda Perfil y Categorías; derecha, 380 px, cuenta,
  huella, avisos y cerrar sesión). Avisos en una columna de 768 px alineada a la izquierda. Login: el cielo según la
  hora llena la pantalla y el formulario va a la derecha en una tarjeta de vidrio (`.v-cristal`, solo en estas pantallas).
- **Administración (fase E4):** misma barra lateral: es la última sección de la lista y abre su inicio (`/core`) con todas
  sus opciones. Cada sección con pantallas lleva una flecha que las enseña sin salir de donde estás. Los catálogos
  miden hasta 1280 px: filtros y tabla en tarjetas de 20 px de radio, encabezados de tabla en gris sin fondo, botones en
  píldora y modales con encabezado claro e ícono azul. En el celular, las tablas se desplazan a los lados.
- **Buscador (Ctrl K):** íconos azules sobre `soft`; la estrella de cada renglón lo pone o quita de favoritos.

## Diseño móvil

Aprobado el 17 de diciembre de 2026. Prototipo "Vitae móvil": https://claude.ai/artifact/PZmCSsWVLivwX6fKC4PUqQ.
Aplica en el celular (menos de 1024 px) y ahí manda sobre todo lo anterior. En computadora, ver "Diseño de computadora".

**Dirección:** limpio y ligero, al estilo de las apps de Apple. Fondo gris claro, listas blancas redondeadas, una letra
neutra y pocos pesos. El azul marca lo que se toca; el dorado queda solo para el avance de la rutina.

| Token | Uso | Claro | Oscuro |
| --- | --- | --- | --- |
| `canvas` | Fondo | `#F2F2F7` | `#000000` |
| `surface` | Listas, tarjetas y hojas | `#FFFFFF` | `#1C1C1E` |
| `ink` | Texto | `#111318` | `#F4F4F6` |
| `muted` | Texto secundario | `#66666E` | `#A3A3AC` |
| `soft` | Campos, selector, riel | `#E8E8ED` | `#2E2E32` |
| `linea` | Separadores | `#DCDCE1` | `#38383C` |
| `borde` | Casilla sin marcar | `#8E8E97` | `#7C7C85` |
| `azul` | Enlaces e íconos de acción | `#2B62C9` | `#82ABFF` |
| `boton` | Botón principal y casilla marcada, con texto blanco | `#2B62C9` | `#2F6BDB` |
| `gold` | Avance de la rutina | `#D39B35` | `#E0B05A` |
| `gain` / `loss` | Dinero que entra / deuda, atraso | `#1C7A45` / `#B8352D` | `#4CC98A` / `#FF8A80` |

- **Letra:** Inter (npm); en iPhone, la del sistema. Pesos 400, 500 y 600, nunca más. Título de pantalla 34 px, título de
  sección 20 px, texto 17 px, secundario 14 px, pestañas 11 px. Sin Barlow, sin mayúsculas sostenidas y sin Caveat.
- **Piezas** (`resources/css/app.css`): `.v-lista` y `.v-fila` (listas de 24 px de radio, filas de 52 px o más),
  `.v-seccion` (título con enlace a la derecha), `.v-teja` (ícono blanco en cuadro de color), `.v-casilla`,
  `.v-selector` (segmentos), `.v-redondo` (botón circular de 44 px), `.v-vidrio` (barra y "+" translúcidos), `.v-liga`.
- **Encabezado:** fondo claro, título grande a la izquierda y botones circulares a la derecha. En un detalle: Regresar a
  la izquierda y título al centro.
- **Barra de abajo:** flotante, 4 pestañas; la activa en azul sobre un óvalo gris. El "+" va aparte, a la derecha.
- **Sin** fondos ilustrados, cuadrícula ni franja marina en el celular.
- **Movimiento:** 120–340 ms, solo al tocar; nada con `prefers-reduced-motion`.
