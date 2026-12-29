# Tablero de proyectos (Reportes)

Planeación > Reportes > Gráficos > Tablero de proyectos: el avance de los proyectos y lo proyectado
frente a lo ejecutado, en gráficas. Reúne lo de [Seguimiento PDT](seguimiento-pdt.md),
[Seguimiento PDT por fuentes](seguimiento-pdt-fuentes.md) y
[Radiografía de proyectos](radiografia-proyecto.md). Solo consulta: no cambia ningún dato.

| Acción | Ruta | Permiso |
|---|---|---|
| Pantalla | `GET /planeacion/reportes/graficos/tablero` | `r` |
| Datos | `POST …/tablero/datos` y `…/tablero/meses` | `r` |
| PDF | `GET …/tablero/pdf`, con los filtros y el `grupo` | `r` |

Es una opción nueva (`opciones.tablero_proyectos`): el menú se actualiza al iniciar sesión, y hay que
darle el permiso a cada rol.

## Qué muestra

Los filtros son los de Seguimiento PDT, sin el rango ni los recursos.

| Pestaña | Gráfica | Qué responde |
|---|---|---|
| Resumen | Avance físico de la vigencia y del cuatrienio | Cuánto se ha cumplido del plan |
| | Metas por rango de avance | Cuántas metas van bien y cuántas mal |
| | Del presupuesto al pago | Cuánto del presupuesto llegó a cada paso |
| | Presupuesto y ejecución de cada mes | Cómo se ha cerrado el desvío en el año |
| Avance físico | Avance por línea, sector o dependencia | Quién avanza, en la vigencia y en el cuatrienio |
| | Metas por rango en cada grupo | Dónde se concentran las metas críticas |
| | Avance de cada vigencia del plan | Cada año frente a su programación |
| Ejecución | Proyectado y ejecutado | Comprometido, obligado y pagado, en porcentaje del presupuesto |
| | Desvío | Dónde falta más por obligar |
| | Presupuesto y obligado por tipo de fuente | Qué plata se ejecuta y cuál no |
| Proyectos | Tamaño y avance | Qué proyectos grandes no avanzan |
| | Estado de los proyectos | En cuántos cuadra Planeación con Presupuesto |
| | Avance físico y financiero | En qué proyectos la plata y las metas van a distinto paso |
| | Tabla de proyectos | Las cifras de cada uno, con el enlace a su radiografía |

**Ver tabla** muestra los valores completos de cada gráfica. La de avance físico y financiero trae 15
proyectos; su tabla, todos. Los enlaces a la radiografía solo salen si el usuario puede abrirla.

El PDF dibuja las gráficas en el servidor con los mismos datos, agrupadas como en la pantalla. En lugar
de la nube de tamaño y avance y de las barras de cada proyecto lleva la tabla de proyectos, con su
diferencia. Es un reporte de consulta, no un documento de Firmas pdf: no lleva firmas.

## Reglas

- **No calcula nada propio.** Agrupa las metas de Seguimiento PDT, así que con los mismos filtros los
  totales son iguales. Lo que está en Presupuesto o certificado y no está en ninguna meta no entra: el
  aviso dice cuánto es, por fuente.
- **Lo ejecutado es lo obligado.** Desvío = presupuesto menos obligado.
- **El avance físico** es lo certificado de lo programado. El de un proyecto es el promedio de sus metas
  programadas, y ninguna cuenta más del 100 %. Una meta de varios proyectos cuenta en cada uno con el
  avance de toda la meta, y la tabla la marca como compartida; la plata sí es solo la de cada proyecto.
- **La diferencia** de un proyecto es el avance físico menos lo ejecutado, en puntos porcentuales.
  Negativa: la plata va adelante de lo certificado.
- Una vigencia sin programación dice "Sin programación", y una que no ha empezado, "Posterior a la fecha
  de corte": ninguna es un 0 %.
- **El estado** de un proyecto es el de su radiografía, de toda la vigencia y no de la fecha de corte.
  En el cuatrienio no sale.
- **Los meses** son el mismo seguimiento con la fecha de corte al final de cada mes. No salen en el
  cuatrienio. No hay línea de lo que debería llevarse: Planeación no programa por mes.

## Código

- `modules/Planeacion/TableroProyectos/`: `TableroProyectos` (los datos y el color de cada rango),
  `ProyectoTablero`, `TableroProyectosQuery` (lee con `SeguimientoPdtQuery` y `RadiografiaQuery`) y
  `TableroProyectosPdf`.
- `app/Http/Controllers/Planeacion/Reportes/TableroProyectosController.php`,
  `Vistas/Planeacion/Reportes/Graficos/tablero.php` y `assets/js/Planeacion/Reportes/Graficos/`
  (`tablero.js` y `configuraciones.js`, una función por gráfica).
- Usa los componentes y los estilos del
  [tablero presupuestal](../presupuesto/tablero-presupuestal.md), y los filtros de los dos seguimientos.

## Cómo se verificó

Con la base local de 2026 al 29 de diciembre (39 proyectos, 157 metas): presupuesto $24.027.711.348,00,
obligado $16.798.045.823,98, desvío $7.229.665.524,02, avance físico 62,01 % y del cuatrienio 56,01 %, los
de Seguimiento PDT. También al 30 de junio, en el cuatrienio y con un sector. Los grupos, los tipos de
fuente, los proyectos y el último mes suman el mismo total.
