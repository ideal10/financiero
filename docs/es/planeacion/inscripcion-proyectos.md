# Inscripción de proyectos (Parametrización)

Parametrización > Planeación > Inscripción de proyectos: deja un proyecto del
[banco](banco-proyectos.md) listo para certificar.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/inscripcion-proyecto/buscar` | `r` |
| Crear | `/planeacion/procesos/inscripcion-proyecto/crear` | `w` |
| Ver y editar | `/planeacion/procesos/inscripcion-proyecto/ver/{id}` | `r`; `u` para guardar; `d` para anular |

En Ver, el código entre `<` y `>` se escribe: al pulsar Enter abre ese registro. Si no
existe, lo dice y se queda en el actual; con cambios sin guardar, pregunta antes.

El PDF se abre desde Buscar o desde Ver: ver [pdf-proyectos.md](pdf-proyectos.md).

## Pasos

1. Fecha y proyecto del banco. El proyecto solo se elige al crear.
2. Datos del proyecto, de consulta: se cambian en el banco.
3. Recursos que se inscriben, con su total.

## Reglas

- Un proyecto tiene una sola inscripción activa para todo el cuatrienio.
- Solo se modifica o anula la que está activa: no la anulada ni la que tiene certificados.
- Una inscripción anulada no se reactiva; el proyecto se inscribe de nuevo.
  Anular deja auditoría con el cambio de estado.
- Lo que falta para guardar se ve en la lista del resumen; el servidor lo revisa de nuevo.
- Con cambios sin guardar, la pantalla lo dice y pregunta antes de salir.

## Auditoría

Al crear se guardan el proyecto, la fecha, la vigencia y el valor inscrito. Al editar, solo
lo que cambió, como «antes → después»; si nada cambió, lo dice. Antes el detalle quedaba
vacío. Lo lee `modules/Planeacion/Auditoria/`.

## Avisos

- La inscripción está anulada o tiene certificados: no se muestra el botón de guardar.
- La dependencia del proyecto no existe en su año de registro.
- El proyecto no tiene recursos y se inscribiría con valor cero.
- El valor del banco es distinto del inscrito: al guardar se actualiza.

## Dónde vive el código

- Controlador: `app/Http/Controllers/Planeacion/Procesos/InscripcionProyectoController.php`. Modelo:
  `Modelos/Planeacion/Procesos/InscripcionProyectoModel.php` (todavía no está en `modules/`).
- Vistas: `Vistas/Planeacion/Procesos/InscripcionProyecto/`; `_formulario.php` es el mismo en crear
  y en ver.
- JS: `assets/js/Planeacion/Procesos/inscripcion_proyecto.js` y `formulario_comun.js` (cambios sin
  guardar, requisitos y paneles que se pliegan), común a las tres pantallas.
