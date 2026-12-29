# CHIP: informes que calculan

Menú **Informes > Contabilidad > Saldos y movimientos CHIP**. Las cargas y
catálogos del mismo índice están en sus propias guías; aquí van los seis
informes que calculan:

| Pantalla | Ruta (bajo `informes/contabilidad/saldos-movimientos-chip/`) | Reemplaza |
|---|---|---|
| Validar saldos | `validar-saldos` | `cont-validarsaldos.php`, `pdfvalidarchip.php`, `xlsvalidarchip.php` |
| Razonabilidad del saldo | `razonabilidad` | `cont-razonabilidadsaldo.php`, `xlsvalidarchip.php` |
| CGN2005_001 Saldos y movimientos | `saldos-movimientos` | `cont-consolidarbalances.php`, `excel-saldos-movimientos.php` |
| CGN2016_01 Variaciones trimestrales | `variaciones-trimestrales` | `cont-var_trimestral.php` (con `notascontabilidad.php` y `cont-var_trimestra_excel.php`) |
| CGN2005_002 Recíprocas automáticas | `reciprocas` | `cont-operacionesReciprocas.php`, `contabilidad_vue/operacion_reciproca/cont-reciproca.*` |
| CGN2005_002 Recíprocas acumuladas | `reciprocas-acumuladas` | `cont-operacionesReciprocasAcumuladas.php`, `…/cont-reciprocaAcumuladas.*` |

## Dónde está el código

- `modules/Contabilidad/Chip/`: lo común (`RedContable`, `LectorMovimientos`,
  `FiltroMovimientos`, `Saldos`, `PlanCuentas`, `RangoChip`, `SaldosCargados`,
  `EntidadChip`) y una carpeta por informe.
- Controladores `app/Http/Controllers/Informes/Contabilidad/*ChipController.php`
  y `PeriodoReporteChip`; vistas `Vistas/Informes/Contabilidad/Chip/`; Vue
  `assets/js/Informes/Contabilidad/chip_*.js`; rutas en `routes/informes.php`.
- Pruebas: `tests/Unit/Modules/Contabilidad/Chip/BalanceChipTest.php` y
  `VariacionesReciprocasChipTest.php`.

Cada pantalla tiene `…/datos` (POST `vigencia`, `periodo` = id de
`chip_periodos`) y sus exportaciones por POST (`excel`, `pdf`, `csv`, `txt`).
Los informes suman las bases de la red de la entidad: las de la consolidación
contable, salvo **Razonabilidad** y **Recíprocas acumuladas**, que suman toda la
red, como antes.

Permisos: leer (`r`) para consultar y exportar; escribir (`w`) para
"Clasificar y guardar" y para las notas. Lo demás no escribe nada.

## Reglas comunes (se conservan del sistema anterior)

- El periodo va del primer día de su primer mes al **día 31** del último, aunque
  el mes no lo tenga (la base lo lee como fin de mes; no cambia cifras).
- Las filas son cuentas a seis dígitos (cuarto nivel) sumadas a los niveles de
  1, 2 y 4 dígitos. Una cuenta de comprobante que tenga exactamente 1, 2 o 4
  dígitos se suma dos veces en ese nivel.
- El saldo inicial es el de los comprobantes de apertura (todos, sin importar la
  fecha) más los movimientos desde el 1 de enero de 2018 hasta antes del periodo.
- Cada informe deja por fuera tipos de comprobante distintos:

| Informe | Movimientos del periodo, sin los tipos | Historia, sin los tipos | Centros de otras entidades |
|---|---|---|---|
| Validar saldos | 7, 13, 19, 100-104 | 7, 19, 100-104 | fuera del inicial, dentro del periodo |
| Saldos y movimientos | 7, 13, 100-103 (quedan 19 y 104) | 7, 100-104 (quedan 13 y 19) | igual |
| Razonabilidad | 7, 100-104 (quedan 13 y 19) | 7, 100-104 | dentro |
| Variaciones | 7, 13, 19, 100-104 | 7, 19, 100-104 | fuera del inicial |

## Validar saldos

Compara el saldo inicial de cada cuenta con el saldo final CHIP cargado del
trimestre anterior (`cuentasaldos`). En amarillo las cuentas de detalle que no
coinciden. El CHIP se muestra con el signo según la naturaleza de la cuenta (una
cuenta que no está en `cuentasnicsp` queda en 0). Si el saldo y el CHIP tienen
signos contrarios, la diferencia los suma.

- Los códigos cargados terminan en un espacio y la base los une con los de los
  comprobantes; por eso el código puede tener 7 caracteres.
- Aparece una fila sin cuenta, en ceros.
- El total de saldo inicial suma las cuentas de detalle (normalmente 0).
- El **Excel** pone el encabezado del CHIP con su propia regla: en el periodo 1
  queda el trimestre en blanco y el año actual; en el periodo 4 dice "Oct-Dic"
  del año anterior, aunque los datos son de Jul-Sep del año.
- El **PDF** usa el diseño de listados del sistema; no lleva firmas.

## Razonabilidad del saldo

Marca las cuentas de detalle con saldo contrario a su naturaleza: clases 2, 3 y 4
de naturaleza crédito con saldo positivo mayor que 0,1; las demás de naturaleza
débito con saldo menor que -0,1. Doble clic abre el auxiliar de la cuenta.
El **Excel** (el mismo de Validar saldos) muestra el **saldo inicial**, no el
final de la pantalla, y el CHIP sin signo.

## CGN2005_001 Saldos y movimientos

1. **Generar** calcula el balance del periodo (no guarda nada).
2. **Clasificar y guardar** reemplaza `chipcarga_cab` y `chipcarga_det` de la
   vigencia y el periodo (todo lo que hubiera, de cualquier entidad), en una
   transacción y con auditoría.
3. **CSV, TXT y Excel** salen de lo guardado. Solo las cuentas de seis dígitos.
   Con "Reglas CHIP" el saldo inicial y el final de las clases 2, 3, 4 y 9
   cambian de signo. No corriente: grupos 16, 17, 18 y 27, clases 3 a 9 y
   cuentas 1970 y 1975. El Excel repite el saldo final en sus dos últimas
   columnas. El PDF es del balance calculado.

El CSV (`<usuario>chip-<periodo>.csv`, `;`) y el TXT
(`SALDOS_Y_MOVIMIENTOS.txt`, tabulado), con fin de línea CRLF, son iguales byte
a byte a los anteriores.

## CGN2016_01 Variaciones trimestrales

- El saldo anterior es el CHIP cargado del **mismo trimestre del año anterior**;
  lo que sumen los comprobantes de ese año solo decide qué cuentas aparecen.
- Las clases 2, 3 y 4 se muestran sin signo; la 310902 con el signo cambiado.
- En amarillo las variaciones de más del 15 %. Sin saldo anterior no hay
  porcentaje.
- Una cuenta que no está en el catálogo y solo tiene movimientos en uno de los
  dos años no aparece (sus niveles superiores sí la suman).
- Las notas (`conta_notas`) se escriben en las cuentas de seis dígitos, se
  guardan con la variación del momento y quedan auditadas.
- **CSV y TXT** llevan las notas del periodo (de cualquier módulo), no la tabla.
- El **Excel** calcula sus dos últimas columnas al revés de la pantalla:
  relativa = anterior − actual; porcentual = (anterior − actual) / actual.

## CGN2005_002 Operaciones recíprocas

Suma, para cada cuenta marcada como recíproca, su saldo desde 2018 (las
automáticas, además, solo del tercero cuyo NIT es el de la entidad recíproca; si
la cuenta tiene un valor digitado se usa ese). El archivo CGN
(`CGN2015_002_OPERACIONES_RECIPROCAS_CONVERGENCIA.txt`) es igual byte a byte.

Comportamiento heredado que **infla las cifras** y está pendiente de decidir:

- **Automáticas**: cada cuenta de seis dígitos queda sumada **tres veces**
  (por ejemplo, un valor digitado de 678.511.853 se informa como
  2.035.535.559), en pantalla, Excel y archivo CGN.
- **Acumuladas**: las filas salen **repetidas tres veces** (no sumadas) y no
  filtran el tercero: el saldo completo de la cuenta se repite en cada entidad
  recíproca marcada.
- Cada consulta toma solo la primera fila de cada base: si el NIT coincide con
  varios terceros, los demás no se cuentan.

El origen: el sistema leía niveles de cuentas anteriores al primero, que PHP 7
tomaba como texto vacío y PHP 8 toma como la cuenta completa.

## Diferencias deliberadas

- "Generar archivo" se caía en PHP 8 con cualquier cuenta no corriente; ya
  funciona. "Variaciones" se caía con un saldo anterior en cero; ya no.
- Guardar y anotar piden confirmación y permiso, van en transacción y quedan
  auditados. Antes "Clasificar Cuentas" borraba e insertaba sin preguntar.
- El balance que se guarda se calcula en el servidor, no se toma del formulario.
- Las casillas CTE / NOCTE ya no se marcan a mano (los archivos nunca las
  usaron); se muestra la clasificación.
- Si una base de la red no responde a una consulta, el informe se detiene con un
  mensaje; antes salía sin esa base.
- Excel en `.xlsx` (antes una tabla HTML o `.xls`); en Variaciones, los
  porcentajes infinitos quedan en blanco.
- Ya no se escriben copias de los archivos en el almacenamiento, ni el CSV del
  balance que ningún botón descargaba. La nota de variaciones no exige los 200
  caracteres que el sistema anterior sugería.

## Cómo se verificó

Comparación fila por fila contra las páginas anteriores sobre copias de
`santa_rosalia_alcal` (2024-2026, cuatro periodos) y `san_juan_alcal`
(2025-2026), y byte a byte de los CSV y TXT. Para poder comparar se parcharon
copias de las páginas anteriores donde se caían (división por cero y
`array_push`).
