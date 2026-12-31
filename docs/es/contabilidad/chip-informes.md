# CHIP: informes que calculan

Menú **Informes > Contabilidad > Saldos y movimientos CHIP**. Las cargas y
catálogos del mismo índice están en sus propias guías; aquí van los seis
informes que calculan:

La opción suelta "Consolidar CHIP", que abría la misma página vieja, se oculta y
sus permisos pasan a esta (migración `…000143`).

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
  y `PeriodoReporteChip`; rutas en `routes/informes.php`.
- Pantallas `assets/js/Informes/Contabilidad/Chip/`, sobre el stylebook y sin
  vistas propias; lo común de los informes está en `comun/informe.js`, sobre
  `assets/js/Informes/Contabilidad/comun/informe.js`, que comparte con Contraloría.
- Pruebas: `tests/Unit/Modules/Contabilidad/Chip/BalanceChipTest.php` y
  `VariacionesReciprocasChipTest.php`.

Cada pantalla tiene `…/getReporte` (POST `vigencia`, `periodo` = id de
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
- El **PDF** usa el diseño de listados del sistema; no lleva firmas.

## Razonabilidad del saldo

Marca, con el burro contador de
[Razonabilidad saldos finales](razonabilidad-saldos-finales.md) (`<por-revisar>`),
las cuentas de detalle con saldo contrario a su naturaleza: clases 2, 3 y 4
de naturaleza crédito con saldo positivo mayor que 0,1; las demás de naturaleza
débito con saldo menor que -0,1. Doble clic en una cuenta de seis dígitos abre su
auxiliar con las fechas del periodo.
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
- Lo que cuenta en los dos años (la apertura y los movimientos anteriores) se lee
  una sola vez. Al cambiar el orden de la suma, una cifra puede variar un centavo
  por redondeo, y una cuenta cuyo saldo real es cero puede aparecer o no.
- Las clases 2, 3 y 4 se muestran sin signo; la 310902 con el signo cambiado.
- En amarillo las variaciones de más del 15 %. Sin saldo anterior no hay
  porcentaje.
- Las notas (`conta_notas`) se escriben en las cuentas de seis dígitos, se
  guardan con la variación del momento y quedan auditadas.
- **CSV y TXT** llevan las notas del periodo (de cualquier módulo), no la tabla.

## CGN2005_002 Operaciones recíprocas

Suma, para cada cuenta marcada como recíproca, su saldo desde 2018 (las
automáticas, además, solo del tercero cuyo NIT es el de la entidad recíproca; si
la cuenta tiene un valor digitado se usa ese). El archivo CGN
(`CGN2015_002_OPERACIONES_RECIPROCAS_CONVERGENCIA.txt`) es igual byte a byte.

Comportamiento heredado que se conserva:

- **Acumuladas** no filtra el tercero: el saldo completo de la cuenta se repite
  en cada entidad recíproca marcada con ella.
- Cada consulta toma solo la primera fila de cada base: si el NIT coincide con
  varios terceros, los demás no se cuentan.

### Corrección: cada cuenta se informaba tres veces

La pantalla anterior leía niveles de cuentas anteriores al primero. PHP 7 tomaba
esa longitud vacía como cero y no pasaba nada; PHP 8 la toma como "hasta el
final", así que cada cuenta de seis dígitos entraba dos veces de más. En
**Automáticas** el valor salía multiplicado por tres; en **Acumuladas**, la fila
salía tres veces. Afectaba la pantalla, el Excel y el **archivo para la CGN**.

| Total de Automáticas | Antes | Ahora |
|---|---|---|
| Santa Rosalía, abril-junio 2026 | 23.930.628.023 | 7.976.876.007 |
| Santa Rosalía, julio-septiembre 2026 | 41.263.821.938 | 13.754.607.312 |
| San Juan, julio-septiembre 2026 | 23.338.829.589 | 7.779.609.862 |

Se comprobó contra la pantalla anterior ejecutada con la regla de PHP 7: 32
informes (dos variantes, dos entidades, 2025 y 2026) iguales fila por fila. No
cambia ningún dato guardado: para volver atrás basta con revertir el commit
`fix(chip): correct the reciprocal accounts and the variations`. Los archivos
enviados mientras el sistema corría en PHP 8 pueden llevar los valores
triplicados.

## Cambios al pasar al stylebook (2026-12-31)

El cálculo, los permisos y los archivos no cambiaron. En las pantallas:

- La dirección guarda la vigencia y el periodo del informe, así que se puede
  volver a abrir con ellos.
- Las exportaciones van en un solo menú y aparecen cuando hay informe. En Saldos
  y movimientos, el Excel, el CSV y el TXT aparecen cuando hay una clasificación
  guardada.
- Los valores se escriben con los separadores que escoge el usuario. Validar
  saldos usaba siempre punto para los miles.
- El doble clic de Razonabilidad abría el auxiliar en blanco, porque ese auxiliar
  ya no lee la dirección anterior; ahora lo abre con la cuenta y el periodo.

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
- En Variaciones, una cuenta que no está en el catálogo y solo se movió en uno de
  los dos años ahora aparece (sin nombre); antes solo la sumaban sus niveles
  superiores. En San Juan, la 371005 de 2025, por 63.956.
- El Excel de Variaciones da la variación de la pantalla: actual − anterior,
  sobre el saldo anterior. Antes la calculaba al revés.
- El Excel de Validar saldos y Razonabilidad nombra el trimestre CHIP que
  compara; antes lo dejaba en blanco en enero-marzo y decía Oct-Dic del año
  anterior en octubre-diciembre.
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

Las pantallas del stylebook se montaron fuera del navegador con los datos de
`san_juan_alcal`, con las respuestas de guardar simuladas. Falta revisarlas en el
navegador.
