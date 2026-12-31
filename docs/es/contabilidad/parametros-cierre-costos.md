# Parametros Cierre Costos (Parametrización)

Parametrización > Contabilidad > Parametros Cierre Costos
(`/parametrizacion/contabilidad/parametros-cierre-costos`): las cuentas del
[cierre de costos](cierre-costos.md) (`contparametroscierrecostos`).

Es **una sola pantalla**, sin Crear ni Buscar, porque es una sola lista. Permisos: `r` para
ver y `u` para guardar.

| Cuenta | Cuál se puede escoger |
|---|---|
| A cerrar | Clase 7, de cualquier nivel: se cierran todas las que empiezan por ella |
| De cierre | Auxiliar de la clase 7 |
| De traslado | Auxiliar de la clase 6 |

## Reglas

- Cada fila lleva las tres cuentas, activas.
- Una fila nueva no puede compartir cuentas a cerrar con otra: con la 7502 y la 750203 a la
  vez, la 750203 se cerraría dos veces.
- Las filas que ya estaban no se revisan, aunque sus cuentas no estén en el plan; la pantalla
  lo avisa.
- Se puede dejar sin filas.
- Queda en Auditoría qué filas se agregaron y cuáles se eliminaron.

## Diferencias con la página anterior

- Era `cont-parametroscierrecostos.php`, que se eliminó con sus ventanas
  `cuentassiete-ventana.php`, `cuentassieteB-ventana.php` y `cuentaseis-ventana.php`.
- Al guardar borraba y volvía a crear todas las filas, sin Auditoría, y terminaba en una
  página que no existe (`cont-.php`).
- No revisaba las cuentas ni si se cerraban dos veces.

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/CierreCostos/ParametrosCierreCostosTest.php`) y,
en el navegador, con una copia de los datos: salieron las diez filas, se quitaron y se agregó
una.

## Dónde vive el código

- `modules/Contabilidad/CierreCostos/ParametrosCierreCostos.php`.
- Controlador:
  `app/Http/Controllers/Parametrizacion/Contabilidad/ParametrosCierreCostosController.php`,
  sobre `ParametroUnicoController`.
- Pantalla: `assets/js/Parametrizacion/Contabilidad/ParametrosCierreCostos/`, con el
  [stylebook](../stylebook.md).
