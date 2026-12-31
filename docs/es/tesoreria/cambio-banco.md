# Cambio de banco

Esta guía describe **Tesorería › Herramientas › Cambio de Banco**: qué hace, sus reglas, dónde
vive su código y qué cambió. Reemplaza las cinco pantallas que había (egresos, nómina, recibos
de caja, recaudos por transferencia e ingresos internos), que eran cuatro copias casi iguales.

## Qué hace

Corrige la cuenta bancaria de un documento ya guardado, sin anularlo. Cambia el documento y las
líneas de su comprobante contable que estaban en la cuenta anterior; la fecha y los valores
quedan igual.

| Documento | Ruta | Comprobante | Antes |
|---|---|---|---|
| Egresos | `egresos` | 6 | Sí |
| Egresos de nómina | `egresos-nomina` | 17 | Sí |
| Egresos no presupuestales | `egresos-no-presupuestales` | 15 | Nuevo |
| Pagos de recaudo a terceros | `pagos-terceros` | 12 | Nuevo |
| Recibos de caja | `recibos-caja` | 5 | Sí |
| Recaudos de ingresos internos | `ingresos-internos` | 25 | Sí |
| Recaudos por transferencia | `recaudos-transferencia` | 14 | Sí |
| Recaudos por transferencia SGR | `recaudos-sgr` | 46 | Nuevo |
| Recaudos por clasificar | `recaudos-por-clasificar` | 27 | Nuevo |
| Recaudos de bienes y servicios | `ventas-bienes-servicios` | 42 | Nuevo |
| Retenciones de industria y comercio | `retenciones-ica` | 43 | Nuevo |
| Devoluciones de comisión | `devoluciones-comision` | 49 | Nuevo |
| Abonos a acuerdos de pago | `abonos-acuerdo` | 34 | Nuevo |

No están los traslados, las consignaciones ni las notas bancarias: tienen varias cuentas y se
corrigen desde su propia pantalla. Un recaudo por clasificar ya identificado tampoco se cambia.

- **Menú**: los documentos, en pagos y recaudos, y el historial.
- **Buscar**: la búsqueda estándar. Salen los activos que pasaron por un banco y los que ya
  tuvieron cambios, aunque después se hayan anulado. El estado dice cuántos cambios lleva.
- **Ver**: dónde está hoy, a qué cuenta pasa, cómo queda el comprobante y los cambios que ha
  tenido.
- **Historial**: los cambios de todos los documentos, con su Excel.

## Reglas

- **Hasta tres cambios por documento** (`DocumentoBanco::MAX_CHANGES`). Cuentan los que se
  hicieron en las pantallas anteriores. Todo lo que se guarda aquí cuenta, también corregir solo
  el número del cheque.
- **Se mueven las líneas de la cuenta anterior**, digan lo que digan en su detalle.
- Si el documento dice una cuenta y su comprobante quedó en **otra**, la pantalla avisa y al
  cambiar el banco los dos quedan en la misma.
- **No se puede cambiar**, y Ver dice por qué: anulado o reversado, sin situación de fondos, sin
  comprobante activo (salvo SGR, que solo lo tiene si hay retenciones), con la fecha en un periodo
  cerrado, en una conciliación cerrada, o marcado en la conciliación de la cuenta anterior: hay que
  quitar primero esa marca. Tampoco el de un recibo de caja que entró en varias cuentas.
- **Pagos**: la cuenta nueva necesita saldo en libros (`SaldoContable`). Un egreso por
  transferencia solo pasa a las cuentas de sus fuentes
  ([Relación fuente - banco](relacion-fuente-banco.md)), y el cheque solo sale de cuentas
  corrientes y exige su número, como al hacer el [egreso](egresos.md).
- **Chequera de los egresos**: el cheque anterior queda anulado (o sigue usado, si paga otra
  obligación) y el nuevo queda usado (`ChequesEgreso`, compartida con el egreso).
- **Recaudos**: si la cuenta anterior queda con saldo negativo solo avisa. Lo que se recibió en
  caja queda recibido en el banco.
- **Dos personas a la vez**: si el documento cambió desde que se abrió, no guarda y lo dice.
- **Permisos**: ver (`r`) y cambiar (`u`) de la opción Cambio de Banco.
- **Auditoría**: un registro por cambio, con la causa y el antes y el después.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Los documentos | `modules/Tesoreria/CambioBanco/TipoDocumento.php`: un caso por tipo, con su `FichaDocumento` (tabla, columnas, comprobante) y lo que se escribe. Agregar otro es agregar un caso |
| Dominio | `modules/Tesoreria/CambioBanco/`: `DocumentoBanco` (reglas), `SolicitudCambio` (lo que se pide), `CambioBancoRecorder` (guardar), `DocumentoBancoRepository` y `HistorialRepository` (leer), `CambioBancoSpreadsheet` |
| Controlador | `app/Http/Controllers/Tesoreria/Herramientas/CambioBancoController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/cambio-banco/menu`, `…/historial`, `…/{tipo}/buscar` y `…/{tipo}/ver/{numero}` (GET); `busqueda`, `excel`, `datos`, `cuentas` y `guardar` (POST) |
| Vistas | `Vistas/Tesoreria/Herramientas/CambioBanco/` |
| Vue | `assets/js/Tesoreria/Herramientas/cambio_banco.js` |
| Historial | `tesocambios_banco`, migración `…000136`. Copia las cinco tablas anteriores (`tesoegresos_banco`, `tesoegresosnomina_banco`, `tesoreciboscaja_banco`, `tesosinreciboscaja_banco` y `tesorecaudotransferencia_banco`), que se conservan sin usar |
| Pruebas | `tests/Unit/Modules/Tesoreria/CambioBanco/` |

`TipoRecibo` y `CuentaBancaria`, en la misma carpeta, son de otras pantallas de recaudo.

## Qué cambió

Errores corregidos:

- En egresos y nómina se movían las líneas cuyo detalle dijera "banco". En nómina muchas líneas del
  banco no lo dicen, y se quedaban en la cuenta anterior; y "LIBRANZA BANCO …", que es un
  descuento, se pasaba a la cuenta del banco.
- Se podía pasar a un banco un egreso sin situación de fondos.
- Un egreso se podía pasar a una cuenta que no es de sus fuentes, y su chequera no se enteraba.
- Se podía cambiar un documento ya marcado en la conciliación, que quedaba en dos cuentas.

Diferencias a propósito:

- El tope pasó de uno a tres en egresos y nómina. Los recaudos no tenían tope: ahora también es de
  tres.
- El historial guarda el documento del usuario; el de los egresos anteriores guardaba su usuario.
  La pantalla muestra el nombre en los dos casos.

## Límites

- La pantalla propia de algunos documentos (egreso no presupuestal, pago a terceros, ingresos
  internos, recaudo por clasificar) también deja cambiar la cuenta al editarlos. Esos cambios no
  cuentan en el tope ni salen en este historial.
- El cambio no revisa los documentos viejos que ya tenían el comprobante en otra cuenta: se ven al
  abrirlos, con el aviso.

## Verificación

Las reglas tienen pruebas con base de datos. Las consultas de los trece tipos se corrieron, solo
leyendo, sobre datos reales. Las pantallas se revisaron en el navegador con datos simulados.
