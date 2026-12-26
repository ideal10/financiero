# Informe SGP (Reportes)

Planeación > Reportes > Informe SGP: los recursos del Sistema General de Participaciones en una
vigencia, desde lo que entró hasta lo que se pagó. Solo consulta.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `/planeacion/reportes/informe-sgp/buscar` | `r` |
| Datos | `POST /planeacion/reportes/informe-sgp/datos` | `r` |
| PDF y Excel | `…/pdf` y `…/excel`, con los filtros y `modo` (`metas` o `fuentes`) en la URL | `r` |

## Modos

- **Por meta**: los proyectos con sus recursos por meta y fuente. Trae lo programado, el cumplimiento,
  el banco, el presupuesto, lo comprometido, obligado y pagado, y el estado. Un proyecto abre su
  [radiografía](radiografia-proyecto.md), si el usuario puede verla.
- **Por fuente**: cada participación con sus fuentes. Compara lo recaudado con lo comprometido, en
  inversión y funcionamiento.

El PDF y el Excel salen en el modo de la pantalla. El Excel por meta empieza con las columnas del
informe anterior y lleva una fila por recurso, para filtrar y sumar. El PDF no lleva firmas: no está
en Firmas pdf.

La participación y el recurso (de la vigencia, del balance o rendimientos) filtran los dos modos. El
texto, la línea, el sector, el responsable y el estado son de los proyectos y solo filtran Por meta.

## Reglas

- La fuente es del SGP por su código CUIPO: `1.2.4` (vigencia), `1.3.3.6` a `1.3.3.10` (balance) y
  `1.3.2.2` (rendimientos).
- El presupuesto y la ejecución son los de Presupuesto, solo de la vigencia actual del gasto (1): sin
  reservas ni cuentas por pagar. Los ingresos son los de la ejecución de ingresos, igual.
- **Presupuesto no guarda la meta**. Si varias metas comparten indicador y fuente, lo de Presupuesto
  se reparte según lo que cada una tiene en el banco, y la fila lo dice ("Repartido entre metas").
- **Cumplimiento** = cantidad certificada / cantidad programada de la meta en la vigencia. Cuenta
  todos los proyectos y fuentes de la meta y no los certificados anulados. El sistema no registra lo
  entregado: es lo que se certificó, no una medición en campo.
- **Ejecución** = obligado / presupuesto definitivo.
- Estado: *Sin comprometer* (sin RP), *Pagado* (pagado todo el presupuesto) o *En ejecución*.
- Lo que está en Presupuesto y no en el banco sale en una fila sin meta, para que el total sea el de
  Presupuesto.

## Avisos

Son de toda la vigencia, no de lo filtrado: fuentes con más comprometido que recaudado, con recaudo y
sin gasto presupuestado, o con ingresos y gastos distintos; recursos que no están en el banco, y metas
sin cantidad programada. Comprometer más de lo recaudado no siempre es un error: el compromiso puede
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

Con la base local de 2026 (28 proyectos, 62 recursos, 24 fuentes): el presupuesto de inversión suma lo
mismo por meta que por fuente. La pantalla se revisó en el navegador con esos datos.
