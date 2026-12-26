# Devolución de comisión

Tesorería › Recaudo › Devolución por Comisión (hasta diciembre de 2026 también en Pagos,
que abría la misma pantalla). Registra el dinero que un funcionario devuelve de
una comisión pagada con una obligación: guarda la devolución y su comprobante
contable (tipo 49). Reemplaza `teso-devolucion-comision-crear.php`,
`teso-devolucion-comision-buscar.php` y `teso-devolucion-comision-visualizar.php`,
que se eliminaron.

Lo que sí se gastó se registra en [legalización de comisión](legalizacion-comision.md).
Solo se devuelve lo que queda sin legalizar: entre las dos no se pasa de lo pagado.

## Varias devoluciones de una misma comisión

Una obligación puede tener varias devoluciones activas (desde el 2026-12-25; antes, una
sola). Cada una es una entrada distinta al banco, con su fecha y su comprobante 49. Por eso
no se edita la primera para sumarle otro reintegro: cambiaría un comprobante que ya
pudo conciliarse o quedar en un periodo cerrado. Para corregir una mal hecha, se anula y se
hace de nuevo. La legalización sí es una sola y se amplía editándola en su Ver.

| Paso | Legalizado | Devuelto | Queda |
|---|---|---|---|
| Obligación de 5.000.000 | 0 | 0 | 5.000.000 |
| Legalización de 2.000.000 | 2.000.000 | 0 | 3.000.000 |
| Devolución de 1.000.000 | 2.000.000 | 1.000.000 | 2.000.000 |
| Se edita la legalización a 3.000.000 | 3.000.000 | 1.000.000 | 1.000.000 |
| Otra devolución de 1.000.000 | 3.000.000 | 2.000.000 | 0: ya no se ofrece |

La prueba `ComisionLegalizadaYDevueltaTest` recorre este ejemplo.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/devolucion-comision/crear` | `w` |
| Buscar | `tesoreria/pagos/devolucion-comision/buscar` | `r` |
| Ver | `tesoreria/pagos/devolucion-comision/ver/{consecutivo}` | `r` |

El permiso es el de la opción de menú `tesoreria/pagos/devolucion-comision/crear`
(antes `teso-devolucion-comision-crear`; mientras una base no haya sincronizado
el menú, el controlador usa la clave vieja).

- **Crear**: en dos pasos, con el resumen de lo que falta para guardar. Primero
  la obligación de comisión (se busca en una ventana por número, objeto o beneficiario, o se
  escribe el número) y la fecha; después, en una misma línea, la cuenta bancaria (en la
  [ventana compartida](recibo-caja.md#la-ventana-de-cuentas-bancarias)) y el valor (con miles
  mientras se escribe) y el detalle. El resumen dice lo legalizado, lo ya devuelto (con
  los números de esas devoluciones) y lo que queda. Al guardar abre Ver.
- **Buscar**: abre con las devoluciones del 1 de enero a hoy, de la más nueva a
  la más vieja, de 25 en 25. El número exacto trae solo esa devolución, sin los
  demás filtros. El número de la obligación y el texto (beneficiario o detalle)
  buscan en todas las fechas. El valor exacto, la cuenta bancaria, el estado y las
  fechas (cada una por su lado) se combinan. Muestra cuántas hay en cada estado y
  cuánto suman las activas y las anuladas. El Excel
  lleva todas las que encuentra el filtro, no solo la página. Al volver de Ver
  se repite la última búsqueda.
- **Ver**: la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar
  (estado, fecha, obligación y valor); los datos de la devolución y de la obligación (con lo legalizado, lo devuelto y lo pendiente a hoy), el valor en letras, la
  discriminación contable, flechas a la anterior y la siguiente, un número que
  se puede digitar y el PDF. **Anular** está en la barra de botones, junto a
  Nuevo y Buscar, y solo sale si la devolución está activa y el usuario puede
  modificar documentos de esa fecha.
- **PDF**: los mismos datos, con marca de agua si no está activa. Firman los
  de "Firmas pdf" (Administración > Recursos), documento "Devolución de comisión", vigentes en
  su fecha; si no hay, la firma sale en blanco.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen las obligaciones (`tesoordenpago`, movimiento 201) marcadas como comisión (`tesoordenpago_comision` = S), no reversadas (`estado` ≠ R) y con algo sin legalizar ni devolver; una obligación anulada (N) también se ofrece | `getAllObligaciones()` legacy; la marca de comisión y el saldo son de diciembre de 2026, como en la legalización |
| El valor de la obligación es `valorpagar − valorretenciones` | legacy |
| Todos los campos con (*) son obligatorios; un valor 0 cuenta como vacío | JavaScript legacy |
| El valor de la devolución no puede superar el de la obligación menos sus legalizaciones y devoluciones activas | JavaScript legacy (solo el valor de la obligación); lo legalizado y la revisión en el servidor son nuevos, diciembre de 2026 |
| El detalle se limpia con `strClean(replaceChar())` (sin tildes, sin comas ni punto y coma) | controlador legacy |
| Comprobante 49 con el número de la devolución: débito a la cuenta contable del banco, crédito a la `cuenta_deb` de la primera cuenta activa de la obligación (`tesoordenpago_cuenta`, por id), tercero el beneficiario, centro de costo el de la sección presupuestal de esa fila (vacío si no tiene), detalle "Devolucion de comision" | `insertDevolucionContabilidad()` |
| La obligación debe tener cuenta contable débito; si no, no se guarda | nueva: el comprobante quedaba con la cuenta del crédito vacía |
| Al guardar se bloquea la obligación y se vuelve a sumar lo legalizado y lo devuelto | nueva |
| Anular deja la devolución en N y anula su comprobante si tiene uno activo | `anulaDevolucion()` |
| Auditoría: `teso_auditoria` (función "Devolucion Comision", acción Crear/Anular) y `auditoria` cuando la sesión trae módulo, con el detalle de lo guardado o anulado | `insertAuditoria()` |
| El PDF dice "Hecho por" el usuario de la primera auditoría de la devolución, o el nombre del usuario actual | exportador legacy |

## Dónde vive el código

- Dominio: `modules/Tesoreria/DevolucionComision/` (`DevolucionComisionCatalog`,
  `DevolucionComisionRecorder`, `DevolucionComisionAnnulment`,
  `DevolucionComisionRepository`, `DevolucionComisionSearch`,
  `DevolucionComisionPdf`, `DevolucionComisionSpreadsheet`, `AuditoriaDevolucionLog`).
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/DevolucionComisionController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/DevolucionComision/`.
- Vue: `assets/js/Tesoreria/Pagos/devolucion_comision.js` (Crear) y
  `assets/js/utils/buscador.js` (Buscar) y `assets/js/Tesoreria/documento_comun.js` (Ver y Anular, compartido con
  [identificar recaudo](identificar-recaudo.md); sus vistas comunes están en
  `Vistas/Tesoreria/_documento/`).
- Pruebas: `tests/Unit/Modules/Tesoreria/DevolucionComision/`.

## Endpoints

Todos bajo `tesoreria/pagos/devolucion-comision/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | cuentas bancarias |
| `obligaciones` | `buscar` | hasta 200 obligaciones disponibles, las más nuevas primero |
| `obligacion` | `obligacion` | la obligación, si se puede devolver |
| `guardar` | `fecha`, `obligacion`, `cuenta_bancaria`, `valor`, `detalle` | `consecutivo` |
| `busqueda` | `numero`, `obligacion`, `texto`, `valor`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, valor de las activas, `estados` (cuántas y cuánto en cada uno), páginas |
| `anular` | `devolucion` | mensaje |
| `excel` | filtros de la última búsqueda | `devoluciones_comision.xlsx` |
| `datos` | `devolucion` | la devolución (`documento`), el valor en letras y sus vecinas |
| `pdf` | `devolucion` | el PDF |

## Enlaces viejos

Se eliminaron las tres páginas `teso-devolucion-comision-*.php` y sus backends
`tesoreria/controllers/DevolucionComisionController.php`,
`tesoreria/controllers/DevolucionComisionExportController.php`,
`tesoreria/models/DevolucionComisionModel.php` y
`tesoreria/js/functions_devolucion_comision.js`. Las cinco entradas del menú que
apuntaban a `teso-devolucion-comision-crear` (dos activas) quedaron en una sola:
**Tesorería › Recaudo › Devolucion por Comision** (`opciones.legacy.117`). La de
Pagos (`opciones.legacy.146`) y sus tres copias ocultas las elimina la migración
`…000119_remove_devolucion_comision_from_pagos`, que pasa sus permisos y favoritos a
la de Recaudo; nadie pierde lo que podía hacer. La URL sigue bajo `tesoreria/pagos/`.
`teso_devolucion_comision` la siguen leyendo la legalización de comisión y el
reporte de comisiones, que no cambian. El menú se
actualiza con la sincronización de `Variables.php`.

La migración `2026_12_22_000106_alter_teso_devolucion_comision_valores` pasa
`valor_obligacion` y `valor_devolucion` de `FLOAT` a `DOUBLE`: `FLOAT` guarda unas
siete cifras, así que una devolución de 1.234.567,89 se leía como 1.234.570. Las
devoluciones viejas que ya perdieron sus pesos no se recuperan; el valor exacto
está en su comprobante 49.

## Equivalencia y rarezas conservadas

Las copias locales (Cubarral, Aguas Castillo, financiero) no tienen devoluciones,
así que la equivalencia se comprobó con pruebas sobre bases desechables con las
columnas de producción. Rarezas conservadas, cada una con su prueba:

- Una obligación anulada se ofrece, confirmado el 2026-12-22 (`test_a_reversed_obligation_is_refused_but_an_annulled_one_is_offered`).
- Una devolución anulada deja otra vez su valor por devolver (`test_several_refunds_never_pass_what_was_paid`).
- Una obligación cuya sección presupuestal no tiene centro de costo deja las
  líneas del comprobante sin él (misma prueba de la obligación anulada).
- La auditoría nombra la opción con `ucfirst(strtolower())`, que deja las
  mayúsculas con tilde (`test_it_saves_the_refund_its_voucher_and_its_audit`).

## Diferencias con la pantalla legacy

- Solo ofrece obligaciones marcadas como comisión y admite varias devoluciones de cada una
  (antes, cualquier obligación y una sola). Las devoluciones ya hechas sobre una
  que no es de comisión se siguen viendo y anulando.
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
- El texto busca también en el nombre del beneficiario y en el detalle. Al buscar
  por texto o por obligación no se aplican las fechas, como en la página vieja y en
  los demás buscadores (entre la reescritura y el 2026-12-23 el texto las respetaba).
- Cada devolución sale una vez, aunque su obligación tenga fila de reversión
  (`test_an_obligation_with_a_reversal_row_lists_its_refund_once`).
- El nombre es el del tercero con el documento exacto (antes, el del primero que
  empezara igual).
- Las obligaciones se buscan en el servidor (antes se enviaban todas al abrir).
- Buscar abre con las fechas del 1 de enero del año a hoy (antes, sin fechas:
  listaba todo).
- La paginación cuenta páginas (antes mostraba el total de filas como páginas).
- El PDF imprime el valor de la obligación y el de la devolución (antes un campo
  que nunca recibía y salía en $0.00) y usa el diseño compartido de documentos.
- Ver muestra la discriminación contable; Buscar tiene Excel.
- Las obligaciones salen de la más nueva a la más vieja y los bancos por número
  (antes, en el orden de la base).
- Nuevo: aviso de cambios sin guardar en Crear. Una etiqueta sobre el título dice
  "En creación" y se vuelve ámbar ("cambios sin guardar") en cuanto se escribe o
  se elige algo que se perdería. El navegador pide confirmar antes de salir de
  la página. El legacy no avisaba.
