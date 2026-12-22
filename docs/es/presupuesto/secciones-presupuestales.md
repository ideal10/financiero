# Secciones presupuestales (Parametrización)

Parametrización > Presupuesto > Sección Presupuestal: las secciones que agrupan las
[dependencias](dependencias.md) del presupuesto (`pptouniejecu`), con su código
CUIPO (`id_cc`). No cambian con la vigencia. Las pantallas viejas las llaman
"unidad ejecutora".

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/presupuesto/secciones-presupuestales/buscar` | `r` |
| Crear | `/parametrizacion/presupuesto/secciones-presupuestales/crear` | `w` |
| Ver y editar | `/parametrizacion/presupuesto/secciones-presupuestales/ver/{id}` | `r`; `u` para guardar |

Las rutas son las de antes. Un id que no existe abre la última sección.

## Reglas

- El código tiene una o dos letras o números y no se repite. "5" y "05" son el
  mismo código, también antes.
- El código no se cambia si lo usa una dependencia, el banco de proyectos, un
  contrato laboral, una adición de inversión o un funcionario: todos guardan el
  código, no el id. El resumen dice dónde se usa.
- El nombre es obligatorio, de hasta 100 caracteres, y se guarda sin tildes, eñes,
  comas ni punto y coma, como antes.
- El tipo de entidad es Interna (`S`) o Externa (`N`).
- Inactivar una sección en uso se permite, con una advertencia: deja de salir en las
  listas y en el reporte de la inversión inicial.
- Crear y editar dejan auditoría con lo guardado o lo que cambió. Guardar sin
  cambios no escribe nada.

Diferencias con la pantalla anterior:

- Editar no guardaba: pedía un permiso mal escrito que nadie tiene. Ahora guarda con
  el permiso de editar.
- El código se podía cambiar aunque se usara.
- Un código con letras daba error al guardar, porque iba sin comillas en la consulta.
  Uno de más de dos caracteres no se revisaba.
- El nombre se guarda en mayúsculas; antes, como se escribía.
- Al crear se abre la sección creada. La búsqueda tiene filtros de tipo y estado.
- No quedaba auditoría.

## Dónde vive el código

- `modules/Presupuesto/SeccionesPresupuestales/`: `SeccionPresupuestal`,
  `SeccionesPresupuestalesRepository`, `FiltrosSecciones` e
  `InvalidSeccionPresupuestal`.
- Controlador:
  `app/Http/Controllers/Parametrizacion/Presupuesto/SeccionesPresupuestalesController.php`.
- Vistas: `Vistas/Parametrizacion/Presupuesto/SeccionesPresupuestales/`. JS:
  `assets/js/Parametrizacion/Presupuesto/secciones_presupuestales.js`.
- Pruebas: `tests/Unit/Modules/Presupuesto/SeccionesPresupuestales/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/secciones-presupuestales/getDataSearch` | Una página de resultados |
| POST | `…/secciones-presupuestales/getDataVer` | Una sección, sus vecinas y dónde se usa |
| POST | `…/secciones-presupuestales/save` | Crea |
| POST | `…/secciones-presupuestales/update` | Edita |
