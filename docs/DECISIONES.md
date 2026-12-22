# Decisiones de Vitae

Detalles que `docs/spec.md` no define y que se decidieron al construir, con el diseño híbrido como guía.
Si alguna no te convence, se cambia; cada una dice dónde vive.

## Fase 2 · Rutina y Mi semana

- **Pantallas extra en el menú.** El menú de la base muestra una pantalla solo si el rol tiene un permiso ligado a
  ella. Por eso "Rutina semanal" (`rutina.semana`) y "Semana tipo" (`semana.plantilla`) tienen su propio permiso,
  dado a Administrador y Personal. El acceso real lo sigue dando el permiso del módulo (`rutina`, `semana`) en las rutas.
- **Carrusel compartido.** En el celular, Rutina y Mi semana comparten pestaña: el carrusel junta sus pantallas
  (Rutina de hoy · Rutina semanal · Mi semana · Semana tipo). Es el selector "Hoy | Semana | Mi semana" de la spec.
  `App\Support\NavegacionVitae::GRUPOS_CARRUSEL`.
- **Avance del día** = pasos diarios (mañana, día, noche) cumplidos de los que aplican ese día. Los semanales no
  entran porque son de la semana, no del día.
- **Racha de pasos semanales** se cuenta en semanas; la semana actual sin marcar no la rompe. El cumplimiento
  semanal es el % de semanas cumplidas que tocan los últimos 30 días.
- **Historial de la racha:** empieza el día que se creó el paso, o antes si se marcaron días anteriores
  (corregir la semana pasada). Se revisa hasta un año atrás.
- **Marcar un semanal otro día de la misma semana lo desmarca** (toca la casilla de la semana, no la de un día).
- **Frase del día** se edita al pie de la rutina (`PUT /rutina/frase`), no en Ajustes, porque ahí se lee.
- **Editar pasos:** botón "Editar pasos" que muestra todos los pasos (también los que hoy no aplican), flechas para
  ordenar y una hoja para nombre, bloque, días y nota. Archivar se deshace desde el aviso.
- **Semanas armadas:** tabla nueva `schedule_weeks` (usuario + lunes). Sin ella, una semana a la que le quitaste todo
  se volvería a llenar al abrirla.
- **"Semanas futuras"** = días después de hoy. Cambiar la plantilla hoy no cambia lo de hoy ni lo pasado.
- **Borrar una fila** se lleva sus actividades de la plantilla y de todas las semanas (la pantalla lo avisa y pide un
  segundo toque). Borrar una etiqueta deja sus actividades sin etiqueta.
- **Borrar con segundo toque** ("¿Borrar?") en vez de diálogos de confirmación.
- **Anexo:** los días "Libre" o "Nada" quedan sin etiqueta; Despertar y Dormir no llevan etiqueta (no están en la
  leyenda). Los horarios van en inicio/fin y el título queda corto ("Gym", "Trabajo"). Comando:
  `php artisan vitae:cargar-anexo <correo>` (repetible: no toca lo que el usuario ya tenga).
- **Policy compartida:** los modelos con `user_id` usan `App\Policies\DuenoPolicy` (dueño = puede), registrada por
  modelo en cada módulo. `TaskPolicy` se queda como estaba.

## Fase 3 · Diario

- **Guardado parcial:** `PUT /diario/{fecha}` guarda solo lo que llega (`mood` y/o `body`); así Hoy podrá guardar el
  ánimo sin tocar el texto. Sin ánimo ni texto, la entrada se borra.
- **Lista de entradas** al lado del editor (debajo en celular), de 20 en 20 con "Ver más antiguas"; la búsqueda por
  fecha es un selector de fecha que lleva a ese día.
- **Tira de ánimo:** cuadrícula de 7 × 4 con los últimos 28 días hasta hoy; un punto indica que ese día escribiste.
- **Ánimo con caritas** propias en SVG con los colores de la escala (`<x-mood-picker>`), reutilizable en Hoy.
- **Salir con algo pendiente:** los enlaces de la página esperan el guardado; al cerrar la pestaña se manda con
  `keepalive`.
- **Fechas inválidas en la URL** (2026-13-01) dan 404 en Diario, Rutina semanal y Mi semana (`UserClock::deRuta`).
- **Mi semana** muestra un punto con el color del ánimo del diario de cada día (si tienes el permiso de Diario).

## Fase 4a · Cuentas y movimientos

- **Pago con intereses** ($1,000 de los que $120 son intereses): la transferencia mueve solo el capital (−$880 del
  banco, +$880 a la tarjeta) y los intereses salen del banco como gasto en la categoría "Intereses" (−$120), las 3 filas
  con el mismo `transfer_group`. Así una transferencia siempre suma cero y el patrimonio baja solo por los intereses.
  Solo un destino de deuda (tarjeta o crédito) acepta intereses. `Ledger::transferencia`.
- **Deudas en la pantalla:** en tarjetas y créditos escribes "lo que debes" en positivo (saldo inicial y conciliar) y se
  guarda en negativo. Se muestra "Debes $X" en rojo; si el saldo queda a favor, "A favor".
- **"Paga antes del"** = el siguiente día de pago desde hoy (si el mes es más corto, su último día). Se muestra en la
  tarjeta, en la lista de cuentas y en "Próximos pagos" de Patrimonio (solo si hay deuda).
- **Conciliar** registra la diferencia como rendimiento (`interest`) en cuentas a la vista y como ajuste en las demás.
- **Editar una transferencia** la rehace con el mismo grupo (borra sus filas y las vuelve a crear). Borrar cualquier
  fila de una transferencia borra todo el grupo. Borrar es suave y se deshace desde el aviso ("Deshacer").
- **Movimientos de inversión y bolsa** (Fase 4b) no se editan desde la lista: se cambian desde su inversión.
- **Lista general:** una transferencia se ve una vez ("Banco → Tarjeta"); los intereses salen aparte como gasto. Los
  movimientos van por mes con flechas; el resumen por categoría es del mismo mes y no cuenta transferencias.
- **Captura** en una hoja que vive en el layout: se abre desde el "+" (Gasto), desde los botones de cada cuenta y desde
  "Anotar gasto". Pide las cuentas y categorías al abrirse (`GET /finanzas/captura`) y recuerda la última cuenta en el
  navegador. En pantallas de Finanzas recarga al guardar (saldos y resúmenes salen del servidor) y el aviso sobrevive a
  la recarga; en otras pantallas solo muestra el aviso.
- **Cuentas y categorías no se borran, se archivan:** sus movimientos las siguen usando. Una cuenta archivada sale en
  "Archivadas" y ya no aparece en la captura ni en el patrimonio; una categoría archivada ya no sale en la captura.
- **Patrimonio en 4a** = suma de saldos de las cuentas activas (sin intereses a la fecha ni acciones a valor de hoy,
  que llegan en 4b), con barra por grupo, cuentas, próximos pagos y el mes por categoría.
- **Pantallas en el menú:** Patrimonio (`finanzas.index`), Cuentas (`finanzas.cuentas`) y Movimientos
  (`finanzas.movimientos`), cada una con su permiso de menú, como en la Fase 2.
- **Ajustes:** zona horaria (las de México primero), apariencia, frase del día (también se edita al pie de la rutina) y
  categorías con ícono emoji y color. Las rutas de categorías están en el módulo Finanzas y piden su permiso; sin él,
  Ajustes no muestra categorías. Exportar en JSON queda para después.

## Fase 4b · Inversiones, acciones y patrimonio

- **Cuentas a plazo:** el saldo de la cuenta es lo disponible en la institución; cada inversión aparta su capital con un
  movimiento `deposit_lock` y lo regresa al liquidar (`deposit_release`) junto con el interés real (`interest`). En
  Patrimonio, la cuenta vale su disponible + capital vivo. El interés ganado a la fecha **no** cuenta hasta que se
  cobra (decisión de Daniel, 2026-12-09: no se puede disponer de él); se sigue mostrando en cada inversión como dato.
- **Interés estimado:** capital × tasa × días ÷ 360 (como lo calculan bancos y CETES en México). Al liquidar se escribe
  el interés real; la diferencia no se ajusta sola.
- **Pago mensual:** los cobros son las fechas de cada mes antes del vencimiento más uno al liquidar. "Cobrar interés"
  registra el pago del mes; un aviso marca cuando ya toca.
- **Liquidar:** el dinero puede quedarse disponible en la cuenta, transferirse a otra, reinvertir solo el capital o
  reinvertir todo. Reinvertir crea la nueva inversión en la misma institución, enlazada con `renewed_from_id`.
- **Borrar una inversión** solo se puede si aún no tiene cobros ni liquidación; si no, se liquida.
- **Cuentas a la vista:** una tasa por fecha (registrar otra el mismo día la reemplaza). Estimado diario = saldo × tasa
  ÷ 365; el mes, por 30 días. Lo real entra al conciliar, como rendimiento.
- **Acciones:** costo promedio ponderado con la comisión de compra dentro del costo; la venta recibe precio × títulos −
  comisión y su ganancia realizada se guarda en la operación (`realized_gain_cents`). Editar o borrar una operación
  vuelve a calcular todo el instrumento y no deja vender más títulos de los que había en esa fecha.
- **Resultado del portafolio** = no realizada + realizada + dividendos. Las comisiones se muestran aparte solo como
  dato: ya están dentro del costo y de lo recibido, restarlas otra vez las contaría dos veces.
- **Sin precio capturado**, una posición vale su costo (plusvalía 0) hasta que se capture uno.
- **Desglose de Patrimonio:** la casa de bolsa muestra su efectivo y aparte una línea "Posiciones (valor actual)".
- **Foto diaria:** `vitae:finanzas-diario` corre cada 5 minutos y por cada usuario con Finanzas refresca el estado de
  las inversiones vencidas y, a partir de las 23:55 de su hora local, guarda la foto del día (una por día; la spec dice
  23:59, pero con corridas cada 5 minutos la ventana 23:55–23:59 asegura que se tome).
- **Pantallas en el menú:** Inversiones (`finanzas.plazos`) y Acciones (`finanzas.acciones`) en
  `03_finanzas_fase4b.sql`. Capturar precios (`finanzas.precios`) se abre desde Acciones, sin entrada propia.

## Fase 5 · Hoy y PWA

- **Datos de Hoy:** `Modules\Vitae\Services\Hoy` arma cada bloque solo si el usuario tiene el permiso del módulo (si no,
  el bloque es `null` y la página ni siquiera incluye sus rutas). `GET /` con JSON regresa lo mismo.
- **Rutina del momento:** el bloque sale de `RoutineBoard::bloqueDelMomento` (Mañana hasta las 12:00, Durante el día
  hasta las 19:00, Noche después), igual que en la rutina; el encabezado usa sol o luna con otra regla (sol de 5:00 a
  19:00), así que a la 1:00 se ve la luna con el bloque Mañana. Debajo, el avance de toda la rutina del día.
- **Lo que sigue (Mi semana):** actividades de hoy planeadas que aún no terminan (o sin hora), máximo 4; la que está
  pasando se marca "Ahora". Lo hecho u omitido no se muestra. En escritorio va en la columna derecha, como en el diseño.
- **Pendientes:** atrasados, de hoy y sin fecha, en ese orden y con la prioridad de Tareas; máximo 7. El campo agrega
  con fecha de hoy. Completar deja ver la palomita y quita la fila, con Deshacer.
- **Finanzas:** gastado hoy, patrimonio neto, inversiones por liquidar, intereses por cobrar y pagos de tarjeta de los
  próximos 10 días (en rojo a 3 días o menos).
- **Sin recargar:** cada acción es optimista; además, al volver a la app después de 5 minutos se piden los datos de
  nuevo, y si cambió el día (la PWA abierta desde ayer) la página se recarga.
- **Service worker:** las páginas siempre del servidor (con `offline.html` sin red); CSS, JS, fuentes e íconos de
  `/build/`, `/images/` y `/fonts/` de la caché primero. Nada de AJAX ni datos personales en la caché. Se registra con
  ruta relativa (`/sw.js`), no con `asset()`: con `APP_URL` en otro puerto el navegador lo rechazaba ("An unknown error
  occurred when fetching the script").
- **Manifest:** se conserva el que genera `npm run iconos` (`/apps/gsk.manifest.json`, `display: standalone`, íconos de
  192 y 512, maskable y `apple-touch-icon` de 180) en vez de un `manifest.webmanifest` aparte.
- Pendiente de Daniel: la prueba de instalación en el celular (requiere HTTPS en el servidor) y medir la carga de Hoy
  con un año de datos.

## Créditos con tabla de pagos (2026-12-10)

- **Tasa mensual, no anual:** se guarda en `accounts.loan_monthly_rate` como % mensual (2.9990), que es como la da el
  banco y como la usa la hoja de Excel del préstamo HSBC. El interés de cada pago es saldo × tasa ÷ pagos por mes
  (2 en quincenal), redondeado al centavo (`Modules\Finanzas\Services\Amortizacion`, probado contra el Excel).
- **El pago fijo sigue en `loan_monthly_payment_cents`:** en un crédito quincenal es el pago de cada quincena.
- **Fechas:** salen del primer pago (`loan_first_payment_on`). Quincenal: el día del primer pago y ese día ± 15 (15 y
  30; el 30 en febrero es su último día). Mensual: el mismo día cada mes (o el último si el mes es corto).
- **Pagos reales, del libro:** un pago es una transferencia al crédito con intereses (Ledger::transferencia): el
  capital baja la deuda y los intereses son gasto "Intereses" en la cuenta de origen. La tabla junta las dos partes.
  El interés propuesto se corrige con el del estado de cuenta (el banco cuenta días exactos y cobra un poco distinto).
- **Siguiente pago:** la primera fecha del calendario posterior al último pago + 3 días (un pago hecho un par de días
  antes o después cubre su fecha; un abono a capital entre quincenas no salta la siguiente).
- **Proyección:** desde lo que debes hoy, con el pago fijo, hasta llegar a cero (el último paga solo lo que falta). Si
  el pago no cubre los intereses no se proyecta y se avisa. `loan_payments` (pagos pactados) es solo informativo.

- **Pendiente (rama `dev`, 2026-12-10):** correr `CreditosTest` (y toda la suite) contra una base de pruebas; correr
  `Modules/Finanzas/database/sql/04_finanzas_creditos.sql` en VITAE / VITAE_TEST y su copia `mysql/` en producción
  (con visto bueno); probar la pantalla; unir a `main` y desplegar. Luego cargar el préstamo HSBC (163,930 al 2.999 %
  mensual, quincenas de 2,970.82 desde el 15/05/2026, abierto el 01/05/2026, pagos desde Nómina HSBC) con sus 14 pagos
  del Excel `2026 Prestamo HSBC.xlsx` (filas 10 a 23 de la hoja Pagos: pago = col. F, intereses = col. G). Falta decidir
  si el saldo inicial de Nómina HSBC se sube por el total pagado ($42,505.88) para que siga en $0.

## Rediseño móvil, fase R1 (2026-12-17)

- **Solo celular (menos de 1024 px):** los colores y la letra nuevos viven en `.vitae` dentro de una media query. La
  computadora y la administración del Core no cambian.
- **Hoy tiene dos vistas** (`partials/hoy-movil` y la de computadora) sobre el mismo `hoyApp` y los mismos datos.
- **Hoy en celular es corta:** la actividad que sigue y hasta 3 pasos sin hacer en "Ahora toca", 3 pendientes y el dinero
  del día. El patrimonio se ve en Finanzas. La campana llega con las notificaciones (R5).
- **Plan abre en Rutina;** sin ese permiso, en Tareas o Semana. Rutina semanal y Semana tipo van en un segundo renglón.
- **Regresar de Android** usa `CloseWatcher` (Chrome 126+), sin tocar el historial. Donde no exista, todo sigue igual.
- **Fechas `datetime` de `users` en SQL Server:** se guardan como `Ymd`; con el servidor en español, `Y-m-d` fallaba a
  partir del día 13 de cada mes. En MySQL no pasaba.
- **Mapa de Mi semana (celular):** de 5 a 23 h, o más si una actividad se sale; 9 px por hora. Las omitidas no se dibujan; las
  hechas y las de días pasados, más tenues. "Sigue" marca la siguiente actividad de hoy que no está hecha. Las horas por
  etiqueta solo cuentan actividades con inicio y fin.
- **`<x-casilla>`:** la casilla de Rutina, Tareas y Semana. En celular es azul y en computadora, dorada como antes.
- **Diario en celular:** primero el editor y debajo la tira de 28 días y las entradas.
- **Apartados (`account_pockets`, script `05_finanzas_apartados`):** en efectivo, banco e inversión a la vista. Un gasto o
  una transferencia que sale de la cuenta, y Cuadrar, no pueden dejar el saldo por debajo de lo apartado: piden regresar
  dinero primero. Editar un movimiento viejo no lo revisa. Apartar, regresar y borrar esperan la respuesta del servidor
  antes de cambiar la lista (es dinero). El mismo script agrega `accounts.position` y `accounts.hidden_in_summary` para
  ordenar y ocultar cuentas en Finanzas.
- **Finanzas en celular:** las cuentas van como tarjetas de color en una fila con scroll horizontal (Daniel: la pila tipo
  cartera ocupaba demasiado y con muchas cuentas parecía rayas; primero se intentó compactarla). Cada tarjeta muestra el
  disponible (o lo que debes) y la barra de apartados; tocarla abre el detalle. La última tarjeta lleva a Organizar y dice
  cuántas están ocultas. Sin color propio, cada tipo trae uno. Los grupos llevan a Cuentas, Inversiones o Acciones.
  Últimos movimientos: los 5 gastos, ingresos o rendimientos más recientes. La gráfica se queda en 6 meses.
- **Detalle de cuenta en celular:** tarjeta del color de la cuenta con el disponible (o lo que debes) y una barra por
  apartado; botones en fila y movimientos por día como listas agrupadas.
- **Captura con teclado propio (celular):** el monto se ve grande y se escribe con un teclado de 12 teclas fijo abajo de la
  hoja junto a Guardar, sin abrir el del sistema; dos decimales como máximo, un solo punto y 9 dígitos enteros. El teclado
  se esconde mientras escribes la nota u otro campo. Categorías en dos filas con scroll horizontal. En computadora, igual.
- **Inversiones y acciones en celular:** el total arriba (invertido a plazo / valor actual con lo que vas ganando), y las
  inversiones o posiciones como listas; en acciones los botones van en fila y el desglose del resultado como lista.
- **Organizar cuentas:** en Cuentas (celular), con flechas y el ojo; cada cambio se guarda al momento. El orden es el de
  `accounts.position`, que ya existía; ocultar usa `hidden_in_summary`.
- **Login (rediseño):** misma escena del amanecer; en celular el formulario va directo sobre la hoja gris, correo y
  contraseña en un solo bloque, botón azul marino (blanco en oscuro) y letra fina. Saludo según la hora del celular
  (Caveat). El login sigue al modo oscuro del sistema (todavía no hay usuario para leer su ajuste).
- **Cuenta recordada:** cada página de la app guarda en el celular (`localStorage` `vitae:cuenta`) el correo y el nombre;
  el login dice "Hola, <nombre>" y solo pide la contraseña. "Usar otra cuenta" la olvida (y la marca de huella).
- **Entrar con huella:** llaves de acceso (WebAuthn / passkeys) con `lbuchs/webauthn`, tabla `user_passkeys`
  (`database/sql/05_VITAE_llaves_acceso.sql`). Se activa por celular en Ajustes; el login muestra el botón solo donde
  se activó (`localStorage` `vitae:huella`) y el equipo tiene huella. Llaves "descubribles" (el login no pide correo),
  verificación del usuario obligatoria, sin atestación. Entrar con huella equivale a "Recordarme". Los usuarios dados
  de baja no entran. El sitio (rpId) es el host de la petición: una llave de vitae.mtiss.com.mx no sirve en otro dominio.
- **Tema en el login:** la cuenta recordada guarda también su tema (Ajustes → Apariencia); el login lo aplica antes de
  pintar. Sin cuenta recordada (o con "Usar otra cuenta"), sigue al sistema.
- **Barra de navegación de Android (app instalada):** con `theme_color` en el manifest Chrome la pintaba de un color fijo
  (claro aunque el celular estuviera en oscuro). Ahora `barraDelSistema` en `resources/brand/apps.json` quita
  `theme_color` del manifest para que siga el tema del celular; la barra de estado la da la meta `theme-color` de cada
  página. El cambio llega cuando Chrome actualiza la app instalada (hasta un día) o al reinstalarla.
- **Presupuesto por categoría (R4):** cada categoría de gasto tiene su periodo (semana de lunes a domingo, quincena del
  1 al 15 y del 16 a fin de mes, o mes). Un cambio vale desde el inicio del periodo de hoy: crea una fila en
  `category_budgets` (y borra las que empezaban después), así el historial compara cada periodo con el monto que tenía.
  Un periodo que un cambio corta lleva la parte proporcional de sus días. Quitarlo es una fila con 0. Cada semana o
  quincena cuenta en el mes en que empieza. Lo gastado son solo movimientos de tipo gasto (sin transferencias). "Te
  quedan hasta fin de mes" suma lo que falta de cada periodo actual más los periodos que faltan del mes (las semanas en
  proporción a sus días). El aviso al 85 % y al pasarse va en el mensaje de "Gasto guardado". Para agregar un
  presupuesto se elige una categoría de gasto que ya existe; las categorías se siguen creando en Ajustes.
- **Ingresos con reparto (R4):** una fuente (Nómina, Comisiones) tiene su cuenta, su categoría de ingreso, cada cuándo
  llega (semanal, quincenal, mensual o variable) y, opcional, cuánto llega normalmente. Su reparto son reglas de
  porcentaje (sobre lo que entra cada vez) o cantidad fija, hacia otra cuenta (transferencia, o pago si es tarjeta o
  crédito) o hacia un apartado; no hacia la misma cuenta donde entra (salvo un apartado suyo) ni a una inversión a plazo.
  En la captura, "Es de" elige la fuente y llena cuenta, categoría y monto. Si tiene reglas, el ingreso queda "por
  repartir" (`income_splits`) y se abre la hoja para aprobar en Ingresos: cada destino con su casilla; aprobar hace las
  transferencias con la fecha de hoy (nota "Reparto de …") y luego aparta; sin casillas marcadas solo lo da por
  repartido. "Ahora no" lo deja pendiente. No se puede repartir más de lo que entró. Borrar el ingreso lo saca de Por
  repartir; borrar un apartado quita su regla; quitar una fuente no toca sus movimientos.
- **Gastos fijos (R4):** cada uno tiene monto, día del mes (si el mes es más corto, el último), cuenta o tarjeta de
  donde sale y categoría de gasto. El mes en curso se agrupa como en el prototipo ("Toca ahora" = atrasados, hoy o
  mañana; "Más adelante"; "Pagados") y arriba va un calendario del mes con un punto por día. Nada se paga solo:
  Confirmar (o "Ya lo pagué") anota el gasto con la fecha de hoy, con el monto de siempre (si cambió, se edita el
  movimiento) y marca el mes; el aviso trae Deshacer. Si ese gasto se borra, el mes vuelve a quedar pendiente. Al
  agregarlo, si su día ya pasó, "Ya pagué el de este mes" lo marca sin anotar nada. Hoy muestra los que tocan.
- **Tareas que se repiten (R4):** opciones Cada día, Entre semana (lunes a viernes), Cada semana, Cada 2 semanas,
  Cada mes y Cada año. Una que se repite siempre tiene fecha (si no trae, es para hoy). Al completarla se crea la
  siguiente con título, notas y prioridad, en la próxima fecha después de hoy contada desde su fecha (la luz del 10
  pagada el 17 → 10 del mes siguiente; una diaria atrasada → mañana). Mensual y anual no se desbordan (31 → 28 de
  febrero, y de ahí sigue el 28). Al reabrirla (Deshacer) se quita la siguiente si sigue pendiente; `next_task_id`
  evita duplicarla. En la lista lleva el ícono de repetir, como en el prototipo.
- **Metas (R5):** módulo propio `Metas` con permiso `metas` (tablas `goals` y `goal_steps`), cuarta sección de Plan.
  Como en el prototipo, cada meta dice cómo se mide: a mano (sumas uno cada vez: "2 de 6 libros"), con pasos
  (palomeas), con un apartado de Finanzas (lo que lleve el apartado contra lo que quieres juntar) o con un paso de la
  rutina (días marcados desde que creas la meta). Cualquier meta puede llevar pasos; solo en las "con pasos" son su
  avance. "Para cuándo" es un mes opcional ("Para julio de 2027"; "Era para…" si pasó sin lograrla). Al llegar al
  100 % pasa a "Logradas" sola. Ligar un apartado o un paso de la rutina pide el permiso de ese módulo; sin llave
  foránea (son de otros módulos): si se borra, la meta lo dice y se edita para ligar otro. Cambiar cómo se mide
  reinicia el avance a mano.
- **Notificaciones (R5):** Web Push con llaves VAPID (`minishlink/web-push`, que ya venía de la base;
  `php artisan vitae:llaves-push` las escribe en el .env de cada servidor). `vitae:avisos` corre en el scheduler cada
  5 minutos y arma, a la hora local de cada usuario, un aviso por tipo y día: a la hora del resumen (08:00 por
  defecto) los pendientes de hoy y atrasados, los pagos de tarjeta de hoy a 3 días y los gastos fijos que tocan; a la
  hora de la rutina (21:00) los pasos del día que faltan. Si no hay nada que decir no manda nada; si el servidor se
  atrasa más de 3 horas ese aviso ya no sale. Cada aviso se guarda en `notices` y se ve en la campana de Hoy (con el
  número sin leer) aunque no se activen las notificaciones; abrir Avisos los marca leídos. En Ajustes › Avisos se
  activa cada celular, se apaga cada tipo, se eligen las horas y se manda una de prueba. Un celular que quitó el
  permiso se borra solo al fallar el envío.
- **Computadora v1.2 (fase E1):** las variables de color y las piezas del celular (`.vitae` en `app.css`) ya no van dentro
  de la media query: aplican a todo `body.vitae`, en computadora también. Las pantallas del Core usan otro layout y
  conservan el diseño híbrido. La barra lateral es un componente nuevo (`x-navegacion.lateral-vitae`), no un cambio a
  `x-navegacion.lateral`, que sigue sirviendo al Core. Plan lista las pantallas de Rutina, Tareas, Semana y Metas tal como
  están en `type_permissions` (Rutina de hoy, Rutina semanal, Mi semana, Semana tipo…). Favoritos y recientes ya no van en
  la barra: siguen en el buscador Ctrl K. Ajustes y Avisos no llevan "Regresar" en computadora porque la barra lateral ya
  lleva a Hoy. `x-casilla` es azul también en computadora y el aviso (toast) pasa a gris oscuro con la acción en azul (en
  el celular también). Las pantallas conservan su acomodo y algunos detalles dorados; eso se ajusta en las fases E2 y E3.
- **Computadora v1.2 (fase E2):** Hoy, Tareas, Rutina, Mi semana y Diario usan una sola vista para celular y
  computadora: los parciales `hoy-movil` y `semana::partials.movil` pasan a `hoy-bloques` y `semana-bloques`, y se
  borran la cuadrícula de escritorio de Mi semana (filas × 7 días) y el título viejo de Hoy (`hoy-titulo`). Mi semana en
  computadora ya no muestra las filas de la hoja como tabla: muestra el mismo mapa del celular, más alto (22 px por hora)
  y con el nombre en cada bloque; las filas se siguen editando en Semana tipo. El panel de detalle de Tareas solo
  aparece desde 1280 px para no apretar los títulos a 1024; antes se abre la hoja de edición como ventana. Los botones
  elegidos de las hojas (bloque y días de Rutina, Hecha de Mi semana, Prioridad alta de Tareas) pasan del dorado al
  azul; el dorado queda solo en la barra de avance de la rutina. `x-mood-picker` (solo lo usa Diario) pierde el borde.
- **Computadora v1.2 (fase E3):** Patrimonio, el detalle de cuenta, Inversiones y Acciones dejan sus bloques de
  escritorio y usan la vista del celular acomodada en columnas (`inicio-movil` pasa a `inicio-bloques`). En
  computadora Patrimonio suma lo que el celular no muestra: los intereses por cobrar dentro de Pendiente y los próximos
  vencimientos; se quitan la barra apilada por grupo y el desglose por cuenta (eso vive en Cuentas, ahora en dos
  columnas). La tabla de posiciones de Acciones se queda en computadora (siete columnas no caben en una lista) con
  letra más ligera. Las barras de avance de tarjeta, crédito e inversiones pasan de dorado a azul (`.v-avance-azul`) y
  los anillos de foco dorados a azul; en Finanzas ya no queda dorado. Las columnas únicas de 768 px se alinean a la
  izquierda en vez de centrarse, para que empiecen donde empieza el título.
- **Computadora v1.2 (fase E4):** las pantallas del Core no se reescriben: usan el layout de Vitae
  (`x-app-module-layout` envuelve a `x-vitae-layout` con `libre`) y `body.v-admin` cambia los tonos de Tailwind
  (`gray`, `indigo`…) por variables que se invierten en oscuro (`tailwind.config.js`). Fuera de `.v-admin` esos colores
  valen lo mismo que antes. Con eso la administración tiene modo oscuro por primera vez. `/core` pasa de tarjetas a
  una lista de pantallas por categoría, y `/core/users/{id}` manda al catálogo, donde se edita en una ventana.
  `showAlert()` ahora sale en el aviso de Vitae (`x-aviso`). Los títulos pierden "Catálogo de".
- **Buscador (fase E4):** guardar los recientes y marcar favoritos vivía en el menú viejo (`x-navegacion.lateral`), que ya
  no estaba en las pantallas de Vitae desde la fase E1. Los dos pasan al buscador: guarda cada pantalla abierta (hasta
  8, en el navegador) y lleva la estrella en cada renglón.
- **Limpieza (fase E4):** se borran `x-navegacion.lateral`, `x-topbar`, `x-page-header`, `x-fondo-mtiss`,
  `x-module-carousel`, `x-module-home`, `core::core`, la edición de usuario en página aparte, `App\Support\IconoSvg` y
  `config('app.menu_lateral')`. Quedan vistas heredadas de la base que tampoco se usan (`welcome`, `auth/loginv1`,
  `layouts/auth`…), porque no son del diseño híbrido.
- **Botones de alta del Core:** "Agregar" y los "Nuevo…" de Roles y permisos pedían permisos `datos.*.create` que no
  existen; ahora piden `datos.*.store`, el mismo que protege la ruta. Solo Usuarios tiene un `create` propio.
- **Contraseña de otro usuario:** el permiso `datos.users.password` faltaba en la base; lo agrega
  `database/sql/07_VITAE_permiso_contrasena.sql`, solo al rol Administrador (no a Autenticación), porque quien lo tiene
  puede entrar como cualquier otro usuario. La propia se cambia en Mi perfil sin ese permiso.
- **Menú de computadora, una sola lista (2026-12-22):** Administración deja de ir aparte, abajo, y es la última sección
  después de Diario. Abre su inicio (`/core`, opciones con descripción, como la Configuración de un sistema operativo) y cada
  sección con pantallas se despliega con su flecha sin cambiar de página. La sección actual siempre sale desplegada.
- **Usuarios sin datos heredados (2026-12-22):** se quitan extensión, correo de jefes y afiliaciones de la pantalla (tabla,
  altas, edición y rutas). Las columnas y la tabla `systems_has_users` siguen en la base y editar no borra lo guardado.
- **Contraseña nueva cierra sesiones (2026-12-22):** middleware `AuthenticateSession` en `web` + `User::cambiarContrasena()`
  (renueva también `remember_token`). Quien cambia la suya sigue dentro en ese equipo. La huella registrada no se borra.
- **Alta de usuario sin "Buscar empleado" (2026-12-22):** leía la base de Vacaciones de Kowi, que Vitae no tiene. Se quitan la
  ruta y `DirectorioEmpleados`; el acomodo del nombre queda en `App\Support\NombrePropio`.
- **Ventanas de administración (2026-12-22):** velo negro neutro (antes `gray-900`, azulado) y, en oscuro, la ventana en
  `#2C2C2E`, un nivel más clara que las tarjetas, con campos `#3A3A3D` y borde fino. Todo en `dashboard.css`, "MODALES": aplica
  a cualquier ventana con `id="modal…"` y `tabindex="-1"`.
- **Login con cielo según la hora (2026-12-22):** sustituye a la escena fija del amanecer (`vitae-amanecer.svg` se borra). Va con la hora
  del aparato, no con `UserClock`, porque aún no hay sesión, y usa las mismas horas del saludo (noche de 19:00 a 5:00). El
  sol avanza de verdad con la hora. El cielo no depende del tema: en oscuro solo se atenúan los dos claros. Botón principal
  azul (`boton`); con huella activada, el azul es "Entrar con huella". Se quitan el texto descriptivo y la frase en Caveat.
- **`sw.js` sin copias viejas (2026-12-22):** el CDN de Hostinger guarda los `.js` 7 días y entregaba el service worker del 3 de
  diciembre, sin notificaciones. Se registra como `/sw.js?v=<huella del contenido>` y `public/.htaccess` lo marca `no-store`.
- **Login con vidrio (2026-12-22):** el cielo pasa a pantalla completa y el formulario a una tarjeta translúcida (`.v-cristal` en
  `cielo.css`), blanca en claro y ahumada en oscuro, más densa cuando cielo y tema no coinciden. El vidrio es solo del login:
  en listas y cifras estorba para leer. Se quita el © del pie y el recuadro azul del autollenado del navegador.
