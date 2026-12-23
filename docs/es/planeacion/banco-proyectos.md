# Banco de proyectos (Parametrización)

Parametrización > Planeación > Banco de proyectos: los proyectos de inversión, con sus
fuentes, valores y actividades por meta del [plan indicativo](plan-indicativo.md). Para
certificarlos hay que [inscribirlos](inscripcion-proyectos.md).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/banco-proyectos/buscar` | `r` |
| Crear | `/planeacion/procesos/banco-proyectos/crear` | `w` |
| Ver y editar | `/planeacion/procesos/banco-proyectos/ver/{id}` | `r`; `u` para guardar; `d` para anular |

En Ver, el código entre `<` y `>` se escribe: al pulsar Enter abre ese registro. Si no
existe, lo dice y se queda en el actual; con cambios sin guardar, pregunta antes.

## Pasos

1. Identificación: nombre, BPIN, fecha de registro y responsable.
2. Plan de desarrollo, sector y programa. Traen los indicadores del plan indicativo activo.
3. Sección, dependencia y estado del proyecto.
4. Un panel por indicador: en cada meta, sus fuentes por año y medio de pago; al final,
   las actividades.

Abajo, la estructura presupuestal que resulta. No se escribe: sale de lo anterior.

## Reglas

- El BPIN tiene 13 caracteres o más y hace falta al menos una fuente.
- Cambiar el plan, el sector o el programa borra las fuentes y actividades.
- Se anula en Ver, si no tiene una inscripción activa ni está en una solicitud sin
  anular. Deja auditoría con el cambio de estado.
- Un proyecto anulado no se reactiva, no se modifica y no aparece al inscribir. Se puede
  crear otro con el mismo BPIN, sección y dependencia.
- Las dependencias son las del año de la última actualización; en un proyecto nuevo, las
  del año de registro.
- Los valores se escriben con comas de miles y hasta dos decimales.
- Lo que falta para guardar se ve en la lista del resumen; el servidor lo revisa de nuevo.
- Con cambios sin guardar, la pantalla lo dice y pregunta antes de salir.

## Auditoría

Al crear se guardan los datos del proyecto y una fila por fuente y por actividad. Al editar,
solo lo que cambió, como «antes → después», con las filas quitadas y agregadas; si nada
cambió, lo dice. Antes el detalle quedaba vacío. Lo lee `modules/Planeacion/Auditoria/`.

## Avisos

- La sección no tiene dependencias en ese año, o la guardada no existe en él: se crean en
  Parametrización > Presupuesto > Dependencias.
- El programa no tiene indicadores en un plan indicativo activo.
- Hay fuentes con valor cero. Se pueden guardar, como antes.
- Una fuente o actividad escrita que no se agregó no se guarda: se avisa al confirmar.

## Dónde vive el código

- Controlador: `app/Http/Controllers/Planeacion/Procesos/BancoProyectosController.php`. Modelo:
  `Modelos/Planeacion/Procesos/BancoProyectosModel.php` (todavía no está en `modules/`).
  Anular: `modules/Planeacion/BancoProyectos/BancoProyectosRecorder.php`.
- Vistas: `Vistas/Planeacion/Procesos/BancoProyectos/`; `_formulario.php` es el mismo en crear
  y en ver.
- JS: `assets/js/Planeacion/Procesos/banco_proyectos.js` y `formulario_comun.js` (cambios sin
  guardar, requisitos y paneles que se pliegan), común a las tres pantallas.
