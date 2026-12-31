# Solicitud de CDP de nómina

Gestión Humana > Procesos > Nómina > Solicitud de CDP: le pide a Presupuesto el dinero de una
liquidación. Con ella se hace el [CDP de nómina](../presupuesto/cdp-nomina.md).

Rutas `/gestion-humana/procesos/nomina/solicitud/{buscar,crear,ver/{consecutivo}}`, con el permiso del
menú de nómina: `r` para ver, `w` para guardar y `d` para anular.

## Qué hace

- **Crear.** Se escoge un pago de empleados o una planilla sin solicitud. El sistema calcula cuánto
  se necesita de cada cuenta de gasto.
- **Editar.** La fecha y el objeto, hasta que tenga CDP. La liquidación y los valores no cambian.
- **Anular.** Deja libre la liquidación. No se puede con CDP, y no se vuelve a activar.
- **Buscar.** Por número, liquidación, CDP, objeto, total, fecha y estado: pendiente de CDP, con CDP o
  anulada.
- **PDF y Excel.** El PDF muestra lo que se guardó.

## Diferencias con la pantalla anterior

- El total y los renglones los calcula el servidor. Antes guardaba los que mandaba el navegador.
- Se guarda completa o no se guarda: un error a la mitad dejaba la cabecera sin renglones.
- El buscador contaba mal los resultados.
- Auditoría guarda el total y los renglones al crear, lo que cambia al editar y el estado al anular.
  Antes no quedaba detalle.

## Dónde vive el código

- `modules/GestionHumana/SolicitudCdpNomina/`: `PropuestaSolicitud` (lo que se pide),
  `SolicitudRecorder` (guarda, edita, anula y audita), `SolicitudReader`, `SolicitudFinder`,
  `SolicitudPdf` y `SolicitudesSpreadsheet`.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Solicitudes/` y
  `assets/js/GestionHumana/Procesos/Nomina/Solicitudes/`. POST `busqueda`, `excel`, `opciones`, `datos`,
  `calcular`, `guardar`, `anular` y `pdf` en `gestion-humana/procesos/nomina/solicitud/`.
- Tabla `ccpet_solicitudnomina_cdp_cab` con su detalle, y el enlace con la liquidación en
  `hum_nom_cdp_rp`, con la forma de antes.
- Pruebas: `tests/Unit/Modules/GestionHumana/SolicitudCdpNomina/` y
  `tests/Unit/Stylebook/SolicitudesNominaTest.php`.

## Cómo se comprobó

En una copia de los datos se volvieron a calcular las 132 solicitudes: 124 dan igual. De las otras 8, dos
(17 y 64) son de planillas que cambiaron después, la 2 difiere en 30 pesos, cuatro (12, 14, 31 y 32) tienen
hoy otra cuenta y la 9 tiene un viático sin cuenta.

En el navegador se creó, editó y anuló una, y se revisaron el PDF, el Excel, un usuario de solo lectura y
una pantalla de 390 px.
