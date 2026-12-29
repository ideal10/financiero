# Exógena Tesorería: formatos guardados y columnas 2276

Los formatos de la DIAN que se arman con los documentos de Tesorería y se guardan,
y las columnas (códigos internos) del formato 2276.

## Dónde está

| Parte | Ubicación |
|---|---|
| Lógica de los formatos | `modules/Contabilidad/ExogenaTesoreria/Formato/` |
| Lógica de las columnas 2276 | `modules/Contabilidad/ExogenaTesoreria/ColumnasNomina/` |
| Controladores | `app/Http/Controllers/Informes/Contabilidad/{FormatosTesoreria,ColumnasNomina}Controller.php` |
| Vistas | `Vistas/Informes/Contabilidad/ExogenaTesoreria/{Formato,ColumnasNomina}/` |
| Vue | `assets/js/Informes/Contabilidad/exogena_tesoreria_{formatos,columnas}.js` |
| Rutas | `routes/informes.php` |
| Pruebas | `tests/Unit/Modules/Contabilidad/ExogenaTesoreria/` |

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
- **Exportar**: PDF y CSV en Crear; PDF y Excel en Ver; CSV del listado en Buscar.
- No hay anulación: el vínculo "Anular" de las pantallas anteriores no hacía nada.
- Cada guardado queda en la auditoría con el resumen por código (crear) o los códigos
  antes y después (editar).

## De dónde sale cada formato

| Formato | Origen |
|---|---|
| 1001 | Órdenes de pago del año no anuladas ni reversadas, o egresos activos, según `tesoparametros.conta_pago`. Retención y ReteIVA: descuentos de la orden con destino `N`. |
| 1001 parafiscales | Egresos de nómina activos, tipos `DS, SR, PR, F, SE, PE, FS`. Los de tipo `F` toman el tercero de los parámetros fiscales del año. |
| 1009 | Órdenes del año no reversadas sin egreso en el año, y las pagadas por partes por su saldo a 31 de diciembre. |
| 2276 | Egresos de nómina activos de la vigencia, una línea por egreso y tipo de pago. El código sale de las columnas 2276. |

El libro 2276 suma, por tercero, las líneas del documento y las de **todos los
documentos 1001 activos de la vigencia**, los aportes de las nóminas pagadas y las
retenciones de `hum_retencionesfun`.

El PDF del 1009 y el formato mismo necesitan la tabla `tesoegresos_det`
(migración `2026_12_27_000130_create_tesoegresos_det`).

## Comportamientos conservados

- 1001 no trae los pagos de vigencias anteriores (la consulta anterior tenía un error).
- 1001: un descuento se suma una vez por cada fila de `tesoretenciones_det` con
  destino `N`. En el Excel la retención va en "asumida en renta" y el ReteIVA en
  "no domiciliados".
- 1001 parafiscales: no propone código, guarda la retención en cero (la tabla
  muestra el valor en esa columna) y, en las bases cuya tabla no tiene `id`, solo
  guarda una línea por egreso. Al guardar se informa cuántas quedaron sin guardar.
- 1009 incluye las órdenes anuladas y deja por fuera las que tienen cualquier
  egreso en el año, aunque esté anulado.
- 2276 usa el tercero del egreso (no el del empleado) y repite la retención del
  egreso en cada tipo de pago.
- Libros Excel: los acentos salen dañados ("Ñ" como "Ã‘") por una doble conversión;
  1001 y 1009 dejan por fuera las líneas cuyo código es un código interno.
- PDF: la columna VALOR imprime la retención, y los ítems van 1, 3, 5…
- CSV: los encabezados no corresponden a las columnas. El CSV de Buscar no trae
  concepto, tercero ni valor.

## Diferencias deliberadas

- Guardar pide confirmación y permiso, va en una transacción y queda auditado.
- Ver ya no borra ni vuelve a insertar el documento, ni reactiva uno anulado.
- Ver del 1001 parafiscales lee las columnas por nombre (antes se veían corridas en
  las bases cuya tabla no tiene `id`).
- El orden de las líneas de un mismo egreso (parafiscales) o tercero (2276) es fijo;
  antes dependía de la conexión a la base.
- El Excel está solo en Ver (el botón de Crear del 2276 descargaba el del 1001).
- El PDF y el nombre de los terceros salen con los acentos correctos.
- Columnas 2276: al quitar todas las variables la columna queda sin ninguna (antes
  conservaba las anteriores). Las acciones piden permiso y quedan auditadas.

## Cómo se verificó

Se compararon las pantallas anteriores y las nuevas sobre copias de cuatro bases:
líneas generadas y CSV (2024 a 2026), todos los documentos guardados, sus libros
Excel celda por celda, un PDF y el guardado de 2025. No se probó en el navegador.
