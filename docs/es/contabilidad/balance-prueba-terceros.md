# Balance de prueba por tercero

Esta guía describe la pantalla **Balance de prueba por tercero**
(`/contabilidad/reportes/balance-prueba-terceros`), que reemplaza a
`cont-balanceportercero.php`. Sigue el mismo camino que el balance de prueba y
los auxiliares (ver `balance-prueba.md` y `auxiliar-cuentas.md`).

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo usa
las mismas consultas que la página legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Es el balance de prueba con los terceros de cada cuenta: por cuenta del nivel
elegido y sus cuentas padre, el saldo anterior, los débitos y créditos del
periodo y el saldo final, y debajo de cada cuenta del nivel elegido, en verde,
una fila por tercero con sus débitos y créditos del periodo (saldo anterior y
saldo final en 0,00). Al final van los totales, que suman solo las cuentas del
nivel elegido (no los terceros). La tabla pinta las filas de 200 en 200 a
medida que se baja; los totales y las exportaciones usan siempre todas.

**Filtros:**

- nivel;
- fecha inicial y final (desde 2018, como pedía la página legacy);
- cuenta inicial y final, que se escriben o se buscan con la lupa o con doble
  clic en el campo, con el buscador del balance de prueba. Si falta una de las dos, el
  balance sale de todas las cuentas;
- centros de costo de la entidad (uno o varios; vacío es todos). La lista
  se busca por código o nombre.

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla y las exportaciones siguen con los
anteriores hasta volver a *Generar*. Los filtros se pliegan y los totales
quedan fijos al pie de la tabla.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (PDF, Excel y CSV) sale cuando ya hay un balance generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- la fecha que falta se señala en su campo;
- si el nivel no muestra cuentas auxiliares, la nota dice que no hay auxiliar
  que abrir.

**Exportaciones** (recalculan el balance con los filtros del último
**Generar**):

- PDF (`BalancePruebaTercerosPdf`, sobre el listado compartido
  `ListingPdf`): horizontal, con el periodo y el nivel en el encabezado, el
  rango de cuentas y los centros de costo en recuadros, las cuentas en el
  orden de la pantalla, cada cuenta del nivel que tiene terceros como franja
  sobre ellos (documento, nombre, débitos y créditos), y los totales del
  reporte. Antes era el PDF del balance de prueba (`pdfbalance.php`), que
  listaba los terceros como si fueran cuentas;
- Excel (`BalancePruebaTercerosSpreadsheet`, .xlsx, sobre el listado
  compartido `ListingSpreadsheet`): la entidad con su logo, el título y los
  filtros arriba; las cuentas mayores en negrilla, cada cuenta del nivel con
  terceros como franja y sus terceros debajo (sin saldo anterior ni final,
  que no tienen); los totales del reporte y el número de cuentas al final.
  Los códigos y documentos van como texto. El Excel legacy
  (`cont-balancepruebaexcel.php`) no traía totales;
- CSV: con el formato del que la página legacy escribía en cada consulta
  (`balanceprueba-nivelN.csv`), con su error 3 incluido.

**Doble clic** sobre una cuenta auxiliar: abre su auxiliar por cuenta en otra
pestaña con el periodo, como el enlace legacy `cont-auxiliarcuenta.php?cod=&fec=&fec1=`.

La URL queda con los filtros (`?nivel=&fecha=&fecha2=&cuenta1=&cuenta2=&centros=`)
y, abierta así, genera el balance de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-balanceportercero.php` | Redirige a la pantalla nueva. Ninguna pantalla la abría con parámetros. |
| `pdfbalance.php`, `cont-balancepruebaexcel.php` | Siguen igual: otras pantallas los usan. Esta ya no los usa. |

La opción del menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`)
apunta a la pantalla nueva. El permiso es el de esa opción (`w` en
`cont-auxiliarescontabilidad`); la página legacy no revisaba ninguno.

## Cómo calcula

Lo calcula `Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosCalculator`:

1. **Las cuentas** son las del balance de prueba
   (`Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator`, ver
   `balance-prueba.md`), con las mismas consultas, siempre **sin** los
   comprobantes de cierre (tipo 13) y **sin** quitar reversiones: la página legacy
   no tenía Cierre ni Sin reversión. Se lee la base de la entidad.
2. **Los terceros** de cada cuenta del nivel elegido: las líneas de esa cuenta
   exacta en el periodo, de comprobantes aprobados (estado 1) de todos los tipos
   menos 101, 102 y 103, de los centros de costo elegidos, sumadas por tercero.
   El nombre es el de `buscatercero()` (`Modules\Contabilidad\LegacyNames`).
3. **Orden de los terceros:** por la primera fecha de cada tercero en la cuenta
   y, si es la misma, por su documento (ver el error 6).

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **Los terceros no cuadran con su cuenta.** La fila de la cuenta excluye los
   tipos 7, 13, 19, 100 y 104 y las líneas en cero o negativas; las de los
   terceros incluyen todo eso y solo excluyen 101 a 103. Por eso la suma de los
   terceros puede no dar el débito y el crédito de la cuenta.
2. **Los terceros no tienen saldo.** Su saldo anterior y su saldo final salen
   siempre en 0,00: el reporte no da el saldo por tercero, solo sus movimientos
   del periodo.
3. **El CSV repite la cuenta en vez de los terceros.** Por cada tercero, la
   página legacy volvía a escribir la fila de la cuenta, así que el CSV no trae
   ningún tercero: trae cada cuenta del nivel una vez más por cada tercero.
4. **Solo el nivel elegido lleva terceros, y solo con el código exacto.** Con
   un nivel que no es el de las cuentas auxiliares (por ejemplo, 6 dígitos),
   la consulta busca líneas con ese código exacto, que casi nunca existen, y
   no sale ningún tercero.
5. **Cierre:** los comprobantes de cierre (13) nunca entran a las cuentas, pero
   sí a los terceros (error 1).
6. **Corregido el 31 de diciembre de 2026: el orden de los terceros lo decidía
   la base de datos.** La consulta agrupaba por tercero y ordenaba por la fecha,
   que no agrupa, así que cada tercero quedaba con la fecha de una línea
   cualquiera. Ahora es la de la primera.
7. **Las rarezas del balance de prueba** (ver `balance-prueba.md`): los
   centros de costo de otras entidades se excluyen del saldo anterior pero no del
   periodo; el saldo anterior arranca en 2018-01-01 y suma todos los saldos
   iniciales, aunque sean posteriores al periodo; las líneas negativas no suman
   en las cuentas; una cuenta fuera del catálogo solo sale si tiene saldo
   anterior y movimientos; los valores calculados van con 14 dígitos
   significativos; los nombres se cortan a 100 caracteres; y el rango de cuentas
   se compara con el código del nivel elegido.

## Qué cambió

Los números son los de la página legacy tal como corría en PHP 7. Cambió lo
siguiente:

- **En PHP 8 la página legacy duplicaba todo.** Su ciclo de cuentas padre
  empezaba leyendo `$niveles[-1]`, que no existe. En PHP 7,
  `substr($cuenta, 0, null)` daba una cadena vacía y esa vuelta no hacía nada;
  en PHP 8 da la cuenta completa, así que cada cuenta se sumaba a sí misma: el
  saldo anterior, los débitos, los créditos, el saldo final y los totales
  salían **al doble** (los terceros no), y aparecían cuentas fuera del catálogo
  que en PHP 7 no salían. La pantalla nueva da los números de PHP 7, los
  mismos del balance de prueba.
- **Orden de los terceros de la misma fecha:** la base de datos los devolvía en
  cualquier orden; ahora siguen el documento del tercero.
- **Velocidad (31 de diciembre de 2026):** los terceros de todas las cuentas se
  leen en una consulta, y no en una por cuenta, y sus nombres por lotes
  (`LegacyNames::preload()`). Se comparó con el cálculo anterior en Cubarral,
  San Juan y Santa Rosalía: las mismas cuentas, terceros y valores. Solo cambia
  el orden de los terceros en algunas cuentas (error 6).
- **Consultas:** son preparadas. La página legacy metía las cuentas, las fechas
  y los centros de costo en el SQL tal cual.
- **Una cuenta con un apóstrofo en el nombre** no salía en la página legacy (el
  `INSERT` a su tabla temporal fallaba en silencio, y tampoco sumaba en los
  totales); ahora sale. En las bases locales no hay ninguna.
- **Filtros:** las fechas son obligatorias y se validan siempre (la página legacy
  solo revisaba el año desde 2018 con el botón Generar del formulario; el botón
  Buscar de la barra generaba sin revisar nada, aun sin fechas). Las cuentas
  solo aceptan dígitos.
- **Exportaciones:** se recalculan en el servidor. La página legacy mandaba al
  PDF y al Excel las filas de la pantalla en campos ocultos, y el Excel era una
  tabla HTML con extensión `.xls`; ahora es un `.xlsx` real con formato
  numérico, y el PDF es el propio del reporte. El CSV lo escribía en cada consulta con el mismo nombre que el del
  balance de prueba (`balanceprueba-nivelN.csv`), así que el botón descargaba
  el último que se hubiera generado en cualquiera de las dos pantallas.
- **Doble clic:** solo en las cuentas auxiliares, como en el balance de prueba.
  La página legacy lo permitía en cualquier cuenta del nivel elegido, y el
  auxiliar de una cuenta Mayor salía vacío.
- **Lo que no se pasó:** los interruptores Externo, Consolidado y Cierre, que la
  página legacy tenía en su código pero sin ningún control en pantalla; el botón
  **Agenda**; y la hora de inicio y fin del cálculo.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/BalancePruebaTerceros/`) cubren cada regla
y cada rareza sobre una base desechable.

Además se comparó la lógica legacy (sus consultas y su ciclo, copiados tal
cual, con el ciclo de cuentas padre como corría en PHP 7) con la clase nueva en
64 casos sobre las bases locales de cubarral, san_juan y santa_rosalia: los 5
niveles, años completos de 2018 a 2026, un semestre, meses, un solo día; rangos
de cuentas anchos, estrechos, con una punta vacía y "de 4 a 4"; y centros de
costo propios, de otras entidades y combinados; hasta 29.206 filas, 28.454 de ellas de
terceros. Dio **igual en todos los casos**: las cuentas, sus nombres y montos,
los terceros de cada cuenta con sus nombres y montos, los totales (los de
pantalla y los que van al PDF) y el CSV. Los terceros de una misma fecha se
compararon sin su orden (ver "Qué cambió").

Con el ciclo como corre en PHP 8, la página legacy dio el doble en todas las
cuentas y totales.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/BalancePruebaTerceros/`: `BalancePruebaTercerosCalculator`, `BalancePruebaTercerosResult`, `BalancePruebaTercerosEntry` |
| Filtros, Excel y PDF | `BalancePruebaTercerosRequest`, `BalancePruebaTercerosSpreadsheet`, `BalancePruebaTercerosPdf` |
| Compartido | `Modules\Contabilidad\BalancePrueba\` (`BalancePruebaCalculator`, `BalancePruebaCriteria`, `BalancePruebaRequest`, `BalancePruebaPdf`), `Modules\Contabilidad\LegacyNames`, `Modules\Contabilidad\CuentaSearch`, `Modules\Contabilidad\CentroCostoRepository` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/BalancePruebaTercerosController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/balance-prueba-terceros` |
| Pantalla (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/balance_prueba_terceros.js`, con `../comun/` (ver `balance-prueba.md`) |
| Tests | `tests/Unit/Modules/Contabilidad/BalancePruebaTerceros/` |
