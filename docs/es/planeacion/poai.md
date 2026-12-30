# Plan Operativo Anual de Inversiones (Reportes)

Planeación > Reportes > POAI: lo que cada proyecto invierte en una vigencia, por meta y
fuente, con el subtotal de cada proyecto y el total.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `/planeacion/reportes/poai/buscar` | `r` |
| Planes y vigencias | `POST /planeacion/reportes/poai/planes` | `r` |
| Datos | `POST /planeacion/reportes/poai/datos` | `r` |
| PDF y Excel | `/planeacion/reportes/poai/pdf` y `/excel`, con los filtros en la URL | `r` |

## Qué muestra

- Al abrir, el plan activo que cubre el año actual. Cambiar un filtro vuelve a leer.
- Filtros: plan, vigencia, línea estratégica, sector, dependencia responsable y fuente. Las listas
  solo ofrecen lo que tiene recursos en esa vigencia.
- El orden es dependencia, sector, programa, BPIN, meta y fuente.
- El PDF no lleva firmas: el POAI no está en Firmas pdf.

## Reglas

- Cada recurso sale del detalle del banco de proyectos (`plan_banco_proyectos_det`), en la meta que
  tiene asignada. El mismo recurso en dos registros sale sumado.
- Entran los proyectos activos con inscripción activa, hecha en la vigencia o antes: la inscripción
  es una sola para todo el cuatrienio.
- Los recursos en cero no salen.

## Modos

- **Resumido**: una franja por proyecto con su dependencia, línea, sector y programa, sus metas y
  fuentes debajo, y su subtotal.
- **Detallado**: las columnas del reporte anterior. Una fila por proyecto y meta, con sus fuentes
  juntas y su total: línea, sector, programa, subprograma, producto, actividades, indicador, unidad,
  BPIN, proyecto, meta, línea base, metas, dependencia, fuentes, valor y total.

El menú **Exportar** tiene el PDF y el Excel, que salen en el modo de la pantalla. En el detallado
llevan una fila por fuente, para que el valor se pueda filtrar y sumar.

## Avisos

Son del plan completo, sin los filtros. El reporte no corrige nada.

- Proyectos con recursos y sin inscripción activa (no entran al total).
- Metas con recursos sin cantidad programada para la vigencia.

No avisa, por decisión de Planeación:

- El valor inscrito distinto al del banco: la inscripción solo activa el proyecto.
- Las metas programadas sin recursos: Planeación decide si les asigna o no.
- Los recursos registrados en cero.

## Diferencias con el reporte anterior

| Antes | Ahora |
|---|---|
| Buscaba el recurso solo por el indicador: si dos metas lo comparten, el valor salía en las dos | Lo busca por su meta y sale una vez |
| Una fila por cada proyecto del programa, aunque no invirtiera en la meta | Solo los proyectos que invierten en ella |
| Solo tomaba las inscripciones hechas en esa misma vigencia | También las de vigencias anteriores del plan |
| Sin subtotales, modo resumido, filtros por grupo, avisos ni PDF | Los tiene |
| La columna Descripción repetía el nombre del proyecto | En su lugar, Actividades: las del proyecto para el indicador |
| El Excel se armaba con lo que enviaba el navegador | Se calcula en el servidor |

## Dónde vive el código

- `modules/Planeacion/Poai/`: `PoaiQuery` (lectura), `Poai`, `ProyectoPoai` y `RenglonPoai` (datos),
  `FiltrosPoai`, `PoaiPdf` y `PoaiSpreadsheet`.
- Controlador: `app/Http/Controllers/Planeacion/Reportes/PoaiController.php`.
- Pantalla: `assets/js/Planeacion/Reportes/poai.js` (filtros, lectura y exportar) y, en `poai/`,
  `resumen.js` y `detalle.js` (la tabla de cada modo) y `metas.js` (las filas del detallado).
- Pruebas: `tests/Unit/Modules/Planeacion/Poai/`.

## Con el stylebook

La pantalla está escrita sobre la librería de estilos ([stylebook.md](../stylebook.md)). Los datos,
las rutas, los permisos, el PDF y el Excel no cambiaron, ni las partes ni su orden.

| Antes | Ahora |
|---|---|
| Vista `Vistas/Planeacion/Reportes/Poai/poai.php` | `Templates/stylebook`; el controlador solo da el título y los botones |
| La nota de ayuda en amarillo y los avisos en rojo | En azul y en ámbar: ninguno impide seguir |
| Proyectos, metas y total en un solo título | Proyectos con su cuenta a la izquierda; metas y total a la derecha |
| Los mensajes con SweetAlert | Los de la librería |

- En el resumido, la franja del proyecto une siete columnas y `<ui-table>` no puede: `resumen.js`
  escribe la tabla con las clases de la librería.
- En el detallado, `ancho()` alarga los títulos con espacios duros para que las columnas de texto no
  se encojan, porque `<ui-table>` no tiene ancho mínimo por columna.

## Cómo se verificó

Con la base de San Juan de Arama, vigencia 2026, al 29 de diciembre: el total es $23.752.615.112,17,
igual a la suma del detalle del banco, que guarda el valor vigente, con sus modificaciones. Cuando se hizo
el reporte esa suma era $20.531.141.414,16, y el anterior mostraba $21.440.932.685 por los siete
indicadores que tienen dos metas.
