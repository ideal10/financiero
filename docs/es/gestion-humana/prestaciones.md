# Prestaciones: bonificación por servicios y prima de servicios

Gestión Humana > Procesos > Nómina > Preliquidación, pestaña **Otros pagos**, variables
**07** (bonificación por servicios prestados) y **06** (prima de servicio). Antes se
escribía el valor; ahora el sistema lo calcula, muestra la cuenta y su norma, y deja
cambiarlo con un motivo.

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

## Al guardar

- El servidor vuelve a calcular. Si el valor es otro, pide el motivo (hasta 250 letras).
- Quedan el valor pagado, el calculado, la cuenta y el motivo
  (`hum_novedadespagos.valor_calculado`, `calculo`, `motivo`); el calculado y el motivo
  salen en Auditoría.
- Un pago guardado que no cambia conserva su cuenta y no pide motivo.
- Una liquidada o anulada muestra la cuenta con la que se guardó; las anteriores a esta
  versión dicen "Se escribió a mano".

## Lo que no hace todavía

- La parte proporcional por retiro se escribe a mano, con motivo.
- No descuenta licencias no remuneradas ni suspensiones.
- La prima no cuenta una bonificación que esté en la misma preliquidación sin guardar.
- No suma el tiempo de un contrato anterior de la misma persona.

## Cómo se verificó

Se comparó con las preliquidaciones de abril a septiembre de 2026 de una entidad, en una
copia de sus datos y con los contratos clasificados: 23 pagos dieron el mismo valor (hasta
un peso) y 17 no. De esos, 7 no tenían guardada la bonificación de 2025; 4 son de tres
contratos con ingreso en 2026 a los que se pagó el año completo; 2 seguían por definir; 2 tenían en
la variable 07 otro pago de marzo; uno había contado una bonificación que no estaba
guardada, y uno era de un contrato ya terminado.

## Dónde vive el código

- `modules/GestionHumana/Prestacion/`: `CalculadoraBonificacion` y
  `CalculadoraPrimaServicios` (las reglas, sin base de datos),
  `PrestacionesPreliquidacion` (lee los datos y revisa lo que se guarda), `Prestacion`
  (las variables que se calculan) y sus valores.
- Pantalla: la de [Preliquidación](preliquidacion.md); la columna está en `_prestacion.php`.
- Migraciones: `2026_12_30_000162_add_calculo_prestaciones` y
  `2026_12_30_000163_insert_hum_normas_prestaciones`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Prestacion/`.
