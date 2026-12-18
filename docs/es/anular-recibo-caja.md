# Anular recibo de caja

Esta guía describe la pantalla **Tesorería › Anular recibo de caja**: qué
hace, dónde vive su código, qué la conecta con AMS y qué errores de lógica de
las páginas legacy que reemplaza (`teso-anularecibocaja.php`,
`teso-anularrecibover.php` y `teso-anularrecibodecajaexcel.php`) se conservan
a propósito.

La migración **no cambia la funcionalidad**: busca, muestra y anula lo mismo
que las páginas legacy, incluidos sus errores. La única excepción es una
decisión explícita: los recibos de abonos a acuerdos de pago ya no se pueden
anular desde aquí (ver [Abonos a acuerdos](#abonos-a-acuerdos)).

## Qué hace

Tiene dos pantallas:

- **Buscar** (`/tesoreria/recaudos/anular-recibos-caja/buscar`): por número
  de recibo, concepto y rango de fechas, paginado. Propone las fechas del
  primer día del mes a hoy y busca al abrir (al volver de Ver restaura la
  última búsqueda y resalta el recibo). Cada recibo activo (`S`) tiene el
  botón **Anular**; doble clic abre Ver. El botón Excel descarga todos los
  recibos de la búsqueda.
- **Ver** (`/tesoreria/recaudos/anular-recibos-caja/ver/{número}`): fecha,
  vigencia, tipo, liquidación, forma de recaudo (y la cuenta bancaria), concepto,
  contribuyente, valor, estado y el detalle guardado del recibo con el total
  en letras. Las flechas pasan al recibo anterior o siguiente que exista; el
  PDF es el legacy `teso-pdfrecaja01.php`.

### Al anular

1. Pide confirmación ("Esta Seguro de Eliminar el Recibo de Caja No N").
2. Revisa el periodo cerrado (`bloqueos()`, `Modules\Contabilidad\PeriodoCerrado`): si
   el usuario no puede modificar documentos de la fecha del recibo, responde
   "No Tiene los Permisos para Modificar este Documento".
3. Rechaza los recibos de abonos a acuerdos de pago y los recibos ya
   anulados ("El recibo N ya está anulado.").
4. En una transacción:
   1. anula el comprobante tipo 5 del recibo con
      `Modules\Contabilidad\Comprobante\ComprobanteStore`: estado `0` en el encabezado y en
      todas sus líneas, **conservando los valores**. Si el recibo no tiene
      comprobante activo, sigue sin él;
   2. reabre lo que pagó: el espejo de predial o la cuota del acuerdo gen-1
      (`ReciboPredialAnnulment::reopenLocally()`), la liquidación de ICA
      (`tesoindustria.estado = 'S'`) o el recaudo (`tesorecaudos.estado = 'S'`);
   3. marca el recibo `N`;
   4. Predial: pide a AMS reversar el pago de la factura
      (`ReciboPredialAnnulment::reverseInAms()`). Si AMS falla, se deshace todo.
5. Vuelve a buscar.

## Conexiones con AMS

- **Anular un recibo de predial llama a AMS** al final, antes de confirmar
  los cambios locales:
  `DELETE /property-tax/invoices/{id_recaudo}/payment-receipt`. Un 404 (AMS
  no tiene esa factura o no tiene recibo activo) deja seguir; otro error
  detiene la anulación. Los recibos de acuerdos gen-1 y los de ICA y otros
  recaudos no pasan por AMS.
- **El espejo local** (`tesoliquidapredial`, `tesoprediosavaluos`) se reabre
  igual que lo hace la sincronización de estado de AMS.
- **AMS lee `tesoreciboscaja`:** `api/cash-receipt.php` (paz y salvo, exige
  `estado = 'S'`) y `api/agreement-payment-voucher*.php` (abonos de acuerdos
  gen-2). Anular aquí cambia lo que AMS ve.

### Abonos a acuerdos

Los abonos a acuerdos de pago (registrados en la caja de financiero o desde
AMS, `AbonoAcuerdoService`) crean un recibo tipo 1 cuyo `id_recaudo` es
el número del abono (`tesoabono.id_abono`), no el de una factura. La pantalla
legacy los anulaba como si fueran de una factura: pedía a AMS reversar el pago
de la factura con ese número, que puede ser otra cualquiera, reabría esa
liquidación en el espejo y dejaba el abono vigente en AMS.

Ahora se reconocen por `tesoabono.recibo` (movimiento `201`) y se rechazan
con "El recibo N es de un abono a un acuerdo de pago de predial, que AMS
administra. Anúlelo reversando el abono, no desde esta pantalla.". Se
anulan reversando el abono, que deshace en AMS y en financiero el abono, su
comprobante puente tipo 34 y su recibo.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/ReciboCaja/Anulacion/`: `AnulacionSearch` (filtros), `AnulacionRepository` (Ver y abonos), `ReciboCajaAnnulment` (anular). Reutiliza `ReciboCajaRepository::search()` y `neighbors()`, `ReciboCajaSpreadsheet` (Excel), `ReciboCajaFilters` y `Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment` (AMS y espejo) |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/AnularReciboCajaController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/anular-recibos-caja/buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/AnularReciboCaja/` |
| Vue | `assets/js/Tesoreria/Recaudos/anular_recibo_caja.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/ReciboCaja/Anulacion/` |

Los permisos son los de la opción del menú `teso-anularecibocaja`.

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/AnularReciboCaja/<método>` y
responden JSON, salvo `excel`.

| Método | Recibe | Responde |
|---|---|---|
| `getBuscar` | `numero`, `concepto`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | `data` y la paginación |
| `excel` | los mismos filtros | el `.xlsx` con todos los resultados |
| `anular` | `recibo` | el mensaje de éxito o el motivo del rechazo |
| `getDatos` | `recibo` | `recibo`, `letras`, `vecinos` |

## El Excel

Antes era la página en pantalla, con el valor como texto con comas y la
fecha como texto. Ahora es el mismo Excel de Recibo de caja › Buscar, con el
título "ANULAR RECIBOS DE CAJA" y los filtros de esta pantalla:

- trae **todos** los recibos de la búsqueda, no solo la página visible;
- usa el Excel de listados común (`App\Spreadsheet\ListingSpreadsheet`),
  con el escudo, el nombre y NIT de la entidad, los filtros y la hora;
- fechas y valores son fechas y números de Excel;
- tiene tipo, documento, contribuyente, dirección, concepto, valor,
  liquidación y estado (Activo, Pago, Anulado, Reversado);
- los anulados y reversados van en gris y fuera del total, con una nota de
  cuántos quedan fuera;
- el encabezado queda fijo y con filtros, y se imprime horizontal, a una
  página de ancho.

## Enlaces viejos

Las páginas legacy quedan como redirecciones (marcadas `RETIRED`, con su
código como registro):

- `teso-anularecibocaja.php` lleva a Buscar y conserva `?idcta=` como el
  recibo a resaltar; el menú sigue apuntando ahí.
- `teso-anularrecibover.php?idrecibo=N` lleva a Ver; sin número, a Buscar.
- `teso-anularrecibodecajaexcel.php` lleva a Buscar.

## Errores de lógica conservados

### Al anular

1. **No se reversa el presupuesto:** el comprobante presupuestal tipo 16,
   `pptorecibocajappto` y los ingresos de `pptocuentaspptoinicial` quedan
   como estaban. El recibo queda anulado y el ingreso sigue contado. (El
   Buscar legacy de Recibo de caja sí lo hacía.)
2. **Corregido:** un recibo ya anulado se rechaza, así que anular dos veces
   ya no vuelve a llamar a AMS ni a descontar una cuota.
3. **Basta el permiso de lectura** de la opción para anular.
4. **Lista y deja anular los documentos de reversión** (movimiento `301`),
   que Recibo de caja › Buscar excluye.
5. **ICA reabre las dos filas de la declaración:** `tesoindustria` se
   actualiza por `id_industria`, así que también pasa a `S` la fila de su
   reversión (movimiento `401`) si existe.
6. Las líneas del recibo (`tesoreciboscaja_det`) no cambian. **Corregido:**
   las líneas del comprobante ya no quedan activas en cero; quedan en estado
   `0` con sus valores, igual que el encabezado.

### Buscar

7. **Número y concepto se buscan con `LIKE` sin comodines:** el concepto solo
   encuentra el texto exacto; "4%" trae los números que empiezan por 4.
8. **Una sola fecha no deja buscar** ("Falta digitar fecha").
9. **El estado es Activo o Inactivo:** los recibos en estado `P` o `R` salen
   como Inactivos y sin botón Anular.

### Ver

10. **El PDF sale sin detalle y sin tipo:** el formulario legacy no enviaba
    las líneas ni el tipo de recibo a `teso-pdfrecaja01.php`, así que el PDF
    no tiene tabla de ingresos ni la cuota del acuerdo, y las firmas se
    buscan comparando la fecha en formato `dd/mm/aaaa`.
11. **El año de cada línea de predial (01, 03) se busca por valor:** el año
    de la liquidación cuyo total es igual al de la línea; dos años con el
    mismo total muestran el mismo año, y sin coincidencia la línea queda sin
    año.
12. **Los nombres de las líneas salen de `tesoingresos`**, también en ICA,
    cuyos códigos son de `tesoingresos_ica`: pueden salir vacíos o con otro
    nombre.
13. **El total y las letras son la suma de las líneas guardadas**, no el
    valor de la liquidación; si el recibo tiene líneas repetidas, suma de más.
14. **En Otros Recaudos la cuenta de caja pasa como número de cuenta** al
    PDF cuando el recibo no es de banco.
15. **Estado:** los recibos `P` y `R` salen ACTIVO; un recibo de tipo
    desconocido sale ANULADO, sin fecha ni detalle.
16. **El propietario de respaldo sale de `tesopredios`** (gen-1), no de
    `predio_propietarios` como en Recibo de caja › Ver.

## Qué cambió respecto a las páginas legacy

- **Abonos a acuerdos:** no se pueden anular desde aquí (ver arriba).
- **Buscar abre en el mes actual** y busca al abrir, como Recibo de caja. Antes
  abría vacía con "Utilice el filtro de busqueda".
- **Flechas de Ver:** van al recibo existente más cercano. Antes sumaban o
  restaban 1 aunque ese número no existiera.
- **Atrás** vuelve a la búsqueda con sus filtros y resalta el recibo. Antes
  volvía sin filtros.
- **Botones:** "Duplicar pantalla" abre esta misma pantalla (antes abría
  `cont-nivelcuentas.php`); se quitó "Nuevo" de Buscar, que solo volvía a
  buscar, y "Agenda" de Ver. El título de Ver ya no dice "Reflejar Recibo de
  Caja".
- **Excel:** ver arriba.
- **Seguridad:** todo el SQL usa sentencias preparadas y los valores se
  escapan al mostrarlos.
- **Errores:** un recibo inexistente muestra "El recibo N no existe."
  (antes la página fallaba); un error de SQL detiene la anulación con un
  mensaje en lugar de seguir.
