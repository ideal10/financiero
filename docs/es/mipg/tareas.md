# Tareas (bandeja)

Herramientas MIPG › Procesos › Tareas. Cada funcionario ve lo asignado a
su cargo, ordenado por urgencia, y lo responde sin salir de la pantalla. Junta las tareas
internas y las radicaciones de [Atención al Ciudadano](atencion-ciudadano.md), que
llama externas.

Reemplaza a `plan-actareasbusca.php`, `plan-actareasmirar.php`,
`plan-actareasresponder.php`, `plan-tareaasignar.php`, `plan-tareabuscar.php`,
`plan-tareamirar.php` y a `mipg-tereasIdeal*.php` (una versión sin uso), que se
eliminaron. En el menú, «Gestión de Tareas Ideal 10» y «Asignar Tarea» quedan en
una sola opción, «Tareas».

## Qué hace

- **Mis tareas**: las pendientes en cuatro grupos (vencidas, vencen en tres días o
  menos, pendientes y por leer) y, aparte, las terminadas de 50 en 50.
- **Asignadas por mí**: las internas que asignó el usuario, con su avance («2 de 3
  contestaron»). Aquí se anulan.
- **Tarea abierta**: a la derecha de la lista, con lo que se pide, los archivos, el
  remitente si es externa, el historial y el cuadro para responder.
- **Nueva**: tipo, descripción, fecha límite, funcionarios (cada uno responde o solo
  lee, con su actividad) y archivos.
- **Excel y PDF**: todas las filas de la vista, con sus filtros.

`buscar?tarea=<código>` abre una tarea del usuario (`planacresponsables.codigo`);
`buscar?asignada=<número>`, una que asignó.

| Acción | Qué pasa con la tarea propia | Qué recibe el otro |
|---|---|---|
| Contestar | Queda contestada | Copia de solo lectura (opcional) |
| Consultar | Sigue pendiente | Una consulta por responder |
| Redirigir | Queda contestada | La tarea, por responder; un solo funcionario |
| Compartir | Sigue pendiente | Copia de solo lectura |

## Reglas

- Entrar y responder lo propio pide permiso de lectura; asignar y anular, de
  escritura. Al unir las dos opciones, quien podía escribir en cualquiera puede
  asignar.
- La tarea es del cargo al que se asignó (`planacresponsables.codcargo`), no de la
  persona: la ve y la responde quien tenga ese cargo activo en Parametrización ›
  Asignación de Cargos. Así, el reemplazo de quien está en vacaciones, incapacitado
  o se retiró la atiende (`AlcanceTarea`).
  - Si varios tienen el cargo, la ven todos y la cierra el primero que responda. La
    lista y el detalle dicen a nombre de quién está.
  - Quien deja el cargo deja de ver sus tareas abiertas y conserva las que terminó.
    Si nadie tiene el cargo, siguen con la persona a la que se asignaron.
  - Si la misma tarea se asignó por separado a varios del mismo cargo, cada uno ve
    solo la suya.
  - Al contestar, redirigir, consultar o leer, `usuariocon` pasa a ser el documento de
    quien lo hizo. A quién estaba asignada queda en la auditoría («Funcionario: antes
    → después»). Compartir no lo cambia.
- Nadie se puede enviar una tarea a sí mismo.
- Solo responde quien tiene la tarea o su cargo, mientras siga abierta y sin anular. El
  servidor lo comprueba con las filas bloqueadas.
- Nadie recibe dos veces la misma tarea.
- Una tarea por leer queda leída cuando el usuario la abre. La que se muestra sola
  al entrar no se marca.
- El tipo sugiere la fecha límite, pero vale la escrita; puede quedar vacía.
- Los textos de respuesta y consulta admiten 1000 caracteres.
- Toda acción deja auditoría con detalle, con la función «Tareas».

## Fuera de la bandeja

El menú lateral de Herramientas MIPG muestra cuántas tareas pendientes tiene el
usuario, por leer incluidas, junto a «Tareas» y a «Procesos», que la pliega
(`App\Navigation\OptionBadges`). Los demás módulos no hacen esa consulta. El panel
Tareas del inicio lista esas mismas tareas (`App\Home\HomeFeedRepository`); antes solo
mostraba las que el usuario se había asignado a sí mismo en el año.

## Datos

`planacradicacion` guarda las tareas (`tipot` `TR`) y las radicaciones (`RA`), cada
una con su numeración; por eso toda consulta usa número y `tipot`. Hay una fila de
`planacresponsables` por funcionario.

| `estado` del responsable | Significa |
|---|---|
| `AN` / `AC` | Por responder / contestada (o redirigida) |
| `AR` | Se la redirigieron; al contestar pasa a `AC` |
| `CN` / `CS` | Consulta por responder / contestada |
| `LN` / `LS` | Por leer / leída |

La migración `2026_12_22_000097` arregla las bases donde `tipot` era un número que
siempre guardaba 0: pasa a `enum('RA','TR')` según el tipo de cada radicación, amplía
`respuesta` y crea `planarchresponsables` si falta. La `2026_12_22_000098` une las
opciones del menú.

Los archivos van en `informacion/documentosradicados/<RA|TR>/<número>/`, y los de una
respuesta en `informacion/documentosradicados/responsables/<RA|TR>/<código>/`.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Lógica | `modules/Mipg/Tareas/`; el detalle, los archivos y los empleados salen de `modules/Mipg/AtencionCiudadano/` |
| Controlador | `app/Http/Controllers/Mipg/Procesos/TareasController.php` |
| Rutas | `routes/mipg.php` |
| Vistas y Vue | `Vistas/Mipg/Procesos/Tareas/`, `assets/js/Mipg/Procesos/tareas.js` |
| De quién es cada tarea | `modules/Mipg/Tareas/AlcanceTarea.php` |
| Pruebas | `tests/Unit/Modules/Mipg/Tareas/` |

Rutas, bajo `mipg/procesos/tareas/`: `buscar`, `crear`; JSON `listado`, `detalle`,
`funcionarios`, `datos-iniciales`, `leer`, `responder`, `guardar`, `anular`; archivos
`excel`, `pdf`.

## Se conservó

- Una tarea ya figura vencida el mismo día de su fecha límite, y también una
  contestada ese día.
- Los días hábiles que sugiere el tipo no descuentan festivos.
- La primera respuesta marca toda la tarea como contestada en
  `planacradicacion.estado`, aunque falten otros. El avance que se muestra sale de
  los responsables, no de ahí.
- Una consulta recibida no se puede redirigir.
- El archivo que pide el tipo no se exige; la pantalla avisa.
- Al anular, las filas de los responsables no cambian.

## Cambió a propósito

- Desde el 2026-12-24 las tareas se ven por cargo; antes, solo la persona asignada.
- Compartir sin contestar ahora guarda; antes pedía confirmar y no hacía nada.
- El PDF y el Excel funcionan; antes abrían páginas que no existían.
- Las redirigidas y las consultas también vencen.
- Una anulada pasa a terminadas; antes seguía pendiente en la bandeja.
- Lo que se hace en una externa ya no toca la interna del mismo número.
- El número, la fecha y la hora se toman al guardar, en una transacción. Si algo
  falla, no se guarda nada.
- Un texto demasiado largo se rechaza en vez de cortarse. Los saltos de línea se
  guardan normales; los antiguos (`&lt;br/&gt;`) se leen bien.
- La fecha límite no puede ser anterior al día en que se asigna.
- Al asignar ya no se piden medio de respuesta, medio de recepción ni hora límite:
  eran campos de las radicaciones.
- Los funcionarios se nombran con nombres primero
  ([Nombre de un tercero](../tesoreria/terceros.md#nombre-de-un-tercero)); antes,
  apellidos primero.

## Cómo se verificó

El 2026-12-22, contra `cubarral_alcal` (13 responsables de 9 funcionarios, todos sin
responder), la consulta nueva devolvió las mismas filas que la legacy para cada uno.
En una copia desechable de esa base se corrieron las migraciones y se probaron, por
el controlador, asignar, leer, consultar, contestar, anular, Excel y PDF. Redirigir,
compartir y los archivos están cubiertos por las pruebas. El aspecto se revisó en
capturas; falta usarla en el navegador.
