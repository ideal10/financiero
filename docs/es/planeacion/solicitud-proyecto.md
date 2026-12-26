# Solicitud de proyecto

Planeación > Procesos > Ciclo de proyecto > Solicitud de proyecto: un área pide recursos
de uno o más proyectos [inscritos](inscripcion-proyectos.md). Con ella se expide el
[certificado](certificado-proyecto.md).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/solicitud-proyecto/buscar` | `r` |
| Crear | `/planeacion/procesos/solicitud-proyecto/crear` | `w` |
| Ver y editar | `/planeacion/procesos/solicitud-proyecto/ver/{numero}` | `r`; `u` para guardar; `d` para anular |
| PDF | `/planeacion/procesos/solicitud-proyecto/pdf/{numero}` | `r`. Ver [pdf-proyectos.md](pdf-proyectos.md) |

En Ver, el número entre `<` y `>` se escribe. Se anula en la barra de Ver, no en Buscar.

El menú abre Crear; quien solo puede consultar pasa a Buscar. El permiso es el de la opción
`planeacion/procesos/solicitud-proyecto/crear` (antes `…/buscar`; mientras una base no haya
sincronizado el menú, el controlador usa la ruta vieja).

## Pasos

Funciona como la [obligación](../tesoreria/obligaciones.md): cuatro pasos, uno a la vista.

1. **Proyecto**: la fecha y uno o varios proyectos, entre los inscritos con recursos ese año;
   la pantalla lo dice en el paso y en la ventana. Al agregarlos aparecen el área que solicita
   y el objeto. Con varios, cada uno debe llevar valor, y se certifican juntos.
   La **ventana** trae todos los del año con su disponible, primero los que tienen. Busca
   mientras se escribe, sin importar tildes ni el orden de las palabras, en BPIN, nombre,
   programa, indicador, meta y fuente; y filtra por disponible, programa, indicador y fuente. Se
   marcan varios y se agregan de una vez; lo marcado se conserva al cambiar la búsqueda.
2. **Recursos**: lo que el proyecto tiene en el banco ese año, por indicador. Se escribe el
   valor solo en los que se necesitan, o "Pedir todo lo disponible". Las vigencias futuras
   están plegadas: ninguna solicitud las ha usado.
3. **Actividades**: las de cada indicador al que se le pidieron recursos. Vienen las que el
   proyecto tiene en el [banco](banco-proyectos.md) para ese indicador, y se pueden corregir,
   quitar o agregar otras sin cambiar el banco. En una solicitud guardada, un indicador ya pedido
   conserva las suyas; uno que se pide por primera vez empieza con las del banco. Una escrita y sin
   agregar se agrega sola al avanzar.
4. **Revisar y guardar**: el total, los datos, los recursos con sus actividades y el aviso si
   algo supera lo disponible.

Abajo siguen a la vista lo disponible, el total, lo que quedaría y el vencimiento. "Siguiente" y
los pasos de arriba solo avanzan si lo anterior está completo, y dicen qué falta; volver siempre
se puede. El botón Guardar de la barra lleva primero a lo que falta o a revisar. Si el servidor
rechaza un dato, la pantalla vuelve al paso donde se corrige, con el motivo.

Ver abre los mismos pasos, en Revisar, si la solicitud está pendiente o vencida y el usuario
puede editar; si no, muestra esa misma ficha solo para consulta.

## Estados

| Se muestra | En la base | Qué se puede hacer |
|---|---|---|
| Pendiente de certificar | `S` | Editar, anular, certificar |
| Vencida | `S`, con el plazo cumplido | Editar o anular. Con otra fecha vuelve a tener plazo |
| Certificada | `A` | Solo consulta: primero se anula el certificado |
| Anulada | `N` | Solo consulta |

## Reglas

- El servidor calcula el total y el vencimiento: 120 días después de la fecha.
- Cada recurso debe estar en el banco del proyecto en el año de la fecha, una sola vez y
  con valor mayor que cero.
- Cada indicador con valor lleva al menos una actividad.
- Las vigencias futuras son de años posteriores, con valor y con el número del acuerdo.
- **Disponible** es lo que queda por certificar según la ejecución presupuestal (el
  [cupo](certificado-proyecto.md#cupo)), más las adiciones y créditos y menos las reducciones y
  contracréditos de [Modificación al proyecto](modificacion-proyecto.md) que Presupuesto todavía
  no tiene. Superarlo aquí solo se avisa.
  - Un rubro deja de sumarse cuando el acto de Presupuesto enlazado lo tiene, o se finaliza:
    desde ahí ya está en la ejecución. Si allá quedó con otro valor, vale el de Presupuesto.
  - Cuentan los actos de Planeación activos y finalizados, no los anulados.
  - **Certificar** usa solo el cupo. Lo que alcanza únicamente por esas modificaciones se puede
    solicitar, con un aviso, pero no certificar hasta que Presupuesto las registre.
- Cada recurso pedido debe estar en el banco del proyecto ese año, con el mismo indicador, meta,
  fuente y medio de pago; si no, el guardado se rechaza. El banco guarda casi todas las metas con
  un espacio al final (`4.2.3. `): se conserva, pero no cuenta al comparar. Hasta el 2026-12-26 sí
  contaba y rechazaba recursos que existían.
- El disponible de un proyecto suma el de sus recursos, sin restar los que ya se pasaron: es lo
  que se puede pedir. Las metas que [comparten cupo](certificado-proyecto.md#cupo) cuentan una sola vez, y lo
  pedido en ellas se suma para avisar si se pasa.
- Al cambiar la fecha a otro año se leen los recursos de ese año y se conservan los valores.

## Diferencias con la pantalla anterior

- No se puede editar ni anular una certificada. Antes sí, y por eso los certificados 50, 51,
  115, 149 y 185 de 2026 no valen lo mismo que su solicitud.
- Nombres, metas y cantidades son los del año de la solicitud, no los del actual.
- Todo se guarda en una transacción, y un error no borra lo digitado.
- Se conserva que, si una meta está repetida en el plan indicativo, se toma la primera.

## Auditoría

Al crear, los datos y una fila por recurso, actividad y vigencia futura. Al editar, solo lo
que cambió. Al anular, el cambio de estado. Siempre con el número de la solicitud.

## Datos por revisar

- Las solicitudes 20 y 70 tienen un renglón sin proyecto, indicador, meta ni fuente.
- La 51 pide un recurso que no está en el banco del proyecto ($10.783.475.997,67).
- La migración `2026_12_23_000112` marcó como certificadas 158, 171, 178, 179, 240 y 267,
  que tenían certificado vigente y seguían pendientes.

## Dónde vive el código

- Reglas: `modules/Planeacion/SolicitudProyecto/` (`NuevaSolicitud`, `SolicitudProyectoRecorder`,
  `SolicitudProyectoRepository`), `modules/Planeacion/Documentos/` y
  `modules/Planeacion/BancoProyectos/ProyectosInscritosQuery.php`. El disponible:
  `SolicitudProyecto/DisponibleQuery` y `ModificacionProyecto/ModificacionesPorIncorporarQuery`.
- Controlador: `app/Http/Controllers/Planeacion/Procesos/SolicitudProyectoController.php`, sobre
  `DocumentoPlaneacionController`.
- Vistas: `Vistas/Planeacion/Procesos/SolicitudProyecto/`. JS:
  `assets/js/Planeacion/Procesos/solicitud_proyecto.js`, `solicitud_proyecto_buscar.js` y
  `ciclo_comun.js`.
- Peticiones (POST): `datos-iniciales`, `datos`, `proyectos`, `recursos`, `guardar`, `anular`,
  `busqueda` y `excel`.

## Cómo se verificó

Las 277 solicitudes y los 277 certificados de la base local se leyeron con el código anterior
y con el nuevo: dan lo mismo, salvo ruido de decimales en dos sumas y la cantidad programada,
que la solicitud antes no traía y su PDF no imprime. Pruebas en
`tests/Unit/Modules/Planeacion/SolicitudProyecto/`; la pantalla, en el navegador.

El formulario por pasos (2026-12-26) no cambió las reglas ni lo que se guarda. Se recorrió en
Chrome con las vistas y el Vue del proyecto y datos reales, con el guardado simulado. Falta
crear, editar y anular una en la aplicación.
