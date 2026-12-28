# Banco de proyectos (Parametrización)

Parametrización > Planeación > Banco de proyectos: los proyectos de inversión, con sus
fuentes, valores y actividades por meta del [plan indicativo](plan-indicativo.md). Para
certificarlos hay que [inscribirlos](inscripcion-proyectos.md).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/banco-proyectos/buscar` | `r` |
| Crear | `/planeacion/procesos/banco-proyectos/crear` | `w` |
| Ver y editar | `/planeacion/procesos/banco-proyectos/ver/{id}` | `r`; `u` para guardar; `d` para anular |

## Pasos

1. **Proyecto**: nombre, BPIN, responsable, fecha, estado del proyecto, plan de desarrollo,
   programa, sección y dependencia. El sector y el subprograma salen del programa.
2. **Recursos**: arriba, las metas del programa, cada una con lo que lleva y con "Por
   corregir" si algo está mal; abajo, las fuentes de la meta escogida, con su año, medio de
   pago, valor inicial, modificaciones y valor vigente. Se agregan varias a la vez y el cursor
   queda en el valor de la primera. Las adiciones, reducciones y traslados se abren en cada
   fuente.
3. **Actividades** de cada indicador. No son obligatorias, pero la
   [solicitud](solicitud-proyecto.md) las pide.
4. **Revisar y guardar**. Ver abre en este paso; sin permiso para editar, o con el proyecto
   anulado, muestra solo este resumen.

## Reglas

- El BPIN tiene 13 caracteres o más y hace falta al menos una fuente.
- No hay dos proyectos activos con el mismo BPIN, plan, sección y dependencia.
- El programa debe tener un plan indicativo activo. Cambiar el plan o el programa quita las
  fuentes y actividades.
- Una fuente nueva debe ser de una meta del programa, estar en el catálogo de fuentes y
  tener un año del plan de desarrollo. No se repite la misma meta, fuente, año y medio de pago.
- Lo que no se cambia no se vuelve a revisar: un proyecto se puede corregir aunque su
  dependencia, su responsable o una de sus metas ya no estén activos.
- Las dependencias son las del año de la última actualización; en un proyecto nuevo, las
  del año de registro.
- Una fuente que está en una solicitud sin anular no se puede quitar ni cambiar por otra, y
  el proyecto conserva su BPIN y dependencia. Sus valores sí se corrigen.
- Se anula en Ver, si no tiene una inscripción activa ni está en una solicitud sin
  anular. Un proyecto anulado no se reactiva ni se modifica.
- Si el proyecto cambió mientras se editaba, no se guarda y se pide volver a abrirlo.

## Valor inicial, adiciones y traslados

Cada fuente guarda por separado su valor **inicial**, la **adición**, la **reducción**, el
**traslado crédito** (recibe) y el **traslado contracrédito** (entrega). El **valor vigente** lo
calcula el servidor con los cinco y es el que usan la solicitud y los reportes.

- Al guardar una [modificación al proyecto](modificacion-proyecto.md), sus rubros mueven solos la
  parte que les toca, sin esperar a que el acto se finalice. Si se cambian o se quitan, el banco
  los sigue. El inicial no cambia. En el resumen, debajo de la fuente, se ve qué acto la modificó.
- Los cinco valores se pueden corregir a mano. No pueden ser negativos, ni dejar el vigente en
  negativo. Lo escrito a mano se conserva cuando después llega una modificación.
- Una fuente con modificaciones no se puede quitar ni cambiar por otra, ni se puede cambiar el BPIN
  o la dependencia del proyecto: primero se quita el rubro en Modificación al proyecto.
- Las modificaciones hechas solo en Presupuesto no llegan al banco: se escriben a mano.

Los valores que ya había se separaron una vez (migración `2026_12_26_000127`, `SeparacionValores`).
Si el valor del banco era igual al definitivo de Presupuesto (con menos de $1 de diferencia), tomó
sus partes. Si no, todo quedó como inicial, para corregirlo a mano. Después se aplicaron las
modificaciones al proyecto que el valor no traía.

## Buscar

Abre con todos los proyectos, sin fecha inicial. El código busca solo ese proyecto; el texto
(BPIN o nombre) y el número de solicitud ignoran las fechas. El Excel lleva todas las páginas,
con los anulados en gris y sin sumar. Estados: **Por inscribir**, **Inscrito** y **Anulado**.

## Avisos

No impiden guardar:

- falta inscribir el proyecto, o la inscripción quedó con otro valor (se actualiza al guardarla);
- hay fuentes en cero, o con más valor certificado que el que tienen en el banco;
- hay indicadores sin actividades;
- la sección no tiene dependencias en ese año, o el programa no tiene indicadores.

## Auditoría

Al crear se guardan los datos del proyecto y una fila por fuente y por actividad. Al editar,
solo lo que cambió, como «antes → después», con las filas quitadas y agregadas; al anular, el
cambio de estado. Lo lee `modules/Planeacion/Auditoria/`.

## Qué cambió frente a la pantalla anterior

- Guardar pide `w` para crear y `u` para editar; antes el servidor solo revisaba `r`.
- El servidor revisa plan, programa, meta, fuente, año, dependencia y responsable, y deduce el
  sector y el subprograma. Antes guardaba lo que llegara, incluidos el estado y la fecha de
  actualización.
- Las revisiones, el guardado y la auditoría van en una sola transacción.
- Editar conserva las filas que siguen; antes borraba y volvía a crear todas.
- Una fuente cuya meta ya no está en el plan indicativo se ve y se conserva; antes se perdía al
  guardar.
- Una fuente solicitada ya no se puede quitar.
- Un proyecto con un código que ya no está en su catálogo se ve sin ese nombre; antes no salía.
- Un código que no existe abre el último proyecto, como antes.

## Dónde vive el código

- Controlador: `app/Http/Controllers/Planeacion/Procesos/BancoProyectosController.php`.
- En `modules/Planeacion/BancoProyectos/`: `BancoProyectosRecorder` (crear, editar y anular),
  `BancoProyectosRepository` y `BancoProyectosSearch` (consultas), `NuevoProyecto` y
  `NuevosRecursos` (lo que llega del formulario), `CatalogoBanco` (lo que se puede elegir),
  `RecursosBanco` (las partes del valor y las modificaciones), `SolicitudesDelBanco` (lo
  solicitado y certificado) y `BancoProyectosSpreadsheet`.
- Vistas: `Vistas/Planeacion/Procesos/BancoProyectos/`; JS: `banco_proyectos.js` y
  `banco_proyectos_buscar.js`, en `assets/js/Planeacion/Procesos/`.
- Rutas POST: `datos-iniciales`, `datos`, `indicadores`, `dependencias`, `guardar`, `anular`,
  `busqueda` y `excel`.

## Cómo se comprobó

Con los 38 proyectos reales: se leen, pasan las reglas de guardar y conservan nombre, fuentes y
valor total. Reglas, consultas y Excel: `tests/Unit/Modules/Planeacion/BancoProyectos/`. Las
pantallas se recorrieron en el navegador con datos reales y el guardado simulado.
