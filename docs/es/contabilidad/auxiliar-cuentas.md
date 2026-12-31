# Auxiliar de varias cuentas

Esta guía describe la pantalla **Auxiliar de varias cuentas**
(`/contabilidad/reportes/auxiliar-cuentas`), que reemplaza a
`cont-auxiliarcuentas.php`. Sigue el mismo camino que el balance de prueba y
los otros auxiliares (ver `balance-prueba.md`, `auxiliar-cuenta-tercero.md` y
`movimientos-periodo.md`).

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo usa
las mismas consultas que la página legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Es el auxiliar por cuenta para un rango de cuentas: por cada cuenta con
movimientos en el periodo, una fila con la cuenta y su nombre y debajo sus
movimientos, con fecha, tipo y número de comprobante, centro de costo, tercero,
detalle, saldo anterior, débito, crédito y nuevo saldo. Al final van los
totales de débitos y créditos de todas las cuentas. La tabla pinta las filas
de 200 en 200 a medida que se baja; los totales y el Excel usan siempre todas.

**Filtros:**

- cuenta inicial y final, que se escriben o se buscan con la lupa o con doble
  clic en el campo, cada una con su nombre debajo. El buscador es el de los otros
  auxiliares (las auxiliares con sus cuentas Mayor encima); como las cuentas
  son un rango, también se puede elegir una Mayor. La cuenta inicial puede
  quedar vacía (todas hasta la final); la final es obligatoria. Bajo una
  cuenta sin nombre de cuenta auxiliar dice "No es una cuenta auxiliar". Como en la página
  legacy, al salir de la cuenta inicial con una cuenta válida el auxiliar se
  genera solo (aquí, si ya hay cuenta final y algo cambió desde el último);
- fecha inicial y final (obligatorias);
- centro de costo;
- **Consolidado:** incluye los comprobantes de consolidación (tipo 19) y los
  centros de costo de las otras entidades;
- **Resumido:** una fila por comprobante en vez de una por línea;
- **Sin reversión:** deja fuera los documentos reversados en el periodo.

Las tres casillas empiezan apagadas, como en la página legacy.

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el botón **Exportar Excel** sale cuando ya hay un auxiliar generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- una cuenta que no es auxiliar lo dice debajo de su campo, en vez del mensaje
  "Cuenta incorrecta".

**Exportación:** Excel (`auxiliar_cuentas.xlsx`), en la paleta de la interfaz
(`App\Spreadsheet\ListingSpreadsheet`): entidad con logo, título y filtros
arriba; las columnas del Excel legacy (`cont-auxiliarcuentaexcel.php`, el
"Exportar Excel Ant" del auxiliar por cuenta), con una banda por cuenta sobre
sus movimientos y una fila con sus débitos, créditos y saldo final;
encabezados fijos con filtro, celdas con su tipo (fecha, texto para cuentas,
comprobantes y terceros, montos) y los totales de débitos y créditos al final.
Recalcula el auxiliar con los filtros del último **Generar**. La página legacy
no tenía botón de PDF.

**Doble clic** sobre un movimiento: abre su comprobante en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`),
como en el auxiliar por cuenta; si su tipo no está en `tipo_comprobante`, no se
abre y un aviso lo dice. La página legacy no tenía esta opción.

La URL queda con los filtros (`?cuenta=&cuenta2=&fecha=&fecha2=&cc=&consolidado=&resumido=&sin_reversion=`)
y, abierta así, genera el auxiliar de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-auxiliarcuentas.php` | Redirige a la pantalla nueva. Ninguna pantalla la abría con parámetros; con su `?cod=&fec=&fec1=` la cuenta final quedaba vacía y no encontraba nada. |
| `cont-auxiliarcuentaexcel.php` | Ya nadie lo llamaba; se eliminó el 2026-12-20 (era también el "Exportar Excel Ant" del auxiliar por cuenta). |

La opción del menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`)
apunta a la pantalla nueva. El permiso es el de esa opción (`w` en
`cont-auxiliarescontabilidad`).

## Cómo calcula

Lo calcula `Modules\Contabilidad\AuxiliarCuentas\AuxiliarCuentasCalculator`,
con las consultas legacy:

1. **Las cuentas:** las de 9 o 10 dígitos entre la inicial y la final
   (comparadas como texto) con algún movimiento hasta la fecha final, del
   centro de costo escogido, sin los tipos 100 a 104. El orden es el de la
   consulta legacy, que agrupa por cuenta y ordena por el tipo, número y línea
   que la base de datos escoge para cada una. Solo salen las que tienen
   movimientos en el periodo.
2. **Saldo anterior** de cada cuenta, redondeado a centavos: todos los
   movimientos antes de la fecha inicial, desde el primer comprobante (con los
   tipos 7, 13 y 19; sin los tipos 100 a 104), más los comprobantes de saldo
   inicial (tipo 102), con las excepciones de los errores 1 y 2.
3. **Movimientos del periodo:** sin los tipos 7, 101, 102 y 103 (sí entran el
   13, el 100 y el 104), con montos en cero o negativos. Sin Consolidado quedan
   fuera el tipo 19 y los centros de costo de las otras entidades
   (`entidad = 'N'`). Ordenados por fecha, tipo, número y línea.
4. **Totales:** la suma de débitos y créditos de todas las cuentas.

Los nombres de las líneas son los de `buscacuenta()` y `buscatercero()`
(`Modules\Contabilidad\LegacyNames`); el de la fila de la cuenta, el de
`buscacuentacont()` (ver el error 9).

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **Solo la primera cuenta suma los saldos iniciales (tipo 102).** Después de
   la primera cuenta, el ciclo legacy cambiaba sus filtros de tipo 19 y de
   centros de costo al alias `det`, que la consulta de saldos iniciales no
   tiene: la consulta fallaba en silencio y sumaba cero. Así, sin Consolidado,
   **el saldo anterior y los nuevos saldos de la segunda cuenta en adelante
   no incluyen sus saldos iniciales**. Con Consolidado todas los suman.
2. **El saldo anterior de la primera cuenta incluye el tipo 19 y los centros
   de costo de las otras entidades**, aunque no esté marcado Consolidado; el
   de las demás no. Por el mismo cambio de filtros del error 1.
3. **Cuál es la "primera cuenta" lo decide la base de datos:** la consulta
   agrupa por cuenta y ordena por columnas que no agrupa, así que la cuenta
   que queda primera (y la que recibe los saldos iniciales) depende de la fila
   que la base de datos escoja. Puede ser una cuenta sin movimientos en el
   periodo, que no sale en el reporte: entonces ninguna cuenta visible suma
   sus saldos iniciales.
4. **Los saldos iniciales (tipo 102) no miran la fecha ni el centro de
   costo:** entran todos, aunque sean posteriores al periodo o de otro centro
   de costo.
5. **El rango de cuentas se compara como texto** y solo toma cuentas de 9 o 10
   dígitos: una cuenta final corta deja fuera las que empiezan por ella (hasta
   `1110` no incluye `111005001`), y las cuentas de otro largo nunca salen.
6. **La casilla Cierre no hacía nada:** se llamaba `Cierre` y la página leía
   `cierre`, y el filtro que armaba no se usaba en ninguna consulta. Los
   comprobantes de cierre (13) entran siempre al periodo. La pantalla nueva no
   tiene la casilla.
7. **Tipos distintos en el saldo anterior y en el periodo:** el 100 y el 104
   entran al periodo pero no al saldo anterior; el 7 entra al saldo anterior
   pero nunca al periodo (en el auxiliar por cuenta solo se excluye desde
   2018).
8. **Sin reversión** solo mira las reversiones fechadas en el periodo. Además,
   con la casilla apagada o sin reversiones en el periodo, la consulta queda
   `NOT IN ('')`, que deja fuera las líneas sin referencia de documento
   (`id_comp` vacío); con reversiones en el periodo esas líneas sí entran.
9. **La fila de la cuenta toma el nombre solo del plan anterior**
   (`cuentas`, `buscacuentacont()`), así que una cuenta que solo está en el
   plan NICSP sale sin nombre en esa fila (las líneas sí lo traen).
10. **Totales de saldos en 0,00:** la fila de totales mostraba `$0.00` fijo
    bajo Saldo ant. y Nuevo saldo; se conserva.
11. **Resumido** agrupa por comprobante y muestra el tercero, el centro de
    costo y el detalle de una sola línea: la primera del comprobante en esa
    cuenta. En la página legacy era una cualquiera, la que escogiera la base de
    datos.
12. **Un comprobante con el encabezado repetido sale doble,** porque la unión
    es solo por tipo y número.
13. **Una cuenta con saldo pero sin movimientos en el periodo no sale.**

## Qué cambió

Los números son los mismos. Cambió lo siguiente:

- **Orden del mismo día:** la página legacy ordenaba solo por fecha, así que
  el orden de los movimientos de un mismo día (y los saldos de cada fila) lo
  ponía la base de datos; ahora siguen el tipo, el número y la línea. El saldo
  anterior, el saldo final de cada cuenta y los totales no cambian.
- **Velocidad (31 de diciembre de 2026):** los saldos y los movimientos de
  todas las cuentas se leen juntos, y no con dos o tres consultas por cuenta, y
  los nombres por lotes (`LegacyNames::preload()`). De la 11 a la 14, seis meses
  de Cubarral pasaron de 12 a 4 segundos. Se comparó con el cálculo anterior en
  Cubarral y Santa Rosalía: las mismas cuentas, movimientos y totales. Cambia
  la línea que representa a algunos comprobantes en Resumido (12 de 8.504), y un
  saldo anterior justo en medio centavo puede redondear al otro lado (5,525 en
  la 138439001 de Santa Rosalía: antes 5,52, ahora 5,53).
- **Consultas:** son preparadas. La página legacy metía las cuentas, las fechas
  y el centro de costo en el SQL tal cual.
- **Filtros:** las fechas son obligatorias y se validan (la página legacy
  generaba sin ellas y mostraba el reporte vacío), y la cuenta final también
  (sin ella no encontraba nada). Las cuentas solo aceptan dígitos.
- **Cuenta final:** al salir del campo busca su nombre. En la página legacy
  daba un error de JavaScript (usaba un campo `bc2` que no existía) y el
  nombre solo llegaba desde el buscador.
- **Excel:** es un `.xlsx` en la paleta de la interfaz y se pide después de
  Generar. La página legacy mandaba una tabla HTML con extensión `.xls` armada
  con los campos ocultos del formulario, sin escapar (un apóstrofo en el
  detalle o en un nombre cortaba el valor), sin filas de cuenta ni totales.
  Ahora lleva una banda y un subtotal por cuenta y los totales.
- **Botones:** no está **Agenda**, que la barra de la interfaz nueva no tiene,
  y **Duplicar pantalla** abre esta pantalla (el legacy abría una ventana
  vacía, porque usaba una variable que nunca se definía). La página legacy
  tenía funciones de PDF y de auxiliar por cuenta y tercero que ningún botón
  llamaba; no se pasaron.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/AuxiliarCuentas/`) cubren cada regla y
cada rareza sobre una base desechable.

Además se comparó la lógica legacy (sus consultas y su ciclo, copiados tal
cual) con la clase nueva en 191 casos sobre las bases locales de cubarral,
san_juan y santa_rosalia: años completos, trimestres, meses y un solo día, de
2018 a 2026; rangos de cuentas anchos (`1` a `2`), estrechos, con la cuenta
inicial vacía y con una cuenta final corta; cada combinación de Consolidado,
Resumido y Sin reversión, y centros de costo propios y de otras entidades;
hasta 109.852 líneas en 133 cuentas. Dio **igual en todos los casos**: las
cuentas, su orden y sus nombres, el saldo anterior de cada cuenta (con el
error 1 incluido), las líneas, el saldo final de cada cuenta y los totales.
Las líneas de un mismo día se compararon sin su orden (ver "Qué cambió").

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/AuxiliarCuentas/`: `AuxiliarCuentasCalculator`, `AuxiliarCuentasCriteria`, `CuentaAuxiliarCuentas`, `AuxiliarCuentasResult` |
| Filtros y Excel | `AuxiliarCuentasRequest`, `AuxiliarCuentasSpreadsheet` |
| Compartido | `Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaEntry` (cada línea), `AuxiliarCuentaSpreadsheet` (sus columnas detalladas), `Modules\Contabilidad\LegacyNames`, `Modules\Contabilidad\CuentaSearch` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/AuxiliarCuentasController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/auxiliar-cuentas` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/auxiliar_cuentas.js`, con `codigos.js` y `movimientos.js` de la misma carpeta y `../comun/` (ver `balance-prueba.md`) |
| Tests | `tests/Unit/Modules/Contabilidad/AuxiliarCuentas/` |
