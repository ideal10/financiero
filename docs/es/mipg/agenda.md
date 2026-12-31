# Agenda

**Herramientas MIPG › Procesos › Agenda** (`mipg/procesos/agenda`). La agenda de cada
usuario. También se abre desde el inicio y desde el botón «Agenda» de las pantallas
anteriores. No pide permiso, porque cada quien solo ve y cambia lo suyo: el permiso de
la opción, que se da en los perfiles, solo decide quién la ve en el menú. Sale con el
menú de MIPG, salvo para quien no tiene ninguna opción de ese módulo.

La opción es la antigua «Agenda Spid». La migración `2026_12_22_000107` le pasó los
permisos y los favoritos de la que estaba en Planeación, que sigue oculta, y la
`2026_12_22_000108` ocultó «Agenda Ideal», que la repetía, y le pasó sus permisos.

Reemplaza a `plan-agenda.php`, `plan-agendabusca*.php`, `plan-agendaevento.php`,
`plan-agendalertas.php`, `plan-agendarecordatorio.php`, `plan-alertasbusca*.php`,
`plan-alerecordatorios.php` y `alertas.php`, que se eliminaron. Las direcciones
`plan-agenda.php`, `plan-agendabusca.php` y `principal/agenda` (la primera de esta
pantalla) redirigen a la nueva, con sus parámetros.

## Qué hace

- **Mes, Semana y Día**: el calendario. Un doble clic en un día, o en una hora, crea
  un evento ahí. El mes ocupa el alto de la ventana y cada día muestra los eventos que
  caben; «N más» abre el día. Al lado: los vencidos, las invitaciones por responder y los
  recordatorios del día.
- **Lista**: todos los eventos, con filtros por texto, estado, tipo, prioridad y fechas.
- **Evento**: se marca cumplido, se reabre, se aplaza, se edita o se elimina.
- **Repetición**: cada semana, mes o año. Al editar o eliminar se escoge «Solo este»
  o «Este y los siguientes».
- **Invitados**: funcionarios con usuario activo, que aceptan o rechazan.
- **Recordatorios**: avisan todos los días hasta la fecha del evento.
- **Plazos**: las fechas límite de las tareas pendientes del usuario y de sus
  radicaciones ([Tareas](tareas.md)) salen en el calendario.
- **Otro calendario**: un evento, o lo que se ve, en un archivo `.ics`; o un enlace que
  abre el evento en Google Calendar u Outlook. Los datos solo salen si el usuario da clic.
- **Avisos**: en cualquier página del sistema, abajo a la derecha.

`?evento=<id>` y `?recordatorio=<código>` abren uno; `?nuevo=1`, el formulario.

## Reglas

- Un evento vence cuando llega su hora final, no al otro día. Desde ese momento sale
  del inicio, aunque la página siga abierta. Para un invitado, un evento que terminó
  queda cumplido, no vencido.
- Solo su dueño lo cambia. El servidor lo comprueba con la fila bloqueada.
- Un evento rechazado sale de la agenda del invitado. Se puede cambiar la respuesta
  mientras el evento no termine.
- Si el evento cambia de fecha o de hora de inicio, se vuelve a preguntar a los
  invitados y se vuelve a avisar.
- Cada repetición es una fila propia, unida a las demás por `serie`; máximo 120. En un
  mes sin ese día se usa el último.
- «Este y los siguientes» solo toca los que siguen pendientes.
- Un aviso se entrega una vez, y otra cada vez que se cumple su frecuencia, hasta que el
  evento termina. Queda en pantalla hasta que se cierra, máximo una hora.
- Los recordatorios avisan entre su hora y las 8 p. m.
- Todo cambio deja auditoría con detalle, con las funciones «Agenda» y «Recordatorios
  de la agenda», en la opción «Agenda».

## Datos

| Tabla | Qué guarda |
|---|---|
| `agenda` | Los eventos. `usrecibe` es el dueño; `estado` `A` pendiente, `C` cumplido; `fechaverificacion`, el último aviso |
| `agenda_invitados` | Los invitados, su respuesta y lo que ya se les avisó |
| `alertasdiarias` | Los recordatorios |
| `dominios` | Tipos (`TIPO_EVENTO_AG`), que se administran en [Eventos Agenda](parametros-mipg.md), y prioridades (`PRIORIDAD_EVENTOS_AG`) |

La migración `2026_12_22_000100` agregó `id`, `lugar`, `enlace`, `aviso_minutos` y
`serie`, y creó `agenda_invitados`. Corre al iniciar sesión: con una sesión abierta
antes, el inicio muestra la agenda vacía hasta volver a entrar.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Lógica | `modules/Mipg/Agenda/` |
| Controlador | `app/Http/Controllers/Mipg/Procesos/AgendaController.php` |
| Rutas | `routes/mipg.php`; las direcciones viejas, `routes/general.php` |
| Vistas y Vue | `Vistas/Mipg/Procesos/Agenda/`, `assets/js/Mipg/Procesos/agenda.js` |
| Avisos | `assets/js/utils/avisos_agenda.js`, que cargan `Vistas/Templates/Components/topBarMark.php` y `Vistas/Templates/stylebook.php` |
| Panel del inicio | `Vistas/General/inicio.php`, `assets/js/Components/endedItems.js` |
| Pruebas | `tests/Unit/Modules/Mipg/Agenda/` |

## Cambió a propósito

- Las tres búsquedas (vigentes, vencidos, cumplidos) son una lista con filtros.
- Dos eventos pueden empezar a la misma hora; antes el segundo reemplazaba al primero o
  se confundía con él, porque la fecha y la hora eran la clave.
- Las páginas de búsqueda cumplían y borraban sin comprobar de quién era el evento, y
  ponían lo recibido dentro del SQL. Ya no.
- El tiempo del aviso se escoge en minutos, horas o días. En los eventos guardados, un
  mes cuenta como 30 días y «el mismo día» queda en una hora antes.
- El aviso de `alertas.php` solo estaba en tres páginas de nómina y usaba funciones de
  MySQL que PHP ya no tiene.
- Los invitados se nombran con nombres primero
  ([Nombre de un tercero](../tesoreria/terceros.md#nombre-de-un-tercero)); antes,
  apellidos primero.

## Cómo se verificó

Con pruebas automáticas sobre una base temporal que parte de las tablas anteriores y
corre la migración. La pantalla no se ha probado en el navegador.
