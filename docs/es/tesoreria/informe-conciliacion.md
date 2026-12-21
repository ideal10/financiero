# Informe conciliación

Esta guía describe la pantalla **Contabilidad › Reportes › Informe
Conciliación** (`/contabilidad/reportes/informe-conciliacion`): qué hace,
dónde vive su código, cómo se comparó con la página legacy que reemplaza
(`cont-buscaconciliacion.php`, con su Excel `cont-conciliacionexcel.php` y su
PDF `pdfreporteconciliacion.php`) y qué errores de lógica de esa página se
conservan a propósito.

La migración **no cambia la funcionalidad**: la pantalla muestra lo mismo que
la página legacy, incluidos sus errores. Cada error conservado tiene su propia
prueba, para que corregirlo sea una decisión explícita de contabilidad.

## Qué hace

Para cada cuenta auxiliar del plan (`cuentasnicsp`) que empieza por **1110**
(bancos), muestra:

| Columna | De dónde sale |
|---|---|
| Cuenta contable, Banco | `cuentasnicsp.cuenta` y `nombre` |
| Saldo extracto | `conciliacion_cab.extractobanc` de la conciliación del periodo, redondeado a centavos |
| Saldo extracto calc | `conciliacion_cab.extractocalc` de esa conciliación (0 si no hay) |
| Diferencia | \|saldo extracto − saldo extracto calc\|, redondeada a centavos; hasta $1 se muestra $0,00 |
| Saldo libros | débitos − créditos de la cuenta en los comprobantes activos hasta la fecha final, desde el principio |
| Estado | ver abajo; la página legacy lo mostraba solo con el color de la fila y el título |
| Extractos | el extracto subido para el periodo (`cont_extractos_conciliacion`, activo), para descargar |

Solo se listan las cuentas con **saldo en libros** o con **movimiento** en el
periodo (débitos + créditos de los comprobantes activos del periodo).

**Estado** (`Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaLine::compute()`):

- **Sin Conciliar** (blanco): no hay conciliación guardada para exactamente
  ese periodo.
- **En Proceso** (amarillo): hay conciliación y la diferencia pasa de $1.
- **Conciliado** (gris): hay conciliación, la diferencia es de $1 o menos y el
  saldo extracto no es cero; o los dos saldos del extracto y el saldo en
  libros son cero.
- En cualquier otro caso con conciliación: **Sin Conciliar**.

**Filtros:** fecha inicial y final; por defecto el primer y el último día del
mes actual. La fecha final no se digita: al cambiar la inicial pasa a ser el
último día de su mes, como en la página legacy.

**Doble clic** sobre una fila: abre la conciliación de la cuenta
(`cont-conciliacionNuevo.php?cod=&fec=&fec1=`) en otra ventana, con las fechas
de los filtros.

**Exportar PDF / Excel:** piden antes Buscar y recalculan el informe en el
servidor con las fechas de la última búsqueda. El Excel
(`ConciliacionBancariaSpreadsheet`, sobre el Excel de listados común
`ListingSpreadsheet`) lleva la entidad con su logo, el título y el periodo
arriba; una fila numerada por cuenta con los valores como números y el estado
como texto; al final los totales y una nota con cuántas cuentas hay de cada
estado. El encabezado queda fijo y con filtros, y se imprime horizontal a una
página de ancho. El PDF (`ConciliacionBancariaPdf`, sobre `ListingPdf`) lleva el
periodo en el encabezado, un recuadro por estado con su número de cuentas, las
mismas filas y los totales.

La URL queda con los filtros (`?fechai=&fechaf=`) y, abierta así, busca de
una vez.

El permiso es el de la opción del menú **Informe Conciliacion** (`w` en
`cont-buscaconciliacion`), como en los demás reportes de contabilidad. La
página legacy no revisaba permisos.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Contabilidad/ConciliacionBancaria/`: `ConciliacionBancariaCalculator` (las consultas), `ConciliacionBancariaLine` (diferencia y estado), `ConciliacionBancariaStatus`, `ConciliacionBancariaCriteria`, `ConciliacionBancariaRequest`, `ConciliacionBancariaPdf`, `ConciliacionBancariaSpreadsheet` |
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/InformeConciliacionController.php` |
| Ruta | `routes/contabilidad.php`: `contabilidad/reportes/informe-conciliacion` |
| Vista | `Vistas/Contabilidad/Reportes/InformeConciliacion/reporte.php` |
| Vue | `assets/js/Contabilidad/Reportes/informe_conciliacion.js` |
| Pruebas | `tests/Unit/Modules/Contabilidad/ConciliacionBancaria/` |

## Endpoints

Todos son `POST` a `/Contabilidad/Reportes/InformeConciliacion/<método>`.

| Método | Recibe | Responde |
|---|---|---|
| `getDatos` | — | `fechai`, `fechaf` (primer y último día del mes) |
| `getReporte` | `fechai`, `fechaf` (Y-m-d) | `data`: las filas, con los valores formateados (`*_formato`) y `statement_url` |
| `pdf` | `fechai`, `fechaf` (los de la última búsqueda) | `informe_conciliacion_bancaria.pdf` |
| `excel` | `fechai`, `fechaf` (los de la última búsqueda) | `informe_conciliacion_bancaria.xlsx` |

## Cómo se comparó con la página legacy

Se ejecutó la lógica de la página legacy, tal cual, y la nueva sobre las bases
locales de los tenants, para cada periodo con conciliaciones guardadas, un mes
sin ninguna y un periodo que empieza a mitad de mes. Se compararon las filas
como las imprime la pantalla (cuenta, banco, los cuatro valores formateados,
estado y archivo del extracto):

| Tenant | Periodos | Filas | Diferencias |
|---|---|---|---|
| cubarral_alcal | 305 | 20.173 | 0 |
| santa_rosalia_alcal | 55 | 3.157 | 0 |
| san_juan_alcal | 12 | 866 | 0 |
| aguas_castillo | 70 | 210 | 0 |
| cubarral_servicios | 164 | 537 | 0 |

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-buscaconciliacion.php` | Redirigía a la pantalla nueva y se eliminó el 2026-12-20. La opción del menú, que lleva los permisos, abre `contabilidad/reportes/informe-conciliacion`. |
| `cont-conciliacionexcel.php`, `pdfreporteconciliacion.php` | Ya nadie les enviaba nada; se eliminaron el 2026-12-20. |

`cont-archivos_extractos.php` no se tocó: la página legacy tenía la función que
lo abría (`despliegamodal2`) pero nunca la llamaba.

## Errores de lógica conservados

Estos errores venían de la página legacy y **siguen igual**. Se listan para
que contabilidad decida cuáles corregir.

### Estado y diferencia

1. **Una diferencia de hasta $1 cuenta como ninguna y se muestra $0,00**: la
   columna Diferencia no muestra la diferencia real cuando es de un peso o
   menos, y la cuenta sale Conciliado.
2. **"En Proceso" no tiene tope**: cualquier diferencia de más de $1 es "En
   Proceso", sea de $2 o de $25 millones. La página tenía una segunda
   condición idéntica para diferencias menores de $10.000, que no cambiaba
   nada (parece que se pensó un tercer estado que nunca existió).
3. **No se usa la diferencia guardada** (`conciliacion_cab.diferencia`): se
   vuelve a calcular con los dos saldos del extracto, y solo el saldo
   extracto se redondea a centavos (el calculado no).
4. **Una conciliación con saldo extracto en cero queda "Sin Conciliar"** si el
   saldo en libros no es cero, o si el saldo extracto calculado no es
   exactamente cero (aunque la diferencia sea menor de $1), aunque la
   conciliación exista.
5. **El estado no mira el saldo en libros de hoy**: "Conciliado" solo compara
   los dos saldos guardados en la conciliación. Si después de conciliar se
   registran o anulan comprobantes del periodo, la cuenta sigue saliendo
   Conciliado.

### Periodo

6. **La conciliación y el extracto se buscan por exactamente las dos fechas
   del filtro.** Con una fecha inicial que no es el día 1, o un periodo que
   no coincide con el guardado, ninguna cuenta encuentra su conciliación y
   todas salen "Sin Conciliar".
7. **Solo se puede consultar un mes**: la fecha final siempre pasa a ser el
   último día del mes de la inicial.
8. **Si hay dos conciliaciones o dos extractos** de la misma cuenta y periodo,
   se toma el que la base lea primero (no hay `ORDER BY`). En las bases
   revisadas no hay duplicados.

### Cuentas y saldos

9. **Solo entran las cuentas auxiliares que empiezan por 1110**; las
   inactivas también.
10. **Una cuenta con conciliación pero sin saldo y sin movimiento no sale.**
11. **El saldo en libros cuenta las líneas en cualquier estado**: solo se
    excluyen los comprobantes anulados (`comprobante_cab.estado`), no las
    líneas anuladas (`comprobante_det.estado`).

### Doble clic y exportar

12. **El doble clic usa las fechas que estén en el filtro**, no las de la
    búsqueda que se ve: si se cambió la fecha después de buscar, abre la
    conciliación de otro periodo.
13. La página legacy armaba el PDF y el Excel con las filas que enviaba el
    navegador, bajo las fechas del filtro aunque se hubieran cambiado después
    de buscar, y antes de buscar salían vacíos. Ahora se recalculan en el
    servidor con las fechas de la última búsqueda (ver abajo).

## Qué cambió respecto a la página legacy

No cambia lo que se calcula ni lo que se muestra. Cambia:

- **Seguridad:** el SQL usa sentencias preparadas. Antes las fechas del
  formulario iban pegadas a la consulta.
- **Permisos:** se revisa `w` de la opción del menú. Antes cualquiera que
  abriera la página la veía.
- **Estado:** se muestra en su propia columna, además del color de la fila.
  Las filas "Sin Conciliar" que sí tenían conciliación ya no toman el color
  de la fila alterna.
- **PDF:** usa el diseño de listados común (`App\Pdf\ListingPdf`), con
  totales y el conteo por estado. El legacy decía "FECHA IMPRESION" seguido
  de un campo que no existía.
- **Excel:** el de listados común (`App\Spreadsheet\ListingSpreadsheet`), en
  xlsx: los valores son números (antes texto "$1.234,56", que no se podía
  sumar ni ordenar), con totales, conteo por estado, encabezado de la entidad
  y periodo.
- **Exportar** recalcula en el servidor con las fechas de la última búsqueda;
  antes de buscar pide generar el informe.
- **Enter en la fecha** ya no dice "Debe ingresar fechas para el informe"
  con las fechas puestas (enviaba el formulario sin buscar).
- **Fechas inválidas:** se rechazan con un mensaje. Antes, una fecha mal
  digitada se consultaba como `--`.
- **Agenda** no aparece, como en las demás pantallas nuevas.
- **Extracto que no está guardado:** sale el ícono "Sin Extracto". Antes se
  enlazaba igual y la descarga fallaba. El archivo se busca como lo dejó el
  legacy (ver *Archivos de los extractos* en
  [conciliacion-bancaria.md](conciliacion-bancaria.md)).
