# Constitución del cierre: cuentas por pagar y reservas de apropiación

Presupuesto > Procesos > Constitución cierre presupuestal. Al terminar la
vigencia, toma los saldos de los RP a 31 de diciembre y guarda el acta que
constituye las cuentas por pagar o las reservas. Las dos opciones existían en
el menú sin pantalla; no reemplazan ninguna página.

| Opción | Ruta (`presupuesto/procesos/constitucion-cierre/…`) | Qué constituye |
|---|---|---|
| Cuentas por pagar | `cuentas-por-pagar/crear`, `/buscar`, `/ver/{id}` | Obligaciones menos pagos |
| Reservas de apropiación | `reservas-apropiacion/crear`, `/buscar`, `/ver/{id}` | Compromisos menos obligaciones |

Los permisos son los de cada opción (`…/crear`): `r` consulta e imprime, `w`
constituye y `d` anula.

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Normas

| Norma | Qué dice | Cómo se aplica |
|---|---|---|
| Decreto 111 de 1996, art. 89 | Reserva: compromiso legalmente contraído, sin cumplir a 31 de diciembre, que desarrolla el objeto de la apropiación. Cuenta por pagar: obligación por bienes y servicios recibidos o por anticipos pactados | Las dos opciones; la orden de pago de anticipo se marca |
| Decreto 111 de 1996, art. 78 | Las reservas sobre el 2 % de funcionamiento o el 15 % de inversión reducen el presupuesto | Se muestra el porcentaje como referencia. No bloquea: la regla es del Presupuesto de la Nación, y la entidad sigue su propio estatuto |
| Ley 819 de 2003, art. 8 | Lo apropiado se debe poder ejecutar en la vigencia; por eso la reserva es excepcional | Cada reserva lleva su justificación |
| Decreto 1068 de 2015, art. 2.8.1.7.3.1 | Define los dos saldos con corte a 31 de diciembre | El cálculo |
| Art. 2.8.1.7.3.2 (Decreto 412 de 2018) | Se constituyen a más tardar el 20 de enero; lo no ejecutado a 31 de diciembre expira | Después de esa fecha se pide el motivo, que queda en el acta y en la auditoría |
| Art. 2.8.1.7.3.3 | Lo que no se ejecuta en su año fenece | Un saldo de reservas o de cuentas por pagar (vigencia del gasto 2, 3, 5 o 6) no se constituye otra vez: sale en "Fenecen" |
| Art. 2.8.1.7.3.4 | Si desaparece el compromiso o la obligación, se hace un acta | Fuera del alcance de esta pantalla |

El texto se consultó en resúmenes del Normograma de la Cancillería en
diciembre de 2026. El Decreto 1068 se escribió para la Nación; conviene que la
entidad confirme su estatuto antes del primer cierre.

## Qué hace

- **Constituir**: abre en la vigencia actual durante diciembre y en la anterior
  el resto del año. Antes del 31 de diciembre los saldos son una proyección:
  se consultan y se exportan, pero no se guardan. Las cuentas por pagar vienen
  elegidas; las reservas se eligen y se justifican, y una misma justificación
  se puede aplicar a todas las elegidas que no la tengan. El acto lleva tipo,
  número, fecha, concepto y las dos firmas (se proponen las de la última).
- **Buscar**: por vigencia, estado, y número del acto, concepto, RP o tercero.
- **Ver**: la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar
  (número, estado, fecha, vigencia y valor), el acto, los totales por clase de gasto y fuente, y los registros.
  **PDF** es el acta con las dos firmas; **Excel** trae todos los
  clasificadores del rubro. **Anular** pide el motivo y libera los saldos.

## Reglas

- Los saldos son los del [reporte de compromisos](consolidado-rp.md) del 1 de
  enero al 31 de diciembre: una fila por RP, rubro y CPC. Uno negativo no se
  constituye.
- Se constituye el saldo completo de cada fila. Para dejar una parte por
  fuera, primero se reversa el RP.
- Puede haber varias constituciones de una vigencia; cada saldo está en una
  sola activa. El número es propio de cada opción y vigencia.
- Al guardar se vuelven a leer los saldos: si cambiaron, no guarda.
- El detalle queda como estaba al constituir, aunque el RP cambie después.
- La vigencia puede estar bloqueada: se cierra en enero y no se toca su
  presupuesto.
- Un egreso que no se une a su RP (hoy, nóminas) deja ese RP por pagar aunque
  esté pagado. La pantalla avisa cuántos hay; se quitan de la selección.
- Crear y anular quedan en la auditoría con su detalle. Con más de 300
  registros, el detalle va por fuente.

## Lo que no hace

No adiciona el presupuesto siguiente ni hace comprobantes contables. Las
reservas se adicionan con un [acto administrativo](acto-administrativo.md) y una
[modificación](modificacion-presupuestal.md) con la vigencia del gasto 2, y
después Tesorería registra su recaudo en [Reservas](../tesoreria/reservas.md).
Las cuentas por pagar se pagan con el egreso de su orden, como hasta ahora.
Tampoco comprueba que haya caja en cada fuente.

## Dónde vive el código

- Dominio: `modules/Presupuesto/ConstitucionCierre/`. `SaldosCierreQuery` lee
  los saldos, `ConstitucionRecorder` constituye y anula, `TipoConstitucion`
  tiene lo que cambia entre las dos opciones.
- Controladores: `app/Http/Controllers/Presupuesto/Procesos/ConstitucionCierre/`
  (uno por opción, sobre `ConstitucionCierreController`).
- Vistas y JS: `Vistas/Presupuesto/Procesos/ConstitucionCierre/` y
  `assets/js/Presupuesto/Procesos/ConstitucionCierre/`.
- Tablas: `ccpet_cierre_constitucion` y `ccpet_cierre_constitucion_det`
  (migración `2026_12_22_000092`).
- Pruebas: `tests/Unit/Modules/Presupuesto/ConstitucionCierre/`.

## Endpoints

Bajo la ruta de cada opción: POST `saldos`, `guardar`, `busqueda`, `datos` y
`anular`; GET `pdf?id=` y `excel?id=` (una constitución) o `excel?vigencia=`
(los saldos pendientes).

## Cómo se verificó

Con los datos de una entidad, las reservas de 2025 dan $164,597,508.40, lo
mismo que se adicionó en 2026 con la vigencia del gasto 2; las de 2024 dan
$815,596,654 frente a $811,664,632 adicionados en 2025. Las pantallas, el PDF,
el Excel, guardar y anular se probaron en el navegador sobre una copia de la
base.
