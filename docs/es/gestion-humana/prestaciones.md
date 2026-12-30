# Prestaciones: bonificación por servicios, primas, vacaciones, cesantías y retiro

Gestión Humana > Procesos > Nómina > Preliquidación, pestaña **Otros pagos**, variables
**07** (bonificación por servicios prestados), **06** (prima de servicio), **15** (prima de
Navidad), **40** (vacaciones), **41** (indemnización por vacaciones), **16** (prima de vacaciones), **42**
(bonificación de recreación), **27** (cesantías) y **52** (intereses de las cesantías). Antes se escribía el valor; ahora el sistema lo calcula, muestra
la cuenta y su norma, y deja cambiarlo con un motivo.

## A quién se le calcula

Depende del [tipo de vinculación](contratos.md) del contrato:

| Vinculación | Qué hace |
|---|---|
| Empleado público, elección popular | Calcula |
| Trabajador oficial | No calcula: depende de su contrato y de la convención |
| Pensionado, aprendiz | No calcula: la norma es para empleados públicos |
| Por definir | No calcula hasta que se clasifique |

Si no calcula, el valor se escribe a mano, como antes, y no pide motivo.

## Bonificación por servicios

Un porcentaje del sueldo más los gastos de representación, cada vez que se cumple un año
desde la fecha de ingreso del contrato. Una renovación no interrumpe el año.

- El tope y los dos porcentajes son los de [Variables generales](variables-generales.md),
  y el sueldo el del nivel, todos del año en que se cumplió. En 2026: 53 % hasta
  $2.968.262 y 38 % para los demás. El tope exacto recibe el porcentaje más alto.
- Se propone desde el mes en que se cumple hasta diciembre de ese año; la de diciembre,
  también en enero. Más tarde se escribe a mano, con motivo.
- Si ya está en otra preliquidación activa desde ese mes, propone cero y dice en cuál.
- Los gastos de representación son los últimos pagados (variable 03) en los doce meses
  anteriores.

## Prima de servicios

La mitad de la remuneración mensual, por el año del 1 de julio al 30 de junio. Se propone
desde junio.

- Suma sueldo, auxilio de transporte y subsidio de alimentación (si el sueldo no pasa sus
  topes) y la doceava parte de lo pagado por bonificación entre julio y junio, incluidos sus
  retroactivos. En elección popular, también los gastos de representación.
- Quien ingresó después del 1 de julio recibe la parte de sus días, con meses de 30.
- Si no hay bonificación guardada en ese año y la persona ya había cumplido uno, lo avisa:
  puede haberse pagado antes de usar el sistema.

## Prima de Navidad

Un mes del salario que la persona tiene al 30 de noviembre. Se propone en diciembre.

- Suma sueldo, auxilio de transporte y subsidio de alimentación (si el sueldo no pasa sus
  topes), gastos de representación y la doceava parte de la prima de servicios, de la prima de
  vacaciones y de la bonificación.
- De cada una cuenta lo último pagado hasta noviembre, con sus retroactivos. La prima de
  vacaciones es la de este año o, si no hay, la del anterior; una pagada en diciembre no entra.
- Quien ingresó en el año recibe la parte de sus días hasta el 31 de diciembre, con meses de 30.
  El Decreto 1045 de 1978 pagaba solo los meses completos; los decretos salariales de 2025 y
  2026 dicen "en proporción al tiempo laborado", y así lo explica Función Pública.
- Si falta alguna de las tres, o la prima de vacaciones pasa de la de un año, lo avisa.
- Si ya está en otra preliquidación activa desde noviembre, propone cero y dice en cuál.

## Vacaciones

Salen de las fechas registradas en [Vacaciones](vacaciones.md). Sin ellas propone cero y pide
registrarlas.

| Variable | Cuenta |
|---|---|
| 40 Vacaciones (disfrutadas) | Base entre 30, por los días calendario |
| 41 Indemnización (compensadas) | La misma |
| 16 Prima de vacaciones | Base entre 30, por 15 días de cada año de trabajo |
| 42 Recreación | Sueldo entre 30, por los días de [Variables generales](variables-generales.md) de cada año de trabajo |

- La **base** suma sueldo, auxilio de transporte y subsidio de alimentación (si el sueldo no
  pasa sus topes), gastos de representación y la doceava parte de la última prima de servicios
  y de la última bonificación. La recreación usa solo el sueldo.
- Los días calendario son todos, del primero al último, con domingos y festivos.
- Usa el sueldo y los topes del año de la preliquidación, aunque el descanso termine en el
  siguiente.
- Se propone en el mes en que empiezan, en el anterior o en el siguiente. Si ya está en otra
  preliquidación activa, propone cero y dice en cuál.
- Si no están guardadas la prima de servicios o la bonificación del último año, lo avisa.
- Los años de trabajo salen de los días ([Vacaciones](vacaciones.md#prima-y-recreación)). El resto
  de unas interrumpidas no paga otra vez prima ni recreación.

## Cesantías e intereses

Las anualizadas, que se liquidan el 31 de diciembre. Se proponen en diciembre y, por el año
anterior, en enero y febrero.

- **27 Cesantías**: un mes de salario por el año, o la parte de los días de quien ingresó en él.
  Van al fondo, también al Fondo Nacional del Ahorro, y no a la persona: la pantalla lo avisa.
- **52 Intereses**: el 12 % al año de esas cesantías, por los mismos días. Se le pagan a la persona.
- El salario suma sueldo, auxilio de transporte y subsidio de alimentación (si el sueldo no
  pasa sus topes), gastos de representación, el promedio de horas extras y recargos de los
  últimos doce meses y la doceava parte de las primas de servicios, vacaciones y Navidad y de la
  bonificación por servicios.
- Usa el último sueldo. Si cambió en los tres últimos meses, la norma pide el promedio: hay
  que escribirlo, con motivo.
- Si el contrato dice que las cesantías se pagan cada mes, no calcula.

## Retiro

Con la **fecha de retiro** de [Novedades de contratos](contratos.md#retirar), la persona sigue saliendo
en Preliquidación hasta doce meses después, con esa fecha debajo de su nombre. "Seleccionar
todos" no la incluye: se escoge a mano. Desde el mes del retiro cada variable propone la parte
de sus días, con meses de 30:

| Variable | Cuenta desde |
|---|---|
| 07, 41, 16 y 42 | El último aniversario de su ingreso |
| 06 | El 1 de julio |
| 15, 27 y 52 | El 1 de enero |

- Si ingresó después de esa fecha, cuenta desde el ingreso.
- Las vacaciones sin disfrutar van en la **41**, no en la 40: son 21 días calendario por año, que es lo
  que ocupan quince hábiles sin contar festivos.
- Las cesantías y sus intereses se le pagan a la persona. No suman lo de la misma liquidación.
- Solo propone el año sin terminar. Si no encuentra pagado el anterior, lo avisa para que se sume.
- Lo que ya se pagó desde el mes del retiro propone cero y dice en qué preliquidación está.

## Si cambia una novedad

La preliquidación vuelve a leer las novedades al abrirla, al escoger el tipo de pago, al
agregar contratos y al volver a su pestaña del navegador. Si cambiaron las vacaciones o una
incapacidad, corrige los pagos ya agregados y dice cuáles; hay que presionar **Guardar**.

- Una prestación solo cambia si tenía el valor calculado. La que se escribió a mano o tiene
  motivo no se toca.
- El sueldo y los auxilios solo cambian si son otros los días de vacaciones o incapacidad.
- Una liquidada o anulada no cambia.
- En un mes de 31 días ya no se resta un día más al agregar un contrato con vacaciones: solo
  pasaba en Ver, y ningún pago guardado se hizo así. Los días tampoco bajan de cero.

## Al guardar

- El servidor vuelve a calcular. Si el valor es otro, pide el motivo (hasta 250 letras).
- Quedan el valor pagado, el calculado, la cuenta y el motivo
  (`hum_novedadespagos.valor_calculado`, `calculo`, `motivo`); el calculado y el motivo
  salen en Auditoría.
- Un pago guardado que no cambia conserva su cuenta y no pide motivo.
- Una liquidada o anulada muestra la cuenta con la que se guardó; las anteriores a esta
  versión dicen "Se escribió a mano".

## Lo que no hace todavía

- Las cesantías retroactivas, de quien se vinculó antes del 31 de diciembre de 1996 y no se cambió de
  régimen: el contrato no dice quién las tiene y propone las anualizadas.
- Los viáticos de más de 180 días no se suman a las cesantías.
- El sueldo del mes del retiro: los días trabajados se escriben a mano.
- No quita la prima de vacaciones a quien se retira por destitución o abandono del cargo.
- Los retroactivos de vacaciones se escriben a mano, con motivo.
- No descuenta licencias no remuneradas ni suspensiones.
- Las primas no cuentan lo que esté en la misma preliquidación sin guardar.
- No suma el tiempo de un contrato anterior de la misma persona.

## Cómo se verificó

**Bonificación y prima de servicios.** Se comparó con las preliquidaciones de abril a septiembre de 2026 de una entidad, en una
copia de sus datos y con los contratos clasificados: 23 pagos dieron el mismo valor (hasta
un peso) y 17 no. De esos, 7 no tenían guardada la bonificación de 2025; 4 son de tres
contratos con ingreso en 2026 a los que se pagó el año completo; 2 seguían por definir; 2 tenían en
la variable 07 otro pago de marzo; uno había contado una bonificación que no estaba
guardada, y uno era de un contrato ya terminado.

**Vacaciones.** Se compararon los 133 pagos de 2026 de la misma copia. 17 dieron el mismo valor
(hasta un peso) y 116 no:

| Pagos | Por qué |
|---|---|
| 48 | No tienen vacaciones registradas en esas fechas: retiros y compensadas |
| 21 | Son el retroactivo de abril |
| 26 | Vacaciones de febrero a junio: falta la prima de 2025 en el sistema o se pagó con otra base; en algunos, también otros días |
| 11 | Recreación: se pagaron 2 días y la norma de 2026 dice 3 |
| 6 | Diciembre: diferencias de 84 a 296 pesos |
| 3 | 45 días con una sola prima; son dos años de trabajo y se pagan dos |
| 1 | Se pagaron más días que los registrados |

Una de las compensadas sin registrar, la de julio, dio los tres valores exactos al registrarla.

**Prima de Navidad.** Se compararon los 27 pagos de diciembre de 2026 de la misma copia. 5 dieron
el mismo valor (hasta un peso), 11 difieren en 4 o 5 pesos y 11 no:

| Pagos | Por qué |
|---|---|
| 5 | No tienen guardada la prima de vacaciones: la última se pagó en 2025, antes de usar el sistema, o no la han recibido |
| 3 | Ingresaron en 2026, según su contrato, y se les pagó el año completo |
| 1 | Tiene en la variable 07 otro pago de marzo: 7.851 pesos |
| 2 | Diferencias de 504 y 1.637 pesos, sin explicación en los datos |

**Retiro.** Se compararon los 100 pagos de los 13 retiros de 2026 de la misma copia. La fecha de
retiro no estaba guardada: se dedujo de los días pagados. 39 dieron el mismo valor (hasta un
peso) y 61 no:

| Pagos | Por qué |
|---|---|
| 24 | Tres retiros pagados con un sueldo más alto que el del cargo de su contrato (39, 41 y 45) |
| 16 | Dos retiros pagados con el sueldo de 2025 (1 y 35) |
| 8 | El contrato 24: la bonificación por servicios y la de recreación están cambiadas entre sí, y otras se pagaron con otros días o factores |
| 5 | El contrato 29, pagado con otros días y otra base |
| 4 | Recreación: se pagaron 2 días y la norma de 2026 dice 3 |
| 2 | Cesantías e intereses del contrato 3: la prima de Navidad de 2025 no está guardada |
| 2 | Primas de servicios y bonificación del contrato 43: 80 pesos, y 19 días en vez de 22 |

Las cesantías del 31 de diciembre no tienen con qué compararse: ninguna está guardada.

## Dónde vive el código

- `modules/GestionHumana/Prestacion/`: `CalculadoraBonificacion`,
  `CalculadoraPrimaServicios`, `CalculadoraPrimaNavidad`, `CalculadoraVacaciones`,
  `CalculadoraCesantias` y `CalculadoraRetiro` (las reglas, sin base de datos), `Factores` (lo que
  suma la base), `Doceavas` (la parte de lo pagado en el año), `DiasTrabajados`,
  `PrestacionesPreliquidacion` (lee los datos y revisa lo que se guarda), `Prestacion`
  (las variables que se calculan) y sus valores.
- Pantalla: la de [Preliquidación](preliquidacion.md); la columna está en `_prestacion.php`.
- Migraciones: `2026_12_30_000162_add_calculo_prestaciones`,
  `2026_12_30_000163_insert_hum_normas_prestaciones`,
  `2026_12_30_000167_insert_hum_normas_navidad`,
  `2026_12_30_000168_add_fecha_retiro_contratos`,
  `2026_12_30_000169_insert_hum_normas_retiro` y las de [Vacaciones](vacaciones.md).
- Pruebas: `tests/Unit/Modules/GestionHumana/Prestacion/`.
