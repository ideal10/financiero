# Líneas estratégicas (Parametrización)

Parametrización > Planeación > Líneas estratégicas: los ejes de cada
[plan de desarrollo](plan-desarrollo.md), que agrupan las metas del plan
indicativo. Se muestran con el código `LE-` y su número.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/planeacion/lineas-estrategicas/buscar` | `r` |
| Crear | `/parametrizacion/planeacion/lineas-estrategicas/crear` | `w` |
| Ver y editar | `/parametrizacion/planeacion/lineas-estrategicas/ver/{id}` | `r`; `u` para guardar; `d` para inactivar y reactivar |

En Ver, el código entre `<` y `>` se escribe: al pulsar Enter abre ese registro. Si no
existe, lo dice y se queda en el actual; con cambios sin guardar, pregunta antes.
Se admite con `LE-` o sin él.

Las rutas son las de antes. Un id que no existe abre el último registro.

## Reglas

- Todos los campos son obligatorios. El nombre tiene hasta 100 caracteres y no se
  repite entre las líneas activas del mismo plan.
- La prioridad va de 1 (muy alta) a 5 (muy baja).
- El color se guarda con su `#`. A los que lo perdieron se les vuelve a poner al
  leerlos.
- El plan de desarrollo debe estar activo, y no se cambia si la línea ya está en un
  plan indicativo.
- No se inactiva si está en planes indicativos activos. Se puede reactivar si cumple
  las mismas reglas que al crear.
- Crear, editar, inactivar y reactivar dejan auditoría con lo guardado o lo que
  cambió. Guardar sin cambios no escribe nada.

## Dónde se usa

Plan indicativo, POAI, informe SGP, seguimiento y presupuesto inicial de inversión.
Ver dice en qué planes indicativos está, con enlace a cada uno.

## Diferencias con la pantalla anterior

- El color perdía el `#` al guardar: dejaba de verse y la línea no se podía volver a
  guardar.
- La línea se podía pasar a otro plan aunque estuviera en planes indicativos.
- Una línea inactiva no se podía reactivar.
- Los apóstrofos, `#`, corchetes y `°` se guardan; antes se borraban.
- Al crear se abre la línea creada.
- La búsqueda se filtra y se pagina en el servidor.
- La auditoría no tenía detalle.

## Dónde vive el código

- `modules/Planeacion/LineasEstrategicas/`: `LineaEstrategica`, `FiltrosLineas`,
  `LineasEstrategicasRepository`, `LineasEstrategicasRecorder` e
  `InvalidLineaEstrategica`.
- Controlador: `app/Http/Controllers/Parametrizacion/Planeacion/LineasEstrategicasController.php`; lo
  común a las tres pantallas, en `PantallaPlaneacionController.php`
  y, con las demás de Parametrización, en `../PantallaParametroController.php`.
- Vistas: `Vistas/Parametrizacion/Planeacion/LineasEstrategicas/`. JS:
  `assets/js/Parametrizacion/Planeacion/lineas_estrategicas.js` y
  `assets/js/Parametrizacion/parametro_comun.js`.
- Pruebas: `tests/Unit/Modules/Planeacion/LineasEstrategicas/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/lineas-estrategicas/getDatosIniciales` | Lo que se puede elegir al crear y en los filtros |
| POST | `…/lineas-estrategicas/getBuscar` | Una página de resultados |
| POST | `…/lineas-estrategicas/getDatos` | Un registro, sus vecinos y dónde se usa |
| POST | `…/lineas-estrategicas/guardar` | Crea (`id` 0) o edita |
| POST | `…/lineas-estrategicas/cambiarEstado` | Inactiva o reactiva |

## Páginas anteriores

`plan-buscaEjeEstrategico.php`, `plan-creaEjeEstrategico.php` y
`plan-editaEjeEstrategico.php` solo redirigían y se borraron.
