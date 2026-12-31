# Auditoría

Esta guía describe **Administración › Reportes › Auditoría**
(`/administracion/reportes/auditoria`): las acciones registradas en la tabla
`auditoria`, su detalle, el PDF y el Excel. La pantalla solo lee.

## Qué hace

- **Filtros**: fechas (del 1 de enero a hoy), módulo, función, acción, usuario,
  documento o rol, y consecutivo. Se combinan todos. **Buscar** los aplica; las
  páginas y la exportación siguen con los ya aplicados, aunque se estén editando.
  **Limpiar** vuelve a los de la apertura, con 25 por página, y busca una vez.
  El módulo **Presupuesto**, reemplazado por Presupuesto CCPET, no sale en la lista: solo
  aquí (`AuditoriaRepository::modules()`), sigue en el catálogo del sistema.
- **Resumen**: tres tarjetas, debajo de los filtros (ver abajo).
- **Pestañas**: Reporte y Graficas Indicadores Auditoria, en el mismo panel que su contenido.
- **Reporte**: los registros del más reciente al más antiguo.
- **Ver**: los datos del registro y su detalle, si lo tiene; y **Ver historial**, con todo
  lo que se hizo sobre el mismo registro (ver abajo).
- **PDF**: todo lo que muestra la pantalla con los filtros aplicados (ver [El PDF](#el-pdf)).
- **Excel**: lo mismo, en cinco hojas y con todos los registros (ver [El Excel](#el-excel)). Los dos se llaman
  `reporte_auditoria_` y un número distinto en cada exportación (los milisegundos).
- **Graficas Indicadores Auditoria**: cuándo, dónde, quién y qué (ver abajo).

## Tarjetas

Se calculan en el servidor (`AuditoriaRepository::summary()`) sobre todos los registros
que cumplen los filtros, no solo los de la página:

- **Total de acciones**: cuántos registros hay. Es el mismo total con que se pagina.
- **Usuarios activos**: cuántos usuarios distintos los hicieron.
- **La que depende de los filtros** (`Desglose`): lo que más se repite del primer nivel que
  no se ha elegido, con cuántas acciones son y qué porcentaje del total. En un empate sale
  el primero por nombre y dice con cuántos empata.

| Filtros elegidos | Muestra |
|---|---|
| Sin módulo (con o sin acción o función) | Módulo más activo |
| Módulo, sin función (con o sin acción) | Función más utilizada |
| Módulo y función | Acción más frecuente |
| Módulo, función y acción | No sale |

Llegan en la misma respuesta que la tabla, así que cambian a la vez: al pulsar **Buscar**
o Enter. Editar un campo sin aplicarlo no cambia nada; la etiqueta del resumen dice el
rango aplicado.

Los filtros se pliegan con la lengüeta de su tarjeta, y el resumen y los indicadores con **Ocultar** y
**Mostrar**. Al abrir la pantalla salen los dos;
plegarlos no borra los filtros. La tabla tiene un alto máximo (580 px u 80% de la ventana), con desplazamiento propio y el encabezado fijo.

## Gráficas

Salen de los mismos registros y filtros que la tabla (`GraficasAuditoria`). Se piden al
abrir la pestaña y al buscar con ella abierta; cambiar de página no las repite.

| Orden | Gráfica | Responde | No sale |
|---|---|---|---|
| 1 | Actividad por día (**Por fecha**, el calendario) o por día y hora (**Por horario**) | En qué días y horas se concentra | |
| 2 | Acciones por módulo, o por función con un módulo elegido (barras) | Dónde se concentra | Con módulo y función |
| 3 | Acciones por usuario (barras) | Quién la genera | |
| 4 | Actividad por rol (barras partidas, con selector) | Qué hace cada rol | |
| 5 | Acciones por tipo (barras) | Qué se hace | Con una acción elegida |
| 6 | Actividad por mes/día (líneas) | Cuándo sube o baja la actividad | |

- **Por fecha** y **Por horario**: los dos botones de la misma tarjeta, con cualquier rango. Los
  datos de ambas llegan juntos, así que cambiar no consulta al servidor; la elegida se conserva
  al volver a buscar.
- **Por horario**: suma las semanas del rango en 7 días por 24
  horas (`MapaActividad`). Cada color es un tramo igual, de cero a la casilla con más acciones.
- **Por fecha**: cada casilla es una fecha y cada columna
  una semana (`CalendarioActividad`); las fechas fuera del filtro no salen. Los colores reparten
  por igual los días con actividad: con tramos iguales, casi todos saldrían del mismo. Al señalar
  una fecha dice su total y las acciones de cada tipo.
- **Doble clic en una fecha** del calendario: abre **Auditoría del día** con sus registros, de 25
  en 25. Los pide a `auditoria/datos` con los filtros aplicados y solo cambia las fechas. Cerrarlo
  no toca el reporte.
- **Doble clic en una casilla** de Por horario: abre **Auditoría por horario**, la misma ventana, con
  los registros de ese día de la semana y esa hora en el rango del reporte (`dia_semana`, de 1,
  lunes, a 7, y `hora`, de 0 a 23, en `auditoria/datos`). Son los que cuenta la casilla; en una sin
  actividad, dice que no hay.
- Si falta una fecha en el filtro, el rango va hasta el primer o el último registro (`RangoFechas`).
  En los dos mapas el gris es cero.
- **Rol**: las 10 funciones que más usa (dice de cuántas), cada barra partida por tipo de acción
  (`ActividadPorRol`). No va solo por tipo porque Crear domina en casi todos los roles. El
  selector trae los roles que hay en los resultados y empieza en el que tiene más acciones;
  cambiarlo no consulta al servidor ni toca los filtros. Es el rol que el usuario tiene hoy.
- **Mes/día**: por día hasta 31 días, por semana (desde el lunes) hasta 183, por mes hasta
  cinco años y luego por año; lo dice junto al título. Lo que no tuvo acciones va en cero.
- Las barras muestran los 10 con más y dicen de cuántos. La acción no va en torta: Crear es
  casi tres cuartos y las demás no se distinguirían.
- **Registros con la hora adelantada 5 horas**: los que la migración `2026_05_14_000019` y la
  `000020` copiaron de `hum_auditoria` y `ccpet_auditoria` (de enero de 2025 al 14 de mayo de
  2026). Allá la fecha la ponía la base de datos (`current_timestamp()`), que está en UTC; las
  pantallas de hoy la ponen desde PHP, en hora de Bogotá. Queda alguno más nuevo, de
  `insertAuditoria()` en `funcionesSP.inc.php`, que usa `NOW()`. Se muestran como están guardados,
  en la tabla y en las gráficas.

## Indicadores de actividad inusual

Una sección plegable encima de las gráficas, con una tarjeta por indicador
(`IndicadoresActividad`). Llegan con las gráficas (`auditoria/graficas`). **Ver casos** abre
quién, cuándo, cuánto, qué es lo habitual y por qué se señala; el ojo de cada caso, sus registros.
Orientan una revisión: no prueban que algo esté mal.

| Indicador | Se señala | Comparado con | Historial mínimo |
|---|---|---|---|
| Volumen inusual por usuario (`VolumenInusual`) | Un día con 20 operaciones o más, sobre el umbral de esa fecha | Los días anteriores **del mismo usuario**: ver [El umbral del volumen](#el-umbral-del-volumen) | 20 días con actividad |
| Incremento de anulaciones (`AnulacionesInusuales`) | Un día con 5 o más de un usuario, sobre su límite y el doble de su proporción; o una semana con 10 o más entre todos | Sus días anteriores; las semanas anteriores | 20 días; 8 semanas |
| Horarios poco frecuentes (`HorarioPocoFrecuente`) | Lo registrado en horas con actividad en menos del 5% de los días | Los días anteriores del mismo tipo (hábil o fin de semana), de toda la entidad | 30 días de ese tipo |
| Ediciones repetidas (`EdicionesRepetidas`) | Un registro con 5 ediciones o más en un día, sobre el límite | Los registros editados antes en la misma función | 10 registros |

- **Límite** (`LimiteHabitual`): el tercer cuartil más tres veces la distancia entre el primero y
  el tercero. No usa el promedio, que unos pocos días muy altos subirían.
- **Filtros**: las fechas deciden qué se señala; el historial es siempre todo lo anterior a cada
  día, así que un caso no cambia cuando llegan registros nuevos. Los demás filtros también
  aplican. Si uno impide comparar, como el consecutivo en el volumen, la tarjeta dice "No aplica"
  y por qué.
- **Sin repetir**: las horas raras de un usuario en un día son un caso; no se señala a quien ya
  trabajó a esa hora tres días; una semana no cuenta los días de anulaciones ya señalados.
- **Desde el 15/05/2026** (`IndicadoresActividad::SINCE`), menos las ediciones: antes solo
  se auditaban unas 10 funciones, de nómina y presupuesto, y desde mayo más de 45. Con esa
  referencia todo lo de después parecería un aumento. Además, su hora está adelantada.
- **Sin historial**: los usuarios que no se pueden comparar se nombran en el detalle del
  indicador; no se señalan.
- **Hora adelantada**: las funciones con algún registro así no entran en los horarios. Se
  reconocen porque un registro posterior, con un id mayor, tiene una hora anterior
  (`AuditoriaRepository::functionsWithDisplacedTime()`). No se corrige ninguna hora.
- **Consecutivo que no es de un registro**: Tercero contribuyente, por ejemplo, guarda casi
  siempre "1". El que aparece en la mitad de los días de su función, o más, no cuenta.
- **Lo que no se puede comparar todavía**: un mes con el mismo mes del año anterior. Hará falta más
  de un año de registros completos.

### El umbral del volumen

No hay procesos ni fechas escritos en el código: todo sale del historial del usuario. El umbral de
un día es la suma de dos partes.

1. **Lo que suele hacer cada mes por esos días**, función por función (`CicloMensual`). De cada mes
   anterior se toma el día más alto, a 5 días o menos de la misma fecha; cuenta lo que alcanzó al
   menos la mitad de los meses, y nunca menos de dos. Aquí sí cuentan los meses anteriores a mayo.
2. **El límite de lo demás**: lo que no es de un ciclo, comparado con lo mismo de sus días
   anteriores. Se calcula con todos, con los de la misma época del mes y con los de su tipo (hábil
   o fin de semana), estos dos con 10 días como mínimo, y vale el más alto.

Así una nómina de 50 registros no se señala el mes siguiente, pero sí una de 120, u otra función
que haga 60 el mismo día. En el historial a 30/12/2026:

- **Descuentos de nómina**: un día al mes con 44 a 50, entre el 20 y el 27. **Liquidaciones**: picos
  de 22 a 107 entre el 22 y el 31, y a veces hasta el 6. **Preliquidaciones**: repartidas, sin un
  solo pico. **Contratos laborales**: picos sueltos (enero, abril, agosto y septiembre), no un ciclo.
- También tienen ciclo la nómina de empleados, los egresos de nómina y la conciliación bancaria.
- De 23 días señalados con la comparación anterior (cierres del 25 al 5) quedaron 14.

Un proceso que cambia de usuario se señala hasta que el nuevo lo haya hecho dos meses. Los ciclos
de más de un mes, como los trimestrales o anuales, no se reconocen: hay menos de un año de historial.

### Qué dice cada caso

**Detectado** es lo que pasó; **Habitual**, lo típico, que es la mediana y no un promedio ni un máximo; el
**umbral**, lo máximo esperado. El motivo dice los tres. En los horarios no hay umbral por usuario:
Habitual es en cuántos de los días anteriores hubo actividad a esa hora, en toda la entidad.

## El PDF

`AuditoriaPdf` lleva, en este orden: los filtros, las tarjetas del resumen, los indicadores con su criterio
y sus casos, las gráficas y los registros. Sale igual desde cualquiera de las dos pestañas.

- Las gráficas se dibujan en el servidor (`App\Pdf\DrawsCharts`, compartido con el Tablero de proyectos) con los
  mismos datos de la pantalla. Los colores y cortes de los mapas están en `NivelesActividad`, y deben ser
  los de `auditoria_graficas.js`.
- Donde la pantalla da a elegir van todos: el mapa por fecha **y** por horario, y una gráfica por cada **rol**.
- En papel no se puede señalar una casilla: las cantidades van escritas. En el calendario, solo si caben (hasta
  unas 40 semanas); con más de 53 semanas sigue en otra franja debajo.
- **El listado admite hasta 2,000 registros**. Con más se omite y el PDF lo dice; lo demás sale completo. Antes no se
  podía exportar.
- No lleva firmas: no está en el catálogo de Firmas pdf.

## El Excel

`AuditoriaSpreadsheet` lleva cinco hojas:

1. **Registros**: todos los que cumplen los filtros, sin límite. Es la de siempre y la primera; antes se llamaba Auditoría.
2. **Resumen**: los filtros, las tarjetas y cuántos casos tiene cada indicador.
3. **Indicadores**: cada uno con su criterio, sus avisos y sus casos.
4. **Gráficas** (`HojaGraficas`): son gráficas de Excel, que se pueden editar, cada una con su tabla a la derecha. Va una por rol.
5. **Mapas de actividad** (`HojaMapas`): por fecha y por horario. Cada casilla es una celda con su cantidad y el color de su nivel.

Sin registros solo van las dos primeras. Los nombres, colores y frases que comparten el PDF y el Excel están en
`TextosAuditoria`. Las gráficas solo se guardan si quien escribe el archivo pide `setIncludeCharts(true)`.

## Desde la ficha de un usuario

**Consultar Auditoría**, en [Usuarios](usuarios.md), abre la misma ventana de registros de los mapas con todo lo que
ha hecho (`usuario_id` en `auditoria/datos`), y el mismo detalle encima. Pide permiso de leer Auditoría.

## Ver historial

El botón está en el encabezado del detalle, a la derecha, y cambia el mismo modal a la **línea de
tiempo** del registro, de la primera operación a la última. Se consulta al pedirlo
(`historial/{id}`), una vez por detalle abierto, y empieza en la operación que se estaba viendo.
Al elegir otra se ve, sin volver a consultar:

- quién, cuándo, con qué rol (el de hoy) y desde qué IP;
- si cambió algo, el **antes y el después**: los datos y los detalles modificados, eliminados o
  agregados; lo que no cambió va plegado;
- si no se puede comparar, por qué, y lo que quedó guardado;
- si no hay detalle, solo quién y cuándo.

Los datos sin cambios se ven como los del detalle: filas de fondo alternado, sin encabezado, con dos
datos por fila y al final los de más de 45 caracteres (`TEXTO_LARGO`), cada uno en la suya.

### Qué operaciones son del mismo registro

El consecutivo no basta: se repite entre pantallas y en varias volvió a empezar (la solicitud de
CDP 398 se creó el 21/07/2026 y otra vez el 04/08/2026). `HistorialRegistro` incluye:

- las del mismo **módulo, opción, función y consecutivo**, desde una **creación** hasta antes de la
  siguiente: cada creación empieza otro historial;
- las que **reflejan o reversan** ese documento desde otra pantalla (`FuncionRelacionada`), con la
  relación comprobada en el código que las escribe: liquidaciones y recaudos de ingresos internos y
  de transferencias, liquidación de otros tributos y pago de recaudo a terceros. Una reversión solo
  si su detalle dice el número de la liquidación: las registradas hasta hoy no guardaron detalle.

**Sin confirmar**: con el mismo consecutivo, pero a nombre de otra función o módulo. Se listan
aparte. Entre ellas, las anulaciones de obligaciones y egresos que quedaron como "Pago terceros".

El historial avisa cuando no está la creación, cuando el consecutivo se usó en otra creación y
cuando la operación no guardó un consecutivo ("Reflejar masivo", un cero o un texto).

- **Exportaciones**: hoy ninguna pantalla las registra. Si una lo hace con el consecutivo del
  documento, sale en su historial.
- **Reflejar recibo de caja** va solo: los números que Auditoría guardó de los recibos no siempre
  son los del recibo.
- Un registro sin detalle no tiene botón Ver, así que su historial solo se abre desde otra
  operación del mismo registro que sí lo tenga.

### El antes y el después

En **Detalles** hay una fila por cada uno, con su antes al lado de su después
(ver [Qué detalle es el mismo](#qué-detalle-es-el-mismo)). Un valor o
total guardado como número pelado (`50000`) se muestra en pesos.

El antes y el después salen solo de lo que quedó en `auditoria.detalle`; nada se completa ni
se consulta en las tablas de hoy. Hay dos formas:

- **El registro ya trae los cambios**: las pantallas que escriben con `AuditDetail::changes()`
  guardan "antes → después". Sirve para cualquier acción menos Crear. No trae los datos que no
  cambiaron, salvo los que identifican el documento.
- **Dos fotos seguidas**: otras pantallas guardan en cada creación y edición cómo quedó el
  documento. Una edición se compara con la **operación inmediatamente anterior del mismo
  registro**, sin contar los reflejos. Esa operación debe ser Crear o Editar y tener su foto.

| Acción | ¿Se compara? |
|---|---|
| Crear, Exportar, Sin clasificar | No: no hay un antes. La foto de Crear es el antes de la primera edición |
| Editar | Sí, con cualquiera de las dos formas |
| Anular, Reversar, Eliminar, Reflejar, Cerrar, Reabrir | Solo si el registro ya trae los cambios (`Estado: Activo → Anulado`) |

#### Qué detalle es el mismo

Auditoría no guarda el id de los detalles, y muchas pantallas los borran y los vuelven a insertar al
editar. `ParejasDetalle` los relaciona, para todas las funciones, por el nombre de sus columnas:

- **Valores**, que pueden cambiar: las columnas que empiezan por Valor o Cantidad, y Subtotal,
  Retenciones, Neto, Porcentaje, Débito, Crédito, los movimientos de presupuesto y, en Firmas pdf, el
  cargo, las fechas y el orden del firmante. **Todas las demás
  identifican** el detalle, también una columna que no se conozca.
- **Modificado**: coincide todo lo que identifica, y no se repite entre los que cambiaron. El centro
  de costo puede cambiar si es lo único que cambió.
- **Eliminado** o **Agregado**: no hay otro con esa identificación, o se repite y no se sabe cuál es.
  Otra cuenta, fuente o medio de pago es otro detalle.
- Las líneas **Débito** y **Crédito** repiten la cuenta: se emparejan solo si su valor cambió igual
  que el de un detalle ya emparejado, o si no cambió nada más.
- No se empareja un detalle sin código ni cuenta, ni uno con más celdas que columnas (un "|" escrito
  por el usuario).

En las fotos, lo que quede se empareja además por la clave de su función (`FuncionConFoto`), si no se
repite. El comprobante contable guarda sus líneas en dos versiones (Anterior y Nueva) y se comparan
igual. Una obligación anota la base dentro de la descripción de la retención: si cambia la base, sale
como eliminada y agregada.

#### Qué se compara y qué no

- Las fotos solo se comparan en las funciones revisadas (`FuncionConFoto`), que dice qué identifica
  cada línea y qué datos deben coincidir (la vigencia, donde el consecutivo se repite cada año).
- Las fotos de **Anular** no dicen el estado y, en Recaudo transferencias, traían otro banco
  aunque no hubiera cambiado: por eso no se comparan. **Reflejar** rehace el comprobante, no el documento.
- **Captura de presupuesto inicial** no registró la creación: la primera edición de cada rubro no
  tiene con qué compararse.
- **Bloqueo vigencia usuarios** no guardaba el consecutivo: los registros viejos no tienen historial. Ahora es el
  documento del usuario, o `GENERAL` para los valores generales.
- Un dato que la pantalla no guardó esa vez sale "(no se guardó)" y no cuenta como cambio: el total
  de Reversión rubros al crear. Tampoco cuenta el tercero que al crear quedó sin nombre.
- Las retenciones de Radicar destino de compra se comparan por su id, no por su número de orden.
- Sin historia suficiente, el detalle dice por qué. Un cambio hecho por fuera de las pantallas que
  registran auditoría saldría en la siguiente edición.

## Reglas

- Pide permiso de lectura (`r`) de la opción del menú.
- **Sin clasificar**: registros con la acción vacía. Algunas pantallas envían una
  acción que la columna no admite ("Editar estado") y MariaDB la guarda vacía.
- El **rol** es el que el usuario tiene hoy; el del día de la acción no se guarda. De un usuario eliminado, el que tenía
  al eliminarlo.
- La **función** se elige entre las que tienen registros, del módulo o de todos.
- El usuario se busca sin distinguir mayúsculas ni tildes, a través de
  `App\Identity\UserDirectory`.

### Usuarios y perfiles eliminados

`auditoria` guarda de quien hizo cada acción solo su código (`usuario_id`), sin llave foránea: eliminar un usuario o un
perfil no borra registros, pero sin la cuenta el código no tenía nombre.

- La eliminación deja en Auditoría el **código**, el nombre, el documento y el perfil del usuario, en la misma
  transacción: si no queda ese registro, no se elimina. `UsuariosEliminados` toma de ahí el nombre y sale
  «Nombre (documento, eliminado)» en la lista, el detalle, el historial, las gráficas, el PDF y el Excel. También se
  encuentra al buscar por su nombre o documento.
- Ningún registro anterior se modifica.
- De quien se eliminó antes de guardar el código solo se sabe el número: «Usuario 9».
- En Actividad por rol quedan en «Sin rol».
- Un perfil eliminado conserva su nombre, sus permisos y qué pasó con sus usuarios en su propio registro.

### Peculiaridades que se conservan

- El consecutivo se compara con `LIKE`: `245` es exacto y `245%` busca los que
  empiezan así.

### Diferencias deliberadas

- Salen los registros cuya opción del menú, módulo o usuario ya no existe, con los dos
  primeros en blanco. Antes se omitían.
- El catálogo de módulos dice «Adminstración». Se corrige al mostrarlo (`NombreModulo`): de ese nombre sale la dirección
  de la portada del módulo.
- Los registros de la misma hora se ordenan por id, para que no salten de página.
- Los filtros van como parámetros; antes se escribían dentro del SQL.
- La exportación se arma en el servidor. Antes salía solo la página visible, con los
  datos que enviaba el navegador.
- Un detalle guardado como `[]` cuenta como vacío y no muestra el botón Ver.
- El Excel separa la fecha y la hora, y agrega el id.

## Código

| Qué | Dónde |
|---|---|
| Lógica | `modules/Administracion/Auditoria/`: `AuditoriaSearch` (filtros), `AuditoriaRepository` (consultas), `ResumenAuditoria` (tarjetas), `GraficasAuditoria`, `MapaActividad`, `CalendarioActividad`, `ActividadPorRol`, `LineaTiempo` y `RangoFechas` (gráficas), `IndicadoresActividad`, `VolumenInusual`, `CicloMensual`, `AnulacionesInusuales`, `HorarioPocoFrecuente`, `EdicionesRepetidas`, `LimiteHabitual` y `CasoInusual` (actividad inusual), `HistorialRegistro`, `FuncionRelacionada` y `OperacionRegistro` (historial), `CambiosRegistro`, `ComparacionCambios`, `ParejasDetalle` y `FuncionConFoto` (antes y después), `Desglose`, `RegistroAuditoria`, `UsuariosEliminados`, `DetalleAuditoria` (lee el JSON de `App\Audit\AuditDetail`), `AuditoriaPdf`, `AuditoriaSpreadsheet` con `HojaGraficas` y `HojaMapas`, y lo que comparten los dos: `NivelesActividad` (los colores de los mapas) y `TextosAuditoria` |
| Controlador | `app/Http/Controllers/Administracion/Reportes/AuditoriaController.php` |
| Pantalla | `assets/js/Administracion/Reportes/auditoria.js`, sobre `Vistas/Templates/stylebook.php`. Sus partes, en `auditoria/`: `registros.js` (la tabla y la ventana de registros), `indicadores.js`, `graficas.js`, `detalle.js`, `historial.js`, `cambios.js` (antes y después) y `comun.js` |
| Gráficas | `auditoria_graficas.js` las configura; las dibuja el componente de Presupuesto (`graficas/grafica.js`) |
| Pruebas | `tests/Unit/Modules/Administracion/Auditoria/` |

Rutas bajo `administracion/reportes`: la pantalla (`auditoria`), POST
`auditoria/opciones`, `auditoria/funciones`, `auditoria/datos` y `auditoria/graficas`, GET
`auditoria/detalle/{id}` y `auditoria/historial/{id}`, y POST `auditoria-pdf` y `auditoria-excel`.

Se borraron `AuditoriaModel`, `auditoria-pdf.php`, `auditoria-excel.php` y la vista `auditoria-reporte.php`.

## Diseño

La pantalla usa la librería `@ideal10/stylebook` ([guía](../stylebook.md)): no carga `css/style.css` ni tiene
estilos propios. Conserva la distribución que ya tenía. Lo que la librería no cubre:

- **Gráficas y mapa de actividad**: siguen con Chart.js, dentro de `ui-panel`.
- **Tarjetas de los indicadores**: `ui-stat` no admite un botón, así que usan sus clases.
- **Tablas que unen columnas** (el detalle y los datos sin cambios): `ui-table` no las une; también usan sus clases.
- **Lo que va plegado** en el historial: el `<details>` del navegador.
- El botón del **ojo** se conserva, aunque la norma de la librería es abrir con doble clic: solo sale en los
  registros con detalle.

## Paridad

El 28-12-2026 se comparó con la consulta anterior en una copia de 13,747
registros: once búsquedas (años, un día, módulo, función, usuario, documento, rol,
consecutivo y combinadas). Las filas, sus valores y el orden son iguales. Solo se
agregan cinco registros de 2026 en Tesorería, cuya opción del menú ya no existe.
