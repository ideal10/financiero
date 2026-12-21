# Recaudo Transferencias

Tesorería › Recaudo › Recaudo Transferencias. Registra lo que llegó al banco
por una liquidación de transferencia: guarda el recaudo
(`tesorecaudotransferencia`, movimiento 101), una línea por cada ingreso de la
liquidación (`tesorecaudotransferencia_det`), la afectación presupuestal de
ingresos (`pptoingtranppto`) y el comprobante contable tipo 14, con el número
del recaudo. Reemplaza `teso-recaudotransferencia.php`,
`teso-buscarecaudotransferencia.php`, `teso-editarecaudotransferencia.php` y
`teso-recaudotransferenciaexcel.php`, que se eliminaron.

La pantalla nueva la escribió David (en producción desde mayo de 2026) y se
comparte con "Recaudo ingresos internos" (`RecaudosController`,
`RecaudosModel`, `recaudos.js`, según `tipo_recaudo`); esa pantalla no cambió.
Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/transferencia/crear` | `w` |
| Buscar | `tesoreria/recaudos/transferencia/buscar` | `r` |
| Ver (y editar) | `tesoreria/recaudos/transferencia/ver/{id}` | `r` (guardar: el botón sale con `w` y el servidor pide `u`; anular: `d`) |

El permiso es el de la opción de menú `tesoreria/recaudos/transferencia/crear`
("Recaudo Transferencias", llave `opciones.RecaudoTransferencias`). El menú abre
Crear, como antes. El `{id}` de Ver es el `idrecaudo` de las páginas viejas.

- **Crear**: fecha, número de liquidación (doble clic para elegir una
  liquidación de transferencia pendiente), "Recaudado en" (banco, o medio de
  pago cuando la liquidación es sin situación de fondos) y la cuenta. Muestra
  el contribuyente, el concepto, los ingresos con su sección presupuestal y
  fuente, y el total. Avisa si se sale con cambios sin guardar.
- **Buscar**: fechas (del 1 de enero a hoy), código, liquidación, CC/NIT y
  texto (concepto o código); de 25 en 25 hasta todo. Doble clic abre Ver.
  Cada fila tiene el PDF. **Excel**, en la barra, exporta todos los recaudos
  que encuentra el último filtro (no solo la página) con el total de los
  activos; antes exportaba solo las filas de la página en pantalla.
- **Ver**: flechas al anterior y al siguiente, estado, ingresos y la pestaña de
  afectación presupuestal. Mientras esté activo, la fecha y el banco o medio de
  pago se pueden cambiar y guardar (**Guardar**, el comprobante se vuelve a
  escribir); PDF y **Anular** en la barra.

## Reglas

| Regla | Origen |
|---|---|
| Fecha, liquidación y cuenta (o caja) son obligatorias | `guardar` |
| La fecha no puede estar bloqueada (`checkBlock`), para guardar, anular y reflejar | `guardar`, `delDatos` |
| Una liquidación ya recaudada (estado P) no se vuelve a ofrecer ni a guardar | `selectLiquidaciones`, `guardar` |
| Número del recaudo: el `id_recaudo` que da el insert; es el del comprobante 14, de las líneas y de la afectación presupuestal | `insertReciboCab` |
| Cabecera: `idcomp` = liquidación, `banco` = tercero de la cuenta, `ncuentaban` = número de la cuenta, `concepto` y `tercero` los de la liquidación, `valortotal` de la liquidación, `presupuesto` = 3, `cc` sin escribir | `insertReciboCab` |
| Al recaudar la liquidación pasa a P; al anular el recaudo vuelve a S | `updateRecaudo`, `deleteDatos` |
| Afectación presupuestal: por cada ingreso, una fila de `pptoingtranppto` por cada línea activa de `tesoingresos_det` **de la última vigencia** del ingreso, con el valor completo, la fuente y la sección de la línea y el medio de pago CSF (con situación de fondos) o SSF | `insertReciboDet`, `IngresoPresupuestoQuery` |
| Comprobante 14, por cada ingreso: crédito a la cuenta del concepto contable (módulo 4, tipo C, la fila de débito) y débito a la cuenta del banco, con el contribuyente de la liquidación y el centro de costo de la sección del ingreso (`centrocostos_seccionpresupuestal`, "01" si no hay); detalle "Ingreso NOMBRE" | `insertReciboDet` |
| El concepto contable es el de la primera línea (por `id_det`) de la última vigencia del ingreso, al 100 % | `insertReciboDet` |
| La cuenta del concepto es la versión vigente en la **fecha del documento**: de cada lado (débito y crédito) la de `fechainicial` más reciente que no pase la fecha | `ConceptoCuentaQuery` |
| Editar (solo activos): se cambian fecha, vigencia, banco y cuenta, y se borran y vuelven a escribir las líneas, la afectación presupuestal y el comprobante | `updateDatos` |
| Anular (solo activos): estado N en el recaudo y su comprobante anulado (cabecera y líneas, conservando valores); la liquidación vuelve a S; la afectación presupuestal **no** se borra, quienes la leen filtran por estado N/R | `deleteDatos` |
| Todos los accesos al recaudo son por `tipo_mov = '101'`: `tesorecaudotransferencia` guarda también las filas del cambio de banco (`tipo_mov = '301'`, mismo `id_recaudo`) | `selectDato`, `updateDatos`, `deleteDatos` |
| Crear, editar, anular y reflejar escriben auditoría con detalle (qué se guardó, o antes → después) | `guardar`, `delDatos`, `reflejar` |
| Buscar: solo `tipo_mov = '101'`, con `LIKE` en concepto y código, y el rango de fechas; los reversados (R) salen como "Anulado" | `selectDatos` |

## Dónde vive el código

- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/RecaudosController.php`
  (métodos `*Transferencia`, `guardar`, `getBuscar`, `getDatos`, `delDatos`,
  `reflejar`, `pdf`).
- Modelo legacy compartido: `Modelos/Tesoreria/Recaudos/RecaudosModel.php`.
- Dominio: `modules/Tesoreria/RecaudoTransferencia/` (`IngresoPresupuestoQuery`,
  `ConceptoCuentaQuery`, `RecaudoTransferenciaFilters`,
  `RecaudoTransferenciaListed`, `RecaudoTransferenciaSpreadsheet`).
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/recaudo-transferencia-{buscar,crear,ver,pdf}.php`.
- Vue: `assets/js/Tesoreria/Recaudos/recaudos.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/RecaudoTransferencia/`.

## Endpoints

| Ruta | Método | Salida |
|---|---|---|
| `tesoreria/recaudos/transferencia/buscar`, `crear`, `ver/{id}` | GET | la pantalla |
| `tesoreria/recaudos/transferencia/pdf/{id}/{tipo}` | GET | el PDF (`tipo` = `transferencia`) |
| `tesoreria/recaudos/transferencia/excel` | POST (`fecha_inicial`, `fecha_final`, `buscar`, `codigo`, `liquidacion`, `documento`) | el Excel |
| `Tesoreria/Recaudos/Recaudos/getBuscar`, `getDatos`, `getDatosIniciales`, `guardar`, `delDatos` | POST | JSON, con `tipo_recaudo` = `transferencia` |

Los `Tesoreria/Recaudos/Recaudos/…` son las URL automáticas del controlador, las
mismas de ingresos internos.

## Enlaces viejos

El auxiliar de ingresos (presupuesto), la ejecución de ingresos y las páginas
de reflejar apuntaban a `teso-editarecaudotransferencia.php?idrecaudo=N` y a
`teso-buscarecaudotransferencia.php?id=N`; ahora abren
`tesoreria/recaudos/transferencia/ver/N` y `…/buscar` (el `?id=` solo resaltaba
una fila y no se conservó). `teso-liquidacionrecaudo.php` (la ventana de
liquidaciones de la página de crear) y `teso-recaudoTransferencia(Crear|Buscar|Ver).php`
(sin su carpeta de JavaScript, ya no funcionaban) se eliminaron.
`teso-pdfrecaudostrans.php` se queda: lo usan las páginas de reflejar.
`teso-liquidacionRecaudoTransferenciaVer.php` (otra pantalla) todavía enlaza a
`teso-recaudoTransferenciaVer?id=`; se corrige cuando se migre. No hace falta
migración: las tablas no cambian.

## Diferencias con la página vieja

Decididas, no accidentales:

- El detalle de las líneas del comprobante es "Ingreso NOMBRE" (antes "Recaudo
  TransferenciaNOMBRE") y el concepto no se pasa a mayúsculas (la vieja lo
  guardaba con `strtoupper`).
- Al recaudar, la liquidación queda en P y al anular vuelve a S (la vieja no la
  tocaba).
- Anular no borra la afectación presupuestal (quienes la leen filtran por
  estado N/R) y ya no descuenta `pptocuentaspptoinicial.ingresos`; la vieja lo
  descontaba aunque al crear nunca lo había sumado.
- El centro de costo se resuelve por la sección presupuestal del ingreso; ya no
  se elige en la cabecera. La columna `cc` no se escribe y `presupuesto` es
  siempre 3.
- Ya no existe "¿Ingresa presupuesto? NO" (siempre se afecta el presupuesto) ni
  la salida "No contabiliza" de los medios de pago sin situación de fondos (que
  agregaba "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE" al concepto).
- Ver permite cambiar la fecha y el banco o medio de pago (la vieja era de solo
  lectura); al guardar se vuelve a escribir el comprobante.
- La afectación presupuestal toma el valor completo de la línea; la vieja lo
  multiplicaba por el porcentaje del ingreso y omitía los valores en 0. El
  comprobante usa la primera línea del concepto al 100 %. Los 79 conceptos que
  usa `cubarral_alcal` tienen una sola línea al 100 % en su última vigencia, así
  que el resultado es el mismo.

## Correcciones

Corregidas sobre la pantalla nueva. La vigencia del ingreso y la cuenta por
fecha tienen pruebas (`IngresoPresupuestoQueryTest`, `ConceptoCuentaQueryTest`);
el filtro de `tipo_mov` y el consecutivo viven en el modelo legacy y no tienen
prueba automática:

- Leer, editar y anular el recaudo se hacía solo por `id_recaudo`; con las 17
  filas de cambio de banco (`tipo_mov = '301'`) de `cubarral_alcal` se podía
  leer, cambiar o anular la fila equivocada. Ahora todo va con `tipo_mov = '101'`.
- Al crear, la respuesta y la auditoría traían un consecutivo calculado con
  `MAX + 1`, mientras que las líneas y el comprobante usaban el `id_recaudo` que
  da el insert; ahora todo usa el del insert.
- Un ingreso con varias vigencias (códigos 57, 64, 77, 79 y 104 en
  `cubarral_alcal`) escribía una fila de afectación presupuestal por vigencia, y
  su comprobante tomaba el concepto contable de la vigencia más vieja. Ahora se
  usa solo la última vigencia, como la página vieja.
- La cuenta del comprobante salía siempre de la versión más nueva del concepto
  (el filtro de fecha de `getConceptoDet()` es siempre verdadero y se llamaba sin
  fecha). Ahora es la versión vigente en la fecha del documento, como en la
  página vieja. `getConceptoDet()` y `getIngresosDet()` no se tocaron (otras
  pantallas los usan); ingresos internos los sigue usando como antes.

## Cómo se verificó la equivalencia

Contra el código de las páginas eliminadas (están en el historial de git, antes
del commit que las borra) y contra los datos de `cubarral_alcal`: tablas,
columnas y valores de la cabecera, las líneas, la afectación y el comprobante;
los conceptos con varias vigencias y los 79 conceptos en uso. Las consultas
nuevas tienen pruebas con base de datos temporal (se omiten sin
`PROPERTY_TAX_TEST_DB_*`) y el Excel tiene pruebas del archivo. El controlador,
las vistas y el JavaScript (incluido el botón de Excel) no se probaron en
navegador.
