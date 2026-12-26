# Seguimiento PDT (Reportes)

Planeación > Reportes > Seguimiento PDT: cómo van las metas del plan de desarrollo territorial, en
cantidades y en recursos, en una vigencia o en todo el cuatrienio. Solo consulta.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `/planeacion/reportes/seguimiento-pdt/buscar` | `r` |
| Datos | `POST /planeacion/reportes/seguimiento-pdt/datos` | `r` |
| PDF y Excel | `…/pdf` y `…/excel`, con los filtros en la URL; `grupo` para el resumen | `r` |

Para ver de qué fuentes salen los recursos: [Seguimiento PDT por fuentes](seguimiento-pdt-fuentes.md).

## Modos

- **Por meta**: todas las metas del plan, también las que no tienen proyecto. Trae lo programado, lo
  certificado, el avance de la vigencia y del cuatrienio, el estado, los proyectos que aportan y su
  ejecución. El BPIN abre la [radiografía](radiografia-proyecto.md), si el usuario puede verla.
- **Resumen**: cuántas metas hay en cada estado, su avance y su ejecución, por línea estratégica,
  sector, programa o responsable.

Abre con el plan que cubre el año actual y ese año. Los filtros valen para los dos modos. El PDF y el
Excel salen en el modo de la pantalla. El Excel por meta empieza con las columnas del reporte anterior
y lleva una fila por proyecto de cada meta. El PDF no lleva firmas: no está en Firmas pdf.

## Reglas

- Las metas son las de los [planes indicativos](plan-indicativo.md) activos del plan.
- **Avance** = cantidad certificada / cantidad programada. Lo certificado sale de los certificados de
  proyecto vigentes, sin los anulados. El sistema no registra lo entregado: es lo que se certificó, no
  una medición en campo.
- **Avance del cuatrienio**: si la meta es acumulada, todo lo certificado / la meta del cuatrienio. Si
  no, el promedio de sus años programados, cada uno hasta el 100 %.
- **Avance de un grupo**: el promedio de sus metas programadas, sin ponderar. Una que pasa del 100 %
  cuenta como 100 %, para que no tape a las atrasadas.
- Estado: *Sin avance*, *En avance*, *Cumplida* (100 %), *Superada* (más) o *Sin programar*.
- El presupuesto y la ejecución son los de Presupuesto, solo de la vigencia actual del gasto (1): sin
  reservas ni cuentas por pagar. El cuatrienio suma los años que ya empezaron.
- **Presupuesto no guarda la meta**. Lo de un rubro con varias se reparte según lo que cada una tiene
  en el banco, y la fila lo dice ("Repartido entre metas").
- **Ejecución** = obligado / presupuesto definitivo.
- El responsable es el de los proyectos: la meta no tiene uno propio. Una meta de varias líneas o
  responsables va en un grupo con todos sus nombres, para no contarla dos veces.

## Avisos

Son de todo el plan, no de lo filtrado: metas programadas sin proyecto, con recursos comprometidos y
nada certificado, con recursos y sin programar, con el doble o más de lo programado, y acumuladas
cuyos años no suman la meta del cuatrienio. También el presupuesto que no está en ninguna meta del
plan. En el cuatrienio ese valor incluye los años sin recursos registrados en el banco de proyectos.

## Qué cambió frente al anterior

- Solo listaba metas con proyecto. Ahora salen todas, y las que no tienen se señalan.
- Contaba los certificados anulados. Ahora no.
- Sumaba el mismo RP y la misma obligación completos en cada meta que compartía indicador. Ahora se
  reparten, y el total es el de Presupuesto.
- Pagado repetía lo obligado. Ahora son los egresos.
- Mostraba la vigencia elegida junto con la anterior. Ahora es una sola, o el cuatrienio.
- No tenía totales, resumen ni PDF.
- El producto y el indicador se filtran con el buscador; ya no hay que elegir sector, programa,
  producto e indicador en orden.
- Hacía varias consultas por fila y ponía en el SQL lo que llegaba del navegador sin validarlo.

## Código

- `modules/Planeacion/SeguimientoPdt/`: `SeguimientoPdtQuery` (reúne los datos), `SeguimientoPdt`
  (filtros, resúmenes y avisos), `MetaSeguida`, el PDF y el Excel.
- `modules/Planeacion/MetasPlan/`: las metas del plan y el reparto del presupuesto entre ellas, que
  también usa el [informe SGP](informe-sgp.md).
- `app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtController.php`,
  `Vistas/Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-buscar.php` y
  `assets/js/Planeacion/Reportes/seguimiento_pdt.js`.
- Lo que comparte con el reporte por fuentes: `SeguimientoPdtQuery`, las vistas `_*.php` de su carpeta
  y `assets/js/Planeacion/Reportes/seguimiento_pdt_comun.js`.
- `ReporteController`: la sesión, el permiso y las respuestas de los reportes de Planeación.

## Cómo se verificó

Con la base local de 2026 (65 metas, 60 con proyecto): el presupuesto de las metas más lo que no está en
ninguna suma la inversión de la radiografía. La pantalla, el PDF y el Excel se revisaron con esos datos.
