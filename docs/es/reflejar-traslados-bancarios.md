# Reflejar traslados bancarios

Esta guía describe la pantalla **Contabilidad › Herramientas › Reflejar
documentos › Traslados Bancarios**: qué hace, dónde vive su código y qué cambió
respecto a la página legacy que reemplaza (`cont-trasladosreflejar.php`).

## Qué hace

Un traslado bancario (`tesotraslados_cab` / `tesotraslados`) mueve dinero entre
cuentas bancarias, de la misma entidad o de otra entidad de la red. *Reflejar*
vuelve a escribir su comprobante contable (tipo `10`, número = el del traslado)
a partir del traslado, sin tocar el traslado:

- **Interno** (`tipo_traslado = 'INT'`): crédito al banco origen y débito al
  banco destino. Si los centros de costo son distintos, además débito a la
  cuenta de patrimonio del centro de costo origen y crédito a la del destino
  (`centrocosto.cuenta_patrimonio`).
- **Externo** (`EXT`): si la entidad actual es la de origen (SALIDA), crédito al
  banco origen; si no (ENTRADA), débito al banco destino local. La contrapartida
  va a la cuenta de traslado de `tesoparametros` (la última activa).
- Un traslado **anulado** (`estado = 'N'`) deja el comprobante anulado; uno
  activo o reversado lo deja activo.

La pantalla (`/contabilidad/herramientas/reflejar/traslados-bancarios/ver/{n}`)
muestra el traslado (fecha, estado, movimiento, concepto y el detalle con
origen, destino y valor, el total y el total en letras). Las flechas avanzan o
retroceden de a un número entre el primero y el último, como la página legacy, y
el botón **Reflejar** pide confirmación y escribe el comprobante.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/Reflejar/ReflejarTrasladosBancariosController.php` |
| Vista y JS | `Vistas/Contabilidad/Herramientas/Reflejar/TrasladosBancarios/ver.php`, `assets/js/Contabilidad/Herramientas/Reflejar/traslados_bancarios.js` |
| Lectura del traslado | `Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioRepository` |
| Traslado y líneas | `TrasladoBancario`, `TrasladoBancarioLine` |
| Contabilización | `ContabilizacionTrasladoBancario` |
| Escritura | `Modules\Contabilidad\Reflejo\ComprobanteReflector` (transacción + `ComprobanteStore`) |

El comprobante se escribe solo por `ComprobanteStore`, que exige periodo abierto,
balance y líneas completas (ver [comprobantes](comprobantes.md)).

## PDF

El botón **PDF** abre el traslado en el formato de documentos del sistema
(`TrasladoBancarioPdf`, sobre `App\Pdf\DocumentPdf`, horizontal): origen,
movimiento, estado y total, concepto, total en letras y el detalle con origen,
destino, centros de costo, cuentas y valor. Un traslado anulado o reversado
lleva su marca de agua. La página legacy no tenía PDF ni Excel propios (el de
Tesorería, `teso-pdftraslados.php`, se arma con el POST de su pantalla y no
cambió).

## Permisos y enlaces

La pantalla cuelga de la opción `contabilidad/herramientas/reflejar/menu` o de
la legacy `cont-reflejardocsccpet`, con permiso de lectura. Los menús legacy
(`cont-reflejardocsccpet.php` y su versión vieja) ya enlazan a la ruta nueva;
`cont-trasladosreflejar.php` queda con un docblock `RETIRED` y redirige a ella
(`?idr=` o `?consecutivo=` abren ese traslado).

## Comportamiento legacy que se conserva

- El traslado se contabiliza como interno o externo según el tipo de la
  **última** línea con tipo conocido, y todas sus líneas se asientan así.
- Los códigos de entidad y los centros de costo se comparan como lo hacía la
  página (`"01"` y `"1"` son iguales).
- La cuenta destino de un traslado de otra entidad se busca en la base de esa
  entidad (`TenantNetwork`), y la cuenta destino local en la base actual.

## Qué cambió

- Las consultas usan sentencias preparadas y el comprobante se escribe en una
  transacción: si algo falla no queda a medias.
- La página legacy no avisaba si la escritura fallaba; ahora se muestra el
  error de `ComprobanteStore` (periodo cerrado, comprobante descuadrado…).

## Pruebas

`tests/Unit/Modules/Contabilidad/Reflejo/TrasladoBancario/ContabilizacionTrasladoBancarioTest.php`
(sin base de datos).
