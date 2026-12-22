# Parámetros de MIPG: anexos, áreas, dependencias, cargos, asignación de cargos, tipos de tareas y eventos de la agenda

Siete pantallas de Parametrización › MIPG con la misma forma: Buscar, Crear y
Ver, que también edita.

| Pantalla | Ruta, bajo `parametrizacion/mipg/` | Tabla | Reemplaza a (eliminadas) |
|---|---|---|---|
| Archivo Anexo | `archivo-anexo/` | `calanexos` | `meci-buscaanexos.php`, `meci-anexos.php`, `meci-editaanexos.php` |
| Áreas | `areas/` | `admareas` | `mipg-areas_{buscar,crear,editar}.php` |
| Dependencias Entidad | `dependencias/` | `planacareas` | `mipg-dependencias_{buscar,crear,editar}.php` |
| Cargos Administrativos | `cargos-administrativos/` | `planaccargos`, `planaccargos_requisitos` | `mipg-cargosAdm{Buscar,Crear,Editar}.php` |
| Asignación de Cargos | `asignacion-cargos/` | `planestructura_terceros` | `mipg-asignarCargos{Buscar,Crear,Editar}.php` |
| Tipos de Tareas | `tipos-tarea/` | `plantiporadicacion` | `plan-tipotarea{buscar,sas,seditar}.php` |
| Eventos Agenda | `eventos-agenda/` | `dominios` (`TIPO_EVENTO_AG`) | `plan-eventosbuscar.php` |

Ninguna tenía PDF ni Excel, y las nuevas tampoco.

## Qué hacen

- **Buscar**: trae todos los registros y los filtra mientras se escribe, sin
  distinguir tildes. El interruptor activa o desactiva, previa confirmación. Un
  doble clic abre el registro.
- **Crear**: el código se asigna al guardar.
- **Ver**: muestra el registro, pasa al anterior y al siguiente, y lo edita si
  el usuario tiene permiso. Sin él, solo muestra los datos.

## Reglas

- **Áreas**: el nombre se guarda sin tildes y con cada palabra en mayúscula
  inicial, y no se repite. El código tiene dos caracteres; el último es 99.
- **Dependencias**: el nombre sigue la misma regla que el de las áreas.
  «Pertenece a» ofrece las activas, más la actual si ya no lo está.
- **Cargos**: nombre (sin tildes, no se repite), dependencia y nivel salarial
  son obligatorios. Los requisitos salen de Caracterización de cargos; el panel
  aparece solo si hay alguno activo.
- **Asignación**: el funcionario es un tercero activo marcado como empleado. No
  puede tener dos veces el mismo cargo.
- **Tipos de tareas**: su plazo sugiere la fecha límite de una
  [tarea nueva](tareas.md). Si el tipo no pide respuesta, o es «Sin límite», queda
  en 0 días. La tabla también guarda los tipos de radicación (`radotar` `RA`):
  comparten la numeración, pero esta pantalla solo lee y cambia los de tarea
  (`TA`).
- **Eventos Agenda**: los tipos de evento que ofrece la [agenda](../planeacion/agenda.md).
  Uno inactivo no se ofrece, pero los eventos que ya lo tienen lo conservan. Máximo 99,
  porque `agenda.evento` tiene dos caracteres.
- Permisos: `r` para buscar y ver, `w` para crear, `u` para editar y cambiar el
  estado.
- Crear, editar y cambiar el estado dejan auditoría con detalle.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Lógica | `modules/Mipg/{ArchivoAnexo,Areas,Dependencias,CargosAdministrativos,AsignacionCargos,TiposTarea,EventosAgenda}/` |
| Transacción, auditoría y estado | `modules/Mipg/EscrituraParametro.php` |
| Controladores | `app/Http/Controllers/Parametrizacion/Mipg/`; lo común en `ParametroMipgController` y, con Entidad, en `PantallaMipgController` |
| Rutas | `routes/parametrizacion.php` |
| Vistas | `Vistas/Parametrizacion/Mipg/Parametros/`: `buscar`, `formulario` y los campos de cada pantalla (`_areas.php`, …) o su consulta (`_consulta.php`) |
| Vue | `assets/js/Parametrizacion/Mipg/`: `parametro.js` y el archivo de cada pantalla |
| Pruebas | `tests/Unit/Modules/Mipg/` |

Rutas de cada pantalla: `buscar`, `crear`, `ver/{codigo}`; JSON por POST
`listado`, `opciones`, `datos`, `guardar`, `estado`.

La opción del menú apunta a `…/buscar`. Mientras el menú de una base no se
sincronice, los permisos se leen de la opción anterior (p. ej.
`mipg-areas_buscar`). Las migraciones `2026_12_22_000094`, `000095`, `000099` y `000101` ocultan las opciones sin
llave que aún abrían las páginas eliminadas.

## Se conservó

- Un anexo guarda el nombre como se escribe y puede repetirse. Los anexos con el
  estado vacío no se listan.
- Un cargo puede ser su propio jefe: así está el alcalde en alguna base.
- Una dependencia puede pertenecer a sí misma, y la que pertenece a una que ya no
  existe figura como «0 - NINGUNO».
- Las listas de jefes, dependencias y niveles incluyen los inactivos.
- Una asignación inactiva también cuenta como repetida.
- Una asignación cuyo cargo o tercero ya no existe se lista sin ese nombre.

## Cambió a propósito

- **Áreas**: el código se compara como texto. Antes se comparaba como número y
  modificar el área `1` modificaba también la `01`; varias bases tienen las dos.
- **Asignación**: guardar sin cambios ya no responde que la asignación existe.
  Quien ya tiene el cargo puede seguir en él aunque deje de ser empleado activo.
- **Cargos**: el tipo y el grado también se piden al crear. Editar conserva los
  requisitos inactivos que el cargo tenía; antes los borraba.
- **Dependencias**: si la dependencia superior quedó inactiva, el formulario la
  sigue mostrando; antes el campo salía en blanco.
- **Tipos de tareas**: si pide respuesta, los días van de 1 a 3650; antes aceptaba
  0. El nombre y la descripción admiten cualquier signo; antes se borraban.
- **Eventos Agenda**: vuelve a crear y editar; las páginas que abría
  (`plan-eventos.php`, `plan-eventoseditar.php`) ya no existían. El interruptor ahora sí
  cambia lo que ofrece la agenda.
- El código se toma al guardar; antes, al abrir la página en cargos y
  dependencias.
- El servidor comprueba los permisos y los datos.
- La auditoría queda solo en `auditoria`; `mipg_auditoria` no la leía nadie.
- Archivo Anexo ya no pagina, y la columna «Tipo de cargo» de la lista de cargos
  se llama «Nivel salarial», que es lo que muestra.

## Cómo se verificó

El 2026-12-22 se comparó la lista de las páginas anteriores con la nueva, fila
por fila, en seis bases locales. Coinciden en filas, orden y valores, salvo los
espacios repetidos o finales en el nombre de cinco funcionarios, que ya no
salen. Los tipos de tareas se compararon el mismo día con los cuatro de
`cubarral_alcal`: mismas filas y orden.
