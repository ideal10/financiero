# Retención en la fuente de nómina

Gestión Humana > Procesos > Nómina > Retenciones. Calcula la retención en
la fuente de cada empleado de una preliquidación. El [pago](liquidacion.md) la descuenta.

## Qué hace

- **Crear**: se escoge una preliquidación activa, sin pago y sin retención, y salen sus
  personas con la base, la retención calculada y la que se va a descontar, que se puede
  escribir. "Usar la calculada" vuelve a la del sistema. "Se descuenta de" es el pago del
  que sale.
- **La cuenta**: el botón "Ver" de cada persona la muestra línea por línea, con su norma. Ahí
  se escogen el procedimiento, los dependientes, los intereses de vivienda y la medicina
  prepagada, y se calcula otra vez al cambiarlos.
- **Lo escogido la última vez**: al crear se propone lo de la última retención activa de esa
  persona en el mismo año, y se dice de cuál se tomó.
- **Ver**: se edita hasta que se haga el pago. Si después de guardarla cambió la
  preliquidación, dice qué cambió y propone los valores de hoy; se guardan solo al oprimir
  Guardar. La retención que era la calculada sigue al cálculo; la que se escribió se conserva.
  La pagada y la anulada se ven como se guardaron.
- **Anular y activar**: si no está en una liquidación. Para activarla, la preliquidación
  también debe estar activa, sin pago y sin otra retención.
- **Buscar**: por número, preliquidación, liquidación, persona, descripción, mes, valor, fecha
  y estado, con Excel. Los estados son Pendiente de pago, En liquidación y Anulada.

## Cómo se calcula

| Paso | Regla | Norma |
|---|---|---|
| Pagos del mes | Todo lo que se le paga en el mes, también en otras liquidaciones activas. No entran las cesantías, sus intereses ni los viáticos (variables 27, 52 y 17). Las mesadas (49) pagan solo sobre lo que pase de 1.000 UVT. | E. T. 206; Decreto 1625 de 2016, 1.2.4.1.6, 1.2.4.1.11 y 1.2.1.11.2 |
| Aportes | Se restan salud, pensión y fondo de solidaridad del empleado. | Decreto 1625, 1.2.4.1.6 |
| Deducciones | Dependientes: 10 % de lo recibido, hasta 32 UVT. Vivienda: hasta 100 UVT. Medicina prepagada: hasta 16 UVT. Al mes. | E. T. 387 |
| Parte exenta | 25 % de lo que queda, hasta 790 UVT **en el año**. | E. T. 206, num. 10 |
| Tope | Deducciones y parte exenta: hasta el 40 % del ingreso neto y 1.340 UVT **en el año**. | E. T. 388; Decreto 1625, 1.2.4.1.6, par. 3 |
| Procedimiento 1 | La base se busca en la tabla. La prima de Navidad (15) se busca aparte. | E. T. 383 y 385 |
| Procedimiento 2 | La base por un porcentaje fijo, calculado en junio y en diciembre con los doce meses anteriores divididos por 13. Con menos de doce meses, por los que lleve. | E. T. 386 |
| Por descontar | Se resta lo ya retenido en el mes, y se redondea al peso. Nunca es negativo ni mayor que lo que recibe en esta preliquidación. | |

- La UVT es la de Variables generales del año de la preliquidación. El porcentaje
  fijo usa la del año en que se calcula.
- La parte exenta ya usada en el año se toma de las nóminas liquidadas de los
  meses anteriores, **sin** las deducciones que el empleado haya tenido en ellas.
- Si el mes tiene varios pagos, la retención del mes queda completa solo cuando
  las otras liquidaciones ya existen: conviene liquidar esta de última.
- El procedimiento 2 necesita en el sistema todos los meses que pide. Si faltan,
  avisa y calcula con el 1. Quien entró después del último cálculo usa el
  porcentaje que da el mismo mes.
- Los aportes voluntarios y las cuentas AFC no se calculan: se ajusta la
  retención a mano.

## Diferencias con la versión anterior

De la pantalla en el stylebook:

- Anular y activar pide el permiso de cambiar estado; antes, el de editar.
- Se podía activar la de una preliquidación ya liquidada o anulada.
- Antes no se proponía lo escogido en el mes anterior ni se avisaba que la nómina cambió.
- Quien tiene dos renglones de sueldo en el mes, por un cambio de cargo, tenía la retención y
  los descuentos **dos veces** en el pago. Ahora, una sola, del renglón mayor
  (`RenglonDescuento`).

Del cálculo:

- Usaba siempre un porcentaje fijo recalculado en el momento. Ahora se escoge el
  procedimiento, y por defecto es el 1.
- Restaba libranzas y embargos, y restaba dos veces las deducciones.
- Contaba otra vez los días de vacaciones ya pagados y se detenía con "Division
  by zero" si el empleado no tenía historial.
- Guardaba los valores del navegador. Ahora el servidor vuelve a calcular; si lo
  que vio el usuario ya no es igual, no guarda y pide revisar.
- Dejaba dos retenciones activas para una preliquidación, y se descontaban las dos.
- Editar pide permiso de edición, y la auditoría tiene detalle: lo calculado, lo
  escrito y, al editar, el antes y el después.
- Desde la número 100, el número se habría guardado cortado (`cc` de 2 a 11).

Las nóminas ya liquidadas no cambian.

## Dónde está el código

- `modules/GestionHumana/Retencion/`: `CalculadoraRetencion` (la tabla y los topes),
  `LiquidadorRetencion` (junta los pagos y arma los pasos), `PagosRepository`,
  `SemestreRetencion`, `RetencionReader` (lo guardado y lo que se propone),
  `RetencionActual` (lo de hoy frente a lo guardado), `RetencionRecorder` (guarda y audita) y
  `RetencionFinder`, `RetencionSearch` y `RetencionesSpreadsheet` (Buscar y su Excel).
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Retenciones/RetencionesController.php`:
  POST `busqueda`, `excel`, `opciones`, `datos`, `calcular`, `guardar` y `estado` en
  `gestion-humana/procesos/nomina/retenciones/`. Los pagos los arma el mismo cálculo de Pago
  de empleados (`PagosPreliquidacion` y `CalculoLiquidacion`).
- `assets/js/GestionHumana/Procesos/Nomina/Retenciones/`: `buscar`, `crear`, `ver`, y
  `formulario` y `retencion`, que comparten las dos últimas.
- Tablas `hum_retencionesfun_cab` y `hum_retencionesfun`; migraciones `…000155` y
  `…000156` (normas). `PagosPreliquidacion` lee las activas al liquidar.

## Cómo se verificó

Pruebas en `tests/Unit/Modules/GestionHumana/Retencion/` y `Liquidacion/RenglonDescuentoTest`.
En una copia de la base: crear, editar, un valor mayor que el pago, un cambio de la
preliquidación mientras se editaba, anular, activar, una pagada, el Excel, un usuario de solo
lectura y 390 px. El arreglo del doble descuento da igual en los 673 pagos guardados.
Falta que contabilidad compare tres casos calculados a mano.
