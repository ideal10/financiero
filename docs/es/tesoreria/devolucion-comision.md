# Devolución de comisión

Tesorería › Pago › Devolución de Comisión (y Recaudo › Devolución por Comisión,
que abre la misma pantalla). Registra el dinero que un funcionario devuelve de
una comisión pagada con una obligación: guarda la devolución y su comprobante
contable (tipo 49). Reemplaza `teso-devolucion-comision-crear.php`,
`teso-devolucion-comision-buscar.php` y `teso-devolucion-comision-visualizar.php`,
que se eliminaron.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/devolucion-comision/crear` | `w` |
| Buscar | `tesoreria/pagos/devolucion-comision/buscar` | `r` (anular: `w`) |
| Ver | `tesoreria/pagos/devolucion-comision/ver/{consecutivo}` | `r` |

El permiso es el de la opción de menú `tesoreria/pagos/devolucion-comision/crear`
(antes `teso-devolucion-comision-crear`; mientras una base no haya sincronizado
el menú, el controlador usa la clave vieja).

- **Crear**: fecha, obligación (doble clic abre la lista; también se puede
  escribir el número), banco (doble clic), valor de la devolución y detalle.
  Muestra el beneficiario, el objeto, el valor de la obligación y el saldo que
  queda. Al guardar abre Ver.
- **Buscar**: al abrir lista las devoluciones del año (fechas del 1 de enero a
  hoy, editables), de la más nueva a la más vieja, de 25 en 25. Filtra por texto (consecutivo, obligación o documento del
  beneficiario) y fechas. Anula una devolución activa. Exporta a Excel todas las
  devoluciones que encuentra el filtro, no solo la página.
- **Ver**: los datos de la devolución y de la obligación, la discriminación
  contable de su comprobante, flechas a la anterior y la siguiente, y el PDF.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen las obligaciones (`tesoordenpago`, movimiento 201) no reversadas (`estado` ≠ R) y sin devolución activa; una obligación anulada (N) también se ofrece, y no se exige que sea de comisión | `getAllObligaciones()` legacy |
| El valor de la obligación es `valorpagar − valorretenciones` | legacy |
| Todos los campos con (*) son obligatorios; un valor 0 cuenta como vacío | JavaScript legacy |
| El valor de la devolución no puede superar el de la obligación | JavaScript legacy, ahora también en el servidor |
| El detalle se limpia con `strClean(replaceChar())` (sin tildes, sin comas ni punto y coma) | controlador legacy |
| Comprobante 49 con el número de la devolución: débito a la cuenta contable del banco, crédito a la `cuenta_deb` de la primera cuenta activa de la obligación (`tesoordenpago_cuenta`, por id), tercero el beneficiario, centro de costo el de la sección presupuestal de esa fila (vacío si no tiene), detalle "Devolucion de comision" | `insertDevolucionContabilidad()` |
| Anular deja la devolución en N y anula su comprobante si tiene uno activo | `anulaDevolucion()` |
| Auditoría: `teso_auditoria` (función "Devolucion Comision", acción Crear/Anular) y `auditoria` cuando la sesión trae módulo | `insertAuditoria()` |
| El PDF dice "Hecho por" el usuario de la primera auditoría de la devolución, o el nombre del usuario actual | exportador legacy |

## Dónde vive el código

- Dominio: `modules/Tesoreria/DevolucionComision/` (`DevolucionComisionCatalog`,
  `DevolucionComisionRecorder`, `DevolucionComisionAnnulment`,
  `DevolucionComisionRepository`, `DevolucionComisionSearch`,
  `DevolucionComisionPdf`, `DevolucionComisionSpreadsheet`, `AuditoriaDevolucionLog`).
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/DevolucionComisionController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/DevolucionComision/`.
- Vue: `assets/js/Tesoreria/Pagos/devolucion_comision.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/DevolucionComision/`.

## Endpoints

Todos bajo `tesoreria/pagos/devolucion-comision/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | obligaciones disponibles y cuentas bancarias |
| `guardar` | `fecha`, `obligacion`, `cuenta_bancaria`, `valor`, `detalle` | `consecutivo` |
| `busqueda` | `texto`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, páginas |
| `anular` | `devolucion` | mensaje |
| `excel` | filtros de la última búsqueda | `devoluciones_comision.xlsx` |
| `datos` | `devolucion` | la devolución y sus vecinas |
| `pdf` | `devolucion` | el PDF |

## Enlaces viejos

Se eliminaron las tres páginas `teso-devolucion-comision-*.php` y sus backends
`tesoreria/controllers/DevolucionComisionController.php`,
`tesoreria/controllers/DevolucionComisionExportController.php`,
`tesoreria/models/DevolucionComisionModel.php` y
`tesoreria/js/functions_devolucion_comision.js`. Las cinco entradas del menú que
apuntaban a `teso-devolucion-comision-crear` (dos activas) apuntan a la ruta nueva.
`teso_devolucion_comision` la siguen leyendo la legalización de comisión y el
reporte de comisiones, que no cambian. No hace falta migración de base de datos:
la tabla no cambia y el menú se actualiza con la sincronización de `Variables.php`.

## Equivalencia y rarezas conservadas

Las copias locales (Cubarral, Aguas Castillo, financiero) no tienen devoluciones,
así que la equivalencia se comprobó con pruebas sobre bases desechables con las
columnas de producción. Rarezas conservadas, cada una con su prueba:

- Una obligación anulada se ofrece (`test_a_reversed_obligation_is_refused_but_an_annulled_one_is_offered`).
- Una devolución anulada libera la obligación (`test_an_obligation_with_an_active_refund_is_refused_but_one_whose_refund_was_annulled_is_not`).
- El texto de búsqueda se une sin paréntesis: por obligación o beneficiario se
  encuentra la devolución aunque esté fuera de las fechas
  (`test_the_text_finds_the_number_but_the_obligation_and_beneficiary_escape_the_dates`).
- La devolución se une a `tesoordenpago` solo por número: una obligación con fila
  de reversión (401) la lista dos veces (`test_an_obligation_with_a_reversal_row_lists_its_refund_twice`).
- Los nombres salen del primer tercero cuyo documento empieza por el guardado
  (`test_names_come_from_the_first_document_starting_with_the_one_stored`).
- La auditoría nombra la opción con `ucfirst(strtolower())`, que deja las
  mayúsculas con tilde (`test_it_saves_the_refund_its_voucher_and_its_audit`).

## Diferencias con la pantalla legacy

- Buscar y Ver piden permiso de lectura y anular pide escritura (las páginas
  legacy no revisaban permisos fuera de Crear).
- El servidor revisa la obligación, el valor y el banco, y lee él mismo el valor
  de la obligación, el beneficiario y la cuenta contable del banco (antes los
  tomaba del formulario).
- La devolución, su comprobante y su auditoría se guardan en una sola
  transacción (antes iban por dos conexiones).
- Anular revisa en el servidor que la devolución esté activa y que la fecha no
  esté bloqueada para el usuario; el botón aparece desde la fecha de bloqueo
  inclusive (antes, solo después), como exige el almacén de comprobantes.
- Un texto de búsqueda con letras ya no rompe la consulta; no encuentra nada.
- Buscar abre con las fechas del 1 de enero del año a hoy (antes, sin fechas:
  listaba todo).
- La paginación cuenta páginas (antes mostraba el total de filas como páginas).
- El PDF imprime el valor de la obligación y el de la devolución (antes un campo
  que nunca recibía y salía en $0.00) y usa el diseño compartido de documentos.
- Ver muestra la discriminación contable; Buscar tiene Excel.
- Las listas de obligaciones y bancos salen ordenadas por número (antes, en el
  orden de la base).
- Nuevo: aviso de cambios sin guardar en Crear. Una etiqueta sobre el título dice
  "En creación" y se vuelve ámbar ("cambios sin guardar") en cuanto se escribe o
  se elige algo que se perdería. El navegador pide confirmar antes de salir de
  la página. El legacy no avisaba.
