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
  certificado, comprometido, obligado y pagado, lo que falta por comprometer y su peso en el total. El código de una
  fuente abre sus metas.
- **Por meta**: cada meta con sus proyectos y fuentes, sus valores y el estado. El BPIN abre la
  [radiografía](radiografia-proyecto.md), si el usuario puede verla.

Los filtros valen para los dos modos, y el PDF y el Excel salen en el de la pantalla. El Excel por meta
empieza con las columnas del reporte anterior y lleva una fila por meta, proyecto y fuente. El PDF no
lleva firmas: no está en Firmas pdf.

## Reglas

Las metas, el presupuesto, la ejecución y el reparto entre metas son los de
[Seguimiento PDT](seguimiento-pdt.md), con la misma fecha de corte; el total de los dos es el mismo. Además:

- **Certificado**: el valor de los certificados de proyecto vigentes hasta la fecha de corte.
- **Las cantidades son de la meta, no de la fuente**: el certificado guarda una sola por meta. El
  reporte no las reparte ni las calcula a partir de la plata, porque eso no es avance físico.
- **Por comprometer** = presupuesto − comprometido.
- **Ejecución** = obligado / presupuesto definitivo.
- **Tipo de fuente**, por su código CUIPO: `1.2.1` libre destinación, `1.2.2` y `1.2.3` destinación
  específica, `1.2.4` SGP, `1.3.3` recursos del balance y el resto de `1.3` recursos de capital. Los
  saldos y los rendimientos del SGP van con el SGP, como en el [Reporte SGP](informe-sgp.md).
- Estado de un recurso: *Sin comprometer* (sin RP), *Pagado* (pagado todo el presupuesto) o *En
  ejecución*.

## Avisos

Son de todo el plan, no de lo filtrado, de mayor a menor valor: fuentes con presupuesto y nada
comprometido y con más comprometido que presupuesto. También, por fuente, el presupuesto y el valor
certificado que no están en ninguna meta del plan: no salen en la tabla. La diferencia entre el banco de
proyectos y el presupuesto no se avisa; los dos valores están en el Excel.

## Qué cambió frente al anterior

- Mostraba cantidades calculadas a partir de la plata. Ahora solo valores.
- Multiplicaba los valores: cruzaba cada certificado con todos los renglones de las
  solicitudes del proyecto, aunque fueran de otra meta o estuvieran sin certificar.
- "Apropiación" era ese valor certificado. Ahora Presupuesto es el presupuesto definitivo.
- El avance se medía sobre lo certificado. Ahora, sobre el presupuesto definitivo.
- Abría tres columnas por cada fuente. Ahora cada fuente es una fila.
- Sumaba completo en cada meta lo que Presupuesto no separa por meta. Ahora se reparte.
- Con "Todo" en la vigencia salía en ceros. Ahora suma el cuatrienio.
- Solo traía proyectos con certificado. Ahora, todos los que tienen recursos en una meta.
- No mostraba lo pagado, los totales ni el nombre de la fuente, y no tenía fecha de corte ni PDF.
- Revisaba el permiso de Seguimiento PDT. Ahora, el suyo.
- Ponía en el SQL lo que llegaba del navegador sin validarlo.

## Código

- `modules/Planeacion/SeguimientoPdt/`: `SeguimientoFuentes` (filtros, resúmenes y avisos) sobre los
  datos de `SeguimientoPdtQuery`, `TipoFuente`, el PDF y el Excel.
- `app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtFuentesController.php`,
  `Vistas/Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-fuentes-buscar.php` y
  `assets/js/Planeacion/Reportes/seguimiento_pdt_fuentes.js`.

## Cómo se verificó

Con la base local de 2026 al 29 de diciembre (37 fuentes, 139 metas, 39 proyectos), y también al 30 de
junio: cada total es el de Seguimiento PDT. Lo del SGP, $12.630.119.631,76, es lo del
[Reporte SGP](informe-sgp.md) en sus metas. Lo certificado de la tabla, $9.726.032.825,74, más lo que no
está en ninguna meta, $10.783.475.997,67, es el valor de los certificados vigentes.
