# Reporte de actividad ICA

Esta guía describe **Tesorería › Informes › Reporte de actividad ICA**: el reporte de lo
recaudado de industria y comercio y, de solo consulta, Buscar y Ver las declaraciones. Reemplaza
a la vista `informe-ica-actividad`, su modelo y su script, reescritos el 2026-12-27.

## Qué hace

| Pantalla | Dirección (`/tesoreria/informes/informe-ica-actividad/…`) | Para qué |
|---|---|---|
| Reporte | `reporte` | Lo recaudado en unas fechas, por recibo, actividad, contribuyente, mes o año gravable |
| Buscar | `declaraciones/buscar` | Las declaraciones, también las que no se han pagado |
| Ver | `declaraciones/ver/{número}` | Una declaración con sus actividades, renglones y recibos |

Buscar y Ver son nuevas: antes la opción solo tenía el reporte. No cambian nada; liquidar y
anular siguen en **Industria y Comercio › Liquidar Industria y Comercio**.

El reporte es la pantalla de los [informes de Tesorería](informes-tesoreria.md): los filtros
quedan en la dirección y el PDF y el Excel llevan la pestaña abierta. "Todos los datos" tiene las
columnas del reporte anterior y solo sale en Excel, porque no cabe en una hoja.

**Permiso**: `r` de la opción `tesoreria/informes/informe-ica-actividad/reporte`, en las tres
pantallas y en todos sus datos.

## Reglas del reporte

- **Recibos**: los de caja de tipo 2 que no estén anulados ni reversados, por la fecha del
  recibo. Cuentan aunque la declaración esté anulada: el dinero entró.
- **Cuotas**: cada recibo lleva la parte de lo declarado que pagó.
- **Recibido por actividad**: el valor del recibo se reparte según el impuesto de cada
  actividad. Si ninguna lo tiene, según su ingreso. Es un cálculo del reporte, no un dato de la
  declaración. Al elegir una actividad, esa pestaña muestra solo su parte; las demás, el recibo
  completo.
- **Exención y saldo a favor**: renglones 26 y 32.
- **Descuento**: renglón 36. **Intereses**: renglón 37.
- **Dirección y teléfono**: los del establecimiento activo más antiguo; lo que no tenga, del
  tercero. Un teléfono en 0 se toma como vacío.
- El año gravable sale como se guardó: hay errores de digitación ("5", "202", "2090").
- Lo declarado se redondea a miles, así que la suma de los conceptos puede diferir un poco de lo
  recibido. En 2014 y 2015 el recibo cobraba además $3.700 o $3.900.

## Estados en Buscar

| Estado | Cuándo |
|---|---|
| Por pagar | Falta recibir todo o parte del valor (cuotas) |
| Pagada | Guardada como pagada, o con recibos por todo el valor |
| En cero | Declaró en cero |
| Anulada | Anulada o reversada |

El estado mira los recibos porque `tesoindustria.estado` no siempre se actualizó. Ver avisa en
los dos casos que hay que revisar: la pagada que **Recibo de Caja vuelve a ofrecer** por seguir
guardada como pendiente, y la anulada con un recibo activo.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/DeclaracionIca/` y `modules/Tesoreria/Informe/Lector/ActividadIcaReader.php`; la ficha del reporte, en `InformeTesoreria` |
| Controlador | `app/Http/Controllers/Tesoreria/Informes/InformeIcaActividadController.php`, sobre `InformesController` |
| Rutas | `routes/tesoreria.php`: `reporte` (GET), `datos`, `exportar` y `terceros` (POST); en `declaraciones/`, `buscar` y `ver` (GET), `busqueda`, `datos` y `excel` (POST) |
| Vistas | `Vistas/Tesoreria/Informes/InformeIcaActividad/{buscar,ver}.php`; el reporte es `InformesTesoreria/informe.php` |
| Vue | `assets/js/Tesoreria/Informes/{informes_tesoreria,declaraciones_ica}.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/DeclaracionIca/` e `Informe/ActividadIcaReaderTest.php` |

## Qué cambió

- **Las cuotas se contaban completas en cada recibo.** Una declaración de $34.730.000 en tres
  cuotas salía por $104.190.000.
- **"Valor total" era el de la declaración**; ahora es lo recibido.
- **El descuento sumaba su porcentaje** (10 % eran $10) y, en algunas, el valor dos veces.
- **Un recibo cuya declaración no tiene liquidación** no salía (el 11740, de 2017).
- **Faltaban la exención y el saldo a favor**, y los totales.
- **Seguridad**: las fechas iban dentro del SQL casi sin limpiar, los datos no revisaban el
  permiso de lectura y el Excel se armaba con los valores que enviaba el navegador.
- **Velocidad**: hacía entre cuatro y seis consultas por cada recibo.
- El orden es por fecha y recibo, no por número de declaración.

## Cómo se comprobó

El 2026-12-27, sobre la base local, cada recibo de 2013 a 2026 se comparó con la consulta
anterior, concepto por concepto. Salen todos los que salían. Solo cambian los valores de "Qué
cambió":

| Año | Total anterior | Recibido |
|---|---:|---:|
| 2018 | $116.839.000 | $106.519.000 |
| 2024 | $316.456.000 | $234.324.000 |
| 2025 | $340.488.400 | $271.028.400 |

En 2022 y 2026 no cambia ningún valor.
