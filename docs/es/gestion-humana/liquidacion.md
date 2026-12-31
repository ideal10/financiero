# Pago de empleados y planilla (Gestión Humana)

Gestión Humana > Procesos > Nómina: el **pago** liquida una preliquidación (lo que recibe
y lo que se le descuenta a cada empleado) y la **planilla** une varios pagos para los
aportes de la entidad. Tablas `humnomina`, `humnomina_det`, `humnomina_det_desc` y
`humnomina_planilla_det`, con la misma forma de antes: las leen CDP, RP, egreso y exógena.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Pagos | `/gestion-humana/procesos/nomina/pagos/{buscar,crear,ver/{id}}` | `r`, `w` para guardar |
| Planilla | `/gestion-humana/procesos/nomina/planilla/{buscar,crear,ver/{id}}` | `r`, `w` para guardar |

## El pago

- **Crear.** Se escoge el tipo, **Nómina** o **Retroactivo** ([retroactivos.md](retroactivos.md)),
  y la preliquidación. Quien tuvo dos cargos en el mes lleva un renglón por cada uno, y cada
  contrato usa su presupuesto y sus aportes.
- **Corregir.** Se pueden escribir la salud, la pensión y el fondo, hasta que el pago tenga
  planilla o solicitud de CDP. Los descuentos y la retención vienen de sus pantallas.
- **Anular.** Libera la preliquidación, la retención y los descuentos. No se puede con planilla o
  solicitud activas, ni si la nómina ya tiene un retroactivo.
- **Buscar.** Por número, preliquidación, planilla, solicitud, persona, mes, tipo y neto. Los estados
  dicen el paso que falta: pendiente de solicitud de CDP, pendiente de aprobar, aprobado o anulado.
- **PDF y Excel.** Los mismos del reporte de nómina. Firma quien esté en Firmas pdf para la
  liquidación de nómina (`adm_firma` 21) en la fecha del pago. El Excel tiene dos hojas: cada pago
  con sus aportes, y una fila por persona.

Los botones **Norma** explican la base, la salud, la pensión, el fondo de solidaridad y el
redondeo; en la planilla, también los riesgos y los parafiscales.

## Cómo se calculan los aportes

Un solo cálculo (`CalculadoraAportes`) para el pago, la retención, los retroactivos y la
planilla.

- **Base.** El sueldo y las vacaciones, el salario por los días; lo demás, lo pagado.
- **Tope.** Salud, pensión y riesgos, hasta 25 salarios mínimos en el mes, contando las
  otras liquidaciones. Los parafiscales no tienen tope.
- **Fondo de solidaridad.** La tarifa sale de todo lo que el empleado cotizó a pensión en
  el mes, en todas sus liquidaciones. Se descuenta lo que falte después de lo ya cobrado,
  en el pago de mayor base.
- **Redondeo** (Decreto 1990 de 2016). Se suma el aporte completo, empleado y entidad, y se
  lleva una sola vez a la centena siguiente. La entidad paga lo que falta después de lo del
  empleado. La diferencia queda en el pago de mayor base, normalmente el sueldo.
- **Novedades.** Los días de vacaciones y de incapacidad se redondean aparte de los
  trabajados, porque son registros distintos de la planilla.
- **Días de vacaciones.** No descuentan nada en la nómina del mes: ya se descontó al pagar
  las vacaciones. En la planilla llevan el aporte completo y su parte del fondo.

En la planilla el mismo pago en dos liquidaciones se suma, también en su base. Lo del
empleado es lo que de verdad se le descontó en el pago, aunque se haya digitado; a quien
ascendió se le suma lo de sus dos sueldos. El pago de
las vacaciones (variable 40) no aparece: sus días están en la nómina del mes.

Un retroactivo tiene sus reglas en [retroactivos.md](retroactivos.md).

## Al guardar

- El servidor vuelve a calcular. De la pantalla solo toma los aportes que se pueden
  escribir: salud, pensión y fondo en el pago; los de la entidad en la planilla.
- Si la preliquidación o sus parámetros cambiaron mientras estaba abierta, no guarda y pide
  volver a escogerla. Tampoco si ya se liquidó o se anuló.
- No se edita una anulada, aprobada, en una solicitud de CDP o, si es un pago, en una planilla.
- Auditoría guarda los empleados, el total y cada valor digitado, con el calculado.

## Lo que se conserva

- Los días de vacaciones e incapacidad no aportan a riesgos.
- Los parafiscales del aprendiz van sobre el mes completo y al menos sobre el salario mínimo.
- Una variable que solo marca la parte de la entidad en pensión también le descuenta al
  empleado. En salud no.
- Un pago que no cotiza guarda su valor en `ibc`.

## Diferencias con el cálculo anterior

- El fondo comparaba cada pago con los 4 salarios mínimos, y no se cobraba a quien los
  superaba entre varios.
- Cada parte y cada renglón se redondeaban por separado: la entidad quedaba con 100 de más,
  que se corregían a mano.
- En la incapacidad, la entidad pagaba el aporte completo además de lo del empleado.
- No había tope.
- La planilla dejaba la base y lo descontado de la primera liquidación. A quien ascendió le contaba
  dos veces lo descontado en el primer sueldo y nada del segundo. Pasó en la planilla 135, de
  junio de 2026: la entidad quedó con $49.100 de más en salud y $49.100 en pensión. No se cambió.
- El segundo contrato del mes usaba la tarifa de riesgos y el presupuesto del primero.
- Se guardaban descuentos que nunca se restaron del neto. Ahora solo se guardan los que se restan.
- Buscar pedía el permiso de crear, y anular no dejaba detalle en Auditoría.
- El servidor guardaba los totales que mandaba el navegador.
- Lo ya liquidado no se recalcula.

## Dónde vive el código

- `modules/GestionHumana/Liquidacion/`: `PagosPreliquidacion` lee los pagos, `RetroactivoPreliquidacion`
  los deja en su diferencia y `CalculoLiquidacion` calcula. Los usan el pago, la retención y la planilla.
- `modules/GestionHumana/Pago/`: `PropuestaPago` (lo que se va a pagar), `PagoRecorder` (guarda,
  corrige, anula y audita), `PagoReader`, `PagoFinder` y `PagoSearch`, `PagoPdf` y los Excel.
- Pago: `app/Http/Controllers/GestionHumana/Procesos/Nomina/Pagos/` y
  `assets/js/GestionHumana/Procesos/Nomina/Pagos/`. POST `busqueda`, `excel`, `opciones`, `datos`,
  `calcular`, `guardar`, `anular`, `pdf` y `detalle` en `gestion-humana/procesos/nomina/pagos/`.
- Planilla, todavía en el estilo anterior: `…/Liquidacion/LiquidacionController.php`,
  `Vistas/GestionHumana/Procesos/Nomina/Liquidacion/planilla-*.php` y `liquidacion.js`.
- Norma del redondeo: migración `2026_12_30_000153_insert_hum_normas_redondeo`.
- Pruebas: `tests/Unit/Modules/GestionHumana/{Liquidacion,Pago}/` y `tests/Unit/Stylebook/PagosTest.php`.

## Cómo se comprobó

Con una copia de los datos de 2026 se recalcularon las liquidaciones de pago (2.077
renglones) y las 12 planillas aprobadas. Lo descontado al empleado solo cambió en 5
renglones: el fondo en cuatro liquidaciones de abril (dos anuladas) de un mismo empleado, y 100 pesos en otra. En la
planilla, la salud de la entidad coincide con lo pagado en 306 de 346 empleados y la
pensión en 300. Varias diferencias en riesgos vienen de tarifas que se cambian a mano
cada mes: la del contrato no es la que se paga.

Al pasar el pago al stylebook se calcularon las 117 preliquidaciones con el código anterior y con el
nuevo: iguales, salvo las diferencias de arriba. También los renglones de las 20 planillas. En el navegador, sobre una copia, se
creó, corrigió, llevó a planilla y anuló un pago con un ascenso, y se revisaron el PDF, el Excel, un
usuario de solo lectura y una pantalla de 390 px.
