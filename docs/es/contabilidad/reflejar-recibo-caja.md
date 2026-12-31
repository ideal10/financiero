# Reflejar recibos de caja

Esta guía describe la pantalla **Contabilidad › Herramientas › Reflejar
documentos › Recibos de Caja**: qué hace, dónde vive su código y qué cambió
respecto a la página legacy que reemplaza (`cont-recibocaja-reflejar.php`).
La búsqueda (`cont-buscarecibocaja-reflejar.php`) sigue siendo legacy y abre la
pantalla nueva.

## Qué hace

*Reflejar* vuelve a escribir el comprobante contable de un recibo de caja
(tipo `5`, número = el del recibo) a partir del recibo, como lo asentaba la
página legacy. No escribe presupuesto. Según el tipo de recaudo:

- **Predial** (`tipo = '1'`): primero el cobro por recibo (`COBRO_RECIBOS`) con
  las cuentas de su ingreso; luego, por cada vigencia activa de la liquidación
  (`tesoliquidapredial_det`), los conceptos del ingreso de esa vigencia en su
  última versión (`01`/`03` para la vigencia del usuario, `02`/`04` para las
  demás, `03`/`04` si el predio es rural, código catastral `00…`): predial,
  sobretasa ambiental y bomberil, intereses, descuento por pronto pago,
  alumbrado público (si `COBRO_ALUMBRADO` está activo) y papelería. Si hay
  vigencias distintas a la del usuario, los recibos de la liquidación quedan
  apuntando al número del recibo (`tesoreciboscaja.id_comp`), en la misma
  transacción que el comprobante.
- **Industria y comercio** (`'2'`): la declaración (`tesoindustria_det`) por
  conceptos (sanciones, industria, avisos y tableros, bomberil, anticipo,
  intereses) dividida por cuotas, y un **ajuste de redondeo** contra la cuenta
  de miles (`dominios` `CUENTA_MILES`) hasta el valor de la cuota.
- **Otros recaudos** (`'3'`): cada ingreso del detalle a las cuentas de sus
  conceptos por su porcentaje.

El débito va a la cuenta de caja, a la del banco del recibo o, si la
liquidación tiene abonos (`tesoabono`), a la cuenta puente. Un recibo anulado
deja el comprobante anulado.

Antes de escribir se valida, con los mismos mensajes de la página legacy:

1. que el recibo tenga fecha y diga dónde quedó el dinero ("Faltan datos para
   poder reflejar");
2. que el usuario pueda modificar documentos de esa fecha (`PeriodoCerrado`, "No
   Tiene los Permisos para Modificar este Documento").

Cada intento que pasa esas dos validaciones queda en la **auditoría** (acción
`reflejar`, "Reflejar recibo de caja"), se haya escrito o no el comprobante, con
la cabecera del recibo y su detalle de ingresos.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarReciboCajaController.php` |
| Vista y JS | `Vistas/Contabilidad/Herramientas/Reflejar/ReciboCaja/ver.php`, `assets/js/Contabilidad/Herramientas/Reflejar/recibo_caja.js` |
| Lectura del recibo | `Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoRepository` |
| Recibo y detalle | `ReciboReflejado`, `ReciboReflejadoLine` |
| Contabilización | `ReflejoPredial`, `ReflejoIndustriaComercio`, `ReflejoOtrosRecaudos` |
| Validación, escritura y auditoría | `ReciboCajaReflector` |

Las cuentas de cada concepto se leen con `Modules\Tesoreria\ReciboCaja\ReciboCajaQueries`.
El comprobante se escribe solo por `ComprobanteStore` (ver [comprobantes](comprobantes.md)).

## PDF

El botón **PDF** abre el recibo en el formato de documentos del sistema
(`ReciboReflejadoPdf`, sobre `App\Pdf\DocumentPdf`): contribuyente, estado y
total, recaudo, liquidación, dónde se recaudó y la cuenta, concepto, nota, total
en letras y el detalle de ingresos. Un recibo anulado lleva la marca de agua.
La página legacy no tenía PDF ni Excel: su función `pdf()` no tenía botón y
apuntaba a `teso-pdfrecaja.php`, que no existe. El PDF de Tesorería es
otro ([recibo-caja.md](../tesoreria/recibo-caja.md#el-pdf)).

El contribuyente y el concepto son los del recibo, que se pueden cambiar en Ver
([recibo-caja.md](../tesoreria/recibo-caja.md#el-contribuyente)). La legacy tomaba los de la
liquidación: reflejar habría deshecho el cambio.

## Permisos y enlaces

Mismas opciones que los traslados: `contabilidad/herramientas/reflejar/menu` o
`cont-reflejardocsccpet`, con permiso de lectura. El menú de reflejar y la
búsqueda enlazan a `/contabilidad/herramientas/reflejar/recibo-caja/ver/{n}`;
`cont-recibocaja-reflejar.php`, que redirigía, se eliminó el 2026-12-20. La pantalla
nueva lee `?consecutivo=` o `?idrecibo=` cuando el número no viene en la ruta,
como hacen los enlaces de los informes de comprobantes.

## Comportamiento legacy que se conserva

La página de reflejar tenía su propia copia de la contabilización, distinta de la
del Recibo de Caja de Tesorería (`Modules\Tesoreria\ReciboCaja\*Posting`). Se
conserva tal cual, incluidas sus rarezas:

- descripciones propias ("Sobtretasa", "Alumbrado Público", la de industria y
  comercio con un espacio al final);
- la vigencia se compara con la vigencia asignada al usuario, no con la del
  recibo;
- el predial de la vigencia se acredita con el descuento y se recauda sin él;
  los intereses del predial de la vigencia se recaudan con dos decimales;
- algunos conceptos de otras vigencias no revisan el tipo de cuenta;
- las cuentas son las de la parametrización vigente estrictamente antes de la
  fecha del recibo, y un concepto sin parametrización toma la fecha del
  anterior;
- en industria y comercio la declaración se asienta una vez por línea del
  detalle del recibo, y los códigos se comparan de forma laxa.

## Qué cambió

- Consultas con sentencias preparadas; comprobante y `id_comp` en una sola
  transacción.
- Una liquidación de industria y comercio sin cuotas o sin valor hacía fallar la
  página sin escribir nada; ahora se rechaza con un mensaje.
- Un recibo que no existe ya no se puede reflejar.
- Tampoco uno con [mayor o menor valor, o en varias cuentas](../tesoreria/recibo-caja.md#mayor-valor-menor-valor-y-varias-cuentas):
  esta contabilización no los conoce y perdería la diferencia o el reparto.
- Al navegar, la página legacy arrastraba por POST el detalle del recibo
  anterior y truncaba textos con apóstrofo en campos ocultos; la pantalla nueva
  lee cada recibo de la base.
- Los enlaces `?idrecibo=` y `?consecutivo=`, que la página legacy ignoraba,
  ahora abren ese recibo.
- Las flechas van al recibo anterior o siguiente que existe. La página legacy
  avanzaba de a un número y en los huecos de la numeración mostraba el
  formulario vacío (en cubarral, del 48325 al 49264 no hay recibos).
- Si la escritura falla se muestra el error de `ComprobanteStore`.
- Reescribir el comprobante le da un encabezado nuevo (`comprobante_cab.id_comp`).
  La página legacy dejaba `tesoreciboscaja.id_comp` apuntando al encabezado
  borrado; ahora el recibo, y los demás recibos que apuntaban al encabezado
  anterior (en industria y comercio, todos los de la declaración), quedan
  apuntando al nuevo, en la misma transacción. Un recibo de predial de otras
  vigencias sigue apuntando al número del recibo, como antes.

## Pruebas

- `tests/Unit/Modules/Contabilidad/Reflejo/ReciboCaja/ReciboReflejadoTest.php` (sin
  base de datos);
- `tests/Unit/Modules/Contabilidad/Reflejo/ReciboCaja/ReciboCajaReflectorTest.php`
  (base desechable; se salta si no están las variables
  `PROPERTY_TAX_TEST_DB_HOST`, `_PORT`, `_USER` y `_PASSWORD`).
