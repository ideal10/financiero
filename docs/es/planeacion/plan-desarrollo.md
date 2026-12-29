# Plan de desarrollo territorial (Parametrización)

Parametrización > Planeación > Plan de desarrollo: el plan de cada
[periodo de gobierno](periodos-gobierno.md), con su visión y sus objetivos. De él
cuelgan las [líneas estratégicas](lineas-estrategicas.md), los planes indicativos y
el banco de proyectos.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/planeacion/plan-desarrollo/buscar` | `r` |
| Crear | `/parametrizacion/planeacion/plan-desarrollo/crear` | `w` |
| Ver y editar | `/parametrizacion/planeacion/plan-desarrollo/ver/{id}` | `r`; `u` para guardar; `d` para inactivar y reactivar |

En Ver, el código entre `<` y `>` se escribe: al pulsar Enter abre ese registro. Si no
existe, lo dice y se queda en el actual; con cambios sin guardar, pregunta antes.

Las rutas son las de antes. Un id que no existe abre el último registro.

## Reglas

- Todos los campos son obligatorios. El nombre tiene hasta 100 caracteres; un texto
  que no cabe se rechaza con un mensaje, no se recorta.
- El nombre y la visión se guardan en mayúsculas, como antes.
- El periodo debe estar activo y tener un solo plan activo. Las fechas van dentro de
  sus años.
- El periodo no se cambia si el plan ya tiene planes indicativos o proyectos.
- Los objetivos se escriben uno por uno, se ordenan con las flechas y se guardan
  como lista. Un texto antiguo que no es lista se abre como un solo objetivo: antes
  se partía en cada coma.
- No se inactiva si tiene líneas, planes indicativos o proyectos activos. Se puede
  reactivar si cumple las mismas reglas que al crear.
- Al crear, el mandatario propuesto es el representante legal de la entidad y las fechas
  propuestas son las del periodo.
- Crear, editar, inactivar y reactivar dejan auditoría con lo guardado o lo que
  cambió. Guardar sin cambios no escribe nada.

## Dónde se usa

Plan indicativo, banco e inscripción de proyectos, certificados, POAI, informe SGP,
seguimiento y Presupuesto. Las pestañas de Ver muestran las líneas, los planes
indicativos y los proyectos activos, con enlace a cada uno.

## Diferencias con la pantalla anterior

- El periodo se podía cambiar aunque hubiera metas programadas en sus años.
- Un plan inactivo no se podía reactivar.
- Los apóstrofos, `#`, corchetes y `°` se guardan; antes se borraban.
- Al crear se abre el plan creado.
- La búsqueda se filtra y se pagina en el servidor.
- La auditoría no tenía detalle.

## Dónde vive el código

- `modules/Planeacion/PlanDesarrollo/`: `PlanDesarrollo`, `FiltrosPlanes`,
  `PlanDesarrolloRepository`, `PlanDesarrolloRecorder` e `InvalidPlanDesarrollo`.
- Controlador: `app/Http/Controllers/Parametrizacion/Planeacion/PlanDesarrolloController.php`; lo
  común a las tres pantallas, en `PantallaPlaneacionController.php`
  y, con las demás de Parametrización, en `../PantallaParametroController.php`.
- Vistas: `Vistas/Parametrizacion/Planeacion/PlanDesarrollo/`. JS:
  `assets/js/Parametrizacion/Planeacion/plan_desarrollo.js` y
  `assets/js/Parametrizacion/parametro_comun.js`.
- Pruebas: `tests/Unit/Modules/Planeacion/PlanDesarrollo/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/plan-desarrollo/getDatosIniciales` | Lo que se puede elegir al crear y en los filtros |
| POST | `…/plan-desarrollo/getBuscar` | Una página de resultados |
| POST | `…/plan-desarrollo/getDatos` | Un registro, sus vecinos y dónde se usa |
| POST | `…/plan-desarrollo/guardar` | Crea (`id` 0) o edita |
| POST | `…/plan-desarrollo/cambiarEstado` | Inactiva o reactiva |

## Páginas anteriores

`plan-buscaPdt.php`, `plan-creaPdt.php` y `plan-visualizaPdt.php` solo redirigían y
se borraron, con sus controladores de `planeacion/planDesarrollo/`, que no revisaban
permisos.
