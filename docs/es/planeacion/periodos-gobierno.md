# Periodos de gobierno (Parametrización)

Parametrización > Planeación > Periodos de gobierno: los cuatro años de cada
gobierno (`para_periodos_gobierno`). Es lo primero que se crea: de aquí salen los
años del [plan de desarrollo](plan-desarrollo.md) y los de las metas.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/planeacion/periodos-gobierno/buscar` | `r` |
| Crear | `/parametrizacion/planeacion/periodos-gobierno/crear` | `w` |
| Ver y editar | `/parametrizacion/planeacion/periodos-gobierno/ver/{id}` | `r`; `u` para guardar, inactivar y reactivar |

En Ver, el código entre `<` y `>` se escribe: al pulsar Enter abre ese registro. Si no
existe, lo dice y se queda en el actual; con cambios sin guardar, pregunta antes.

Las rutas son las de antes. Un id que no existe abre el último registro.

## Reglas

- Un periodo tiene exactamente cuatro años: se escribe el primero y el último se
  calcula. El primero va de 2000 a 2096.
- No se cruza con otro periodo activo.
- Los años no se cambian si un plan del periodo ya tiene planes indicativos o
  proyectos: cada meta guarda sus años, y los reportes la dejarían de encontrar.
- No se inactiva si tiene planes de desarrollo activos.
- Al cambiar de gobierno se crea un periodo nuevo; no se edita el anterior.
- Crear, editar, inactivar y reactivar dejan auditoría con lo guardado o lo que
  cambió. Guardar sin cambios no escribe nada.

## Dónde se usa

El plan de desarrollo, y con él el plan indicativo, el banco de proyectos, el POAI,
el Reporte SGP y el seguimiento.

## Diferencias con la pantalla anterior

- Los años se podían cambiar aunque ya hubiera metas programadas en ellos.
- `<` y `>` también pasan por los periodos inactivos.
- La búsqueda se filtra y se pagina en el servidor.
- La auditoría no tenía detalle.

## Dónde vive el código

- `modules/Planeacion/PeriodosGobierno/`: `PeriodoGobierno`, `FiltrosPeriodos`,
  `PeriodosGobiernoRepository`, `PeriodosGobiernoRecorder` e `InvalidPeriodoGobierno`.
- Controlador: `app/Http/Controllers/Parametrizacion/Planeacion/PeriodosGobiernoController.php`; lo
  común a las tres pantallas, en `PantallaPlaneacionController.php`
  y, con las demás de Parametrización, en `../PantallaParametroController.php`.
- Vistas: `Vistas/Parametrizacion/Planeacion/PeriodosGobierno/`. JS:
  `assets/js/Parametrizacion/Planeacion/periodos_gobierno.js` y
  `assets/js/Parametrizacion/parametro_comun.js`.
- Pruebas: `tests/Unit/Modules/Planeacion/PeriodosGobierno/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/periodos-gobierno/getDatosIniciales` | Lo que se puede elegir al crear y en los filtros |
| POST | `…/periodos-gobierno/getBuscar` | Una página de resultados |
| POST | `…/periodos-gobierno/getDatos` | Un registro, sus vecinos y dónde se usa |
| POST | `…/periodos-gobierno/guardar` | Crea (`id` 0) o edita |
| POST | `…/periodos-gobierno/cambiarEstado` | Inactiva o reactiva |

## Páginas anteriores

`para-buscaPeriodoGobiernos.php`, `para-creaPeriodoGobiernos.php` y
`para-editaPeriodoGobiernos.php` solo redirigían y se borraron. La opción del menú
que las abría se eliminó y sus permisos pasaron a la vigente (migración
`2026_12_23_000110_delete_unused_planeacion_options`).
