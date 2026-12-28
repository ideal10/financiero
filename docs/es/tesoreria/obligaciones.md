# Obligaciones

Tesorería › Pago › Obligaciones. Reconoce lo que se debe por un registro
presupuestal (RP): guarda la obligación (`tesoordenpago`, movimiento 201), sus
rubros, sus retenciones y los pagos anteriores que amortiza, descuenta el saldo
del RP y escribe su comprobante contable (tipo 11, con el número de la
obligación). Después se paga con un [egreso](egresos.md).

Reemplaza las vistas `obligaciones-{crear,buscar,ver,pdf}.php`, el controlador
`Pagos/Obligaciones/ObligacionesController.php`, el modelo `ObligacionesModel` con
sus cuatro traits, `HelperPresupuesto::getSaldoRp()` y las ventanas `modalRp` y
`modalCuentasContables`, que se eliminaron porque nada más los usaba.

Ver también [retenciones-pago.md](retenciones-pago.md) y
[comprobantes](../contabilidad/comprobantes.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/obligaciones/crear` (`?rp=N` abre con ese RP) | `w` |
| Buscar | `tesoreria/pagos/obligaciones/buscar` | `r` |
| Ver | `tesoreria/pagos/obligaciones/ver/{numero}` | `r` (editar: `u`; anular: `d`) |

El menú abre Crear; quien solo puede consultar pasa a Buscar. El permiso es el de
la opción `tesoreria/pagos/obligaciones/crear` (antes `…/buscar`; mientras una
base no haya sincronizado el menú, el controlador usa la clave vieja).

- **Crear**: el RP se busca por número, CDP, contrato, tercero u objeto, entre los
  de la vigencia de la fecha que tienen destino de compra y saldo. Trae el
  tercero, el concepto, los rubros con todo su saldo y las retenciones del
  destino. Se hace en cuatro pasos, uno a la vista:
  1. **Compromiso**: fecha y RP; al elegirlo aparecen el tercero, el concepto y si
     es anticipo o comisión.
  2. **Valor**: cuánto se obliga de cada rubro y el IVA. Las cuentas solo se
     muestran si hay varias parejas, si faltan o si el rubro no se contabiliza. El
     pago de vigencia anterior y la amortización están plegados.
  3. **Retenciones**: las que sugiere la radicación del destino de compra. Se
     pueden "Ajustar" (base o valor a mano), quitar o agregar otras, y cada una
     dice su origen: Sugerida, Sugerida ajustada, Agregada o No se aplica (una
     sugerida que se quitó, que sigue a la vista para volver a aplicarla). Arriba y
     en Revisar se cuenta en qué se aparta de lo sugerido, y "Volver a las
     sugeridas" lo deshace. Al editar se compara con el destino actual.
  4. **Revisar y guardar**: los datos, los avisos y el comprobante que quedará.

  Abajo siguen a la vista el valor, las retenciones, el neto y lo que le queda al
  RP, que calcula el servidor mientras se escribe. "Siguiente" y los pasos de
  arriba solo avanzan si lo anterior está completo, y dicen qué falta; volver
  siempre se puede. El botón Guardar de la barra lleva primero a lo que falta o a
  revisar.
- **Avisos que no impiden guardar**: [embargos](notificacion-embargo.md) activos del tercero,
  comisiones suyas por legalizar y retenciones sin porcentaje ni valor.
- **Buscar**: la búsqueda compartida, con RP, egreso y clase (anticipos,
  comisiones, sin situación de fondos). El valor encuentra también el neto.
- **Ver**: los mismos pasos, abiertos en Revisar, si está pendiente de pago y nada depende de ella;
  si no, la ficha de solo consulta con el motivo. El RP no se cambia.
- **PDF**: el de la orden de pago (`OrdenPagoPdf`), con marca de agua si está
  anulada o reversada. Las retenciones salen con su código, no con el número
  interno.

## Reglas

| Regla | Dónde |
|---|---|
| Saldo de un rubro = lo registrado − las reversiones del RP (401 y 402) − sus obligaciones pendientes y pagadas. Las líneas del RP con el mismo rubro se gastan en orden | `RpObligableQuery::balances()` |
| No se obligan los RP de nómina ni los que no tienen destino de compra | `RpObligable::refusal()` |
| Las cuentas son las del destino de compra; si el rubro tiene varias parejas, se escoge una. Si el destino no guardó el detalle sectorial que tiene el RP, se busca sin él | `RpObligableQuery` |
| Un rubro marcado en el destino para no contabilizarse se guarda sin líneas contables | `ObligacionAsiento::posted()` |
| Tercero propuesto: el cesionario del contrato (por contrato, CDP y vigencia) o el del RP | `RpObligableQuery` |
| Base = valor − IVA + lo amortizado + el pago de vigencia anterior. Una retención sobre el IVA usa el IVA | `ObligacionRecorder::settle()` |
| Retención = base × porcentaje, en pesos (o en miles, `configbasica.redondeo_miles`), salvo que se escriba la base o el valor | `RetencionAplicada` |
| Las retenciones se contabilizan aquí si `tesoparametros.conta_pago` = 1; si no, al pagar | `ObligacionRecorder` |
| Un anticipo solo amortiza anticipos, y ninguno más de lo que le queda | `ObligacionRecorder` |
| El IVA se debe escribir, aunque sea 0: el campo empieza vacío, la pantalla avisa y el servidor no guarda sin él. Así quien obliga responde por decir que no lleva | `NuevaObligacion::fromInput()` |
| Los rubros CSF y SSF van en obligaciones distintas | `ObligacionRecorder` |
| La fecha no es anterior a la del RP y, con `configbasica.restriccion_fechas`, sigue el orden de los números | `OrdenCronologico::obligaciones()` |
| Se puede pagar en varios egresos: mientras le falte, sale como "Pago parcial" con lo que falta, aunque en la tabla siga en `S` | `ObligacionDetail`, [`PagosSql`](egresos.md#tablas-nuevas-y-reportes) |
| No se cambia ni anula si tiene egreso, legalización o devolución de comisión, si otra la amortiza, si sus retenciones ya se pagaron a terceros, si está en una conciliación cerrada o si su fecha está cerrada | `ObligacionRecorder::lockReason()` |

**Firmas del PDF**: siguen saliendo de `pptofirmas` (documento 8), como antes.
Pasarlas a "Firmas pdf" cambia quién firma y hay que decidirlo aparte.

**Auditoría** (función "Obligacion"): al crear, los datos, los rubros, las
retenciones y el comprobante; al editar, solo lo que cambió, antes → después; al
anular, el cambio de estado.

## Dónde vive el código

- Dominio: `modules/Tesoreria/Obligacion/`.
- PDF: `modules/Tesoreria/OrdenPago/`.
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/ObligacionesController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/Obligaciones/`.
- Vue: `assets/js/Tesoreria/Pagos/obligaciones.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Obligacion/`.

## Endpoints

Todos bajo `tesoreria/pagos/obligaciones/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `rps` | `fecha`, `texto` | los RP con saldo de esa vigencia (hasta 100) y cuántos son |
| `rp` | `fecha`, `rp` | el RP con rubros, saldos, cuentas, retenciones y obligaciones anteriores |
| `terceros` | `keyword`, `person` | terceros |
| `cuentas` | `texto` | cuentas auxiliares, para el IVA descontable |
| `previsualizar` | lo de `guardar` y, al editar, `obligacion` | base, retenciones, neto, comprobante, periodo, avisos y error |
| `guardar` | `fecha`, `rp`, `tercero`, `concepto`, `iva`, `cuenta_iva`, `pago_anterior`, `anticipo`, `comision`, `rubros` (JSON de `linea`, `valor`, `debito`, `credito`), `retenciones` (`id`, `base`, `valor`; vacíos = calculados), `pagos` (`orden`, `valor`) | `consecutivo` |
| `actualizar` | `obligacion` y lo de `guardar` | mensaje |
| `anular` | `obligacion` | mensaje |
| `busqueda` | `numero`, `texto`, `valor`, `rp`, `egreso`, `clase`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, totales por estado, páginas |
| `excel` | los filtros de la última búsqueda | `obligaciones.xlsx` |
| `datos` | `obligacion` | la obligación, su RP y sus vecinas |
| `pdf` | `obligacion` | el PDF |

## Enlaces viejos

`ver/{numero}` no cambia: lo abren los auxiliares de ingresos de presupuesto y el
informe de contratos. La pantalla anterior `teso-egreso-ccpet` ("Obligaciones
CCPET") no se tocó: es la única que **reversa** una obligación (movimiento 401).
Las tablas no cambian.

## Equivalencia y diferencias

Con `ObligacionRecorder::settle()` se recalculó cada obligación pendiente o pagada
de 2025 y 2026 de la base `financiero` y se comparó el total por cuenta con su
comprobante:

- **2026**: 1.151 de 1.154 iguales y las otras 3 difieren en 5 pesos o menos.
- **2025**: 1.179 de 1.389 iguales. De las demás, 5 difieren en 5 pesos o menos;
  197, de comienzos de año, solo en el reconocimiento del ICA y una en la cuenta de
  ingreso, porque la parametrización de esas retenciones cambió después; 2 usan una
  retención que hoy está mal parametrizada; y en 5 el rubro del RP cambió después.

Se conserva, con su prueba: las cuentas y la retención que ya tenía una obligación
se respetan al editarla aunque hayan salido del destino o estén inactivas, y una
retención puede guardarse en cero.

Cambió a propósito al reescribirla (diciembre de 2026):

**Seguridad**

- El servidor confiaba en el navegador para las cuentas, el saldo, la base, el
  porcentaje, los códigos del rubro y el medio de pago, y aceptaba retenciones
  negativas. Ahora solo recibe lo que se escoge y lee lo demás.
- La ventana de RP y el centro de costo armaban SQL con texto de la petición.
- Editar y anular piden sus propios permisos.

**Saldo del RP**

- Se comparaba con los datos en otro orden y sin el detalle sectorial: un rubro
  con detalle sectorial se podía obligar de más.
- Se revisaba fuera de la transacción, y el número se tomaba sin bloqueo: dos
  personas podían obligar el mismo saldo. Ahora la segunda espera.
- Se descontaba de todas las líneas del RP con la misma cuenta. En 2026, 41 de 594
  RP tenían mal el saldo guardado y 341 de 897 rubros también. Al guardar, cambiar
  o anular se vuelve a calcular el del RP; los que no se toquen siguen mal hasta
  que se corrijan aparte.

**Contabilidad**

- El IVA descontable se sumaba al rubro completo e inflaba la cuenta por pagar.
  Ahora sale del gasto. No había casos reales.
- Se respeta la marca de no contabilizar del destino de compra.
- Los rubros guardan también el tipo de gasto, la divipola, el área, el CHIP y el
  detalle sectorial del RP.

**Controles**

- Se revisa la fecha guardada y la nueva, y los documentos que dependen de ella;
  antes se podía cambiar una con retenciones pagadas, amortizada o legalizada.
- La fecha no puede ser anterior a la del RP (hay 3 obligaciones así).
- Los RP son los de la vigencia de la fecha, no siempre los del año actual.
- Buscar mostraba solo las de terceros que existen; ahora salen todas.

Se probó en el navegador con el controlador y datos reales, en solo lectura.
Falta guardar, editar y anular una obligación en la aplicación.
