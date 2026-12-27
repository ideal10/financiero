# Auxiliar por cuenta de gastos y de ingresos (Presupuesto)

Presupuesto > Reportes > Detalle rubro presupuestal > Auxiliar por cuenta de
gastos / de ingresos: los documentos que mueven un rubro entre dos fechas
(presupuesto inicial, modificaciones, disponibilidades, compromisos,
obligaciones y egresos en gastos; recaudos en ingresos), con sus totales, el
PDF y el Excel.

| Pantalla | Ruta |
|---|---|
| Auxiliar por cuenta de gastos | `/presupuesto/reportes/auxiliar/gastos` |
| Auxiliar por cuenta de ingresos | `/presupuesto/reportes/auxiliar/ingresos` |

Las URL son las mismas de antes y siguen siendo las opciones del menú
(`opciones.legacy.357` y `358`). Cada pantalla pide permiso `r` de su opción.
La legacy marcaba en el menú la opción de gastos también en la pantalla de
ingresos, y sus consultas aceptaban el permiso de cualquiera de las dos.

> Lo pagado sale de lo que cada egreso pagó de cada rubro (`PagosSql`), así que una
> obligación pagada por partes no se cuenta dos veces: ver
> [egresos](../tesoreria/egresos.md#tablas-nuevas-y-reportes).

## Qué hace

1. Una nota explica qué documentos salen y el doble clic.
2. **Filtros**:
   - fecha inicial y final (por defecto, del 1 de enero a hoy);
   - en gastos, el tipo de gasto: Funcionamiento (2.1), Servicio de la deuda
     (2.2), Comercialización (2.4) o Inversión;
   - el rubro, que se busca con el buscador de rubros de la modificación
     presupuestal. El buscador tiene texto, dependencia, vigencia del gasto,
     medio de pago y, en inversión, sector, programa y producto. Muestra los
     rubros con presupuesto o modificaciones en la vigencia de la fecha
     inicial, con su saldo. El código sale según la parametrización
     (Parametrización > Presupuesto > Parámetros > Rubro), que se ve en la
     etiqueta del panel.

   Debajo del rubro elegido van su fuente, dependencia, vigencia del gasto y
   medio de pago, con sus nombres. **Generar** lee el auxiliar.
3. **Resumen**:
   - gastos: definitivo, disponibilidad, compromisos, obligaciones, egresos y
     saldo;
   - ingresos: definitivo, recaudos y saldo por recaudar.
4. **Documentos**: la tabla con las columnas de la legacy (tipo de
   comprobante, consecutivo, tercero, objeto, fecha, estado y valor). Los
   totales van resaltados. Se puede buscar por comprobante, consecutivo,
   tercero u objeto. Doble clic en un documento lo abre en otra pestaña.
5. Los botones **PDF** y **Excel** del encabezado exportan lo último generado.
   La legacy solo tenía Excel.

Los reportes de ejecución por dependencia (`presupuesto/reportes/ejecuciones/
gastos` e `ingresos`) abren el auxiliar con `fecha_inicial`, `fecha_final`,
`rubro` y `tipo` en la URL. La pantalla lee ese rubro y genera el auxiliar al
abrir. El `rubro` del enlace es:

- en gastos e ingresos (`tipo=rubro_gasto` o `rubro_ingreso`):
  `cuenta-fuente-dependencia-vigencia-medio`, con la cuenta escrita con `_`
  en lugar de `-` y, a veces, el CPC al final, que no se usa;
- en inversión (`tipo=proyecto_bpin`):
  `indicador-bpin[-meta]-fuente-dependencia-vigencia-medio`.

### Reporte auxiliar por cuenta de gastos (`ccp-auxiliarGastosCuenta.php`)

Era el mismo auxiliar de gastos, con las mismas secciones y totales (de esa
pantalla salió `AuxiliarGastosModel`). Lo abrían el doble clic en el rubro de
las ejecuciones de gastos e inversión y el lanzador legacy
`ccp-ejecucionpresupuestal.php`, que no está en el menú. Se borró, con
`ccp-auxiliarGastosCuentaExcel.php` y `presupuesto_ccpet/auxiliar_cuenta_gastos/`.

- Las ejecuciones nuevas abren este auxiliar con el rubro de la fila.
- La URL vieja redirige aquí: convierte `cuenta`, `fuente`, `sec`, `vig`,
  `medio`, `fechaIni` y `fechaFin` en el enlace de rubro
  (`RubroAuxiliar::desdeAuxiliarCuenta()`). En inversión, `cuenta` ya era
  indicador-bpin-fuente-dependencia-vigencia-medio.
- **Diferencia deliberada**: esa pantalla dejaba elegir "Todos" en la
  dependencia, la vigencia del gasto y el medio de pago. Este auxiliar pide
  el rubro completo. Un enlace así abre la pantalla solo con las fechas, para
  buscar el rubro.
- Esa pantalla no pedía permiso. Este auxiliar pide permiso `r` de su opción
  del menú.

## Reglas

El orden de las filas es el de la legacy:

- **Gastos**:
  1. inicial;
  2. adiciones, con Total adición;
  3. reducciones, con Total reducción;
  4. créditos, con Total creditos;
  5. contracréditos, con Total contra creditos;
  6. Definitivo;
  7. disponibilidades, con Total disponibilidad;
  8. compromisos, con Total compromisos;
  9. órdenes de pago y nómina, con Total obligaciones;
  10. egresos y egresos de nómina, con Total egresos;
  11. Total saldo, que es el definitivo menos las disponibilidades.
- **Ingresos**:
  1. inicial;
  2. adiciones, con su total;
  3. reducciones, con su total;
  4. Definitivo;
  5. los recaudos, en el orden de la legacy: reservas, recibos de caja,
     superávit, ingresos internos (sin recibo), bienes y servicios, notas
     bancarias, transferencias, ingresos de servicios públicos (Cumaribo),
     retenciones de egresos, de pagos de vigencias anteriores y de órdenes de
     pago, recaudos y acuerdos de servicios públicos, recibos de servicios
     públicos antiguos, retenciones de industria y comercio, y tránsito;
  6. Total recaudos;
  7. Saldo por recaudar.

Se conserva de la legacy (cada punto tiene su prueba en
`AuxiliarPresupuestalQueryTest`):

- En gastos, la cuenta, el BPIN, el indicador y la meta se comparan por el
  comienzo (`LIKE 'cuenta%'`). Por eso, en el auxiliar de 2.1.1.01 entra lo
  de 2.1.1.01.01. En inversión la cuenta no filtra.
- La fuente, la dependencia, la vigencia del gasto y el medio de pago se
  comparan exactos. En ingresos también la cuenta.
- El inicial de funcionamiento compara la cuenta exacta. El de inversión
  suma CSF y SSF de las líneas del proyecto con ese indicador, fuente, medio
  y vigencia del gasto, sin filtrar por dependencia. Con meta, toma las
  líneas de esa meta y las de meta 0.
- Adiciones, reducciones y traslados son los de actos no anulados, por
  fecha, sin mirar la vigencia. Los traslados no filtran el tipo de cuenta.
  El consecutivo es "acto-Tipo:número" (Acuerdo, Resolucion o Decreto).
- Las órdenes de pago excluyen las anuladas y las reversadas. Los egresos
  llevan el valor de las líneas de su orden. Los egresos de nómina llevan lo
  devengado, sin los tipos SE, PE, DS, RE y FS.
- La nómina se toma por la fecha de la aprobación, de los RP activos.
- El tercero de la disponibilidad sale del nombre de quien la solicita,
  buscado en `terceros`. El del recibo de caja sale de la liquidación de
  predial, de industria y comercio o del recaudo, según su tipo.
- Las retenciones de egresos y de órdenes de pago son las 201 sin reversión
  401.
- Una tabla de recaudo que la base no tiene no suma.

### Diferencias deliberadas con la legacy

- **Una fila por documento.** La legacy ponía una fila por línea, y una
  disponibilidad con dos líneas del rubro salía dos veces.
- **Cada disponibilidad o compromiso resta sus reversiones una vez**, con los
  mismos filtros del rubro. La legacy restaba la reversión entera en cada
  línea: un CDP de 2025 con dos líneas y 3.400 reversados restaba 6.800. En el
  compromiso comparaba la cuenta y el BPIN exactos, así que en inversión
  (cuenta vacía) no restaba nada: en 2025, cinco de treinta proyectos
  mostraban compromisos de más.
- **La reversión de un documento de antes del rango** sale con su valor
  negativo, como suma en la ejecución. La legacy solo veía los documentos
  creados en el rango.
- **La obligación de nómina es lo del rubro** en el RP de la nómina. La legacy
  sumaba el valor de todo el RP en cada rubro de la nómina: en 2026, un rubro
  mostraba 181.850.538 de obligaciones de nómina en lugar de 47.119.785.
- **El inicial suma las vigencias de las dos fechas.** La legacy tomaba una
  sola, y en inversión ninguna si las fechas eran de años distintos. Sin meta,
  el inicial de inversión no filtra por meta: la legacy dejaba fuera las
  líneas con meta.
- **Ingresos**:
  - las reservas suman sus líneas del rubro. La legacy mostraba el valor de
    toda la reserva, y una sola por fuente y vigencia del gasto;
  - las retenciones de egresos no se repiten como "Otros Egresos". La legacy
    las volvía a leer uniéndolas por número a los pagos de vigencias
    anteriores, que son de otra tabla;
  - se leen los ingresos de servicios públicos (Cumaribo), cuya consulta legacy
    tenía un error de SQL y nunca devolvía nada, y los de tránsito (sin recibo
    e impuesto vehicular), como en la ejecución de ingresos;
  - el acto finalizado sale Activo (la legacy decía Anulado);
  - una sola fila "Total recaudos" (la legacy repetía el mismo valor como
    "Total consulta");
  - el objeto del recaudo de servicios públicos es su concepto (la legacy lo
    dejaba vacío).
- **Tercero no encontrado**: queda el documento solo. La legacy mostraba "-".
  En la disponibilidad se quitan los espacios repetidos del nombre.
- La retención de industria y comercio abre `tesoreria/ica/ver/{id}`. La legacy
  enlazaba a una ruta que no existe.
- Los ingresos internos abren `tesoreria/recaudos/ingresos-internos/ver/{id}` y las
  órdenes de pago, `tesoreria/pagos/obligaciones/ver/{id}`. La legacy abría las
  páginas viejas (también se corrigió en ella). Los otros egresos abren
  `tesoreria/pagos/egreso-no-presupuestal/ver/{id}`.
- El buscador de rubros de ingresos encuentra también por el rubro completo o
  una parte (`1.2.03.02-1.3.1.1.03-16-1-CSF`).
- El buscador de rubros lista los de la vigencia de la fecha inicial. La
  legacy usaba la vigencia actual.
- Se validan las fechas y el rubro. La legacy consultaba igual y mostraba
  ceros.

## Dónde está el código

- `modules/Presupuesto/AuxiliarPresupuestal/`:
  - `RubroAuxiliar`: el rubro, también leído del enlace;
  - `FiltrosAuxiliar`: las fechas y el rubro;
  - `FilaAuxiliar`: un documento o un total;
  - `AuxiliarPresupuestal`: el resultado;
  - `AuxiliarGastosQuery` y `AuxiliarIngresosQuery`: las lecturas;
  - `ModificacionesAuxiliar`: adiciones, reducciones y traslados;
  - `TercerosAuxiliar`: los nombres de los terceros, leídos juntos;
  - `AuxiliarPresupuestalPdf` y `AuxiliarPresupuestalSpreadsheet`.
- El buscador de rubros es `Modules\Presupuesto\Modificaciones\BusquedaRubroQuery`
  y el código y los nombres del rubro salen de `CatalogoRubros`.
- Controladores: `app/Http/Controllers/Presupuesto/Reportes/Detalle/`
  `AuxiliarPresupuestalController` (abstracto), `AuxiliarGastosController` y
  `AuxiliarIngresosController`.
- Vista `Vistas/Presupuesto/Reportes/Detalle/auxiliar-presupuestal.php`, JS
  `assets/js/Presupuesto/Reportes/Detalle/auxiliar_presupuestal.js`, estilos
  "Auxiliar presupuestal" de `css/style.css`.
- Pruebas: `tests/Unit/Modules/Presupuesto/AuxiliarPresupuestal/`.

## Endpoints

Debajo de `presupuesto/reportes/auxiliar/gastos` y de `…/ingresos`:

| Método | Ruta | Qué hace |
|---|---|---|
| GET | (la base) | La pantalla |
| POST | `opciones` | Fechas por defecto, formatos del código y el rubro del enlace (`rubro`, `tipo`, `fecha_inicial`, `fecha_final`) |
| POST | `rubros` | Una página del buscador de rubros (`clase`, `texto`, `tipo_gasto`, filtros, `vigencia`, `page`, `per_page`, `con_filtros`) |
| POST | `datos` | Las filas, el resumen y el rubro (`fecha_inicial`, `fecha_final`, `clase`, `cuenta`, `fuente`, `dependencia`, `vigencia_gasto`, `medio_pago`, `bpin`, `indicador`, `meta`) |
| GET | `pdf`, `excel` | Los archivos, con los mismos parámetros de `datos` |

## Enlaces viejos

Se borraron `AuxiliarController`, `AuxiliarGastosModel`, `AuxiliarIngresosModel`,
las vistas `auxiliar.php` y `auxiliar-excel.php` y `auxiliar.js`. La ruta POST
`presupuesto/reportes/auxiliar/excel` y las URL automáticas
`Presupuesto/Reportes/Detalle/Auxiliar/*` ya no existen. Las URL de las
pantallas y sus parámetros no cambiaron.

### Libros presupuestales (retirados)

La sección "Libros presupuestales" de Presupuesto > Reportes, con el
"Auxiliar certificados de disponibilidades presupuestal" (`ccp-informeCDP`) y
el "Auxiliar registros presupuestales" (`ccp-informeRP`), quedó oculta en
`Variables.php` (`secciones.legacy.10`, `opciones.legacy.359` y `360`, estado
0). Se borraron sus páginas, sus Excel (`ccp-excelInformeCDP.php`,
`ccp-excelInformeRP.php`), su lanzador `ccp-librosppto.php` y
`presupuesto_ccpet/reporteCDP/`. No tienen reemplazo: los CDP y RP de un rubro
se ven en este auxiliar, y la relación de CDP sigue en los informes diarios.

## Cómo se verificó

- Paridad de los totales por sección contra los dos modelos legacy, con datos
  reales: 65 rubros de gastos de 2025 y 2026, 60 proyectos de inversión y 70
  rubros de ingresos. Ingresos coincidió en todos. Gastos e inversión solo
  difirieron en las diferencias deliberadas de arriba: la obligación de
  nómina, las reversiones restadas por línea en un CDP y un RP de dos líneas,
  y los compromisos de inversión sin reversiones.
- Pruebas unitarias del módulo (con base desechable) y de las rutas
  (`RoutingTest`).
- Pendiente: revisar la pantalla en el navegador (el buscador de rubros, el
  enlace desde la ejecución por dependencia, el doble clic, PDF y Excel).
