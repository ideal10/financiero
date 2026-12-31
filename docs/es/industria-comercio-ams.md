# Industria y comercio desde AMS

AMS es dueño del impuesto de industria y comercio (ICA): registro, declaraciones,
correcciones, anulaciones y recibos de pago. Financiero conserva la contabilidad.
AMS contabiliza aquí con `api/ica-tax-posting.php`, que solo existe en la línea
`main` y usa el mismo token de entrada que los demás `api/`.

## Operaciones

| `operation` | Qué escribe |
|---|---|
| `accrual` | Comprobante tipo 3 (causación) de una declaración presentada |
| `adjustment` | Comprobante tipo 3 por la diferencia de una corrección frente a la versión que reemplaza |
| `void` | Reversión (tipo 2003, mismo número) del comprobante de `reverses_posting_key` |
| `receipt` | Recibo de caja ICA (`tesoreciboscaja` tipo 2, `id_recaudo` = número del recibo de AMS), comprobante tipo 5 y su presupuesto (`pptorecibocajappto`) |

Los valores llegan por concepto contable (`conceptoscontables_det`, módulo 4,
tipo C), con signo:

- Un concepto con cuenta débito y crédito causa un valor positivo débito/crédito
  y uno negativo al revés.
- Un concepto con una sola cuenta (retenciones P11, anticipos, descuentos) se
  cruza con la cuenta débito (por cobrar) del concepto 04: un valor negativo
  debita su cuenta y acredita esa cuenta por cobrar.
- El ajuste al peso (renglón 38) va entre la cuenta por cobrar del concepto 04 y
  `CUENTA_MILES`.
- El recibo acredita la cuenta débito de cada concepto y debita
  `debit_account` (el banco).

Estas reglas son una propuesta: un contador debe aprobar ejemplos resueltos
antes de salir a producción. No se repiten los errores del módulo anterior
(`P13B`, el signo de `P12`, renglones sin contabilizar, redondeo sin límite,
tipo 401 mal escrito).

## Garantías

- **Idempotente** por `posting_key` (tabla `ams_ica_tax_postings`, creada al
  primer uso): repetir una contabilización responde lo que se escribió.
- **Cuadra o no escribe:** las líneas más el ajuste al peso deben sumar `total`,
  y el comprobante debe cuadrar.
- **Periodos cerrados:** con `user_document`, la fecha debe estar abierta para
  ese usuario; sin él, para al menos un usuario activo.
- **422** cuando no se puede contabilizar, con el código del sobre del puente
  ([arquitectura.md](arquitectura.md#endpoints-json-para-ams-api)): campo
  faltante (`data.payload_invalid`), concepto sin cuentas
  (`config.accounts_missing`), totales que no cuadran
  (`data.amount_mismatch`), periodo cerrado (`data.period_closed`). Nada queda
  escrito. Una anulación responde `reversed` o `nothing_to_reverse`.

Código: `modules/Tesoreria/IndustriaComercio/ContabilizacionIca.php`. Pruebas:
`tests/Unit/Modules/Tesoreria/IndustriaComercio/IcaTaxPostingEndpointTest.php`.
