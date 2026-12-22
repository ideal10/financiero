# Ejecución de ingresos por dependencia (Presupuesto)

Presupuesto > Reportes > Ejecución de ingresos: lo presupuestado y lo
recaudado de los ingresos entre dos fechas, agrupado por sección presupuestal
(base de la red) y dependencia, con sus gráficas, el pronóstico del SGP, el
Excel general, el detallado y el PDF.

| Pantalla | Antes | Ruta nueva |
|---|---|---|
| Ejecución de ingresos | `/presupuesto/reportes/ejecuciones/ingresos` (`EjecucionIngresosPttoController`) | la misma, `EjecucionIngresosDependenciaController` |

La URL, la opción del menú (`opciones.legacy.361`) y el permiso (`r` de la
misma opción) no cambian. "Ejecución de ingresos Ant" es
[otra pantalla](ejecucion-ingresos.md): sin dependencias, pero con CPC y
clasificadores.

## Qué hace

1. **Filtros**: fechas (del 1 de enero a hoy), secciones, dependencias,
   situación (CSF o SSF), vigencias del gasto, clasificadores y fuentes (las de
   la vigencia de la fecha inicial). En las listas, no elegir nada es "todos".
   Al abrir van elegidas la primera sección, su primera dependencia y la
   vigencia del gasto 1, como en la legacy.
   La URL acepta los mismos filtros; si trae las dos fechas, genera sola.
2. **Resumen**: definitivo con el inicial, recaudo y saldo por recaudar con
   su porcentaje, tiempo de respuesta y rubros en amarillo.
3. **Tabla**: el total general y, por sección y dependencia, su total, las
   cuentas mayores en negrilla y los rubros. Se puede buscar y ver solo los
   rubros o los que van en amarillo. Doble clic en un rubro abre el
   [auxiliar de ingresos](auxiliar-presupuestal.md); el botón Copiar, que sale al
   pasar por la fila, copia el rubro como se ve.
4. **Gráficas**: ejecución del periodo, recaudado y por recaudar, recaudo
   acumulado contra el definitivo, recaudo por mes, definitivo y recaudo de
   cada mes, adiciones y reducciones.
5. **Pronóstico SGP**: el recaudo esperado de las fuentes `1.2.4` hasta
   diciembre del año de la fecha final.
6. **Excel** pregunta si general (las columnas de la tabla y la fuente) o
   detallado (adiciones, reducciones y recaudo anteriores al rango, aparte).

## Reglas

- Un rubro es cuenta, fuente, dependencia, vigencia del gasto y medio de pago.
  Se escribe según la fila de ingresos de la [configuración de
  rubros](parametros-rubro.md); si no lleva la vigencia o el medio de pago, dos
  filas pueden mostrar el mismo código. Pasar el cursor sobre él muestra el
  completo.
- Definitivo = inicial + adiciones − reducciones. Saldo = definitivo −
  recaudo. El porcentaje va en puntos enteros y sin definitivo es 0.
- El periodo anterior va del 1 de enero del año de la fecha inicial al día
  antes de ella. El inicial va siempre en el rango.
- El recaudo suma las lecturas de la
  [ejecución de ingresos general](ejecucion-ingresos.md) más dos que solo suma
  esta pantalla (`MAS_RECAUDOS`):
  - retenciones de otros egresos (`tesopagotercerosvigant_retencionpago`), en
    las bases que tienen la tabla;
  - reversiones de rubros (`ccpet_reversion_rubros`), que restan.
- Las gráficas usan los mismos filtros y las mismas lecturas de la tabla.

### Peculiaridades que se conservan

- Un rubro sale si inicial + adición + reducción + recaudo, con lo anterior al
  rango, es mayor que cero. Por eso puede salir uno en ceros que solo se movió
  antes de la fecha inicial, o uno con solo una reducción.
- El definitivo, el saldo y el porcentaje no cuentan las adiciones ni las
  reducciones anteriores a la fecha inicial, ni siquiera en el detallado, que
  las muestra al lado. Para ver el definitivo del año, la fecha inicial debe
  ser el 1 de enero.
- Una fila va en amarillo si su definitivo, con lo anterior, es negativo.
- El pronóstico es una regresión lineal con el número del mes y si cierra
  trimestre. Pide cuatro meses, no da valores negativos y no usa el mes en
  curso para calcular. No cuenta las reservas.

### Diferencias deliberadas

- **Las reservas (`tesoreservas`) suman como recaudo**, como en la ejecución
  general. La legacy las leía sin su fuente y luego las descartaba por no
  tenerla.
- No se lee `pptoretencionpago` contra `tesopagotercerosvigant`: unía un egreso
  con un pago que solo tenía el mismo número. Esas retenciones ya suman como
  retenciones de egresos.
- Las gráficas leían `vw_ejecucion_ingresos`, que no coincide del todo con la
  tabla y no aplicaba los clasificadores.
- Un clasificador que guarda `cuenta-fuente` ya funciona; antes la tabla salía
  vacía.
- Un rubro cuya cuenta no está en el catálogo sale, sin nombre; antes se omitía.
- El rubro usa la configuración de ingresos; la legacy, la de funcionamiento.
- En el Excel detallado, el total general llevaba cruzadas las columnas
  "anterior" y "actual", y un saldo que no era el de su definitivo.
- No están las gráficas repetidas (dos de definitivo contra recaudo y dos de
  recaudo por mes). El PDF es nuevo.

## Código

| Qué | Dónde |
|---|---|
| Lógica | `modules/Presupuesto/EjecucionIngresosDependencia/` |
| Movimientos | `EjecucionIngresosQuery::movimientos()` |
| Filtros | `EjecucionGastosDependencia\FiltrosDependencia` |
| Controlador | `app/Http/Controllers/Presupuesto/Reportes/Ejecuciones/EjecucionIngresosDependenciaController.php` |
| Vista | `Vistas/Presupuesto/Reportes/Ejecuciones/ejecucion-ingresos-dependencia.php` |
| JS | `assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_ingresos_dependencia.js` y `graficas/ingresos.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/EjecucionIngresosDependencia/` |

Rutas bajo `presupuesto/reportes/ejecuciones/ingresos`: la pantalla, POST
`/opciones`, `/fuentes`, `/datos` y `/graficas`, y GET `/pdf` y
`/excel?tipo=general|detallado`. `ingresos-general-excel` ya no existe.

Se borraron el controlador, el modelo, las vistas y el JS `…IngresosPtto`, y
`EjecucionCuentasFiltro`, `EjecucionCuentasOrdenar`, `EjecucionCuentasReporte` y
`EjecucionCuentasUtiles`, que ya solo usaba esta pantalla.

## Paridad

Se comparó fila por fila con la legacy (22-12-2026) en seis consultas de 2023 a
2026: años completos, dos rangos parciales, una sola vigencia del gasto, y una
fuente con dependencia y medio de pago.

- Todo 2026: las 175 filas son iguales en valores, nombres y orden, igual que
  las gráficas y el pronóstico.
- Las demás: el definitivo y los movimientos son iguales. El recaudo cambia
  exactamente en lo registrado en `tesoreservas`: 1.057.774.627,35 en 2023,
  2.395.032.457,87 en 2024 y 906.764.436,35 en 2025.
