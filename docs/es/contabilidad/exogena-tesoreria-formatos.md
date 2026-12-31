# Exógena Tesorería: formatos guardados y columnas 2276

Los formatos de la DIAN que se arman con los documentos de Tesorería y se guardan,
y las columnas (códigos internos) del formato 2276.

## Dónde está

| Parte | Ubicación |
|---|---|
| Lógica de los formatos | `modules/Contabilidad/ExogenaTesoreria/Formato/` |
| Lógica de las columnas 2276 | `modules/Contabilidad/ExogenaTesoreria/ColumnasNomina/` |
| Controladores | `app/Http/Controllers/Informes/Contabilidad/{FormatosTesoreria,ColumnasNomina}Controller.php` |
| Pantallas | `assets/js/Informes/Contabilidad/ExogenaTesoreria/{Formatos,Columnas}/`, en el stylebook; Buscar, Crear y Ver salen de `Exogena/comun/buscar.js` y `Parametrizacion/Nomina/comun/pantallas.js` |
| Rutas | `routes/informes.php` |
| Pruebas | `tests/Unit/Modules/Contabilidad/ExogenaTesoreria/`, `tests/Unit/Stylebook/PantallasExogenaTesoreriaTest.php` |

## Direcciones

Todas bajo `informes/contabilidad/exogena-tesoreria/`.

| Pantalla | Ruta | Reemplaza |
|---|---|---|
| Columnas 2276 | `columnas-2276/{buscar,crear,ver/{id}}` | `cont-columnasExogena2276{Buscar,Crear,Editar}.php` |
| Formato 1001 | `formato-1001/{buscar,crear,ver/{id}}` | `teso-{buscaexogena,exogena,verexogena}1001.php`, `teso-exogena1001excel.php` |
| Formato 1001 parafiscales | `formato-1001-2276/...` | las mismas con `10012276` |
| Formato 1009 | `formato-1009/...` | las mismas con `1009` |
| Formato 2276 | `formato-2276/...` | las mismas con `2276` |

`pdfreporegresos.php` y `cont-codigosinternosexogena-ventana.php` quedan reemplazadas
por el PDF y la lista del campo Código.

## Cómo funciona

- **Crear**: escoja fecha, concepto y vigencia (solo las abiertas), pulse Generar,
  escriba el código interno de las líneas que lo necesiten y guarde. Generar no
  guarda nada. El servidor vuelve a generar al guardar y rechaza el guardado si los
  documentos de Tesorería cambiaron.
- **Ver**: quien puede actualizar cambia **solo los códigos**. El resto del documento
  y su estado no cambian.
- **Exportar**: PDF y CSV en Crear, cuando hay líneas generadas; PDF y Excel en Ver; CSV del listado en Buscar.
- No hay anulación: el vínculo "Anular" de las pantallas anteriores no hacía nada.
- Cada guardado queda en la auditoría con el resumen por código (crear) o los códigos
  antes y después (editar).

## De dónde sale cada formato

| Formato | Origen |
|---|---|
| 1001 | Órdenes de pago del año no anuladas ni reversadas, o egresos activos, según `tesoparametros.conta_pago`. Retención y ReteIVA: descuentos de la orden con destino `N`. |
| 1001 parafiscales | Egresos de nómina activos, tipos `DS, SR, PR, F, SE, PE, FS`. Los de tipo `F` toman el tercero de los parámetros fiscales del año. |
| 1009 | Órdenes del año no reversadas ni anuladas sin egreso en el año, y las pagadas por partes por su saldo a 31 de diciembre. |
| 2276 | Egresos de nómina activos de la vigencia, una línea por egreso y tipo de pago. El código sale de las columnas 2276. |

El libro 2276 suma, por tercero, las líneas del documento y las de **todos los
documentos 1001 activos de la vigencia**, los aportes de las nóminas pagadas y las
retenciones de `hum_retencionesfun`.

El PDF del 1009 y el formato mismo necesitan la tabla `tesoegresos_det`
(migración `2026_12_27_000130_create_tesoegresos_det`).

## Comportamientos conservados

- 1001 no trae los pagos de vigencias anteriores (la consulta anterior tenía un
  error). No se corrigió: la mayoría son giros a la DIAN y de estampillas, que no
  son costos de la entidad.
- 1001: un descuento se suma una vez por cada fila de `tesoretenciones_det` con
  destino `N`.
- 1001 parafiscales: no propone código y guarda la retención en cero (la tabla
  muestra el valor en esa columna).
- 1009 deja por fuera las órdenes que tienen cualquier egreso en el año, aunque
  esté anulado.
- 2276 usa el tercero del egreso (no el del empleado) y repite la retención del
  egreso en cada tipo de pago.
- Libros Excel: 1001 y 1009 dejan por fuera las líneas cuyo código es un código
  interno.

## Correcciones

Todas están en el commit
`fix(exogena): correct the Treasury formats and certificates`. Los documentos ya guardados no
cambian: hay que volver a generarlos.

### El 1009 informaba órdenes anuladas

`teso-exogena1009.php` solo dejaba por fuera las reversadas (`R`), así que una
orden anulada (`N`) salía como cuenta por pagar:

| Entidad y vigencia | Órdenes anuladas que salían | Valor |
|---|---|---|
| Cubarral 2025 | 21 | 237.710.442,00 |
| Cubarral 2026 | 37 | 399.916.004,55 |
| Santa Rosalía 2025 | 1 | 574.987.000,00 |
| Santa Rosalía 2026 | 3 | 6.724.988,35 |
| San Juanito 2026 | 108 | 2.810.126.712,57 |

### El 1001 de parafiscales perdía líneas al guardar

En varias entidades la llave de `exogena_det_1001_2276` era exógena, egreso y tipo,
y como un egreso de nómina paga salud, pensión, caja y demás, solo quedaba una
línea de cada uno. La página anterior no avisaba. La migración
`2026_12_28_000142_add_id_exogena_det_1001_2276` le da un `id`.

| Entidad y vigencia | Líneas guardadas antes | Líneas que son |
|---|---|---|
| Cubarral 2026 (prueba) | 98 (45.052.454) | 799 (323.828.988) |
| Cubarral 2024 (documento 1) | 128 (40.396.831) | 1.278 (340.328.071) |
| Santa Rosalía 2023 | 41 (20.506.455) | 248 (201.136.436) |
| Santa Rosalía 2024 | 30 (20.476.746) | 247 (219.445.668) |

Los documentos guardados siguen incompletos hasta generarlos otra vez. La
migración no se deshace.

### Los archivos exportados

- Libro 1001: la retención iba en "asumida Renta" (R) y el ReteIVA en "no
  domiciliados" (T); ahora van en "practicada Renta" (Q) e "IVA a responsables"
  (S), como ya hacía el de parafiscales.
- Todos los libros: "Ñ" salía como "Ã‘".
- PDF: la columna VALOR imprimía la retención y los ítems iban 1, 3, 5…
- CSV: los valores no correspondían a los encabezados. Ahora trae lo mismo que la
  tabla, y el de Buscar trae concepto, fecha, vigencia y estado.

## Diferencias deliberadas

- Guardar pide permiso, va en una transacción y queda auditado.
- Ver ya no borra ni vuelve a insertar el documento, ni reactiva uno anulado.
- Ver del 1001 parafiscales lee las columnas por nombre (antes se veían corridas en
  las bases cuya tabla no tiene `id`).
- El orden de las líneas de un mismo egreso (parafiscales) o tercero (2276) es fijo;
  antes dependía de la conexión a la base.
- El Excel está solo en Ver (el botón de Crear del 2276 descargaba el del 1001).
- El PDF y el nombre de los terceros salen con los acentos correctos.
- Columnas 2276: al quitar todas las variables la columna queda sin ninguna (antes
  conservaba las anteriores). Las acciones piden permiso y quedan auditadas.

## Cambios al pasar al stylebook (2026-12-31)

No cambian las líneas, lo que se guarda, los permisos ni los archivos.

- Guardar ya no pide confirmación, como en las demás pantallas del stylebook. Salir
  con cambios sin guardar sí avisa. Eliminar una columna 2276 sigue preguntando.
- Lo que falta se señala en su campo.
- El listado de los formatos se filtra al escribir, por número y concepto.
- Las líneas se dibujan de a 200 al bajar; los totales y lo que se guarda son de
  todas.
- Los datos del documento en Ver van en la tarjeta, con las flechas al anterior y
  al siguiente.

## Cómo se verificó

Se compararon las pantallas anteriores y las nuevas sobre copias de cuatro bases:
líneas generadas y CSV (2024 a 2026), todos los documentos guardados, sus libros
Excel celda por celda, un PDF y el guardado de 2025, antes de las correcciones.

Las pantallas del stylebook se montaron fuera del navegador con los datos de Santa
Rosalía (hasta 2.083 líneas) y los guardados simulados. Falta revisarlas en el
navegador.
