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

## Valor inicial, adiciones y traslados

Cada fuente guarda por separado su valor **inicial**, la **adición**, la **reducción**, el
**traslado crédito** (recibe) y el **traslado contracrédito** (entrega). El **valor vigente** lo
calcula el servidor con los cinco y es el que usan la solicitud y los reportes.

- Al guardar una [modificación al proyecto](modificacion-proyecto.md), sus rubros mueven solos la
  parte que les toca, sin esperar a que el acto se finalice. Si se cambian o se quitan, el banco
  los sigue. El inicial no cambia. Debajo de la fuente se ve qué acto la modificó.
- Los cinco valores se pueden corregir a mano. No pueden ser negativos, ni dejar el vigente en
  negativo. Lo escrito a mano se conserva cuando después llega una modificación.
- Una fuente con modificaciones no se puede quitar ni cambiar por otra, ni se puede cambiar el BPIN
  o la dependencia del proyecto: primero se quita el rubro en Modificación al proyecto.
- Si los valores cambiaron mientras se editaba, no se guarda y se pide volver a abrir el proyecto.
- Las modificaciones hechas solo en Presupuesto no llegan al banco: se escriben a mano.

Los valores que ya había se separaron una vez (migración `2026_12_26_000127`, `SeparacionValores`).
Si el valor del banco era igual al definitivo de Presupuesto (con menos de $1 de diferencia), tomó
sus partes. Si no, todo quedó como inicial, para corregirlo a mano. Después se aplicaron las
modificaciones al proyecto que el valor no traía.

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
  En `modules/Planeacion/BancoProyectos/`: `BancoProyectosRecorder` (anular), `NuevosRecursos` (lo
  que llega del formulario), `RecursosBanco` (las partes del valor y las modificaciones) y
  `SeparacionValores`.
- Vistas: `Vistas/Planeacion/Procesos/BancoProyectos/`; `_formulario.php` es el mismo en crear
  y en ver.
- JS: `assets/js/Planeacion/Procesos/banco_proyectos.js` y `formulario_comun.js` (cambios sin
  guardar, requisitos y paneles que se pliegan), común a las tres pantallas.
