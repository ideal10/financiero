# Reporte SGP (Reportes)

Planeación > Reportes > Reporte SGP: los recursos del Sistema General de Participaciones en una
vigencia, desde lo que entró hasta lo que se pagó. Solo consulta.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `/planeacion/reportes/informe-sgp/buscar` | `r` |
| Datos | `POST /planeacion/reportes/informe-sgp/datos` | `r` |
| PDF y Excel | `…/pdf` y `…/excel`, con los filtros y `modo` (`resumido`, `detallado` o `fuentes`) en la URL | `r` |

## Modos

- **Resumido**: los proyectos con sus recursos por meta y fuente, y el subtotal de cada uno. Trae lo
  programado, el cumplimiento, el banco, el presupuesto, lo comprometido, obligado y pagado, el saldo
  por comprometer y el estado. Un proyecto abre su
  [radiografía](radiografia-proyecto.md), si el usuario puede verla.
- **Detallado**: lo mismo con un recurso por fila y la línea, el sector, el programa, el proyecto, la
  meta, el indicador y el responsable en columnas.
- **Por fuente**: cada participación con sus fuentes. Compara lo recaudado con lo comprometido, en
  inversión y funcionamiento.

El PDF y el Excel salen en el modo de la pantalla. El Excel Detallado empieza con las columnas del
informe anterior y lleva una fila por recurso, para filtrar y sumar. El PDF no lleva firmas: no está
en Firmas pdf.

La participación y el recurso (de la vigencia, del balance o rendimientos) filtran los tres modos. El
texto, la línea, el sector, el responsable y el estado son de los proyectos y no filtran Por fuente.

## Reglas

- **Fecha de corte**: ingresos, presupuesto, ejecución y certificados hasta ese día. Es de la vigencia
  elegida; si no se escribe, hoy, o el 31 de diciembre en una vigencia pasada. El banco de proyectos no
  guarda su historia: su valor siempre es el actual.
- La fuente es del SGP por su código CUIPO: `1.2.4` (vigencia), `1.3.3.6` a `1.3.3.10` (balance) y
  `1.3.2.2` (rendimientos). `1.3.3.8.05`, el balance de primera infancia, es de Asignación especial
  aunque su código esté entre los de Propósito general.
- El presupuesto y la ejecución son los de Presupuesto, con la vigencia del gasto actual (1) y las
  vigencias futuras que se ejecutan en ella (4). No entran las reservas ni las cuentas por pagar, que
  son presupuesto de la vigencia anterior. Los ingresos son los de la ejecución de ingresos, igual.
- **Presupuesto no guarda la meta**. Si varias metas comparten indicador y fuente, lo de Presupuesto
  se reparte según lo que cada una tiene en el banco, y la fila lo dice ("Repartido entre metas").
- **Cumplimiento** = cantidad certificada / cantidad programada de la meta en la vigencia. Cuenta
  todos los proyectos y fuentes de la meta y no los certificados anulados. El sistema no registra lo
  entregado: es lo que se certificó, no una medición en campo.
- **Ejecución** = obligado / presupuesto definitivo. **Saldo por comprometer** = presupuesto
  definitivo - comprometido; en Por fuente, de inversión y funcionamiento.
- Si un BPIN está activo en dos planes, sus datos y sus metas son los del registro que tiene los
  recursos de la vigencia.
- Estado: *Sin comprometer* (sin RP), *Pagado* (pagado todo el presupuesto) o *En ejecución*.
- Lo que está en Presupuesto y no en el banco sale en una fila sin meta, para que el total sea el de
  Presupuesto.

## Avisos

Son de toda la vigencia, no de lo filtrado: fuentes con más comprometido que recaudado, con recaudo y
sin gasto presupuestado, o con ingresos y gastos distintos; recursos que no están en el banco,
certificados con una fuente que el proyecto no tiene, y metas sin cantidad programada. Comprometer más de lo recaudado no siempre es un error: el compromiso puede
hacerse antes de que llegue el giro.

## Qué cambió frente al anterior

- Listaba todas las metas del plan, con cualquier fuente. Ahora solo las que tienen recursos del SGP.
- Ponía en cada meta el primer proyecto de su programa. Ahora, los que tienen recursos en ella.
- No usaba la vigencia ni la línea elegidas. Ahora filtran.
- Porcentaje de cumplimiento, Responsable y Total presupuesto salían vacíos. Ahora tienen valor.
- No se podía exportar.
- No pide el plan de desarrollo: sale del proyecto.
- El modelo ponía en el SQL lo que llegaba del navegador sin validarlo. Se borró.

## Código

- `modules/Planeacion/InformeSgp/`: `InformeSgpQuery` (reúne los datos con `RadiografiaQuery` y las
  dos ejecuciones), `InformeSgp` (filtros, totales y avisos), `ParticipacionSgp`, el PDF y el Excel.
- `modules/Planeacion/MetasPlan/`: las metas del plan y el reparto entre ellas, que también usa
  [Seguimiento PDT](seguimiento-pdt.md).
- `app/Http/Controllers/Planeacion/Reportes/InformeSgpController.php`,
  `Vistas/Planeacion/Reportes/InformeSgp/informe-sgp.php` y
  `assets/js/Planeacion/Reportes/informe_sgp.js`.

## Cómo se verificó

Con la base de San Juan de Arama, vigencia 2026 con corte al 28 de diciembre de 2026: la inversión del
SGP suma $13.096.625.257,56 de presupuesto definitivo, $9.982.462.031,74 comprometidos,
$8.435.332.136,35 obligados y $8.425.432.136,25 pagados, igual por meta, por fuente y en la ejecución
de gastos de Presupuesto. El presupuesto de ingresos del SGP ($15.647.669.311,41) es igual al de
inversión más funcionamiento.
