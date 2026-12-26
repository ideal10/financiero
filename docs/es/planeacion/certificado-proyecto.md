# Certificado de proyecto

Planeación > Procesos > Ciclo de proyecto > Certificado de proyecto: certifica una
[solicitud](solicitud-proyecto.md) pendiente. Con él se hace la
[solicitud de CDP](../presupuesto/solicitud-cdp.md), que trae sus rubros: Ver muestra las que salieron
de él y el enlace **Solicitar CDP**.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/planeacion/procesos/certificado-proyecto/buscar` | `r` |
| Crear | `/planeacion/procesos/certificado-proyecto/crear` | `w`. Con `?solicitud=N` llega elegida |
| Ver y editar | `/planeacion/procesos/certificado-proyecto/ver/{consecutivo}/{vigencia}` | `r`; `u` para guardar; `d` para anular |
| PDF | `/planeacion/procesos/certificado-proyecto/pdf/{consecutivo}/{vigencia}` | `r`. Ver [pdf-proyectos.md](pdf-proyectos.md) |

El consecutivo empieza de nuevo cada año, por eso lleva la vigencia. Los enlaces antiguos sin
ella abren el del año actual. Se anula en la barra de Ver, no en Buscar.

El menú abre Crear; quien solo puede consultar pasa a Buscar. La opción del menú es
`planeacion/procesos/certificado-proyecto/crear` (antes `…/buscar`; mientras una base no haya
sincronizado el menú, los permisos se leen de la anterior).

## Pasos

Crear es una bandeja: a la izquierda las solicitudes pendientes y sin vencer, a la derecha la que
se certifica.

1. Elegir la solicitud de la lista. Va primero la que vence antes; las que vencen en 15 días o
   menos salen aparte, y las que no tienen presupuesto suficiente dicen "No alcanza". Se busca por
   número, objeto o área.
2. Fecha y objeto. La fecha tiene los botones Ayer y Hoy, y muestra entre qué fechas se admite.
   El objeto llega de la solicitud y tiene hasta 900 caracteres.
3. La cantidad que se certifica de cada meta. Se propone una y se puede cambiar.

"Quedaría" descuenta todo lo que la solicitud pide del mismo rubro: si dos metas comparten cupo, se
suman, igual que al expedir. "No alcanza" en la lista revisa cada solicitud por separado, sin contar
las demás pendientes. Al expedir se puede ver el certificado o seguir con otra solicitud.

## Reglas para expedir

- La solicitud está pendiente, sin vencer y sin otro certificado vigente.
- La fecha es del año de la solicitud, desde su fecha y hasta su vencimiento.
- Cada meta lleva una cantidad mayor que cero.
- Los recursos y valores son los de la solicitud; no se cambian aquí.

### Cupo

De cada rubro (BPIN, dependencia, indicador, meta, fuente y medio de pago) queda:

> presupuesto definitivo − el mayor entre lo certificado vigente y los CDP

El definitivo es el inicial más adiciones, menos reducciones, más créditos y menos
contracréditos. Se resta el mayor de los dos porque hay rubros con más CDP que certificados.
Si no alcanza, no se expide y el mensaje dice cuánto queda. Las modificaciones de Planeación que
Presupuesto no tiene no cuentan aquí, aunque sí en el disponible de la
[solicitud](solicitud-proyecto.md#reglas). Lo ya expedido no cambia.

Si Presupuesto no separó el rubro por meta (la escribe en `0` o vacía), todas las metas del
indicador que no tengan presupuesto propio **comparten un solo cupo**: se les restan los
certificados y los CDP de todas, y dos metas pedidas en la misma solicitud se suman.

## Editar y anular

- De uno expedido solo cambian la fecha, dentro de su vigencia, y el objeto. Para corregir
  recursos o cantidades se anula y se expide otro.
- Al anular, la solicitud vuelve a quedar pendiente.
- No se anula si de él salió una solicitud de CDP sin anular: primero se anula esa.
- Tampoco si lo que queda certificado no respalda los CDP de alguno de sus rubros. Las solicitudes
  de CDP anteriores al 2026-12-26 no dicen de qué certificado salieron, y casi todos los rubros se comparten.
- Uno anulado no se puede guardar. Antes, guardarlo lo volvía a activar.

## Se conserva

- La cantidad propuesta reparte lo programado según lo solicitado sobre lo asignado al
  indicador en el banco **en todos los años**, no solo en el de la solicitud.
- Se acepta hasta casi una unidad por encima de lo programado.
- Si coinciden dos firmantes en la fecha, firma el primero.

## Diferencias con la pantalla anterior

- El cupo descuenta los demás certificados aunque no tengan CDP, y no tolera ni un peso.
- Hasta el 2026-12-26 el `0` no se leía como "sin meta": el presupuesto inicial con `0` no entraba
  al cupo y los CDP, que no llevan meta, no se restaban. En la base local cambió el cupo de 76 de
  los 146 recursos; los negativos pasaron de 65 a 17, que son sobrecertificaciones reales. Se ven en
  la [radiografía](radiografia-proyecto.md).
- La meta se compara completa; antes bastaba con que empezara igual.
- Consultar pide `r`, no `w`. Buscar por número usa el que se ve, no el interno.
- Los PDF, Ver y anular usan la vigencia del certificado y no el año actual.

## Auditoría

Al expedir, los datos y una fila por meta. Al editar, lo que cambió. Al anular, el cambio de
estado. Siempre con el consecutivo; antes, crear guardaba el número interno.

## Datos por revisar

- 9 rubros de 2026 están certificados por encima de su presupuesto. Casi todo es un renglón de
  $10.783.475.997,67 de la solicitud 51.
- Los certificados 27, 29, 57, 58 y 224 tienen fecha anterior a su solicitud. Se les puede
  corregir el objeto sin tocar la fecha.

## Dónde vive el código

- Reglas: `modules/Planeacion/CertificadoProyecto/` (`NuevoCertificado`, `Cupo`, `CupoQuery`,
  `CertificadoProyectoRecorder`, `CertificadoProyectoRepository`).
- Controlador: `app/Http/Controllers/Planeacion/Procesos/CertificadoProyectoController.php`.
- Vistas: `Vistas/Planeacion/Procesos/CertificadoProyecto/`. JS:
  `assets/js/Planeacion/Procesos/certificado_proyecto.js`, `certificado_proyecto_buscar.js` y
  `ciclo_comun.js`.
- Peticiones (POST): `datos`, `solicitudes`, `solicitud`, `guardar`, `anular`, `busqueda` y
  `excel`.
- Pruebas: `tests/Unit/Modules/Planeacion/CertificadoProyecto/`. La comparación con el código
  anterior está en [solicitud-proyecto.md](solicitud-proyecto.md#cómo-se-verificó).
