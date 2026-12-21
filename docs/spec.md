# Vitae — Especificación de la app

Dec 2, 2026 · @Daniel

## Visión y alcance

Vitae es una app web personal, hecha en Laravel e integrada a tu proyecto base con usuarios y roles, para administrar cada día en un solo lugar: pendientes, hábitos, diario y dinero. Se usa desde la computadora y desde el celular; en el celular se instala en la pantalla de inicio y se comporta como app nativa.

**Principios de diseño**

- **Registrar en menos de 5 segundos.** Cualquier captura (un gasto, un pendiente, un hábito) se hace con 1 o 2 toques desde donde estés.
- **Hoy primero.** La pantalla principal responde "¿qué tengo hoy y cómo voy?" sin navegar.
- **Móvil primero, escritorio aprovechado.** El celular es para capturar y revisar; la computadora para planear, ver historial y reportes.
- **Privado por diseño.** Es tu vida: datos aislados por usuario, diario cifrado, respaldos diarios.
- **Crecer por módulos.** Cada módulo es independiente; agregar uno nuevo (metas, salud, contactos) no rompe los demás.

**Entra en la v1**

| Módulo | Qué hace |
| --- | --- |
| Hoy | Tablero del día: ánimo, hábitos, pendientes y dinero |
| Tareas | Pendientes con fecha, prioridad y notas |
| Rutina y Mi semana | Rutina por bloques (mañana, día, noche, semanal) para marcar cada día, y calendario semanal con tu plan y lo que hiciste |
| Diario | Una entrada por día con estado de ánimo |
| Finanzas | Cuentas, deudas, inversiones a plazo y a la vista, acciones y patrimonio neto |

**No entra en la v1** (parte de esto llega con el "Rediseño móvil (v1.1)"): metas a largo plazo, presupuestos por categoría, tareas y gastos recurrentes, notificaciones push, precios de acciones automáticos, cuentas en dólares, modo sin conexión, compartir con otras personas.

## Decisiones técnicas

La propuesta es quedarte en Laravel + Blade, con controladores clásicos, Alpine.js para la interactividad y Tailwind para el diseño, y hacer la app instalable como PWA. No necesitas Livewire, Vue ni React: los formularios funcionan con POST normal y Alpine les da la sensación de app (marcar sin recargar, autoguardado, hojas que suben).

| Tema | Decisión | Por qué |
| --- | --- | --- |
| Backend | Laravel 11/12 sobre tu proyecto base | Ya lo tienes |
| Vistas | Blade con componentes (`<x-...>`) y layouts | Es tu stack actual |
| Interactividad | Alpine.js + `fetch` a los mismos controladores, que responden JSON cuando la petición lo pide | Marcar hábitos, completar tareas y autoguardar sin recargar, sin escribir una API aparte |
| Estilos | Tailwind CSS con Vite | Responsivo con `md:` / `lg:` y modo oscuro con `dark:` |
| Autenticación | La de tu proyecto base, con usuarios y roles de Spatie Laravel Permission y "recordarme" | En el celular no te pide login cada vez |
| App en el celular | PWA: `manifest.webmanifest` con `display: standalone` + service worker mínimo | Se instala en la pantalla de inicio, sin barra del navegador |
| Base de datos | SQL Server (`DANIELHT`), base `VITAE` y `VITAE_TEST` para los tests; tablas con scripts SQL repetibles (`database/sql/README.md`), no migraciones | Es lo que trae el proyecto base (decidido el 2 de diciembre) |
| Zona horaria | `America/Hermosillo` guardada por usuario; `timestamps` en UTC | "Hoy" depende de tu hora local, no de la del servidor |
| Fechas de día | Columnas `DATE` (ej. `due_date`, `occurred_on`) | Un gasto o hábito pertenece a un día, no a un instante |
| Dinero | Montos en centavos enteros con signo; precios y cantidades de acciones en decimal con `brick/math`; todo en MXN | Evita errores de redondeo con decimales |
| Idioma | `es_MX`, fechas con Carbon `locale('es')` | Toda la interfaz en español |

**Una sola base, dos interfaces.** Las mismas vistas cambian de forma con Tailwind según el ancho de pantalla:

- **Celular (< 768 px):** barra de pestañas fija abajo, botón flotante "+" para capturar rápido, formularios en hojas que suben desde abajo (bottom sheets), listas a todo el ancho, zonas táctiles de mínimo 44 px, respeto a la muesca con `env(safe-area-inset-*)`.
- **Escritorio (≥ 1024 px):** barra lateral fija a la izquierda, contenido en 2 o 3 columnas, formularios en modales, atajos de teclado (`N` nuevo pendiente, `G` nuevo gasto).

**Patrón de interacción.** Cada formulario funciona sin JavaScript (POST y redirección). Alpine lo intercepta, envía con `fetch` (cabeceras `Accept: application/json` y `X-CSRF-TOKEN`) y actualiza la pantalla al instante. El controlador responde `$request->wantsJson() ? response()->json($modelo) : back()`.

## Usuarios, roles y permisos

Vitae se integra al proyecto base: usa sus usuarios, su login y Spatie Laravel Permission. No se instala otro sistema de autenticación.

- **Un permiso por módulo:** `tareas`, `rutina`, `semana`, `diario`, `finanzas`. El administrador crea roles y elige qué módulos incluye cada uno (ej. "Personal" con todos, u otro solo con Rutina y Tareas).
- **Rol Administrador** (ya existe): administra usuarios y roles. Se le asignan también los 5 permisos para que él mismo use la app.
- **Menú y rutas filtrados:** cada grupo de rutas lleva `middleware('can:<permiso>')`; la barra de pestañas y la barra lateral solo muestran los módulos permitidos. Hoy muestra solo los bloques de módulos permitidos.
- **Datos privados siempre:** cada persona solo ve sus propios datos, aunque sea administrador. El administrador maneja cuentas y roles, nunca lee diarios, rutinas ni finanzas de otros. Se garantiza con el trait `BelongsToUser` y las policies.
- **Usuario nuevo:** al crearlo se siembran sus categorías de finanzas, filas y etiquetas de Mi semana, en blanco (el Anexo solo se carga para Daniel).
- **Seeder de permisos:** `VitaePermissionsSeeder` crea los 5 permisos y el rol "Personal" con todos.

* [x] Un usuario sin el permiso `finanzas` no ve el módulo ni puede abrir sus rutas (403)
* [ ] El administrador no puede ver datos de otro usuario por ninguna ruta
* [x] Crear un usuario le siembra su configuración inicial vacía

## Módulos y funcionalidades

Cada módulo trae sus reglas y la lista de comprobación para darlo por terminado. Las casillas sirven para ir marcando mientras programas.

### Hoy (pantalla de inicio)

Resume el día actual en la zona horaria del usuario, en este orden:

1. **Encabezado:** saludo según la hora (Buenos días / tardes / noches) y la fecha larga, ej. "Miércoles 2 de diciembre".
2. **Ánimo:** 5 botones (Muy mal → Excelente). Un toque guarda; tocar el mismo otra vez lo quita. Enlace a escribir en el diario.
3. **Rutina del momento: el bloque que toca según la hora (Mañana, Durante el día o Noche) con sus pasos para marcar, su avance y enlace a la rutina completa. Debajo, lo que sigue hoy en Mi semana (ej. "Gym 5:20 a 6:30")**.
4. **Pendientes:** atrasados (en rojo), los de hoy y los sin fecha; máximo 7, con enlace "Ver todos". Campo para agregar uno con fecha de hoy.
5. **Finanzas:** gastado hoy, patrimonio neto, inversiones por liquidar y pagos de tarjeta próximos.

- [x] Todo se calcula con la fecha local del usuario, no la del servidor
- [x] Cada bloque se actualiza sin recargar la página
- [ ] Carga en menos de 1 segundo con 1 año de datos

### Tareas

- **Campos:** título (obligatorio, máx. 200), notas (opcional), fecha (opcional), prioridad (normal / alta).
- **Grupos:** Atrasadas, Hoy, Mañana, Próximas, Sin fecha y Completadas (plegadas, últimas 30).
- **Orden dentro del grupo:** prioridad alta primero, luego fecha, luego `position` (arrastrar para reordenar en escritorio).
- **Completar:** guarda `completed_at`; desmarcar lo vuelve a `null`.
- **Borrar:** borrado suave (soft delete) con aviso "Deshacer" por 5 segundos.
- **Celular:** deslizar a la derecha completa, a la izquierda borra.

* [x] Crear, editar, completar, borrar y deshacer
* [x] Una tarea vencida y sin completar aparece en Atrasadas
* [x] Cambiar la fecha la mueve de grupo sin recargar

### Rutina diaria (hábitos)

Tu rutina se divide en 4 bloques, igual que tu hoja "Mi rutina diaria": **Mañana**, **Durante el día**, **Noche** y **Semanal**. Cada día ves la lista de lo que te toca y vas marcando cada paso.

- **Pasos:** nombre (ej. "Vaso de agua al levantarte"), bloque, orden dentro del bloque, días en que aplica (todos, o solo algunos: "Gym (los lunes descanso)" aplica de martes a domingo) y nota opcional.
- **Bloques diarios** (Mañana, Durante el día, Noche): cada paso se marca una vez por día.
- **Bloque Semanal** (cortarte las uñas, cambiar sábanas, barrer…): se marca una vez en la semana, el día que lo hagas; queda hecho hasta el domingo y se reinicia el lunes.
- **Vista "Hoy" de la rutina:** los 4 bloques con sus pasos de hoy, cada uno con su casilla grande y su avance ("Mañana 7 de 11"). El bloque del momento se muestra abierto y primero, según la hora: Mañana hasta las 12:00, Durante el día hasta las 19:00, Noche después. Los otros quedan plegados.
- **Vista semanal de la rutina:** la tabla de tu hoja, pasos × L M M J V S D, con círculos marcados, vacíos o en gris si ese día no aplica. En celular se ve un bloque a la vez con desplazamiento lateral; en escritorio, completa.
- **Avance del día:** porcentaje de pasos cumplidos; un día con 100% queda marcado en el calendario.
- **Racha y cumplimiento** por paso: días seguidos cumplidos (los días que no aplican no la rompen) y % de los últimos 30 días.
- **Corregir días pasados:** se puede marcar o desmarcar cualquier día de la semana actual o anterior, nunca un día futuro.
- **Frase del día** (como tu "Tip extra"): texto corto editable que aparece al pie de la rutina.

* [x] Un paso que no aplica hoy no aparece en la lista del día
* [x] Un paso semanal marcado el miércoles aparece hecho hasta el domingo y vacío el lunes siguiente
* [x] El bloque abierto cambia según la hora local
* [x] La tabla semanal coincide con lo marcado día por día

### Mi semana (calendario)

Es tu hoja "Mi semana organizada" dentro de la app: un calendario de lunes a domingo que muestra lo que **vas a hacer** (tu plan) y lo que **hiciste**.

- **Filas del plan** (editables): Despertar, Gym, Trabajo, Tarde y noche, Dejar listo, Dormir. Puedes agregar, renombrar u ordenar filas.
- **Actividades:** cada celda (fila × día) tiene una o más actividades con texto, hora de inicio y fin opcionales ("5:20 a 6:30") y una etiqueta de color.
- **Etiquetas de color** (editables, como tu leyenda): Gym, Trabajo, Cocinar, Novia, Dejar listo, Pendientes de la semana, Descanso.
- **Semana tipo:** defines tu plan una vez y se repite todas las semanas. Puedes cambiar una semana en particular (ej. "este jueves no hay visita") sin tocar la plantilla.
- **Lo que hiciste:** cada actividad de hoy o días pasados se puede marcar como hecha u omitida. Los días pasados muestran palomita o tachado; el día de hoy aparece resaltado.
- **El calendario junta todo:** además del plan, cada día muestra el avance de tu rutina (ej. "82%"), las tareas con fecha de ese día y, si quieres, tu ánimo del diario.
- **Notas de la semana:** tarjetas de texto libre como "Noches de visita" y "Cocina", que acompañan a la semana tipo.
- **Celular:** selector de días (L M M J V S D) arriba y la agenda del día en lista vertical, ordenada por hora. **Escritorio:** la cuadrícula completa de 7 columnas, igual a tu hoja.
- **Navegación:** semana anterior / siguiente; las semanas pasadas quedan como historial.

* [x] Cambiar la semana tipo actualiza las semanas futuras, no las pasadas
* [x] Un cambio de una sola semana no modifica la plantilla
* [x] Cada día muestra plan, avance de rutina y tareas con fecha
* [x] En celular, la agenda del día se lee sin desplazamiento lateral

### Diario

- **Una entrada por día** (única por usuario y fecha): estado de ánimo 1–5 (opcional) y texto (opcional).
- **Autoguardado** 1 segundo después de dejar de escribir, con indicador "Guardando… / Guardado".
- **Navegación** con flechas día anterior / siguiente; no se permiten días futuros.
- **Tira de ánimo** de los últimos 28 días en colores; tocar un cuadro abre ese día.
- **Lista** de entradas anteriores con un extracto de 120 caracteres; búsqueda por fecha.
- **Privacidad:** el texto se guarda cifrado en la base (cast `encrypted` de Laravel).

* [x] Escribir, salir y volver conserva el texto
* [x] Si se borran el texto y el ánimo, la entrada se elimina
* [x] El texto no se puede leer directamente en la base de datos

### Finanzas y patrimonio

Es tu libro contable personal: cada peso vive en una cuenta, cada movimiento cambia su saldo exacto, y una pantalla te dice cuánto vale todo lo que tienes y si tus inversiones van ganando o perdiendo. Todo en pesos (MXN).

**Tipos de cuenta**

| Grupo | Tipo | Ejemplos | Qué controla |
| --- | --- | --- | --- |
| Disponible | Efectivo | Cartera | Saldo |
| Disponible | Cuenta bancaria / ahorro | Débito, nómina | Saldo |
| Inversión pasiva | A plazo | CETES, pagarés de Sofipo | Inversiones con fecha de vencimiento y tasa |
| Inversión pasiva | A la vista | Cuentas que pagan rendimiento diario | Saldo + tasa anual vigente |
| Acciones | Casa de bolsa | Bursanet | Efectivo en la casa de bolsa + posiciones en ETFs y acciones |
| Deudas | Tarjeta de crédito | Cualquier tarjeta | Lo que debes, límite, fecha de corte y de pago |
| Deudas | Crédito personal | Préstamos | Lo que debes y lo que falta por pagar |

Cada cuenta tiene nombre, institución, saldo inicial, fecha de apertura, color, y se puede archivar al cerrarla.

**Movimientos (el saldo exacto)**

El saldo de una cuenta es su saldo inicial más la suma de sus movimientos; nunca se escribe a mano. "Tenía 50, gasté 1, me quedan 49" sale solo.

- **Gasto:** cuenta de origen, monto, categoría, fecha, nota. Pagado con tarjeta de crédito, aumenta tu deuda en esa tarjeta; no toca tu banco.
- **Ingreso:** cuenta destino, monto, categoría.
- **Transferencia:** de una cuenta a otra; no es gasto ni ingreso, solo mueve dinero. Cubre pasar de tu banco a Bursanet o a una Sofipo, retirar efectivo, y **pagar la tarjeta** o **abonar al crédito** (con la opción de separar cuánto fue a intereses, que sí cuenta como gasto).
- **Rendimiento:** dinero que te pagó una inversión.
- **Conciliar saldo:** escribes el saldo real que ves en tu banco o app y la diferencia se registra sola, como rendimiento si es una cuenta a la vista o como ajuste en las demás. Así tu app y tu banco siempre cuadran.
- **Captura en celular:** el botón "+" abre una hoja con selector Gasto / Ingreso / Transferencia, teclado numérico, cuenta (recuerda la última usada) y categoría; tres toques.

**Tarjetas de crédito y créditos**

- Tarjeta: límite, día de corte y día límite de pago. Muestra deuda actual, crédito disponible y "paga antes del…".
- Crédito personal: monto original, pago fijo y fecha de término (opcionales). Muestra lo que debes y cuánto has pagado.
  Con tasa mensual, frecuencia (mensual o quincenal), pago fijo y fecha del primer pago arma su tabla de pagos: los
  hechos (capital, intereses y saldo de cada uno) y los que faltan (estimados), el próximo pago, cuándo terminas y los
  intereses por pagar. El botón Pagar propone el pago y sus intereses (saldo × tasa, ÷ 2 en quincenal), editables.

**Inversiones a plazo (CETES, pagarés)**

- Al crear una: institución (cuenta), monto, tasa anual, fecha de inicio y plazo en días. La app calcula la **fecha de vencimiento** y la **ganancia estimada** bruta con interés simple, monto × tasa × días / 360, marcada como estimada. Lo que cuenta siempre es el interés real que capturas al cobrar. También eliges cómo paga: al vencimiento o cada mes.
- Mientras corre: días que faltan, % del plazo cumplido y **cuánto llevas ganado** a la fecha (proporcional a los días).
- Al vencer aparece como "Por liquidar" en Hoy y en Finanzas. Tú capturas el **interés neto exacto** que te pagaron y eliges: **reinvertir** (crea una nueva inversión con capital, o capital más intereses) o **dejar el dinero disponible** en esa institución o transferirlo a otra cuenta.
- Historial de inversiones liquidadas con ganancia real vs. estimada.

**Inversiones a plazo con pago mensual**

- Cada mes, en la fecha de pago, aparece "Interés por cobrar" en Hoy y en Finanzas.
- Capturas el interés real que te depositaron; queda disponible en la cuenta que elijas, mientras el capital sigue invertido hasta el vencimiento.
- La inversión muestra cuántos pagos llevas, cuánto has cobrado y cuánto falta.

**Inversiones a la vista**

- Cada cuenta guarda su **tasa anual vigente** y su historial de tasas (cuando la institución la cambia, registras la nueva desde la fecha indicada).
- La app **estima** el rendimiento diario (saldo × tasa / 365) y lo que llevas en el mes.
- Lo real llega al **conciliar saldo**: escribes lo que te muestra la app de la institución y la diferencia queda como rendimiento real.

**Acciones y ETFs (Bursanet)**

- **Instrumentos:** clave de pizarra (ej. `VOO`), nombre y tipo (ETF o acción). Todo en pesos, como lo muestra Bursanet.
- **Compra:** fecha, instrumento, cantidad (admite fracciones), precio por título y comisión con IVA. Sale del efectivo de la casa de bolsa.
- **Venta, total o parcial:** igual que la compra; el dinero regresa al efectivo de la casa de bolsa y se calcula la **ganancia realizada** de esa venta.
- **Dividendos:** monto neto recibido por instrumento.
- **Costo promedio:** el costo de cada posición es el promedio ponderado de tus compras, incluidas comisiones. Una venta parcial no cambia el costo promedio de lo que sigue en tu poder.
- **Precio actual:** lo capturas cuando quieras revisar, en una pantalla con todas tus posiciones y un campo por cada una. Cada captura queda en el **historial de precios** con su fecha, para ver una gráfica de cómo se ha movido.
- **Por posición:** títulos, costo promedio, costo total, valor actual, **plusvalía o minusvalía** en pesos y % y fecha del último precio.
- **Resultado total del portafolio:** ganancia no realizada (lo que tienes) + ganancia realizada (lo que vendiste) + dividendos − comisiones = **si le ganaste o le perdiste**, en pesos y en %.

**Patrimonio (una pantalla)**

- **Patrimonio neto** = disponible + inversión pasiva (capital invertido; los intereses cuentan al cobrarse) + acciones a valor actual − deudas.
- Desglose por grupo y por cuenta, con su peso en %.
- **Evolución:** la app guarda una foto de tu patrimonio cada día a las 23:59 y muestra la gráfica por mes.
- **Próximos vencimientos** de inversiones a plazo y **próximos pagos** de tarjetas.
- Gastos e ingresos del mes por categoría, como antes, ahora sin contar las transferencias.

* [x] El saldo de cada cuenta coincide con saldo inicial + movimientos
* [x] Una transferencia no cambia el patrimonio neto, salvo la parte de intereses
* [x] Un gasto con tarjeta aumenta la deuda y no toca el banco
* [x] Una inversión a plazo muestra vencimiento, días restantes y ganancia estimada y a la fecha
* [x] Liquidar con reinversión crea la nueva inversión con el capital elegido
* [x] Una venta parcial calcula la ganancia realizada con el costo promedio y deja ese costo igual
* [x] El resultado del portafolio cuadra con compras, ventas, dividendos y comisiones
* [x] Conciliar un saldo deja la cuenta igual al saldo real escrito

## Modelo de datos

Son 18 tablas propias más `users`. Todo cuelga de `user_id`, así la app sirve para una persona hoy y para varias mañana sin cambiar el esquema. Todas las tablas llevan `id` y `timestamps`.

**users** (la de Laravel, más 3 columnas)

| Columna | Tipo | Notas |
| --- | --- | --- |
| timezone | string(64) | Default `America/Hermosillo` |
| currency | char(3) | Default `MXN` |
| locale | string(8) | Default `es_MX` |

**tasks**

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| title | string(200) | Obligatorio |
| notes | text, null |  |
| due\_date | date, null | Día local |
| priority | tinyInteger | 0 normal, 1 alta |
| position | unsignedInteger | Orden manual |
| completed\_at | timestamp, null | `null` = pendiente |
| deleted\_at | timestamp, null | Soft delete |

Índice: `(user_id, completed_at, due_date)`.

**habits**

Cada fila es un paso de tu rutina.

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| name | string(100) | Ej. "Lavarme la cara (CeraVe)" |
| block | enum: morning, day, night, weekly | Mañana, Durante el día, Noche, Semanal |
| days\_of\_week | json, null | `null` = todos los días; si no, `[2,3,4,5,6,7]` (ISO: 1 lunes … 7 domingo). No aplica a `weekly` |
| position | unsignedInteger | Orden dentro del bloque |
| note | string(255), null |  |
| archived\_at | timestamp, null |  |

**habit\_logs**

| Columna | Tipo | Notas |
| --- | --- | --- |
| habit\_id | foreignId | `cascadeOnDelete` |
| date | date | Día cumplido |

Único: `(habit_id, date)`. Marcar = insertar, desmarcar = borrar la fila. Un paso `weekly` cuenta como hecho si tiene un registro entre el lunes y el domingo de esa semana.

La frase del día ("Tip extra") vive en `users.daily_tip`, string(255), null.

No se estima retención de ISR: la ganancia real es la que capturas al cobrar. En inversiones con pago mensual, cada cobro es un movimiento `interest` ligado por `term_deposit_id`.

**schedule\_rows** (filas de Mi semana)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| name | string(50) | Despertar, Gym, Trabajo, Tarde y noche, Dejar listo, Dormir |
| position | unsignedInteger |  |

**schedule\_tags** (etiquetas de color)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| name | string(50) | Gym, Trabajo, Cocinar, Novia, Dejar listo, Pendientes, Descanso |
| color | string(7) | Hex |
| position | unsignedInteger |  |

**schedule\_items** (la semana tipo, plantilla)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| schedule\_row\_id | foreignId | `cascadeOnDelete` |
| schedule\_tag\_id | foreignId, null | `nullOnDelete` |
| day\_of\_week | tinyInteger | 1 lunes … 7 domingo |
| title | string(100) | Ej. "Novia desde las 19:00" |
| start\_time | time, null |  |
| end\_time | time, null |  |
| position | unsignedInteger | Orden dentro de la celda |

**schedule\_entries** (lo que pasa en cada semana real)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| schedule\_item\_id | foreignId, null | De qué actividad de la plantilla viene; `null` si se agregó solo para esa semana |
| schedule\_row\_id | foreignId |  |
| schedule\_tag\_id | foreignId, null |  |
| date | date | Día concreto |
| title | string(100) |  |
| start\_time | time, null |  |
| end\_time | time, null |  |
| position | unsignedInteger |  |
| status | enum: planned, done, skipped | Default `planned` |
| is\_customized | boolean | `true` si se editó solo en esa semana |

Índice: `(user_id, date)`.

**Cómo se arma cada semana.** El servicio `WeekPlanner::ensureWeek($lunes)` copia la plantilla a `schedule_entries` la primera vez que se abre una semana. Cambiar la plantilla actualiza las entradas de semanas futuras que no tengan `is_customized`; las semanas pasadas no se tocan, así quedan como historial de lo que hiciste.

**week\_notes** (notas como "Noches de visita" y "Cocina")

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| title | string(50) |  |
| body | text | Una línea por punto |
| position | unsignedInteger |  |

**journal\_entries**

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| date | date |  |
| mood | tinyInteger, null | 1 a 5 |
| body | text, null | Cast `encrypted` |

Único: `(user_id, date)`.

**categories**

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| type | enum: expense, income |  |
| name | string(50) |  |
| icon | string(16), null | Emoji |
| color | string(7), null |  |
| position | unsignedInteger |  |
| archived\_at | timestamp, null |  |

Único: `(user_id, type, name)`. Un seeder crea las categorías iniciales al registrarse el usuario.

**accounts**

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| name | string(60) | Ej. "BBVA nómina", "Supertasas 1 año" |
| institution | string(60), null |  |
| kind | enum: cash, bank, fixed\_term, demand\_yield, brokerage, credit\_card, loan | Define grupo y pantalla |
| opening\_balance\_cents | bigInteger | Con signo; deudas en negativo |
| opened\_on | date |  |
| balance\_cents | bigInteger | Saldo en caché, lo mantiene `Ledger`; se puede recalcular |
| credit\_limit\_cents | unsignedBigInteger, null | Solo tarjetas |
| statement\_day / due\_day | tinyInteger, null | Día de corte y límite de pago, solo tarjetas |
| loan\_original\_cents, loan\_monthly\_payment\_cents | unsignedBigInteger, null | Solo créditos |
| loan\_ends\_on | date, null | Solo créditos |
| color | string(7), null |  |
| position | unsignedInteger |  |
| archived\_at | timestamp, null |  |

**transactions** (el libro de movimientos)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| account\_id | foreignId | `restrictOnDelete` |
| type | enum: expense, income, transfer, interest, dividend, adjustment, deposit\_lock, deposit\_release, trade |  |
| amount\_cents | bigInteger | **Con signo**: entra +, sale − |
| category\_id | foreignId, null | Obligatorio en expense e income; las transferencias no llevan |
| transfer\_group | uuid, null | Une las 2 filas de una transferencia (sale de una cuenta, entra a otra) |
| term\_deposit\_id | foreignId, null | Si el movimiento viene de una inversión a plazo |
| stock\_trade\_id | foreignId, null | Si viene de una compra o venta |
| security\_id | foreignId, null | Para dividendos |
| occurred\_on | date |  |
| note | string(255), null |  |
| deleted\_at | timestamp, null | Soft delete |

Índices: `(user_id, occurred_on)`, `(account_id, occurred_on)`, `(transfer_group)`. Un pago de tarjeta de $1,000 con $120 de intereses son 3 filas: −1,000 en el banco, +880 en la tarjeta (transfer) y +120 en la tarjeta como expense, categoría Intereses.

**account\_rates** (tasas de las cuentas a la vista)

| Columna | Tipo | Notas |
| --- | --- | --- |
| account\_id | foreignId | `cascadeOnDelete` |
| annual\_rate | decimal(6,4) | Ej. `0.1200` = 12% |
| effective\_from | date | La tasa vigente es la última con fecha ≤ hoy |

**term\_deposits** (inversiones a plazo)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| account\_id | foreignId | Institución donde está |
| name | string(60), null | Ej. "CETES 364" |
| principal\_cents | unsignedBigInteger | Capital |
| annual\_rate | decimal(6,4) |  |
| started\_on | date |  |
| term\_days | unsignedSmallInteger | Ej. 28, 91, 182, 364, 365 |
| matures\_on | date | `started_on + term_days` |
| estimated\_interest\_cents | unsignedBigInteger | Bruto: capital × tasa × días / 360 |
| payout | unsignedBigInteger | Enum: at\_maturity, monthly. Cómo paga intereses |
| actual\_interest\_cents | unsignedBigInteger, null | Neto real, lo capturas al liquidar |
| status | enum: active, matured, settled | `matured` = venció y falta liquidar |
| settled\_on | date, null |  |
| renewed\_from\_id | foreignId, null | Si es reinversión de otra |

Crear una inversión registra un `deposit_lock` (−capital del disponible de esa cuenta); liquidarla, un `deposit_release` (+capital) y un `interest` (+interés neto real). Una tarea diaria del scheduler pasa a `matured` las que vencen ese día.

**securities** (instrumentos)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| ticker | string(20) | Ej. `VOO`; único por usuario |
| name | string(100) |  |
| kind | enum: etf, stock |  |

**security\_prices** (historial de precios capturados)

| Columna | Tipo | Notas |
| --- | --- | --- |
| security\_id | foreignId | `cascadeOnDelete` |
| price | decimal(18,4) | Precio por título en MXN |
| priced\_on | date | Único: `(security_id, priced_on)`; capturar dos veces el mismo día reemplaza |

**stock\_trades** (compras y ventas)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| account\_id | foreignId | La casa de bolsa |
| security\_id | foreignId |  |
| side | enum: buy, sell |  |
| quantity | decimal(18,6) | Admite fracciones |
| price | decimal(18,4) | Por título |
| commission\_cents | unsignedBigInteger | Comisión con IVA |
| traded\_on | date |  |
| realized\_gain\_cents | bigInteger, null | Solo ventas: (precio × cantidad − comisión) − costo promedio × cantidad |

Cada operación genera su movimiento `trade` en el efectivo de la casa de bolsa. Para cuentas con decimales usa `brick/math` o `bcmath`, nunca `float`.

**net\_worth\_snapshots** (foto diaria del patrimonio)

| Columna | Tipo | Notas |
| --- | --- | --- |
| user\_id | foreignId | `cascadeOnDelete` |
| taken\_on | date | Único: `(user_id, taken_on)` |
| available\_cents, passive\_cents, stocks\_cents, debts\_cents, net\_worth\_cents | bigInteger | Totales por grupo y patrimonio neto |

**Modelos Eloquent:** un trait `BelongsToUser` con un global scope `where user_id = auth()->id()` y que asigna `user_id` al crear. Así ninguna consulta puede mezclar datos de otro usuario por accidente.

## Pantallas y navegación

Son 5 secciones principales con el mismo contenido en celular y escritorio; lo que cambia es el marco: pestañas abajo en el celular, barra lateral en la computadora.

**Inventario de pantallas**

| Pantalla | Ruta | Celular | Escritorio |
| --- | --- | --- | --- |
| Hoy | `/` | Bloques apilados en una columna | 2 columnas: ánimo y rutina a la izquierda, pendientes, agenda y dinero a la derecha |
| Tareas | `/tareas` | Lista por grupos; deslizar para completar o borrar | Lista + panel de detalle a la derecha al seleccionar |
| Rutina de hoy | `/rutina` | Los 4 bloques; el del momento abierto, casillas grandes | Los 4 bloques en 2 columnas |
| Rutina semanal | `/rutina/semana/{lunes?}` | Un bloque a la vez, pasos × L–D con desplazamiento lateral | La tabla completa de tu hoja |
| Mi semana | `/semana/{lunes?}` | Selector L M M J V S D + agenda del día en lista | Cuadrícula filas × 7 días + notas de la semana abajo |
| Editar semana tipo | `/semana/plantilla` | Lista por día con botón "+" | Cuadrícula editable, arrastrar actividades entre celdas |
| Diario | `/diario/{fecha?}` | Editor a pantalla completa | Editor al centro, calendario de ánimo al lado |
| Finanzas | `/finanzas/...` | Pestañas Patrimonio, Cuentas, Movimientos e Inversiones; hojas inferiores para capturar | Patrimonio con gráfica de evolución; cuentas en columna lateral y detalle al centro |
| Ajustes | `/ajustes` | Desde el avatar en Hoy | Al pie de la barra lateral |
| Login / registro | `/login` | Pantalla simple | Igual, centrada |

**Captura rápida.** En el celular, el botón flotante "+" (encima de la barra de pestañas) abre una hoja con 3 opciones: Pendiente, Gasto, Entrada de diario. En escritorio, los mismos atajos están en la barra lateral y con teclado.

**Reglas de interfaz móvil**

- Barra de pestañas: Hoy, Tareas, Rutina, Diario, Finanzas; dentro de Rutina, un selector arriba "Hoy | Semana | Mi semana"; icono + texto; la activa resaltada.
- Encabezado grande con el título de la sección, que se encoge al hacer scroll.
- Formularios como hojas inferiores (bottom sheets), nunca modales centrados.
- Retroalimentación inmediata: el cambio se ve al instante con Alpine y, si el servidor responde con error, se revierte y se muestra un aviso.
- Modo oscuro automático según el sistema (`dark:` de Tailwind).
- `theme-color` y `apple-mobile-web-app-status-bar-style` para que la barra de estado combine con la app.

## Rutas y controladores

Cada módulo tiene sus controladores con rutas tipo resource, todas dentro de `Route::middleware(['auth'])`. Las acciones rápidas (marcar, completar, autoguardar) son rutas propias que Alpine llama con `fetch` y que responden JSON.

**Rutas (`routes/web.php`)**

| Método | URI | Controlador@método | Uso |
| --- | --- | --- | --- |
| GET | `/` | `TodayController@index` | Pantalla Hoy |
| GET | `/tareas` | `TaskController@index` | Lista por grupos |
| POST | `/tareas` | `TaskController@store` | Crear |
| PUT | `/tareas/{task}` | `TaskController@update` | Editar |
| PATCH | `/tareas/{task}/toggle` | `TaskController@toggle` | Completar o reabrir (JSON) |
| DELETE | `/tareas/{task}` | `TaskController@destroy` | Borrado suave |
| POST | `/tareas/{id}/restore` | `TaskController@restore` | Deshacer borrado |
| POST | `/tareas/reorder` | `TaskController@reorder` | Guardar orden (JSON) |
| DELETE | `/tareas/completadas` | `TaskController@clearCompleted` | Borrar completadas |
| GET | `/rutina` | `RoutineController@today` | Rutina de hoy por bloques |
| GET | `/rutina/semana/{monday?}` | `RoutineController@week` | Tabla pasos × L–D |
| POST | `/rutina/pasos` | `HabitController@store` | Crear paso |
| PUT | `/rutina/pasos/{habit}` | `HabitController@update` | Editar paso |
| POST | `/rutina/pasos/{habit}/toggle` | `HabitController@toggle` | Marcar o desmarcar un día; `date` en el cuerpo (JSON) |
| PATCH | `/rutina/pasos/{habit}/archive` | `HabitController@archive` | Archivar |
| POST | `/rutina/pasos/reorder` | `HabitController@reorder` | Orden dentro del bloque (JSON) |
| GET | `/semana/{monday?}` | `WeekController@show` | Mi semana: plan, avance y tareas |
| PATCH | `/semana/entradas/{entry}` | `ScheduleEntryController@update` | Marcar hecha u omitida, o cambiar solo esta semana (JSON) |
| POST | `/semana/entradas` | `ScheduleEntryController@store` | Agregar una actividad solo a una semana |
| DELETE | `/semana/entradas/{entry}` | `ScheduleEntryController@destroy` | Quitarla de esa semana |
| GET | `/semana/plantilla` | `ScheduleTemplateController@edit` | Editar semana tipo |
| POST / PUT / DELETE | `/semana/plantilla/actividades/{item?}` | `ScheduleItemController` | Actividades de la plantilla |
| POST / PUT / DELETE | `/semana/filas/{row?}`, `/semana/etiquetas/{tag?}`, `/semana/notas/{note?}` | `ScheduleRowController`, `ScheduleTagController`, `WeekNoteController` | Filas, etiquetas y notas |
| GET | `/diario/{date?}` | `JournalController@show` | Editor del día |
| PUT | `/diario/{date}` | `JournalController@upsert` | Autoguardar ánimo y texto (JSON) |
| GET | `/finanzas` | `NetWorthController@index` | Patrimonio: neto, desglose, evolución, vencimientos y pagos |
| GET / POST / PUT | `/finanzas/cuentas/{account?}` | `AccountController` | Listar, ver detalle con movimientos, crear y editar cuentas |
| PATCH | `/finanzas/cuentas/{account}/archive` | `AccountController@archive` | Archivar cuenta |
| POST | `/finanzas/cuentas/{account}/conciliar` | `AccountController@reconcile` | Escribir saldo real y registrar la diferencia |
| POST | `/finanzas/cuentas/{account}/tasas` | `AccountRateController@store` | Nueva tasa de una cuenta a la vista |
| GET | `/finanzas/movimientos/{month?}` | `TransactionController@index` | Todos los movimientos del mes y resumen por categoría |
| POST / PUT / DELETE | `/finanzas/movimientos/{transaction?}` | `TransactionController` | Gasto o ingreso |
| POST / PUT / DELETE | `/finanzas/transferencias/{group?}` | `TransferController` | Transferencias y pagos de tarjeta o crédito |
| GET / POST / PUT | `/finanzas/plazos/{deposit?}` | `TermDepositController` | Inversiones a plazo |
| POST | `/finanzas/plazos/{deposit}/liquidar` | `TermDepositController@settle` | Interés real y reinvertir o liberar |
| GET | `/finanzas/acciones` | `PortfolioController@index` | Posiciones y resultado total |
| GET | `/finanzas/acciones/{security}` | `PortfolioController@show` | Detalle, operaciones y gráfica de precios |
| POST / PUT / DELETE | `/finanzas/operaciones/{trade?}` | `StockTradeController` | Compras y ventas |
| POST | `/finanzas/dividendos` | `DividendController@store` | Registrar dividendo |
| GET / POST | `/finanzas/precios` | `SecurityPriceController` | Capturar precios de todas las posiciones de una vez |
| GET | `/ajustes` | `SettingsController@index` | Perfil y categorías |
| PUT | `/ajustes/perfil` | `SettingsController@updateProfile` | Zona horaria y frase del día |
| POST / PUT | `/ajustes/categorias/{category?}` | `CategoryController@store` / `@update` | Categorías |
| GET | `/ajustes/exportar` | `SettingsController@export` | Descargar JSON |

Declara las rutas fijas (`/tareas/reorder`, `/tareas/completadas`, `/rutina/pasos/reorder`, `/semana/plantilla`) antes de las que llevan parámetro. `{date}` y `{monday}` validan `Y-m-d`, y `{month}` valida `Y-m`, con `->where()`. Si `{monday}` no cae en lunes, se redirige al lunes de esa semana.

**Vistas Blade** (`resources/views`): `layouts/app.blade.php` y una carpeta por módulo (`today/`, `tasks/`, `habits/`, `journal/`, `money/`, `settings/`).

**Componentes Blade:** `<x-tab-bar>`, `<x-sidebar>`, `<x-bottom-sheet>`, `<x-quick-add>` (botón flotante y su hoja), `<x-mood-picker>`, `<x-task-row>`, `<x-habit-week>`, `<x-money>` (formatea centavos a `$1,250.50`).

**Alpine** (`resources/js/app.js`): un helper `api(url, method, body)` que añade CSRF y JSON, y componentes `x-data` reutilizables: `toggle()` para tareas y hábitos con cambio optimista y reversión si falla, `autosave()` para el diario (espera 1 segundo sin teclear), `sheet()` para abrir y cerrar hojas inferiores, `swipe()` para deslizar filas en el celular.

**Servicios** (en `app/Services`, probados con tests unitarios):

- `UserClock`: devuelve `today()` y `now()` en la zona del usuario. Nada en la app llama a `now()` directo.
- `HabitStreak`: calcula racha actual, mejor racha y % de cumplimiento.
- `Ledger`: única puerta para registrar movimientos (gasto, transferencia, conciliación), dentro de `DB::transaction`, y mantiene `balance_cents`.
- `TermDeposits`: estimaciones, vencimientos y liquidación de inversiones a plazo.
- `Portfolio`: costo promedio, ganancia realizada y no realizada, resultado total.
- `NetWorth`: patrimonio neto y la foto diaria.
- `MoneySummary`: gastos e ingresos del mes por categoría.

**Autorización:** el global scope de `BelongsToUser` ya filtra por usuario; además, una `Policy` por modelo (`TaskPolicy`, etc.) y `$this->authorize()` o `Gate` en cada método que recibe un modelo. **Validación:** un Form Request por `store` y `update` (ej. `StoreTransactionRequest` convierte el monto a centavos).

## Seguridad, respaldos y despliegue

La app guarda tu vida privada, así que tres cosas son obligatorias antes de usarla en serio: HTTPS, respaldos diarios automáticos y registro cerrado.

**Seguridad**

- HTTPS obligatorio (Let's Encrypt) y `SESSION_SECURE_COOKIE=true`.
- Sin registro abierto: las cuentas las crea el administrador desde el proyecto base.
- Límite de intentos de login: 5 por minuto (con `RateLimiter` en el login del proyecto base, si no lo tiene ya).
- Verificación en dos pasos opcional con Laravel Fortify.
- Texto del diario cifrado con `APP_KEY`. **Guarda `APP_KEY` fuera del servidor**: si se pierde, el diario no se puede recuperar.
- Validación con Form Requests en cada `store` y `update`.

**Respaldos**

- Paquete `spatie/laravel-backup`: base de datos completa cada día a las 3:00 a. m., copia a un almacenamiento externo (S3, Backblaze o Google Drive).
- Conservar 7 diarios, 4 semanales y 6 mensuales.
- Exportar tus datos desde Ajustes en JSON (botón `exportData()`), por si algún día cambias de app.
- Probar una restauración una vez al mes.

**Despliegue**

- Servidor: un VPS pequeño (1 GB de RAM basta) con Laravel Forge o Ploi, o tu hosting actual si soporta PHP 8.2+ y cron.
- Cron: `php artisan schedule:run` cada minuto (respaldos y limpieza).
- Assets con `npm run build` (Vite) en cada despliegue.
- PWA: íconos de 192 y 512 px, `manifest.webmanifest`, `apple-touch-icon` de 180 px y un service worker que solo guarde en caché CSS, JS e íconos.
- Dominio propio o subdominio, ej. `vida.tudominio.com`.

## Plan de construcción

Son 7 fases para tener la v1 en producción hacia el 28 de diciembre, usarla y ajustarla el resto del mes, y arrancar 2027 con ella. Tareas va primero porque es el CRUD más simple y deja listos los patrones (layout, hojas inferiores, scope por usuario) que copian los demás módulos; Hoy va al final porque depende de todos.

**Fase 0 — Cimientos (hoy, 2 de diciembre en la tarde)**

- [x] Integrar con el proyecto base: usar su login, usuarios y Spatie; crear los permisos por módulo; agregar Tailwind y Alpine.js con Vite
- [x] Configurar `es_MX`, Carbon en español y columnas `timezone`, `currency`, `locale` en `users`
- [x] Crear todas las migraciones y modelos del Modelo de datos, con el trait `BelongsToUser` (scripts SQL por módulo en lugar de migraciones)
- [x] Servicio `UserClock`
- [x] Layout base: barra de pestañas en celular, barra lateral en escritorio, componente `<x-bottom-sheet>`
- [x] Seeder de categorías iniciales al registrarse

**Fase 1 — Tareas (3 al 5 de diciembre)**

- [x] Lista por grupos, crear, editar, completar, borrar con deshacer
- [x] Deslizar en celular, reordenar en escritorio
- [x] Tests de feature: un usuario no ve ni edita tareas de otro

**Fase 2 — Rutina y Mi semana (7 al 12 de diciembre)**

- [x] Seeder con tu rutina y tu semana tipo del Anexo, para empezar con tus datos reales
- [x] Rutina de hoy: 4 bloques, casillas, avance y bloque del momento según la hora
- [x] Pasos semanales que se reinician cada lunes
- [x] Rutina semanal: tabla pasos × L–D como tu hoja
- [x] Servicio `HabitStreak` con tests unitarios (días que no aplican, pasos semanales, hoy sin marcar)
- [x] Servicio `WeekPlanner` que arma cada semana desde la plantilla, con tests
- [x] Mi semana: cuadrícula en escritorio, selector de día y agenda en celular, marcar hecha u omitida
- [x] Editar la semana tipo, etiquetas de color y notas de la semana
- [x] Cada día del calendario muestra avance de rutina y tareas con fecha

**Fase 3 — Diario (13 y 14 de diciembre)**

- [x] Editor con autoguardado, ánimo y navegación por días
- [x] Cast `encrypted` en `body`
- [x] Tira de ánimo de 28 días y lista de entradas anteriores

**Fase 4a — Cuentas y movimientos (15 al 18 de diciembre)**

- [x] Cuentas de los 7 tipos, con saldo inicial y archivar
- [x] Servicio `Ledger` con tests: gasto, ingreso, transferencia, pago de tarjeta con intereses, conciliación
- [x] Captura rápida desde el botón "+" (Gasto / Ingreso / Transferencia)
- [x] Lista de movimientos por cuenta y general, con editar y borrar
- [x] Tarjetas: deuda, disponible y fecha de pago; créditos: lo que debes
- [x] Categorías en Ajustes y resumen del mes por categoría

**Fase 4b — Inversiones y patrimonio (19 al 22 de diciembre)**

- [x] Inversiones a plazo: crear, seguimiento, vencimiento y liquidar con o sin reinversión
- [x] Cuentas a la vista: tasas con historial, estimación diaria, rendimiento real al conciliar
- [x] Acciones: instrumentos, compras, ventas parciales, dividendos, costo promedio (servicio `Portfolio` con tests)
- [x] Pantalla para capturar precios y gráfica de historial por instrumento
- [x] Patrimonio: neto, desglose, vencimientos, pagos próximos y foto diaria con gráfica

**Fase 5 — Hoy, PWA y despliegue (23, 26 y 27 de diciembre)**

- [x] Pantalla Hoy completa
- [ ] Manifest, íconos, service worker y prueba de instalación en tu celular
- [ ] Servidor, HTTPS, cron, respaldos y una restauración de prueba
- [ ] Asignarte el rol con los 5 permisos y probar un usuario con permisos limitados

**Fase 6 — Uso real (28 de diciembre en adelante)**

- [ ] Usarla todos los días y anotar lo que estorba o falta
- [ ] Ajustar y decidir qué entra en la v1.1 (metas, presupuestos, recurrentes)

## Rediseño móvil (v1.1)

Aprobado el 17 de diciembre de 2026 sobre el prototipo "Vitae móvil"
(https://claude.ai/artifact/PZmCSsWVLivwX6fKC4PUqQ). Cambia cómo se ve y se navega Vitae **en el celular** (menos de
1024 px) y suma funciones que la v1 dejó para después. En computadora se queda el diseño híbrido. Lo visual está en
`docs/diseno-visual.md`, sección "Diseño móvil". Donde choque con lo de arriba sobre el celular, manda esta sección.

**Navegación en el celular:** 4 pestañas flotantes (Hoy, Plan, Finanzas, Diario) y el botón "+" a su derecha. Plan junta
Rutina, Tareas, Semana y, cuando exista, Metas, con un selector arriba. Cuenta, ajustes y buscador van en el encabezado.

**Reglas de lo nuevo**

- **Apartados:** separan dinero dentro de una cuenta de banco, ahorro o a la vista. No son cuentas ni movimientos: el
  saldo no cambia. Disponible = saldo − apartado. No se gasta desde un apartado: primero se regresa al disponible.
- **Cuentas:** en Finanzas van apiladas, en el orden que elija el usuario, y puede ocultar las que no quiera ver ahí
  (siguen contando en el patrimonio). "Cuadrar" es la conciliación que ya existe; no puede dejar menos de lo apartado.
- **Semana:** mapa de los 7 días con bloques por hora y color de etiqueta, horas por etiqueta, agenda del día para marcar
  lo hecho, pendientes de ese día y notas de la semana.
- **Presupuesto:** un monto por categoría de gasto, cada una con su periodo (semana, quincena o mes) que se reinicia
  solo; avisa al 85 % y al pasarse. Historial por mes: presupuestado contra gastado, si se cumplió, y por categoría cuántas
  semanas o quincenas se cumplieron.
- **Ingresos y reparto:** cada ingreso (nómina, comisiones…) dice cada cuánto llega, a qué cuenta entra y cómo se reparte:
  destinos a cuentas (transferencia), apartados o deudas (abono), por cantidad fija o porcentaje de lo que entra. Al
  anotar el ingreso se propone el reparto y **nada se mueve hasta que el usuario lo aprueba** (puede quitar destinos esa
  vez); "Ahora no" lo deja en Por repartir.
- **Gastos fijos:** se repiten cada mes (u otro periodo) y los confirma el usuario; nunca se registran solos.
- **Tareas que se repiten:** al completar una se crea la siguiente.
- **Metas personales:** con pasos y avance; pueden ligarse a un apartado.
- **Notificaciones:** push de la PWA (Android): pagos por vencer, gastos fijos, tareas de hoy y rutina. Cada tipo se apaga.

**Fase R1 — Estilo, navegación y Hoy**

- [x] Colores, letra y piezas del diseño móvil, en claro y oscuro, sin cambiar la computadora
- [x] Encabezado claro, 4 pestañas flotantes, botón "+" y selector de Plan
- [x] Hoy en celular: rutina y ánimo, lo que toca ahora, pendientes y dinero
- [ ] El botón Regresar de Android cierra primero la hoja abierta (programado; falta probarlo en el celular)

**Fase R2 — Plan y Diario**

- [x] Rutina y Tareas con las listas nuevas
- [x] Semana: mapa, horas por etiqueta, agenda del día, pendientes y notas
- [x] Rutina semanal, semana tipo y Diario con el estilo nuevo

**Fase R3 — Finanzas con apartados**

- [x] Finanzas: evolución del patrimonio, cuentas apiladas, grupos y últimos movimientos
- [x] Detalle de cuenta, Cuadrar, editar, ordenar y ocultar cuentas
- [x] Apartados: crear, apartar, regresar y borrar, con tests (nunca más de lo disponible)
- [x] Captura de dinero con teclado propio
- [x] Inversiones y acciones con el estilo nuevo

**Fase R4 — Presupuesto y lo que se repite**

- [x] Presupuesto por categoría con periodo (semana, quincena o mes) y aviso al 85 %
- [x] Historial del presupuesto: presupuestado contra gastado por mes y por categoría
- [x] Ingresos con su reparto (cantidad o porcentaje) y aprobación en pantalla
- [x] Gastos fijos: calendario del mes y confirmar el pago
- [x] Tareas que se repiten

**Fase R5 — Metas y notificaciones**

- [x] Metas con pasos y avance, dentro de Plan
- [x] Notificaciones push y centro de avisos (campana en Hoy)

## Rediseño de escritorio (v1.2)

Aprobado el 21 de diciembre de 2026 sobre la fila "Computadora" del prototipo "Vitae móvil"
(https://claude.ai/artifact/PZmCSsWVLivwX6fKC4PUqQ). Lo visual está en `docs/diseno-visual.md`, sección "Diseño de computadora".

Lleva a la computadora (1024 px o más) el estilo del celular que ya se aprobó (Apple, claro y ligero). Hoy la
computadora sigue con el diseño híbrido: franja marina con cuadrícula, Barlow en mayúsculas, dorado en botones y en la
pantalla actual, y riel + panel que a 1024 px dejan el contenido apretado (Tareas parte cada pendiente en 3 líneas).
**Reemplaza el "Diseño híbrido" del 2 de diciembre**; las pantallas de administración del Core se quedan funcionando.

**Cómo se ve:** como una app de Mac. Barra lateral clara a la izquierda con las 4 secciones (Hoy, Plan, Finanzas, Diario)
y las pantallas de la sección debajo, buscador y cuenta abajo; a la derecha, título grande, botones redondos y listas
blancas redondeadas sobre gris claro (negro en oscuro). Azul para lo que se toca, dorado solo en el avance de la rutina,
pesos de letra hasta 600. Las hojas se abren como ventana al centro.

**Reglas de trabajo**

- Mismos tokens y piezas que el celular (`.v-lista`, `.v-fila`, `.v-seccion`…): se quita el corte por media query en vez
  de copiar estilos.
- Un solo HTML por pantalla siempre que se pueda: donde hoy hay una versión `lg:hidden` y otra `hidden lg:block`, se
  junta en una que se acomoda en columnas al crecer.
- Las pantallas de cada sección siguen saliendo de la base de datos (`type_permissions`). Favoritos y recientes se quedan en
  el buscador Ctrl K.

**Fase E0 — Prototipo**

- [x] Hoy y Finanzas de computadora en el lienzo "Vitae móvil", en claro y oscuro; Daniel elige antes de programar

**Fase E1 — Estilo y armazón**

- [x] Colores, letra y piezas del celular también en computadora
- [x] Barra lateral nueva (secciones y pantallas de la sección abierta, buscador, Administración y cuenta con Cerrar sesión)
- [x] Encabezado claro con título grande y botones redondos; sin franja marina, cuadrícula ni Barlow
- [x] Hojas como ventana centrada; aviso y captura de dinero con el estilo nuevo

**Fase E2 — Hoy, Plan y Diario**

- [x] Hoy en dos columnas con las piezas del celular (una sola vista)
- [x] Rutina y Tareas: lista a la izquierda y detalle a la derecha, sin apretarse a 1024 px
- [x] Semana con el mapa grande, Metas y Diario

**Fase E3 — Finanzas**

- [ ] Patrimonio, cuentas apiladas y detalle de cuenta
- [ ] Movimientos en lista ligera (sin la tabla marina), Presupuesto, Ingresos y Gastos fijos
- [ ] Inversiones y Acciones

**Fase E4 — Lo demás y limpieza**

- [ ] Ajustes, Avisos y login de computadora
- [ ] Pantallas del Core (usuarios, roles, permisos) legibles con el estilo nuevo
- [ ] Quitar vistas y estilos del diseño híbrido que ya no use nadie

## Anexo: tu rutina y tu semana actuales

Esto es lo que traen tus hojas "Mi rutina diaria" y "Mi semana organizada"; es la fuente del seeder de la Fase 2.

**Rutina diaria**

| Bloque | Pasos (en orden) |
| --- | --- |
| Mañana | Vaso de agua al levantarme · Tender la cama · Gym (de martes a domingo; los lunes descanso) · Bañarme · Lavarme la cara (CeraVe) · Hydro Boost · Protector solar · Bálsamo de labios · Lavarme los dientes · Desodorante · Desayunar |
| Durante el día | Tomar agua · Comer una fruta o verdura · Leer 15 a 20 min en mi descanso |
| Noche | Dejar listo: ropa de gym, mochila y tóper · Lavarme la cara (CeraVe) · Hydro Boost · Bálsamo de labios · Dientes e hilo dental · Regresar todo a su lugar · Ropa sucia en su lugar · Celular fuera 30 min antes de dormir · Dormir a mi hora (21:30) |
| Semanal | Cortarme las uñas · Cambiar sábanas y toalla · Barrer o trapear · Sacudir los cubos y el espejo |

Frase del día: si un día no cumples todo, no pasa nada; retómalo mañana. Importa la constancia, no la perfección.

**Semana tipo**

| Fila | Lun | Mar | Mié | Jue | Vie | Sáb | Dom |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Despertar | 6:15 | 4:55 | 4:55 | 4:55 | 4:55 | 4:55 | Libre |
| Gym | Descanso y lonche del día (Descanso) | 5:20 a 6:30 | 5:20 a 6:30 | 5:20 a 6:30 | 5:20 a 6:30 | 5:20 a 6:30 | A la hora que quieras |
| Trabajo | 8:00 a 17:00 | 8:00 a 17:00 | 8:00 a 17:00 | 8:00 a 17:00 | 8:00 a 15:00 | 8:00 a 13:00 | Libre |
| Tarde y noche | Cocinar para mar., mié. y jue. (Cocinar) | Novia desde las 19:00 | Cocinar para el viernes (Cocinar) | Novia desde las 19:00 | Sábanas, cuarto y planear (Pendientes) | Novia en la tarde | Novia o día libre |
| Dejar listo | 21:00 | 18:00, antes de salir | 21:00 | 18:00, antes de salir | 21:00 | Antes de dormir | Nada, el lunes descansas |
| Dormir | 21:30 | Meta 22:00 | 21:30 | Meta 22:00 | 21:30 | Flexible | 22:30 |

Etiquetas: Gym, Trabajo, Cocinar, Novia, Dejar listo, Pendientes de la semana, Descanso. Cada actividad toma la etiqueta de su fila salvo las marcadas entre paréntesis.

**Notas de la semana**

- **Noches de visita:** martes y jueves a las 18:00 dejas listo la ropa del gym, la mochila y el tóper; al regresar solo haces tu rutina de noche y a dormir; meta: estar dormido a las 22:00.
- **Cocina:** lunes en la mañana, el lonche de ese día (no hay gym); lunes en la noche, lonches de martes, miércoles y jueves; miércoles en la noche, el lonche del viernes; si el domingo está libre, adelanta el del lunes y esa mañana te la tomas tranquilo.

## Preguntas abiertas

Estas decisiones cambian partes del documento; conviene cerrarlas antes o durante la Fase 0.

- [x] Frontend: Blade + Alpine.js, decidido el 2 de diciembre.
- [x] ¿Qué versión de Laravel y PHP usa? Laravel 11.56 y PHP 8.2.21; base de datos SQL Server.
- [ ] ¿Solo tú la vas a usar, o algún día alguien más (pareja, familia)?
- [ ] ¿Dónde la vas a publicar: VPS, hosting compartido, otro?
- [x] Finanzas: definido el 2 de diciembre (cuentas, deudas, inversiones y acciones). Sin retención de ISR estimada; inversiones con pago al vencimiento o mensual.
- [ ] ¿Necesitas tareas o gastos recurrentes (renta, servicios) desde la v1, o pueden esperar?
