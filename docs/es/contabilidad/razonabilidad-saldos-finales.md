# Razonabilidad saldos finales

Esta guía describe la pantalla **Razonabilidad saldos finales**
(`/contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales`),
que reemplaza a `cont-razonabilidadsaldofinal.php`. Sigue el mismo camino que el
balance de prueba, los auxiliares y los comprobantes descuadrados (ver
`balance-prueba.md` y `comprobantes-descuadrados.md`).

La regla de esta migración fue **no cambiar el resultado**. La página legacy
no funcionaba en PHP 8: se detenía con un error a mitad del cálculo (ver "Por
qué no funcionaba"). La pantalla nueva da lo que daba la página en PHP 7, con
las mismas consultas y las mismas rarezas. Los errores de lógica quedan
listados abajo para decidir con contabilidad cuáles corregir; cada uno tiene
su propio test, así que corregirlo es un cambio deliberado.

## Qué hace

Lista el saldo final de cada cuenta, desde la clase (1 dígito) hasta el
auxiliar (9 dígitos), en orden de código, y marca en amarillo, con "Revisar
saldo o naturaleza de la cuenta" y el burro contador
(`imagenes/burro_contador_sin_fondo.png`, `.burro-contador` en
`css/stylebook.css`), los auxiliares cuyo saldo va contra su
naturaleza:

- cuentas que empiezan por 2, 3 o 4, de naturaleza **crédito**, con saldo
  débito mayor a 0,1;
- las demás cuentas, de naturaleza **débito**, con saldo crédito mayor a 0,1.

Las cuentas mayores van en negrilla. La tabla pinta las filas de 200 en 200 a
medida que se baja.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy, como la página legacy) y centro de costo (los activos), o todos.

**Doble clic** sobre un auxiliar: abre su auxiliar por cuenta en otra pestaña
(`/contabilidad/reportes/auxiliar-cuenta?cuenta=&fecha=&fecha2=`), con las
fechas que tengan los filtros en ese momento, como la página legacy (que abría
`cont-auxiliarcuenta.php`, que ahora redirige ahí).

**Exportar Excel:** descarga `razonabilidad_saldos_finales.xlsx`, recalculado
en el servidor con los filtros del último **Generar**: la entidad, el periodo
y el centro de costo, y todas las cuentas con las columnas de la pantalla
(cuenta, nombre, saldo final y el aviso "Revisar saldo o naturaleza de la
cuenta"), las mayores en negrilla, y al final cuántas cuentas hay y cuántas
hay para revisar. Ya no es la hoja "Validar saldos CHIP" de
`xlsvalidarchip.php` (ver errores 11 y 12).

La URL queda con los filtros (`?fecha=&fecha2=&cc=`) y, abierta así, genera de
una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-razonabilidadsaldofinal.php` | Redirige a la pantalla nueva. Nadie la abría con parámetros. |
| `cont-estadoComprobantesEstructura.php` | Redirige al menú Estructura nuevo (`/contabilidad/herramientas/estado-comprobantes/estructura`), cuya opción "Razonabilidad saldos finales" apunta a la pantalla nueva y al que vuelve su botón Atrás. |
| `xlsvalidarchip.php` | Sigue igual; la pantalla nueva ya no la usa. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula
`Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosCalculator`, con las
consultas legacy tal cual, sobre los comprobantes activos (`estado = 1`) y las
cuentas de `1` a `9999999999999`, cortadas al largo del quinto nivel activo de
`nivelesctas` (9 dígitos en todas las entidades):

1. las cuentas de ese largo del catálogo viejo (`cuentas`), en cero;
2. débitos y créditos del periodo, sin los comprobantes de tipo 7, 100, 101,
   102, 103 y 104;
3. saldo inicial: **todos** los comprobantes iniciales (tipo 102 si la entidad
   lo tiene, si no 7), de cualquier fecha;
4. si el periodo empieza después del 1 de enero de 2018, se le suman los
   movimientos desde esa fecha hasta el día anterior al periodo, sin esos
   tipos;
5. cada cuenta se suma en sus cuentas padre de los cuatro primeros niveles (1,
   2, 4 y 6 dígitos), con el ciclo legacy.

Saldo final = saldo inicial + débitos − créditos. Salen las cuentas con saldo
inicial, débitos o créditos distintos de cero. Con centro de costo se filtran
las líneas de ese centro; sin él, las de cualquier centro no nulo.

La página legacy escribía las filas en una tabla temporal con SQL sin escapar
y las leía de vuelta en orden de código. La clase nueva no usa esa tabla, pero
reproduce lo que hacía: los nombres se cortan a 100 caracteres, los montos a
14 cifras significativas (el texto de un número en PHP) y se pierden las filas
que la tabla no aceptaba (error 7).

## Por qué no funcionaba

El ciclo que suma cada cuenta en sus padres también sumaba la **fecha** de
cada cuenta (un campo que no se usa para nada). En PHP 7, sumar una fecha
vacía daba 0 con un aviso; en PHP 8 es un `TypeError` y la página se detenía
apenas empezaba la tabla, sin mostrar ninguna cuenta. La clase nueva ya no
suma fechas: solo revisa lo que la inserción en la tabla temporal necesitaba
de ellas (error 7).

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los de PHP 7. Conviene
revisarlos con contabilidad:

1. **El saldo inicial suma todos los comprobantes iniciales, de cualquier
   fecha.** No se filtran por el periodo: un comprobante inicial posterior a
   la fecha final, o de varios años, entra igual. En cubarral, el reporte de
   todo el historial (desde 2013) suma los movimientos de 2013 a 2017 y además
   el comprobante inicial NICSP de 2018, que ya los resume. En san_juan, el
   reporte de 2017 o de 2024 trae el saldo inicial de diciembre de 2025.
2. **Los movimientos anteriores al periodo se cuentan desde el 1 de enero de
   2018, fijo.** Lo anterior a 2018 nunca entra, y si el periodo empieza el 1
   de enero de 2018 o antes, no entra ningún movimiento anterior.
3. **Los ajustes NICSP no cuentan nunca.** Los tipos 100, 101, 103 y 104
   (ajustes por corrección de errores, comprobante inicial débito/crédito 2007,
   ajuste por convergencia) se excluyen del periodo y de los movimientos
   previos, y no son el tipo de saldo inicial. Falta confirmar si es
   intencional.
4. **Una cuenta de los comprobantes con 1, 2, 4 o 6 dígitos se suma a sí
   misma.** El ciclo de padres lee los montos mientras los va cambiando: una
   cuenta del largo exacto de un nivel queda como su propio padre, se duplica,
   y lo que se le haya sumado antes en esa pasada también. El resultado
   depende del orden en que llegan las cuentas. En las tres bases locales solo
   existe `1000` en cubarral, con valores en cero, así que hoy no se nota.
5. **Las cuentas de otros largos salen como mayores.** Solo las de 9 dígitos
   se revisan contra su naturaleza y se abren con doble clic. Las de 8 dígitos
   (en cubarral, 562 cuentas del PUC viejo con 545.926 líneas, casi todas de
   2013 a 2017) salen en negrilla, sin aviso y sin doble clic, y se suman en
   sus padres de 1, 2, 4 y 6 dígitos.
6. **El aviso no revisa todas las cuentas contra su naturaleza.** En las
   clases 2, 3 y 4 solo se revisan las de naturaleza crédito, y en las demás
   solo las de naturaleza débito: una cuenta crédito de la clase 1 (como la
   depreciación acumulada, 1685) o de la 9 con saldo débito nunca sale. La
   naturaleza debe estar escrita en mayúsculas o en minúsculas (`Credito` no
   cuenta), y el margen es fijo, 0,1.
7. **Se pierden filas al pasar por la tabla temporal.** Una cuenta cuyo nombre
   tiene un apóstrofo (o termina en `\`) rompía el SQL de la inserción y no
   salía; un saldo inicial cuya única fecha es nula, tampoco. Las barras
   invertidas del nombre se leían como secuencias de escape SQL, los nombres
   se cortaban a 100 caracteres y los montos a 14 cifras significativas.
8. **El nombre y la naturaleza salen de filas distintas.** Si `cuentasnicsp`
   tiene la cuenta repetida, el nombre es el de la última fila
   (`existecuentanicsp()`) y la naturaleza la de la primera.
9. **"Valores en miles"** decía el título de la tabla, pero los valores están
   en pesos (alguien quitó la división entre 1.000 y dejó el título).
10. **Sin centro de costo se excluyen las líneas de centro nulo** (`LIKE
    '%%'`). En las bases locales no hay ninguna.
11. **El Excel mostraba el saldo inicial, no el final.** La columna "Saldo
    Inicial Balance" era el saldo inicial de cada cuenta, aunque la pantalla
    muestra el saldo final. Corregido: el Excel nuevo muestra las columnas de
    la pantalla (ver "Qué cambió").
12. **La columna CHIP del Excel siempre salía en cero.** El trimestre y la
    vigencia del CHIP nunca se enviaban, así que se buscaba en `cuentasaldos`
    con trimestre y vigencia vacíos, que no existen. Por eso también salían en
    blanco "Trimestre" y "Vigencia" en la hoja, y se marcaba en amarillo toda
    cuenta de 6 dígitos con saldo inicial distinto de cero. El Excel nuevo ya
    no tiene esa columna; el cálculo todavía lee el saldo CHIP
    (`chipBalance`), que hoy nada muestra.
13. **"Cuentas Faltantes" nunca sale.** La consulta de esa sección tiene un
    error de sintaxis (`FROM usr_session NOT IN (…)`) y nunca devolvía nada.
    La pantalla nueva no la tiene.
14. **Cálculos sin uso.** La página revisaba si cada cuenta de 6 dígitos
    existe en `chipcuentas`, calculaba un signo por cuenta
    (`cuenta_colocar_signo()`) y los totales de saldo inicial, débitos,
    créditos y saldo final, y no mostraba nada de eso. La pantalla nueva no
    los calcula.

## Qué cambió

Las filas, su orden, los nombres, los saldos, los avisos, las negrillas y el
doble clic son los mismos que daba la página en PHP 7. Cambió lo siguiente:

- **Funciona en PHP 8** (ver "Por qué no funcionaba").
- **Consultas:** son preparadas. La página legacy metía el centro de costo en
  el SQL tal cual; el servidor ahora exige un código de hasta dos letras o
  números.
- **Fechas:** se validan (fechas reales aaaa-mm-dd). Vacías toman el valor por
  defecto.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** en minúscula con mayúscula inicial, como las demás pantallas
  nuevas (la página legacy los pasaba a mayúsculas). El título de la tabla es
  "Validar saldos", sin "Valores en miles".
- **Centro de costo:** cambiarlo ya no vuelve a generar el reporte; se genera
  con **Generar**, que pasa a la fila de filtros.
- **Excel:** muestra lo que muestra la pantalla (cuenta, nombre, saldo final
  y estado del saldo, mayores en negrilla) en vez del saldo inicial y la
  columna CHIP vacía de `xlsvalidarchip.php` (errores 11 y 12). Es un `.xlsx`
  en el Excel de listados compartido (`App\Spreadsheet\ListingSpreadsheet`),
  con los montos como números. Las cuentas para revisar llevan el aviso en su
  columna, no el fondo amarillo. Se exporta lo último que se generó; sin
  generar, avisa (la página legacy descargaba la hoja vacía).
- **Botones:** **Nuevo**, **Nueva ventana**, **Duplicar pantalla** (el legacy
  abría una ventana vacía, porque usaba una variable que nunca se definía),
  **Exportar Excel** y **Atrás** siguen. **Agenda** y la hora de inicio y fin
  del cálculo ya no están.

## Cómo se comprobó

Los tests (`tests/Unit/Modules/Contabilidad/RazonabilidadSaldos/`) cubren cada regla y
cada rareza sobre una base desechable.

Además se ejecutó la página legacy original en el contenedor de la
aplicación, con un solo cambio: la suma de fechas que la detenía en PHP 8 se
hizo como en PHP 7. Se comparó fila por fila con la clase nueva en 31 casos
sobre cubarral, san_juan y santa_rosalia: todo el historial, años, trimestres,
un mes, un día, periodos antes y justo después del 1 de enero de 2018, uno sin
movimientos en 2030 y con varios centros de costo. Dio **igual en todos los
casos**: cuentas, orden, nombres, saldos finales, avisos, negrillas, doble clic
y las columnas del Excel legacy (saldo inicial y CHIP), antes de cambiar el
Excel a las columnas de la pantalla.

## Librería Ideal 10 (29 de diciembre de 2026)

La pantalla usa solo las piezas del [stylebook](../stylebook.md). No cambian
las filas, los valores, los permisos ni el Excel. Lo que se ve distinto, por
encima de lo que digan las secciones anteriores sobre textos, colores y botones:

- el botón **Exportar Excel** sale cuando ya hay un informe generado;
- las dos fechas van juntas en **Periodo**, y cada una limita a la otra;
- el botón de los filtros es **Generar**;
- los valores llevan el signo `$`, y los nombres y conceptos se muestran como
  están guardados, en mayúscula;
- lo que falta para generar se señala en cada campo;
- las cuentas por revisar marcan toda la fila en ámbar, con el mismo aviso; ya
  no sale el dibujo que lo acompañaba;
- el centro de costo se puede buscar en la lista.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `modules/Contabilidad/RazonabilidadSaldos/`: `RazonabilidadSaldosCalculator`, `RazonabilidadSaldosCriteria`, `RazonabilidadSaldosLine`, `RazonabilidadSaldosResult` |
| Filtros | `RazonabilidadSaldosRequest` |
| Excel | `RazonabilidadSaldosSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/RazonabilidadSaldosFinalesController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales` |
| Pantalla (stylebook) | `razonabilidad_saldos_finales.js`, en `assets/js/Contabilidad/Herramientas/EstadoComprobantes/` |
| Partes comunes | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comun/informe.js` y `EstadoComprobantesScreen` (la página de cada controlador) |
| Tests | `tests/Unit/Modules/Contabilidad/RazonabilidadSaldos/` |
