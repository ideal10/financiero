# Valor de RP por rubros presupuestales (Presupuesto)

Cuánto vale hoy cada registro presupuestal (RP) en cada uno de sus rubros. Tiene
Excel.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Reportes > Valor de rps por rubros presupuestales | `/presupuesto/reportes/ejecuciones/valor-rp-rubros` | `r` de `ccp-saldoscuentasejecucion` (la opción de siempre) |

## Qué hace

1. **Fechas** de expedición del RP: del 1 de enero a hoy al abrir. Vacías traen
   todos los RP; una sola limita por su lado.
2. **Tabla**: rubro y su nombre, fuente y su nombre, RP, CDP, fecha, tercero,
   contrato, objeto y valor. El RP y el CDP abren su pantalla de consulta. Se puede
   buscar, y el total es el de las filas que se ven.
3. **Excel**: las mismas columnas con las fechas de la última consulta, sin la
   búsqueda.

## Reglas

Se conservan de la legacy (con prueba en
`tests/Unit/Modules/Presupuesto/ValorRpRubros/`):

- Una fila por RP, cuenta, indicador, BPIN, fuente, dependencia, vigencia del gasto
  y medio de pago. El CPC no separa filas.
- El valor descuenta **todas** las reversiones de la línea, también las posteriores a la
  fecha final. El [reporte de compromisos](consolidado-rp.md) solo descuenta las del
  rango: por eso los dos pueden no coincidir.
- Un RP reversado del todo sale en cero.
- El nombre del proyecto es el de la vigencia del RP.
- Una cuenta grabada con un espacio al final es la misma cuenta.

### Diferencias deliberadas con la legacy

- **El rubro sigue la [configuración de rubros](parametros-rubro.md)** (desde diciembre
  de 2026), sin la meta porque una fila puede juntar varias. La legacy ponía todas las
  partes en las cuentas 2.3 y solo la cuenta en lo demás.
- **La vigencia identifica al RP.** En un rango de varios años, la legacy juntaba en una
  fila los RP del mismo número y rubro de años distintos.
- **Nombre de las cuentas viejas**: el de la última versión del catálogo que las tuvo. La
  legacy lo dejaba vacío.
- **Una sola fecha** filtra. La legacy la ignoraba y traía todo.
- **Fechas del año al abrir**, en vez de vacías.
- **Pide permiso** para los datos y el Excel, y las consultas van con parámetros.
- Total, buscador y enlaces a los documentos.

## Dónde está el código

- `modules/Presupuesto/ValorRpRubros/`: `ValorRpRubrosQuery`, `ValorRpRubros`,
  `FilaValorRp`, `FiltrosValorRpRubros` y `ValorRpRubrosSpreadsheet`.
- Controlador:
  `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/ValorRpRubrosController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Ejecuciones/valor-rp-rubros.php`. JS:
  `assets/js/Presupuesto/Reportes/Ejecuciones/valor_rp_rubros.js`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/ejecuciones/valor-rp-rubros` | La pantalla |
| POST | `…/datos` | Filas y total (`fecha_inicial`, `fecha_final`) |
| GET | `…/excel` | El Excel, con los mismos parámetros |

## Enlaces viejos

`ccp-saldoscuentasejecucion` (la opción del menú, `ccp-ejecucionpresupuestal.php` y
`ccp-reportessiacontraloria.php`) redirige a la pantalla nueva. Se borraron
`ccp-saldoscuentasejecucion.php`, `ccp-buscarSaldosRpRubroExcel.php` y
`presupuesto_ccpet/saldoPorRubros/`.

## Cómo se verificó

En una base con datos reales, con el código legacy y el nuevo, año por año de 2021 a
2026 (9.045 filas): las mismas filas, en el mismo orden, con las once columnas
iguales.
