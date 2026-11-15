# Plan de ERP MTISS

Fuente: prototipo **ERP MTISS V1** (artefacto de claude.ai, copia en [`prototipo/ERP_MTISS_V1.html`](prototipo/ERP_MTISS_V1.html),
tomada el 2026-11-15). Se abre en el navegador; trae datos de ejemplo. Es la referencia funcional: qué pantallas hay,
qué captura cada una y cómo se calculan saldos, inventario y pólizas. El ERP en Laravel lo reproduce con la forma de
trabajo de GSK (módulos, roles y permisos, SQL Server).

## La empresa

MTISS · Mayo - TI Solutions & Services (Navojoa, Sonora). Persona física en RESICO (626). Vende equipo de cómputo,
redes y CCTV; instala y da mantenimiento (servicio local y foráneo con viáticos); renta enlaces de internet.

## Lo que tiene el prototipo

| Área | Pantallas | Qué hace |
|---|---|---|
| Inicio | Inicio | KPIs y pendientes (cotizaciones abiertas, inventario bajo, recepciones, rentas vencidas, mantenimiento). |
| Comercial | Cotizaciones | Folio COT-, vigencia, líneas de producto y servicio (local/foráneo), PDF, estados Enviada/Aceptada/Facturada. |
| | Ventas y facturas | Factura desde cotización o directa, costo de venta, UUID capturado a mano (el timbrado queda para después), cancelación y sustitución. |
| | Cobranza | Cobros parciales por factura, antigüedad de saldos por rangos (0-15 … más de 90 días). |
| | Rentas de internet | Contratos mensuales, día de pago, periodos vencidos, cobro, costo del enlace y margen. |
| Compras y almacén | Compras | Órdenes de compra (OC-), destino por línea: inventario, activo, herramienta, gasto, costo de servicio, renta, comisiones, paquetería; IEPS; pagos a proveedor. |
| | Recepción de compras | Recepciones parciales con factura del proveedor, UUID y archivos. |
| | Inventario | Existencias y kardex a costo promedio; ajustes (entrada/salida); mínimos. |
| | Buscador de precios | Precios de proveedores y listas de precios para comparar. |
| | Trabajadores independientes | Trabajos y pagos sin factura (cuenta 205.02 o 603.01). |
| Finanzas | Bancos | Cuentas (banco, caja, tarjeta de crédito, inversión), movimientos, traspasos, rendimientos con ISR. |
| | Activos y herramientas | Altas, depreciación mensual por categoría, bajas con utilidad/pérdida. |
| | Mantenimiento de equipo | Servicios preventivos/correctivos por km, meses u horas; lecturas. |
| | Contabilidad | Catálogo de cuentas con código agrupador SAT, pólizas generadas de los documentos, balanza, estados financieros. |
| | Socios y acciones | Socios, aportaciones, valuaciones y reparto de utilidades. |
| Administración | Usuarios y bitácora | Roles Administrador / Captura / Solo consulta; bitácora de altas, cambios y bajas. |
| | Datos de la empresa | Razón social, RFC, régimen, folios, leyenda de cotización, tasa de retención ISR, tipo de cambio. |
| Catálogos | Clientes, Proveedores, Productos, Servicios y costos, Cuentas bancarias | Cada cliente, proveedor, cuenta y socio genera su subcuenta contable. |

Reglas importantes que hay que conservar:
- IVA 16 %; retención de ISR 1.25 % cuando MTISS es RESICO y el cliente es persona moral.
- Inventario a **costo promedio**: entradas por recepción, salidas por factura, ajustes.
- **Contabilidad automática**: cada documento (recepción, pago, factura, costo de venta, cobro, movimiento, ajuste,
  depreciación, baja, renta, pago a independiente) genera su póliza. El catálogo base usa el código agrupador SAT
  (Anexo 24); honorarios y arrendamiento cambian de subcuenta según el proveedor sea persona física o moral; los
  fletes de proveedor extranjero van a 601.81.
- Subcuentas automáticas: clientes 105.01.NNN, proveedores 201.01/201.02.NNN, bancos 101/102/103/205.01.NN, socios 301.01/306.01.NN.

## Cómo se acomoda en Laravel (propuesta)

En el prototipo todo se recalcula al vuelo en el navegador. En el ERP:
- Los **documentos** (cotización, factura, compra, recepción, cobro, pago…) son tablas con su detalle.
- **Inventario y bancos**: tablas de movimientos (kardex, movimientos bancarios) que se escriben al guardar cada
  documento, en la misma transacción. Así los saldos se consultan sin recalcular todo.
- **Pólizas**: se generan con un servicio al guardar o cancelar cada documento (tablas `polizas` y `poliza_movimientos`),
  y el documento guarda la póliza que le corresponde. La balanza y los estados salen de esas tablas.
- **Usuarios y roles**: los del Core (spatie). Los 3 roles del prototipo pasan a roles con permisos por pantalla.
- **Bitácora**: una tabla en el Core, escrita por un observer en los modelos.
- **Archivos** (PDF/XML de facturas de proveedor, imágenes de productos): con el módulo Archivos.
- Base: `MTISS` para todo, en esquemas o con prefijos por módulo (por decidir).

Módulos de Laravel (cada uno un `Modules/<Nombre>` con su fila en `modulos`):

| Módulo | Pantallas |
|---|---|
| Catalogos | Clientes, Proveedores, Productos, Servicios y costos, Cuentas bancarias, Datos de la empresa |
| Comercial | Cotizaciones, Ventas y facturas, Cobranza, Rentas de internet |
| Compras | Compras, Recepción, Inventario, Buscador de precios, Trabajadores independientes |
| Finanzas | Bancos, Activos y herramientas, Mantenimiento de equipo, Socios y acciones |
| Contabilidad | Catálogo de cuentas, Pólizas, Balanza, Estados financieros |
| Core (ya existe) | Usuarios, roles, permisos + Bitácora |

## Fases propuestas

| Fase | Contenido | Por qué en este orden |
|---|---|---|
| 0 | Base: copia de GSK, Core, Archivos, Notas, bases y repo | ✅ Hecho |
| 1 | Catálogos + Datos de la empresa + catálogo de cuentas contables + bitácora | Todo lo demás depende de ellos |
| 2 | Cotizaciones (con PDF) → Ventas y facturas → Cobranza | Es lo que se usa a diario con clientes |
| 3 | Compras → Recepción → pagos a proveedor → Inventario (costo promedio, ajustes) | Alimenta costo de venta e inventario |
| 4 | Bancos (cuentas, movimientos, traspasos, rendimientos) | Recoge cobros y pagos de las fases 2 y 3 |
| 5 | Contabilidad: pólizas automáticas de todo lo anterior, balanza, estados | Cuando los documentos ya existen |
| 6 | Rentas de internet, Activos y depreciación, Mantenimiento, Independientes, Socios, Buscador de precios | Módulos más independientes |
| 7 | Timbrado CFDI con un PAC, migración de datos del prototipo, publicación en IIS | Al final, con todo probado |

## Preguntas abiertas

1. ¿El prototipo ya tiene **datos reales** capturados (en la nube del artefacto) que haya que migrar, o solo los de ejemplo?
2. ¿Facturación electrónica: se va a timbrar desde el ERP (¿qué PAC?) o se sigue capturando el UUID a mano por ahora?
3. ¿Se respeta el orden de fases o hay algo que urja antes (por ejemplo cotizaciones)?
4. ¿Las pantallas siguen el diseño de GSK (layout, catálogos `x-catalogo.*`) o el del prototipo (barra lateral oscura, acento rojo #c93c1e)? Se puede tomar la paleta del prototipo como identidad de MTISS.
