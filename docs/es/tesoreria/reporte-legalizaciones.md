# Reporte de legalizaciones

Tesorería › Informes › Reporte de legalizaciones
(`tesoreria/informes/reporte-legalizaciones/reporte`, permiso `r`). Dice, por cada
obligación de comisión, cuánto se entregó, cuánto se legalizó, cuánto se devolvió y
cuánto falta. Reemplaza al reporte anterior de la misma ruta, que solo mostraba la
obligación y su legalización.

Ver también [legalización de comisión](legalizacion-comision.md) y
[devolución de comisión](devolucion-comision.md).

## Qué hace

- **Una fila por obligación**, de la más nueva a la más vieja: valor neto, legalizado,
  devuelto, saldo y estado. Debajo de lo legalizado y lo devuelto salen sus documentos,
  con enlace. Doble clic en la fila abre la obligación.
- **Filtros**: la búsqueda compartida, con N.º de legalización y N.º de devolución como
  propios. El número de obligación busca solo esa; el texto y los otros números buscan en
  todas las fechas; el valor es el neto. Abre con el año en curso: para ver saldos de años
  anteriores hay que cambiar la fecha inicial.
- **Totales**: al pie de la tabla, los de toda la búsqueda y no solo los de la página.
- **Excel**: repite la última búsqueda en el servidor, con todas las páginas.

## Reglas

| Regla | Origen |
|---|---|
| Obligaciones (`tesoordenpago`, 201) marcadas como comisión (`tesoordenpago_comision` = S) | legacy |
| No salen las anuladas (N) | legacy |
| No salen las reversadas (R). Antes salían dos veces, por la obligación y por su reversión (401) | corregida |
| Valor neto = `valorpagar − valorretenciones` | legacy |
| Saldo = neto − legalizaciones − devoluciones, sin las anuladas: el mismo de las pantallas de legalización y devolución | nueva |
| Las fechas filtran por la de la obligación; lo legalizado y devuelto es a hoy, no a la fecha final | legacy |

| Estado | Cuándo |
|---|---|
| Sin legalizar | tiene saldo y ningún documento activo |
| Con saldo | se legalizó o devolvió una parte |
| Sin saldo | el saldo es cero |
| Excedida | entre las dos cosas se pasó del neto; el saldo es negativo |

El filtro anterior "Legalizados / Sin legalizar" solo miraba si había legalización: una
comisión devuelta completa salía sin legalizar.

## Fallas del reporte anterior que se corrigieron

- **Inyección SQL** en las fechas y el documento del tercero.
- El Excel se armaba con los datos que enviaba el navegador: se podía exportar uno falso.
- Una obligación cuyo beneficiario ya no está en `terceros` no salía.

## Dónde vive el código

- Dominio: `modules/Tesoreria/ReporteLegalizaciones/`.
- Controlador: `app/Http/Controllers/Tesoreria/Informes/ReporteLegalizacionesController.php`; rutas en `routes/tesoreria.php`.
- Vista: `Vistas/Tesoreria/Informes/ReporteLegalizaciones/reporte.php`; Vue: `assets/js/Tesoreria/Informes/reporte_legalizaciones.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/ReporteLegalizaciones/`.

## Endpoints

Bajo `tesoreria/informes/reporte-legalizaciones/`, por POST: `busqueda` y `excel`, con
`numero`, `legalizacion`, `devolucion`, `texto`, `valor`, `estado`, `fecha_inicial`,
`fecha_final`, `pagina` y `por_pagina`. `busqueda` responde las filas, el total, los
totales, los estados y las páginas.

## Cómo se verificó

Con pruebas en una base desechable y con la consulta, de solo lectura, sobre los datos
locales.
