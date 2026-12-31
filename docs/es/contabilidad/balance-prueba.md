# Balance de prueba y auxiliar por cuenta

Esta guía describe dos pantallas de Contabilidad:

- **Balance de prueba**, que reemplaza a `cont-balancepruebanicsp.php`;
- **Auxiliar por cuenta**, que reemplaza a `cont-auxiliarcuenta.php`.

Cubre qué hacen, dónde vive su código, cómo se comprobó que dan los mismos
números que las páginas legacy y qué rarezas de esas páginas se conservaron a
propósito.

La regla de esta migración fue **no cambiar los números**. El cálculo nuevo
reproduce el de las páginas legacy, rarezas incluidas. Las rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hacen

### Balance de prueba (`/contabilidad/reportes/balance-prueba`)

Muestra, por cuenta del nivel elegido y sus cuentas padre, el saldo anterior,
los débitos y créditos del periodo y el saldo final.

**Filtros:**

- nivel;
- fecha inicial y final (desde 2018, como la página legacy);
- cuenta inicial y final, que se escriben o se buscan con la lupa o con doble clic
  en el campo; un clic en la lista elige la cuenta.
  El buscador muestra las cuentas auxiliares y, encima de cada una, en
  negrilla, las cuentas Mayor de las que dependen; las Mayor sin auxiliares
  debajo no salen. Como las cuentas son un rango, también se puede elegir una
  Mayor;
- **Origen de los datos**, tres botones de los que se escoge uno (en la página
  legacy, dos interruptores que se apagaban entre sí):
  - **Entidad** (el de entrada): el balance es de la base de la entidad.
    Es el único caso que admite filtrar por centros de costo (uno o varios;
    vacío es todos). La lista se busca por código o nombre;
  - **Agregado** suma las bases de la red de entidades marcadas para la
    consolidación contable;
  - **Externo** lee la base de la entidad externa que se elija de esa red.
- **Cierre:** incluye los comprobantes de cierre (tipo 13).
- **Sin reversión:** quita los documentos reversados en el periodo y sus
  reversiones. Viene marcado por defecto.

Una nota arriba de los filtros dice qué sigue. Si se cambia un filtro después
de generar, avisa que la tabla, el PDF y el Excel siguen con los
anteriores hasta volver a *Generar*. Los totales quedan fijos al pie de la
tabla, que pinta las cuentas de 200 en 200 a medida que se baja.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (PDF y Excel) sale cuando ya hay un balance generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres de cuenta se muestran como están
  guardados, en mayúscula;
- la entidad externa que falta se señala en rojo en su campo;
- la dirección guarda también **Sin reversión** apagado. Antes se perdía, y al
  recargar o duplicar la ventana el balance salía sin las reversiones.

**Exportaciones:**

- PDF (`BalancePruebaPdf`, sobre el listado compartido `ListingPdf`, el mismo
  de `pdfbalance.php`): horizontal, con el periodo en el encabezado, el rango
  de cuentas y el centro de costo en recuadros, una fila por cuenta y los
  totales del reporte;
- Excel (`BalancePruebaSpreadsheet`, .xlsx, sobre el listado compartido
  `ListingSpreadsheet`): la entidad con su logo, el periodo, el rango de
  cuentas y el centro de costo arriba; una fila por cuenta con el código como
  número (para que un BUSCARV contra otra hoja lo encuentre) y los valores como
  números, las cuentas mayores (menos de 9 dígitos) en negrilla; los totales
  del reporte y el número de cuentas al final. El encabezado queda fijo y con
  filtro, y se imprime horizontal a una página de ancho.

Las dos recalculan el balance con los filtros del último **Generar**.

**Doble clic:** sobre una cuenta auxiliar abre su auxiliar en otra pestaña; las
demás cuentas no lo abren. Le pasa el periodo, Cierre, Sin reversión y el
centro de costo, si se eligió solo uno. La página legacy solo pasaba la cuenta
y las fechas.

### Auxiliar por cuenta (`/contabilidad/reportes/auxiliar-cuenta`)

Lista los movimientos de una cuenta en el periodo, con el saldo antes y después
de cada uno.
El auxiliar llega completo del servidor, pero la tabla pinta los movimientos de
200 en 200 y agrega los siguientes a medida que se baja. Los totales y las
exportaciones usan siempre todos los movimientos.

**Filtros:**

- fecha inicial y final;
- cuenta, que se escribe o se busca con la lupa o con doble clic en el campo (la
  búsqueda filtra mientras se escribe), con su nombre debajo. El buscador muestra las
  cuentas auxiliares y, encima de cada una, en negrilla, las cuentas Mayor de
  las que dependen. Las Mayor no se pueden elegir, y las que no tienen
  auxiliares debajo no salen. Al buscar el nombre o el código de una Mayor
  salen también sus auxiliares;
- un centro de costo;
- **Resumido** (un renglón por comprobante), **Sin reversión**, **Consolidado**
  y **Cierre**. Resumido y Sin reversión vienen marcados, como en la página
  legacy.

La nota de arriba, los filtros plegables y los totales fijos funcionan como en
el balance de prueba.

**Librería Ideal 10 (29 de diciembre de 2026).** La pantalla usa solo las piezas
del [stylebook](../stylebook.md). No cambian el cálculo, los permisos ni los
archivos. Lo que se ve distinto:

- el menú **Exportar** (PDF, Excel y Excel Ant) sale cuando ya hay un auxiliar generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- los valores llevan el signo `$`, y los nombres se muestran como están
  guardados, en mayúscula;
- la cuenta que falta se señala en su campo, y una que no es auxiliar lo dice
  debajo, en vez del mensaje "Cuenta incorrecta";
- si no hay movimientos, los saldos y totales salen encima de la tabla.

**Exportaciones** (recalculan el auxiliar con los filtros del último Generar):

- PDF (`auxiliar_cuenta.pdf`), en el formato nuevo de documentos
  (`App\Pdf\ListingPdf`), horizontal: el periodo en el encabezado, la cuenta,
  el centro de costo y las opciones en recuadros, una fila por movimiento
  (fecha, comprobante, tercero, detalle, centro de costo, saldo anterior,
  débito, crédito y nuevo saldo) y los totales. Antes era
  `pdfauxiliarcuentacon.php`, que armaba las filas con los campos del
  formulario;
- "Exportar Excel" (`auxiliar_cuenta.xlsx`) y "Exportar Excel Ant"
  (`auxiliar_cuenta_detallado.xlsx`, que agrega la cuenta y su nombre), en la
  paleta de la interfaz (`App\Spreadsheet\ListingSpreadsheet`): entidad con
  logo, título y filtros arriba, encabezados fijos con filtro, celdas con su
  tipo (fecha, texto para comprobantes y terceros, montos) y los totales
  (saldo anterior, débitos, créditos y nuevo saldo en el primero; débitos y
  créditos en el segundo). Antes eran `.xls` con estilos propios.

**Otras opciones:**

- doble clic sobre el **No. comp.** de un movimiento (no sobre el resto de la fila): abre el comprobante en otra
  pestaña (`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`),
  con la categoría (`id_cat`) y el código de su tipo de comprobante. Un tipo
  sin fila en `tipo_comprobante` no tiene categoría: no se abre, y un aviso lo dice;
- el botón **Auxiliar por cuenta y tercero** abre esa pantalla con la cuenta y
  el periodo (ver `auxiliar-cuenta-tercero.md`);
- **Atrás** vuelve al menú de auxiliares (`/contabilidad/reportes/auxiliares/menu`,
  `app/Http/Controllers/Contabilidad/Reportes/AuxiliaresMenuController.php`).
  `cont-auxiliarescontabilidad.php` redirigía ahí y se eliminó el 2026-12-20; la opción
  del menú, que lleva los permisos de todos los auxiliares, abre
  `contabilidad/reportes/auxiliares/menu`.

**Desde otras pantallas:** el auxiliar abre ya generado cuando la URL trae
`cuenta` y `fecha`.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-balancepruebanicsp.php` | Redirige al balance nuevo. La opción del menú sigue apuntando a ella. |
| `cont-auxiliarcuenta.php` | Redirige al auxiliar nuevo y **conserva su contrato** `?cod=&fec=dd/mm/aaaa&fec1=dd/mm/aaaa`, que usan unas 20 pantallas. Acepta además `cc`, `consolidado`, `cierre`, `resumido` y `sin_reversion`. |
| `cont-balancepruebanicspexcel.php`, `cont-auxiliarcuentaexcel_new.php` | Ya nadie los llamaba; se eliminaron el 2026-12-20. |
| `cont-auxiliarcuentaexcel.php` | Ya nadie lo llamaba; se eliminó el 2026-12-20. |
| `pdfauxiliarcuentacon.php`, `pdfbalance.php` | Siguen igual: otras pantallas los usan; el auxiliar ya no usa `pdfauxiliarcuentacon.php`. |

Las dos páginas conservan su código debajo del `exit`, solo como registro.

Los permisos son los de las opciones legacy (permiso `w`):

- `cont-balancepruebanicsp` para el balance;
- `cont-auxiliarescontabilidad` para el auxiliar.

## Cómo calcula el balance

Lo calcula `Modules\Contabilidad\BalancePrueba\BalancePruebaCalculator`.

**Saldo anterior.** Es la suma de dos partes:

- los comprobantes de saldo inicial (tipo 102, o 7 si no existe el 102), sin
  filtro de fecha;
- los movimientos desde el **2018-01-01** hasta el día antes del periodo, sin los
  tipos 7, 19 y 100 a 104.

En las dos partes se excluyen los centros de costo de otras entidades
(`centrocosto.entidad = 'N'`).

**Periodo.** Los tipos 7, 19 y 100 a 104 nunca cuentan. El 13 cuenta solo con
**Cierre**.

**En todo el cálculo:**

- solo cuentan las líneas con débito o crédito **mayor que cero**;
- cada cuenta suma en sus cuentas padre, nivel por nivel;
- los totales suman solo las cuentas del nivel elegido.

## Cómo calcula el auxiliar

Lo calcula `Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaCalculator`.

**Saldo anterior.** Toma **toda la historia** antes del periodo, sin los tipos
100 a 104. Incluye el 7 y el 13. Si la cuenta tiene **más de 8 dígitos**, suma
además todos sus comprobantes de saldo inicial (tipo 102).

**Periodo.**

- Excluye los tipos 101 a 103, y el 7 desde 2018.
- Suma también los valores negativos o en cero.
- Sin **Consolidado**, excluye el tipo 19 y los centros de costo de otras
  entidades.
- Sin **Cierre**, excluye el tipo 13.

**Saldo por movimiento:** cada movimiento parte del saldo del anterior.

**Orden:** por fecha y, dentro del mismo día, por tipo y número de comprobante.

## Rarezas que se conservaron

Detalle y ejemplos en el documento de preguntas para la empresa
(`preguntas-balance-prueba.md`).

1. **Balance:** los centros de costo de otras entidades se excluyen del saldo
   anterior, pero no del periodo.
2. **Balance:** Sin reversión solo se aplica al periodo, nunca al saldo anterior.
3. **Balance:** el saldo anterior arranca fijo en 2018-01-01 y suma todos los
   saldos iniciales, aunque sean posteriores al periodo.
4. **Balance:** las líneas negativas no suman.
5. **Balance:** una cuenta fuera del catálogo (`cuentasnicsp`) solo sale como fila
   si tiene a la vez saldo anterior y movimientos. Aun así siempre suma en sus
   cuentas padre.
6. **Balance:** los valores calculados se guardan con 14 dígitos significativos,
   como hacía la tabla temporal legacy. Por eso a veces medio centavo redondea
   distinto. El PDF y el Excel reciben los totales con 14 dígitos; la pantalla
   muestra los totales completos.
7. **Balance:** los nombres de cuenta se cortan a 100 caracteres.
8. **Balance:** el rango de cuentas se compara con el código completo. En nivel 5,
   "de 4 a 4" no muestra nada.
9. **Auxiliar:** sus reglas no son las del balance (ver arriba). Con los mismos
   filtros, el auxiliar puede no cuadrar con la línea del balance.
10. **Auxiliar:** las líneas sin referencia de documento (`id_comp` vacío) se
    ocultan, salvo cuando Sin reversión encuentra documentos reversados en el
    periodo.

**Lo único que cambió del cálculo es el orden del auxiliar dentro del mismo
día.** La página legacy ordenaba solo por fecha, y la base de datos devolvía las
filas del mismo día en distinto orden cada vez. El saldo al final de cada día
es el mismo.

## Cómo se comprobó

Se compararon las páginas legacy con las clases nuevas sobre las bases locales
de cubarral, santa_rosalia y san_juan:

- **Balance:** 60 casos, con los 5 niveles, varios años y meses, Cierre, Sin
  reversión, centros de costo, rangos de cuentas y Agregado.
- **Auxiliar:** 33 casos, con cuentas de 8 y 9 dígitos, años antes y después de
  2018, Resumido, Sin reversión, Cierre, Consolidado y centros de costo.

En todos los casos dio **igual al centavo**: filas, nombres, totales y los
valores que van al PDF. En el auxiliar se comparó además el saldo al cierre de
cada día.

No se pudo comparar localmente Agregado con varias bases reales ni Externo,
porque las bases locales no tienen esa red. Esos casos quedan cubiertos por los
tests.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo del balance | `modules/Contabilidad/BalancePrueba/`: `BalancePruebaCalculator`, `BalancePruebaCriteria`, `BalancePruebaResult`, `SaldoCuenta`, `Valor` |
| Filtros y origen del balance | `BalancePruebaRequest`, `BalancePruebaSource` |
| Exportaciones del balance | `BalancePruebaReport`, `BalancePruebaPdf`, `BalancePruebaSpreadsheet` |
| Cálculo del auxiliar | `modules/Contabilidad/AuxiliarCuenta/`: `AuxiliarCuentaCalculator`, `AuxiliarCuentaCriteria`, `AuxiliarCuentaResult`, `AuxiliarCuentaEntry` |
| Filtros y exportaciones del auxiliar | `AuxiliarCuentaRequest`, `AuxiliarCuentaSpreadsheet`, `AuxiliarCuentaPdf` |
| Compartido | `Modules\Contabilidad\CuentaSearch` (buscador de cuentas), `Modules\Contabilidad\CentroCostoRepository` |
| Controladores | `app/Http/Controllers/Contabilidad/Reportes/BalancePruebaController.php` y `AuxiliarCuentaController.php` |
| Rutas | `routes/contabilidad.php`: `contabilidad/reportes/balance-prueba` y `contabilidad/reportes/auxiliar-cuenta` |
| Pantalla del balance (stylebook) | `assets/js/Contabilidad/Reportes/BalancePrueba/`: `balance_prueba.js` |
| Pantalla del auxiliar (stylebook) | `assets/js/Contabilidad/Reportes/Auxiliares/auxiliar_cuenta.js` |
| Compartido por los auxiliares | `Auxiliares/codigos.js` (nombres de las cuentas y del tercero, centros de costo) y `Auxiliares/movimientos.js` (columnas, totales y comprobante) |
| Compartido por los reportes | `assets/js/Contabilidad/Reportes/comun/`: `reporte.js` (generar, la nota, exportar y la dirección), `obligatorios.js` (lo que falta para generar), `balance.js` (lo común con el balance por tercero) y `campo_codigo.js` (la cuenta o el tercero que se escribe o se busca) |
| Tests | `tests/Unit/Modules/Contabilidad/BalancePrueba/` y `tests/Unit/Modules/Contabilidad/AuxiliarCuenta/` |

**Montos en pantalla:** el servidor los redondea a centavos
(`App\Stylebook\Amounts`). Así los medios centavos redondean igual que en la página legacy; en JavaScript a veces
daban un centavo distinto.
