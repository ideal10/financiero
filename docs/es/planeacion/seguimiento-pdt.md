# Seguimiento PDT (Reportes)

Planeación > Reportes > Seguimiento PDT: cómo van las metas del plan de desarrollo territorial, en
cantidades y en recursos, en una vigencia o en todo el cuatrienio. Solo consulta.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `/planeacion/reportes/seguimiento-pdt/buscar` | `r` |
| Datos | `POST /planeacion/reportes/seguimiento-pdt/datos` | `r` |
| PDF y Excel | `…/pdf` y `…/excel`, con los filtros en la URL; `grupo` para el resumen y, en el PDF, `parte` (`fisico` o `financiero`) | `r` |

Para ver de qué fuentes salen los recursos: [Seguimiento PDT por fuentes](seguimiento-pdt-fuentes.md).

## Pestañas

- **Físico**: lo programado, lo certificado, el avance de la vigencia y del cuatrienio, y el rango.
  Están todas las metas del plan, también las que no tienen recursos.
- **Financiero**: presupuesto, comprometido, obligado, pagado, saldo por comprometer y cuánto es cada
  uno del presupuesto. Solo salen las metas con recursos.

## Modos

- **Por meta**: cada meta con los proyectos que le aportan. El BPIN abre la [radiografía](radiografia-proyecto.md), si el usuario puede verla.
- **Resumen**: cuántas metas hay en cada rango y su avance, o su ejecución, por línea estratégica,
  sector, programa o dependencia responsable.

Abre con el plan que cubre el año actual y ese año. Los filtros valen para las pestañas y los modos. El
PDF sale con la pestaña y el modo de la pantalla; el Excel, en ese modo con las dos partes. El Excel por
meta empieza con las columnas del reporte anterior
y lleva una fila por proyecto de cada meta. El PDF no lleva firmas: no está en Firmas pdf.

## Reglas

- Las metas son las de los [planes indicativos](plan-indicativo.md) activos del plan.
- **Fecha de corte**: hasta ese día se leen los certificados, el presupuesto y la ejecución. Es hoy, o el
  31 de diciembre si la vigencia no es la actual; en el cuatrienio puede ser cualquier día del plan. El
  valor del banco de proyectos siempre es el actual, porque no guarda historia.
- **Avance** = cantidad certificada / cantidad programada. Lo certificado sale de los certificados de
  proyecto vigentes, sin los anulados. El sistema no registra lo entregado: es lo que se certificó, no
  una medición en campo.
- **Avance del cuatrienio**: si la meta es acumulada, todo lo certificado / la meta del cuatrienio. Si
  no, el promedio de sus años programados, cada uno hasta el 100 %.
- **Avance de un grupo**: el promedio de sus metas programadas, sin ponderar. Una que pasa del 100 %
  cuenta como 100 %, para que no tape a las atrasadas.
- **Rango** del avance físico: *Crítico* (menos del 40 %), *Bajo* (menos del 60 %), *Medio* (menos del
  70 %), *Satisfactorio* (menos del 80 %) o *Sobresaliente* (80 % o más). Una meta sin cantidad
  programada dice *Sin programación*: no es un 0 % ni entra en el promedio.
- El presupuesto y la ejecución son los de Presupuesto, de las vigencias del gasto 1 (actual) y 4
  (vigencias futuras que se ejecutan en el año): sin reservas, cuentas por pagar ni vigencias expiradas.
  El cuatrienio suma los años que habían empezado en la fecha de corte.
- **Presupuesto no guarda la meta**. Lo de un rubro con varias se reparte según lo que cada una tiene
  en el banco, y la fila lo dice ("Repartido entre metas").
- **Comprometido, obligado y pagado (%)** = cada uno / presupuesto definitivo. **Por comprometer** =
  presupuesto − comprometido.
- La dependencia responsable es la de los proyectos: la meta no tiene una propia. Una meta de varias
  líneas o dependencias va en un grupo con todos sus nombres, para no contarla dos veces.

## Avisos

Son de todo el plan, no de lo filtrado: metas con recursos comprometidos y nada
certificado, con recursos y sin programar, con el doble o más de lo programado, y acumuladas
cuyos años no suman la meta del cuatrienio. También el presupuesto que no está en ninguna meta del
plan. Una meta sin recursos no se avisa: Planeación decide a cuáles se los asigna. En el cuatrienio ese valor incluye los años sin recursos registrados en el banco de proyectos.

## Qué cambió frente al anterior

- Solo listaba metas con proyecto. Ahora salen todas en el avance físico.
- Contaba los certificados anulados. Ahora no.
- Sumaba el mismo RP y la misma obligación completos en cada meta que compartía indicador. Ahora se
  reparten, y el total es el de Presupuesto.
- Pagado repetía lo obligado. Ahora son los egresos.
- Mostraba la vigencia elegida junto con la anterior. Ahora es una sola, o el cuatrienio.
- No tenía totales, resumen, fecha de corte, rangos ni PDF.
- El producto y el indicador se filtran con el buscador; ya no hay que elegir sector, programa,
  producto e indicador en orden.
- Hacía varias consultas por fila y ponía en el SQL lo que llegaba del navegador sin validarlo.

## Código

- `modules/Planeacion/SeguimientoPdt/`: `SeguimientoPdtQuery` (reúne los datos), `SeguimientoPdt`
  (filtros, resúmenes y avisos), `MetaSeguida`, el PDF y el Excel.
- `modules/Planeacion/MetasPlan/`: las metas del plan y el reparto del presupuesto entre ellas, que
  también usa el [Reporte SGP](informe-sgp.md). `RangoAvance` tiene los límites de los rangos;
  `RadiografiaQuery::hastaCorte()`, el presupuesto del año hasta la fecha de corte.
- `app/Http/Controllers/Planeacion/Reportes/SeguimientoPdtController.php`,
  `Vistas/Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-buscar.php` y
  `assets/js/Planeacion/Reportes/seguimiento_pdt.js`.
- Lo que comparte con el reporte por fuentes: `SeguimientoPdtQuery`, las vistas `_*.php` de su carpeta
  y `assets/js/Planeacion/Reportes/seguimiento_pdt_comun.js`.
- `ReporteController`: la sesión, el permiso y las respuestas de los reportes de Planeación.

## Cómo se verificó

Con la base local de 2026 al 29 de diciembre (157 metas, 139 con recursos): el presupuesto de las metas,
$24.027.711.348,00, más lo que no está en ninguna, $907.563.463,28, es la inversión de la ejecución de
gastos de Presupuesto en las vigencias del gasto 1 y 4. También cuadra al 30 de junio. El avance promedio
es 62,01 %.
