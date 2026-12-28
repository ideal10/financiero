# Declaración de retenciones

Esta guía describe la pantalla **Tesorería › Herramientas › Declaración de Retenciones**:
qué hace, dónde vive su código, qué se conserva de las anteriores y qué cambió. Reemplaza a
las vistas `declaracion-retenciones-*` y a `teso-pagoRetenciones.php`,
`teso-declaracionretenciones.php`, `teso-declaracionRetencionesDet.php`,
`teso-declaracionRetencionesDetBanco.php` y las carpetas `tesoreria/declaracion_retenciones*`,
eliminadas el 2026-12-27.

## Qué hace

Dice cuánto hay que declarar o girar a otras entidades por retenciones, ingresos para
terceros y descuentos de nómina en unas fechas, y cuánto se ha pagado. Solo lee: no guarda
ni contabiliza nada.

Son tres informes en una sola pantalla. Al pasar de uno a otro se conservan los filtros. El
menú abre el primero.

| Informe | Dirección (`/tesoreria/herramientas/declaracion-retenciones/…`) | Pestañas |
|---|---|---|
| Por documento | `por-documento` | Los documentos de cada concepto; el resumen por concepto |
| Por banco | `por-banco` | Los conceptos de cada cuenta bancaria; las cuentas de cada concepto |
| Pagos realizados | `pagos` | Los pagos de cada concepto; el resumen por concepto |

- **Filtros**: fechas (con botones para el mes anterior, este mes y este año), destino,
  clase (retención, ingreso o descuento) y los conceptos que se quieran. Quedan en la
  dirección: al recargarla, duplicarla o compartirla sale el mismo informe.
- **Doble clic** en una fila abre su documento. La nómina no tiene a dónde ir.
- **PDF y Excel** llevan la pestaña abierta, con todas sus filas y los filtros con que se
  generó.
- **Avisos**: si un ingreso tuvo recaudo y no se pudo incluir, lo dice con su valor.

## Reglas

- **Por documento y por banco leen los mismos movimientos**, así que suman lo mismo.
- **Conceptos**: los de [Pago de recaudo a terceros](pago-recaudo-terceros.md), con el
  mismo catálogo. La letra distingue la retención 12 (`R-12`) del ingreso 12 (`I-12`) y del
  descuento de nómina 12 (`D-12`).
- **Retenciones**: si se causan en la obligación (`tesoparametros.conta_pago` 1), las de las
  obligaciones de esas fechas que no estén anuladas ni reversadas; si se causan en el
  egreso, las de los egresos activos, y una obligación pagada por partes cuenta una sola vez,
  en su último egreso. Se suman las de los egresos no presupuestales vigentes. Lo leen las
  mismas consultas de los [certificados](certificados-retencion.md).
- **Retención compuesta**: con un destino elegido solo cuenta la parte de ese destino.
- **Retención en la fuente de la nómina**: por la fecha de la nómina.
- **Ingresos**: los recibos de caja, recaudos internos y recaudos por transferencia
  vigentes, por la fecha del recibo, y solo la parte cuyo concepto contable tiene una cuenta
  de las clases 1 a 4 vigente en la fecha final. Lo demás sale como aviso.
- **Descuentos de nómina**: los de las personas aprobadas, por la fecha de aprobación.
- **Cuenta bancaria**: la del último egreso vigente de la obligación, la del recibo o la de
  la transferencia. En la nómina, la del egreso del beneficiario; si no hay, la única cuenta
  con que se pagó la nómina. Lo que no tiene una va al final: "Pendiente de pago", "Caja" o
  "Nómina pagada desde varias cuentas".
- **Pagos realizados**: los pagos de recaudo a terceros y los egresos no presupuestales
  vigentes, por su fecha.
- **Firma del PDF**: en blanco, para firmar a mano. No es un documento numerado ni está en
  "Firmas pdf".

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/DeclaracionRetenciones/`: `ConsultaDeclaracion` (los filtros), `DeclaracionCatalog` y `ConceptoDeclarado` (los conceptos), `MovimientosReader` (por documento y por banco), `PagosReader`, `CuentasOrigen` (la cuenta de cada movimiento) e `InformeDeclaracion` (las tablas). La pantalla, el PDF y el Excel salen de `Modules\Tesoreria\Informe\TablaInforme` |
| Controlador | `app/Http/Controllers/Tesoreria/Herramientas/DeclaracionRetencionesController.php` |
| Rutas | `routes/tesoreria.php`: las tres de arriba, `menu` (GET), `informe` y `exportar` (POST) |
| Vista | `Vistas/Tesoreria/Herramientas/DeclaracionRetenciones/informe.php` |
| Vue | `assets/js/Tesoreria/Herramientas/declaracion_retenciones.js` y el mixin `assets/js/Tesoreria/tabla_informe.js`, que comparte con los [informes de Tesorería](informes-tesoreria.md) |
| Pruebas | `tests/Unit/Modules/Tesoreria/DeclaracionRetenciones/` |

## Qué cambió

Seguridad:

- Las fechas, el destino y los códigos iban dentro del SQL, y los nombres y conceptos al HTML
  sin escapar: había inyección SQL y XSS.
- El reporte de pagos y los archivos de `tesoreria/declaracion_retenciones*` solo revisaban
  que hubiera sesión, no el permiso de la opción.
- El PDF y el Excel de los pagos se armaban con los valores que enviaba el navegador:
  cualquiera podía imprimir otros. Ahora los calcula el servidor.
- `exportar` incluía el archivo que dijera el formulario. Las rutas aceptaban cualquier
  método y no validaban las fechas.

Valores:

- **Por banco, los descuentos de nómina** se multiplicaban por el número de egresos de la
  nómina.
- **Los recibos de caja anulados** se sumaban.
- **Los ingresos internos** eran distintos en los dos informes: por documento contaba las
  liquidaciones, aunque no se hubieran recaudado. Ahora los dos usan el recaudo.
- **Las transferencias** salían en una sola fila, con el tercero y el banco de una
  cualquiera. Ahora va cada una.
- **Los egresos no presupuestales** salían sin número ni base, y su parte por destino se
  buscaba con el id de la retención como si fuera su código.
- **La retención en la fuente de la nómina** salía a nombre de una sola persona. Ahora va por
  persona.
- **Los pagos de ingresos** no salían nunca en el reporte de pagos, y los de retenciones podían
  salir con el nombre de otra.
- **Los ingresos sin cuenta contable vigente** se omitían en silencio. Se siguen omitiendo,
  pero se avisa.
- El tercero de un recibo de caja es el contribuyente del recibo, no el de la liquidación.

Uso: eran tres pantallas con filtros aparte y un menú intermedio; "Duplicar ventana" del
informe por banco abría el otro.

## Cómo se comprobó la paridad

El 2026-12-27 se compararon con la pantalla anterior, sobre la base local, los años 2023 a
2026 completos, con todos los destinos:

- Las retenciones por documento, los descuentos por documento y las cuentas de las
  obligaciones son iguales en los cuatro años.
- De los totales por concepto son iguales 78 de 84, 77 de 86, 85 de 93 y 103 de 108. Los demás
  cambian por los recibos anulados y las liquidaciones internas sin recaudar.
- Los ingresos internos son iguales a los que daba el informe por banco.
- Los pagos suman lo mismo que las tablas de los dos documentos.

Esa entidad causa en la obligación: la rama del egreso solo se comprobó con las pruebas.
