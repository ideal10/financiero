# Informes de Tesorería

Esta guía describe **Tesorería › Informes › Informes de Tesorería**: los once informes que
trae, de dónde sale cada uno y qué cambió. Reemplaza a `teso-informestesoreria.php` y a los
17 reportes que abría, con sus archivos de Excel y CSV, eliminados el 2026-12-27.

## Qué hace

Un menú con los informes por grupos. Todos usan la misma pantalla y solo leen: no guardan ni
contabilizan nada.

| Informe | Dirección (`/tesoreria/informes/tesoreria/…`) | Pestañas | Reemplaza a |
|---|---|---|---|
| Saldos de bancos | `saldos-bancos` | Cuentas; por banco | `teso-saldobancos` |
| Notas bancarias | `notas-bancarias` | Detalle; por gasto o ingreso; por cuenta | `teso-reportenotasbancarias` |
| Recaudos | `recaudos` | Detalle; por cuenta; por concepto de ingreso | `teso-reporingresos`, `teso-reporcontribuyente`, `teso-reportecodigoingreso`, `teso-reportebancos` |
| Pagos | `pagos` | Detalle; por beneficiario; por cuenta | `teso-reporegresos`, `teso-reporegresosnomina` |
| Comisiones y viáticos | `comisiones` | Comisiones; legalizaciones y devoluciones | `teso-reporte-comision` |
| Cuentas por pagar | `cuentas-por-pagar` | Obligaciones; por beneficiario; reversiones | `teso-reportecxp`, `teso-cxpreporte` |
| Nómina por pagar | `saldos-nomina` | Rubros; por nómina | `teso-cuentas_xp_nomina` |
| Saldos de RP | `saldos-rp` | Registros; por beneficiario | `teso-saldosrp` |
| Predial recaudado | `predial` | Detalle; por vigencia | `teso-reporteliquidacionpredial` y su versión 1.0, que no existía |
| Prescripciones | `prescripciones` | Detalle; por vigencia | `teso-reporteprescripcion` |
| Sobretasa ambiental | `sobretasa-ambiental` | Recibos; por mes | `teso-comparapresu-conta`, `teso-comparaconta-presu` |

El menú también abre [Recaudos por clasificar](reporte-recaudos-por-clasificar.md), que ya
tenía su pantalla y dice con qué documento se identificó cada consignación.

- **Filtros**: las fechas y los que le sirvan a cada informe. Quedan en la dirección: al
  recargarla, duplicarla o compartirla sale el mismo informe. Al pasar a otro se conservan
  las fechas.
- **Doble clic** en una fila abre su documento; en Saldos de bancos, el auxiliar de la cuenta.
- **PDF y Excel** llevan la pestaña abierta, con todas sus filas y los filtros con que se
  generó. Los calcula el servidor.
- **Límites**: 30.000 registros por informe y 5.000 filas por PDF. Con más, se avisa.
- **Permiso**: `r` de la opción `tesoreria/informes/tesoreria`, también para exportar.

## Reglas

- **Vigentes o anulados**, nunca juntos: los totales son siempre de una sola cosa.
- **Cuenta bancaria**: unos documentos guardan su número y otros su cuenta contable; sirven
  los dos. Un documento sin cuenta sale como "Sin situación de fondos o sin cuenta".
- **Saldos de bancos**: el de contabilidad al final del día (`SaldoContable`), el mismo del
  Balance de prueba y el que se revisa antes de pagar.
- **Notas bancarias**: de un número guardado varias veces vale el último encabezado, como en
  Buscar.
- **Recaudos**: los recibos de caja, los ingresos internos, las transferencias, las del SGR y
  los recaudos por clasificar, los que siguen sin identificar y los identificados. El
  contribuyente de un recibo es el del recibo, no el de la liquidación. Lo que las líneas de un documento no
  expliquen sale como "Sin concepto o diferencia con el documento", para que las tres
  pestañas sumen lo mismo. Un recibo que entró en varias cuentas tiene una fila por cuenta, y
  su menor valor o saldo a favor sale con ese nombre en los conceptos.
- **Líneas repetidas del predial**: esos recibos se guardan con la última línea dos veces. El
  informe no la cuenta.
- **Pagos**: los egresos, los de nómina, los pagos de recaudo a terceros y los no
  presupuestales. En la nómina lo descontado es la diferencia entre el valor y lo girado.
- **Cuentas por pagar y comisiones**: lo pagado, legalizado y devuelto llega hasta la fecha
  final. Una obligación marcada como pagada, sin egreso, no debe nada.
- **Reversiones**: las hechas en esas fechas, aunque la obligación sea de antes. Las nuevas no
  guardan líneas: valen lo de la obligación.
- **Nómina por pagar**: las nóminas de antes, por rubro (`humnom_presupuestal`), y las que se
  aprueban por persona con su RP (`humnomina_aprobado`). Un egreso se une a su aprobación por
  el número y, si no está, por la descripción: algunas aprobaciones se volvieron a numerar.
  Diferencias de hasta un peso no son saldo.
- **Saldos de RP**: la misma consulta del reporte de Presupuesto. El saldo es el de hoy.
- **Predial recaudado**: los intereses van sin su descuento. "Otros" es lo demás que se cobró
  o descontó; así cada fila suma su total.
- **Sobretasa ambiental**: menos de un peso no es una diferencia; el presupuesto se guarda en
  pesos y la contabilidad con centavos.
- **Firma del PDF**: en blanco, para firmar a mano. No son documentos numerados ni están en
  "Firmas pdf".

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/Informe/`: `InformeTesoreria` (la lista, con la `FichaInforme` de cada uno), `ConsultaInforme` (los filtros), `Lector/` (un lector por informe), `ResultadoInforme` y `TablaInforme` (pantalla, PDF y Excel, también de la [declaración de retenciones](declaracion-retenciones.md)) |
| Controlador | `app/Http/Controllers/Tesoreria/Informes/InformesTesoreriaController.php`, sobre `InformesController`, que comparte con los [informes de retenciones](informes-retenciones.md) y el [reporte de actividad ICA](informe-actividad-ica.md) |
| Rutas | `routes/tesoreria.php`: el menú y `{informe}` (GET); `datos`, `exportar` y `terceros` (POST) |
| Vistas | `Vistas/Tesoreria/Informes/InformesTesoreria/`; el periodo, el borde de los filtros y las tablas, en `Vistas/Tesoreria/_documento/{periodo_informe,borde_filtros,tabla_informe}.php` |
| Vue | `assets/js/Tesoreria/Informes/informes_tesoreria.js` y el mixin `assets/js/Tesoreria/tabla_informe.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/Informe/` |

**Para agregar un informe**: un caso en `InformeTesoreria`, con su ficha, y su lector. La
pantalla, el PDF y el Excel no se tocan.

## Qué cambió

Seguridad:

- Las fechas y los textos iban dentro del SQL, y los nombres y conceptos al HTML sin escapar.
- Los archivos de Excel no revisaban el permiso y se armaban con los valores que enviaba el
  navegador; uno leía datos del formulario con `unserialize()`.
- Los CSV quedaban en una carpeta compartida, con un nombre fácil de adivinar.
- Varios reportes aceptaban acciones ocultas que cambiaban el estado de una cuenta bancaria o
  de un ingreso.

Valores:

- **Recaudos**: el Excel multiplicaba por 100, los ingresos internos salían con las columnas
  corridas y el reporte por bancos no traía los recaudos identificados.
- **Pagos**: los de nómina y a terceros salían sin banco, los no presupuestales en cero y los
  reversados dos veces.
- **Notas bancarias**: una nota corregida se sumaba por cada vez que se guardó.
- **Cuentas por pagar**: el filtro de estado no hacía nada y las anuladas salían como
  reversadas.
- **Saldos de RP**: la columna del saldo mostraba otro valor.
- **Nómina por pagar**: no traía ninguna nómina de 2026 y restaba dos veces los rubros
  repetidos.
- **Predial**: no contaba tres liquidaciones (568, 2737 y 2620) en ninguna entidad. Eran de
  una sola, y solo en ella se siguen excluyendo.
- **Sobretasa ambiental**: los dos reportes hacían la misma comparación, uno desde cada lado.
  Ahora salen los recibos que la tienen en cualquiera de los dos.

Se conserva: en las prescripciones, la sobretasa bomberil usa la tarifa del predio y, si no
tiene, la última parametrizada.

## Cómo se comprobó

El 2026-12-27, sobre la base local y con todo 2026, los totales de cada informe se compararon
con los de sus tablas y son iguales: los recaudos por clase, los pagos por clase, el predial
(que suma lo mismo que sus recibos), las cuentas por pagar, los saldos de bancos y los de RP.
