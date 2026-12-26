# Seguimiento PDT por fuentes (Reportes)

Planeación > Reportes > Seguimiento PDT por fuentes: cuánto pone cada fuente en el plan de desarrollo,
en qué metas y proyectos, y cuánto se ha ejecutado. Solo consulta.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `/planeacion/reportes/seguimiento-pdt-fuentes/buscar` | `r` |
| Datos | `POST /planeacion/reportes/seguimiento-pdt-fuentes/datos` | `r` |
| PDF y Excel | `…/pdf` y `…/excel`, con los filtros y `modo` (`fuentes` o `metas`) en la URL | `r` |

## Modos

- **Por fuente**: cada tipo con sus fuentes. Trae las metas y proyectos que financia, el presupuesto, lo
  comprometido, obligado y pagado, lo que falta por comprometer y su peso en el total. El código de una
  fuente abre sus metas.
- **Por meta**: cada meta con sus proyectos y fuentes, las cantidades y el estado. El BPIN abre la
  [radiografía](radiografia-proyecto.md), si el usuario puede verla.

Los filtros valen para los dos modos, y el PDF y el Excel salen en el de la pantalla. El Excel por meta
empieza con las columnas del reporte anterior y lleva una fila por meta, proyecto y fuente. El PDF no
lleva firmas: no está en Firmas pdf.

## Reglas

Las metas, el presupuesto, la ejecución y el reparto entre metas son los de
[Seguimiento PDT](seguimiento-pdt.md); el total de los dos es el mismo. Además:

- **Cantidad certificada de una fuente**: el certificado guarda una sola cantidad por meta. Se reparte
  entre las fuentes del proyecto según el valor certificado de cada una, y suma la cantidad completa.
- **Cantidad comprometida y obligada**: la que equivale al valor, al costo por unidad de lo
  certificado. Es un cálculo, no una medición. La comprometida solo está en el Excel.
- **Ejecución** = obligado / presupuesto definitivo.
- **Tipo de fuente**, por su código CUIPO: `1.2.1` libre destinación, `1.2.2` y `1.2.3` destinación
  específica, `1.2.4` SGP, `1.3.3` recursos del balance (también los del SGP) y el resto de `1.3`
  recursos de capital.
- Estado de un recurso: *Sin comprometer* (sin RP), *Pagado* (pagado todo el presupuesto) o *En
  ejecución*.

## Avisos

Son de todo el plan, no de lo filtrado, de mayor a menor valor: fuentes con presupuesto y nada
comprometido, con más comprometido que presupuesto, y con el banco de proyectos distinto al presupuesto.
También el presupuesto que no está en ninguna meta del plan.

## Qué cambió frente al anterior

- Multiplicaba las cantidades y los valores: cruzaba cada certificado con todos los renglones de las
  solicitudes del proyecto, aunque fueran de otra meta o estuvieran sin certificar.
- "Apropiación" era ese valor certificado. Ahora Presupuesto es el presupuesto definitivo.
- El avance se medía sobre lo certificado. Ahora, sobre el presupuesto definitivo.
- Abría tres columnas por cada fuente. Ahora cada fuente es una fila.
- Sumaba completo en cada meta lo que Presupuesto no separa por meta. Ahora se reparte.
- Con "Todo" en la vigencia salía en ceros. Ahora suma el cuatrienio.
- Solo traía proyectos con certificado. Ahora, todos los que tienen recursos en una meta.
- No mostraba lo pagado, los totales ni el nombre de la fuente, y no tenía PDF.
- Revisaba el permiso de Seguimiento PDT. Ahora, el suyo.
- Ponía en el SQL lo que llegaba del navegador sin validarlo.

## Código

- `modules/Planeacion/SeguimientoPdt/`: `SeguimientoFuentes` (filtros, resúmenes y avisos) sobre los
  datos de `SeguimientoPdtQuery`, `TipoFuente`, el PDF y el Excel.
- `app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtFuentesController.php`,
  `Vistas/Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-fuentes-buscar.php` y
  `assets/js/Planeacion/Reportes/seguimiento_pdt_fuentes.js`.

## Cómo se verificó

Con la base local de 2026 (38 fuentes, 60 metas, 36 proyectos): el total es el de Seguimiento PDT. La
pantalla, el PDF y el Excel se revisaron con esos datos.
