# Union Centro Costos y Presupuesto (Parametrización)

Parametrización > Contabilidad > Union Centro Costos y Presupuesto
(`/parametrizacion/contabilidad/union-centro-costo`): con qué centro de costo va cada
sección presupuestal (`centrocostos_seccionpresupuestal`).

Es **una sola pantalla**, sin Crear ni Buscar, porque es una sola lista. Permisos: `r` para
ver y `u` para guardar.

## Reglas

- Cada fila es una sección y un centro. Una sección puede tener varios centros, pero la
  pareja no se repite.
- Si una sección tiene varios, los procesos que necesitan uno solo toman **el primero de la
  lista**. Por eso las filas que siguen conservan su lugar, y las nuevas quedan al final.
- En una fila nueva, la sección y el centro deben estar en uso. Las que ya estaban no se
  revisan.
- Se puede dejar sin filas.
- Queda en Auditoría qué filas se agregaron y cuáles se eliminaron.

La sección se guarda como número (`id_sp`): la 01 es 1.

## Diferencias con la página anterior

- Era `cont-crearUnionCCySP.php`, que se eliminó.
- Al guardar borraba todas las filas y las volvía a crear, sin Auditoría. Ahora solo escribe
  lo que cambió.
- No mostraba las filas de una sección o un centro que ya no existe, y al guardar las
  borraba. Ahora se ven, y se quitan si se quiere.

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/CentroCostoSeccion/`) y, en el navegador, con
una copia de los datos: salieron las dos uniones, se cambiaron y no dejó guardar una fila
incompleta.

## Dónde vive el código

- `modules/Contabilidad/CentroCostoSeccion/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Contabilidad/UnionCentroCostoController.php`,
  sobre `ParametroUnicoController`.
- Pantalla: `assets/js/Parametrizacion/Contabilidad/UnionCentroCosto/`, con el
  [stylebook](../stylebook.md).
