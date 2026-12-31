# Preliquidación

Gestión Humana > Procesos > Nómina > Preliquidación: lo que gana cada persona en un mes. De
aquí salen las [retenciones](retencion.md), el [pago](liquidacion.md) y la planilla. Las
prestaciones y la liquidación de retiro tienen [su guía](prestaciones.md).

## Las pantallas

- **Buscar**: número exacto, liquidación exacta, texto (descripción, nombre o documento), pago, mes,
  valor exacto y fecha. Los números exactos y el texto no miran las fechas. Estados: *Pendiente de
  pago*, *En liquidación* y *Anulada*. Exporta a Excel.
- **Crear**: el mes, la fecha y la descripción. **Agregar pagos** abre una ventana para escoger qué
  se paga y a quién, primero los que trabajaron en el mes.
- **Ver**: la misma pantalla. Se cambia mientras no esté en una liquidación. Una liquidada, una
  anulada o la de quien solo consulta se ve como se guardó.

Los pagos están en tres pestañas: **Sueldo y auxilios**, **Horas extras** y **Otros pagos**.
En cada pago se escoge para qué aportes cuenta.

## Sueldo y auxilios

Los días salen del [contrato](contratos.md) y se pueden cambiar a mano. Si se pagan otros, lo avisa.

| Qué pasó en el mes | Qué propone |
|---|---|
| Nada | 30 días, o los del periodo de pago |
| Ingresó o se retiró | Los días desde el ingreso o hasta el retiro |
| **Ascenso o traslado** | Un renglón por cargo, con sus días y su salario |
| **Encargo, con la diferencia** | Lo mismo: los días del encargo, con ese salario |
| **Encargo, sin la diferencia** | Un renglón, con el salario de su cargo |
| Vacaciones o incapacidad | Resta sus días al cargo que tenía en esas fechas |
| Dos contratos en el mismo mes | Un renglón por contrato |

- Los meses son de 30 días: con un ascenso el 22 de junio, son 21 días de un cargo y 9 del otro.
- **Auxilio de transporte y subsidio de alimentación**: por los días trabajados de cada renglón, si su salario
  no pasa los topes del año. Un pensionado no los recibe.
- Los días de una persona no pueden sumar más que los de su periodo.
- El salario es el del cargo en el año que se paga ([nivel salarial](nivel-salarial.md)).
- Una **renovación** cuenta desde su fecha, no desde que se guarda.
- Un retirado sale durante un año. Un terminado sin fecha de retiro no sale hasta escribirla.
- Si alguien ya tiene sueldo de ese mes en otra preliquidación, lo avisa y deja guardar.
- Si no se dijo si un encargo paga la diferencia, propone el salario del encargo y lo avisa.

La diferencia de un encargo solo se paga si el titular no recibe ese salario (Ley 344 de 1996,
art. 18). La entidad lo responde al [cambiar de cargo](contratos.md#cambiar-de-cargo).

## Horas extras y recargos

El valor de la hora es el salario entre las [horas mensuales](variables-generales.md#las-horas-mensuales) de la
preliquidación, redondeado al peso. Cada clase se multiplica por su factor y se redondea.

| Clase | Factor | Norma |
|---|---|---|
| Extra diurna | 1,25 | Decreto 1042 de 1978, art. 36 |
| Extra nocturna | 1,75 | Decreto 1042 de 1978, art. 37 |
| Extra dominical o festiva diurna | 2,00 | Sin confirmar |
| Extra dominical o festiva nocturna | 2,50 | Sin confirmar |
| Recargo nocturno | 0,35 | Decreto 1042 de 1978, arts. 34 y 35 |
| Recargo dominical o festivo diurno | 2,00 | Decreto 1042 de 1978, art. 39 |
| Recargo dominical o festivo nocturno | 2,35 | Decreto 1042 de 1978, arts. 34 y 39 |

- La hora ordinaria de la noche ya está en el sueldo: solo se suma el recargo. El domingo
  trabajado se paga doble **además** del sueldo.
- Los factores de las extras de domingo son los que ya tenía el sistema: no se encontró
  una norma de empleados públicos que los fije.
- Quien cambió de cargo en el mes tiene dos salarios: se escoge con cuál se pagan.
- Las horas son números enteros.
- La pantalla no revisa el tope de 50 horas al mes ni si el nivel del empleo tiene derecho:
  la norma y sus excepciones están en el botón **Norma**.
- Una guardada con los recargos anteriores (nocturno 1,35 y dominicales 1,75 y 2,10) conserva sus
  totales hasta que se vuelva a guardar.

## Si algo cambia después de guardar

Al abrir una sin pagar, y al volver a su pestaña del navegador, se vuelve a calcular con los
contratos y las novedades de hoy. Si el resultado es otro, dice de quién, cuánto y por qué, y
hay que presionar **Guardar**.

- Los días escritos a mano se conservan, salvo que la persona haya cambiado de cargo.
- Una prestación cambia si tenía el valor calculado. La que tiene motivo no se toca.
- Si faltan las variables generales de ese año, se ve como se guardó y dice por qué no se calcula.

## Guardar, anular y eliminar

- El servidor calcula todos los valores; no usa los del navegador. Se guarda completo o no se guarda.
- **Anular y activar**: si no está en una liquidación ni tiene una retención activa.
- **Eliminar**: si no está en una liquidación ni ha tenido retención. Las demás conservan su número.
- Todo deja el detalle en Auditoría.

## Diferencias con la versión anterior

- Un cambio de cargo pagaba todo el mes con el salario del último. Había que partirlo a mano.
- Los días del ingreso y del retiro se escribían a mano.
- Eliminar una **renumeraba** todas las demás, y sus pagos y retenciones podían quedar con otra.
- Se guardaba por partes: un error dejaba la preliquidación incompleta.
- Los totales eran los que enviaba el navegador, menos los de horas extras.
- Había que presionar **Preparar** al cambiar el mes. Ahora se calcula solo.
- Crear y Ver eran dos pantallas distintas con las mismas reglas.

## Dónde vive el código

- `modules/GestionHumana/Contrato/`: `NominaDelMes` (los contratos de un mes), `MesContrato`,
  `TramoNomina` (los días con un cargo) y `CargosContrato` (qué cargo se paga cada día).
- `modules/GestionHumana/Preliquidacion/`: `CalculoPreliquidacion` (las reglas),
  `PreliquidacionForm` (lo que se envía), `PreliquidacionRecorder` (guarda, anula y elimina),
  `PreliquidacionReader` (lo guardado y lo que cambió), `PreliquidacionSearch`, `PreliquidacionFinder` y
  `PreliquidacionesSpreadsheet` (Buscar y su Excel), `TipoHora`, `PagoHoras` y `HorasPreliquidacion`.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Preliquidacion/PreliquidacionController.php`: `POST
  gestion-humana/procesos/nomina/preliquidacion/{busqueda,excel,opciones,contratos,datos,calcular,guardar,estado,eliminar}`.
- `assets/js/GestionHumana/Procesos/Nomina/Preliquidacion/`.
- `hum_novedadespagos.cargo_id`, el cargo de cada renglón, y `hum_contratos_cargos.paga_diferencia`:
  migración `2026_12_31_000183_add_cargo_preliquidacion`. Los renglones anteriores no tienen cargo.
- Pruebas: `tests/Unit/Modules/GestionHumana/{Contrato,Preliquidacion}/` y
  `tests/Unit/Stylebook/PreliquidacionTest.php`.

## Cómo se verificó

Se volvieron a calcular los sueldos de 2026 en una copia de los datos. De 359 renglones, 256
dieron igual. Los demás tienen explicación: sueldos de enero a marzo pagados antes del aumento, días
escritos a mano de terminados sin fecha de retiro, dos ingresos de enero pagados por el mes completo,
novedades corregidas después y dos preliquidaciones de prueba.

El ascenso de junio de 2026, que se hizo con dos contratos y se partió a mano, dio los mismos valores: 21 días
con un cargo y 9 con el otro. Con *Cambiar de cargo* en un solo contrato da lo mismo. Pago de
empleados recibió los dos renglones.

Las tres pantallas se revisaron en el navegador, también con un usuario de solo consulta y a 390 px.
