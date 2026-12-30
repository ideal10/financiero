# Retroactivos

Gestión Humana > Nómina > Retroactivos. Paga la diferencia de una nómina que se liquidó
antes del aumento del año. Se hace una vez por cada nómina, con el salario nuevo ya
registrado en Nivel salarial y los auxilios en Variables generales.

## Cómo se usa

1. Escoja la nómina ya liquidada. Salen solo los empleados con diferencia.
2. Revise los valores. Salud, pensión y fondo se pueden escribir, igual que en Pagos.
3. Guarde. Se abre como una liquidación más, con "Retroactivos -" en la descripción: se
   busca, se corrige y se anula en Pagos, y sigue a solicitud de CDP, aprobación y planilla.

El botón **Norma: Retroactivos** muestra los conceptos de Función Pública que lo explican.

## Cómo se calcula

| Pago | Valor | Variable |
|---|---|---|
| Sueldo | Lo que subió el salario, por los días trabajados | Retroactivo de sueldo, en Parámetros de nómina |
| Alimentación y transporte | El valor del año por los días, menos lo pagado | Retroactivo de alimentación y de transporte |
| Incapacidades | Lo pagado, en la proporción en que subió el salario | La misma de la nómina |
| Días de vacaciones | No pagan aquí, pero cotizan la diferencia | La misma de la nómina |

- El salario anterior es el que quedó en la nómina, la incapacidad o las vacaciones. Si ya
  hubo un retroactivo de esa nómina, el de ese: un segundo aumento paga solo lo que falta.
- Cada auxilio tiene su tope, el de Variables generales. Quien lo pasa con el salario nuevo
  no recibe más, y no se le cobra lo que ya recibió.
- Los aportes van sobre la diferencia. El fondo de solidaridad cuenta también la nómina
  original del mes.
- Si no hay diferencia, no deja liquidar y lo dice.
- Si a alguien se le pagó parte del mes con el salario actual, el otro sueldo de ese mes es
  de otro cargo, y no se ajusta.

## Lo que avisa

Los retroactivos escritos a mano en una preliquidación no dicen de qué mes son. La pantalla
muestra cuáles hay en el año, y lo repite antes de guardar, pero no los descuenta.

## Lo que no hace todavía

- Las vacaciones pagadas, sus primas y las bonificaciones se ajustan a mano, en una
  preliquidación.
- No calcula retención en la fuente.
- Usa el salario del cargo que la persona tiene hoy. Si ascendió después de esa nómina, su
  diferencia sale de más, y la pantalla no permite sacar a una sola persona del pago.
- El piso de un salario mínimo de las incapacidades no se vuelve a revisar.

## Diferencias con lo anterior

Nadie había usado esta pantalla: no hay liquidaciones de retroactivo guardadas.

- Al guardar abría una página que no existe.
- El tope de los auxilios era de dos salarios mínimos para ambos. A quien lo pasaba le
  pagaba otra vez todo el auxilio.
- La incapacidad se pagaba completa otra vez, y los días de vacaciones y de incapacidad
  volvían a cotizar toda su base.
- Se podía liquidar dos veces el mismo retroactivo.
- La planilla volvía a calcular la nómina original en vez del retroactivo.
- Iba con las variables del sueldo y los auxilios, no con las de retroactivo.

## Dónde vive el código

- `modules/GestionHumana/Liquidacion/Retroactivo.php` (cálculo) y `RetroactivoRepository.php`
  (lo ya pagado). `Modelos/…/Liquidacion/NovedadModel.php` arma los renglones.
- La vista y el script son los de Pagos: `Vistas/…/Liquidacion/pagos-crear.php` y
  `assets/js/GestionHumana/Procesos/Nomina/liquidacion.js`.
- Ruta: `gestion-humana/procesos/nomina/retroactivos`. Guarda con `LiquidacionController::save()`.
- Normas: migración `2026_12_30_000170_insert_hum_normas_retroactivos`.
- Pruebas: `RetroactivoTest` y `RetroactivoRepositoryTest`.

## Cómo se comprobó

Con una copia de los datos se calculó el retroactivo de enero, febrero y marzo de 2026 y se
comparó con lo que la entidad pagó en abril a mano (preliquidaciones 29, 30 y 31):

- 20 de 28 empleados iguales, con hasta 3 pesos de redondeo.
- El contrato 23, con 4 pesos de diferencia.
- Los contratos 2, 4, 5, 9, 17 y 24: a mano se pagaron los 90 días completos, también los de
  vacaciones, que se ajustaron otra vez en la variable 40, los de incapacidad que se había
  pagado en parte, y los auxilios de días no trabajados.
- El contrato 30: a mano se le pagó el transporte de los tres meses. En las nóminas de febrero
  y marzo no tenía ese pago, y el sistema solo ajusta los que estaban.

Se comparó también cada preliquidación y planilla de 2026 antes y después del cambio: las
nóminas normales no cambian.
