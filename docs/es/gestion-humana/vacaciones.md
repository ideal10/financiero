# Vacaciones

Gestión Humana > Procesos > Nómina > Vacaciones. Aquí se registran las fechas; lo que se
paga se calcula en [Preliquidación > Otros pagos](prestaciones.md#vacaciones).

| Pantalla | Ruta |
|---|---|
| Buscar | `/gestion-humana/procesos/nomina/vacaciones/buscar` |
| Crear | `/gestion-humana/procesos/nomina/vacaciones/crear` |
| Ver y editar | `/gestion-humana/procesos/nomina/vacaciones/ver/{id}` |

## Modalidad

| Modalidad | Días de sueldo | Se paga con la variable |
|---|---|---|
| Disfrutadas | Se descuentan los de cada mes, los de la tabla | 40 |
| Compensadas en dinero | No se descuentan: la persona sigue trabajando | 41 |

Las compensadas no guardan días por mes (`hum_vacaciones_det`), que es lo que lee la nómina
para quitar días de sueldo. Las fechas son las que habría descansado: con ellas se cuentan los
días que se pagan.

## Prima y recreación

Se pagan una vez por cada año de trabajo, y los años salen de los días calendario entre las
fechas (`Vacacion::DIAS_POR_ANIOS`). La pantalla dice debajo qué se va a pagar.

| Días calendario | Qué son | Prima de vacaciones | Recreación |
|---|---|---|---|
| Menos de 17 | El resto de unas interrumpidas | No se paga otra vez | No se paga otra vez |
| De 17 a 33 | Un año: quince días hábiles | 15 días | Una |
| 34 o más | Dos años: treinta días hábiles | 30 días | Dos |

Si se registran menos días de los que se conceden, la prima sale en cero: se corrigen las
fechas o se escribe el valor en la preliquidación, con motivo.

## Días de sueldo

La nómina divide el sueldo entre 30, así que cada mes se cuenta de 30 días: el 31 no se cuenta y
febrero se completa a 30 si las vacaciones llegan a su último día. Del 10 al 31 de agosto son 22
días del calendario y 21 de sueldo. La pantalla lo avisa, y los días y el valor del día se pueden
cambiar a mano.

El valor de la tabla es solo el sueldo de los días descontados. No es lo que se paga.

## Reglas

- El **salario** es el del cargo que la persona tenía el día en que empiezan, según el historial
  de su [contrato](contratos.md). Si cambia de cargo entre las fechas, lo avisa. Una guardada
  conserva su salario mientras empiece el mismo año y con el mismo cargo.
- Un **retirado** se puede escoger durante un año, con fechas hasta su retiro. Sin fecha de retiro
  no se puede: se escribe en el Historial del contrato. Las compensadas solo deben empezar antes
  de retirarse, porque son los días que habría descansado.
- Dos activas de la misma persona no pueden tener los mismos días. Las compensadas no cuentan. Si
  se cruzan con una [incapacidad](incapacidades.md), solo lo avisa: se cambia la fecha final de
  las vacaciones.
- **Un mes que ya está en una liquidación con esos días no se cambia**: ni sus fechas, ni sus días,
  ni la modalidad, ni los aportes. Los demás meses y la resolución, sí. Para cambiarlo, primero se
  anula la liquidación. Tampoco se inactiva.
- La pantalla no revisa que sean quince días hábiles ni si la norma permite compensarlas: lo
  dice el botón **Norma** y lo decide la entidad.
- El contrato no se cambia después de crear.
- La novedad, sus meses y la auditoría, con detalle, se guardan juntos o no se guarda nada.
- Las que existían quedaron como disfrutadas. Si alguna fue compensada, se corrige en Ver.

## En la nómina

Ver dice en cada mes qué liquidación o preliquidación lo descontó y si fueron los mismos días.
Buscar avisa cuántas activas tienen un mes liquidado con otros días, con el botón **Por revisar**.
No corrige la liquidación.

Las 18 de 2025 guardaron un número de contrato que hoy es de otra persona. No se comparan con
ninguna nómina, y sus fechas no se pueden cambiar.

## Permisos

El del menú de nómina: `r` para buscar y ver, `w` para crear, `u` para editar, `d` para activar e
inactivar.

## Diferencias con la versión anterior

- Contaba el 31 y dejaba febrero en 28: el personal lo corregía a mano. Las guardadas no cambian.
- Usaba el salario del cargo actual, y no mostraba a los retirados.
- Los totales, la persona y los meses los ponía la pantalla; ahora, el servidor.
- Dejaba cambiar o inactivar lo que ya estaba en una liquidación, y registrar dos veces los
  mismos días.
- Buscar no revisaba el permiso `r`. Activar e inactivar pide el `d`.

## Dónde vive el código

- `modules/GestionHumana/Novedad/`, lo mismo para vacaciones e incapacidades: `ClaseNovedad` (en
  qué se diferencian), `CalculoNovedad` (el salario, los días y los avisos), `DiaNomina` (los meses
  de 30 días), `NominasNovedad` (qué descontó la nómina), `NovedadForm` y `NovedadRecorder`
  (guardar), `NovedadReader` (ver), `NovedadFinder` y `NovedadSearch` (buscar).
- `modules/GestionHumana/Vacacion/`: `Vacacion` (las reglas) y `Modalidad`.
- `modules/GestionHumana/Contrato/ContratoNomina.php`: el cargo y el salario en una fecha.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/`: `NovedadesController`, y
  `Vacaciones/VacacionesController`, que solo dice cuál es.
- `assets/js/GestionHumana/Procesos/Nomina/Novedades/`, con el [stylebook](../stylebook.md).
- Direcciones: además de las tres pantallas, responden JSON `busqueda`, `opciones`, `datos`,
  `calcular`, `guardar` y `estado`; `excel` descarga lo buscado.
- Migraciones: `2026_12_30_000164_add_modalidad_vacaciones`,
  `2026_12_30_000165_insert_hum_normas_vacaciones` y
  `2026_12_30_000166_drop_periodos_vacaciones`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Novedad/` y `Vacacion/`.
