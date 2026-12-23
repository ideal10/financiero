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

## Pasos

1. Fecha, área que solicita y objeto.
2. Se agrega el proyecto y aparecen los recursos que tiene en el banco ese año, por
   indicador. Se escribe el valor solo en los que se necesitan, y las actividades del
   indicador.
3. Vigencias futuras, si un acuerdo compromete años posteriores.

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
- **Disponible** es el presupuesto que queda por certificar. Superarlo aquí solo se avisa;
  lo que no se deja es [certificarlo](certificado-proyecto.md#cupo).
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
  `modules/Planeacion/BancoProyectos/ProyectosInscritosQuery.php`.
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
