# Plan indicativo (Parametrización)

Parametrización > Planeación > Plan indicativo: los indicadores de producto y las
metas de un programa dentro de un [plan de desarrollo](plan-desarrollo.md). Sus metas
son las que se eligen en el [banco de proyectos](banco-proyectos.md).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/plan-indicativo/buscar` | `r` |
| Crear | `/planeacion/procesos/plan-indicativo/crear` | `w` |
| Ver y editar | `/planeacion/procesos/plan-indicativo/ver/{id}` | `r`; `u` para guardar; `d` para inactivar |

En Ver, el código entre `<` y `>` se escribe: al pulsar Enter abre ese registro. Si no
existe, lo dice y se queda en el actual; con cambios sin guardar, pregunta antes.

## Pasos

1. Plan de desarrollo, [líneas estratégicas](lineas-estrategicas.md) y estado. Si hay un
   solo plan de desarrollo, queda elegido.
2. Indicador que se agrega: sector, programa, producto e indicador, en ese orden.
3. Un panel por indicador, con sus metas y la cantidad de cada año.

## Reglas

- Son obligatorios el plan, una línea y un indicador.
- El sector y el programa son los mismos para todos los indicadores; no se cambian
  mientras haya alguno.
- Lo que falta para guardar se ve en la lista del resumen; el servidor lo revisa de nuevo.
- Con cambios sin guardar, la pantalla lo dice y pregunta antes de salir.
- Se inactiva en Ver, con el botón Inactivar o cambiando el estado, y solo si ningún
  proyecto activo del banco tiene recursos en sus metas; el mensaje dice cuáles. **Antes se
  podía** y esos proyectos perdían sus recursos al guardarse. Se reactiva cambiando el estado.
- El botón Inactivar deja auditoría con el cambio de estado.
- El código y el nombre de una meta tienen hasta 200 caracteres.

## Auditoría

Al crear se guarda todo: plan, sector, programa, líneas, estado y una fila por meta con su
programación. Al editar, solo lo que cambió, como «antes → después», con las metas quitadas
y agregadas; si nada cambió, lo dice. Antes el detalle quedaba vacío. Lo lee
`modules/Planeacion/Auditoria/`.

## Avisos

- Un indicador sin metas no puede recibir recursos en el banco.
- Una meta sin cantidad en ningún año está sin programar.
- Si se quita una meta o cambia su código, los proyectos que la usan la pierden, con sus
  recursos, al volverse a guardar. La pantalla lo advierte, pero **no lo impide**.
- Una meta escrita que no se agregó no se guarda: se avisa al confirmar.

## Dónde vive el código

- Controlador: `app/Http/Controllers/Planeacion/Procesos/PlanIndicativoController.php`. Modelo:
  `Modelos/Planeacion/Procesos/PlanIndicativoModel.php` (todavía no está en `modules/`).
  Inactivar: `modules/Planeacion/PlanIndicativo/PlanIndicativoRecorder.php`.
- Vistas: `Vistas/Planeacion/Procesos/PlanIndicativo/`; `_formulario.php` es el mismo en crear
  y en ver.
- JS: `assets/js/Planeacion/Procesos/plan_indicativo.js` y `formulario_comun.js` (cambios sin
  guardar, requisitos y paneles que se pliegan), común a las tres pantallas.
