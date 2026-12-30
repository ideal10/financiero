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

## Reglas

- La fecha final no puede ser anterior a la inicial.
- La pantalla no revisa que sean quince días hábiles ni si la norma permite compensarlas: lo
  dice el botón **Norma** y lo decide la entidad.
- El valor de la tabla es solo el sueldo de los días descontados. No es lo que se paga.
- Crear, editar y cambiar el estado dejan detalle en Auditoría.
- Las que existían quedaron como disfrutadas. Si alguna fue compensada, se corrige en Ver.

## Lo que se corrigió

- Ver mostraba apagados "Pagar EPS y AFP", "Pagar ARL" y "Pagar Parafiscales" aunque
  estuvieran guardados. También pasaba en [Incapacidades](incapacidades.md).
- Cambiar el estado no dejaba detalle en Auditoría.

## Dónde vive el código

- `modules/GestionHumana/Vacacion/`: `Vacacion` (las reglas), `Modalidad`, `InvalidVacacion`.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Vacaciones/VacacionesController.php`,
  `Modelos/GestionHumana/Procesos/Nomina/Vacaciones/VacacionesModel.php`,
  `assets/js/GestionHumana/Procesos/Nomina/vacaciones.js` y
  `Vistas/GestionHumana/Procesos/Nomina/Vacaciones/`.
- Migraciones: `2026_12_30_000164_add_modalidad_vacaciones`,
  `2026_12_30_000165_insert_hum_normas_vacaciones` y
  `2026_12_30_000166_drop_periodos_vacaciones`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Vacacion/`.
