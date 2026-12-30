# Pago de empleados y planilla (Gestión Humana)

Gestión Humana > Procesos > Nómina: el **pago** liquida una preliquidación (lo que recibe
y lo que se le descuenta a cada empleado) y la **planilla** une varios pagos para los
aportes de la entidad. Tablas `humnomina`, `humnomina_det`, `humnomina_det_desc` y
`humnomina_planilla_det`, con la misma forma de antes: las leen CDP, RP, egreso y exógena.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Pagos | `/gestion-humana/procesos/nomina/pagos/{buscar,crear,ver/{id}}` | `r`, `w` para guardar |
| Planilla | `/gestion-humana/procesos/nomina/planilla/{buscar,crear,ver/{id}}` | `r`, `w` para guardar |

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
empleado es lo que de verdad se le descontó en el pago, aunque se haya digitado. El pago de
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
- La planilla dejaba la base y lo descontado de la primera liquidación.
- El servidor guardaba los totales que mandaba el navegador.
- Lo ya liquidado no se recalcula.

## Dónde vive el código

- `modules/GestionHumana/Liquidacion/`. `Modelos/…/Liquidacion/CalculosNovedadModel.php`
  arma los renglones y llama al cálculo.
- Controlador: `app/Http/Controllers/GestionHumana/Procesos/Nomina/Liquidacion/LiquidacionController.php`.
- Vistas: `Vistas/GestionHumana/Procesos/Nomina/Liquidacion/`. JS:
  `assets/js/GestionHumana/Procesos/Nomina/liquidacion.js`.
- Norma del redondeo: migración `2026_12_30_000153_insert_hum_normas_redondeo`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Liquidacion/`.

## Cómo se comprobó

Con una copia de los datos de 2026 se recalcularon las liquidaciones de pago (2.077
renglones) y las 12 planillas aprobadas. Lo descontado al empleado solo cambió en 5
renglones: el fondo en cuatro liquidaciones de abril (dos anuladas) de un mismo empleado, y 100 pesos en otra. En la
planilla, la salud de la entidad coincide con lo pagado en 306 de 346 empleados y la
pensión en 300. Varias diferencias en riesgos vienen de tarifas que se cambian a mano
cada mes: la del contrato no es la que se paga.
