# Liquidación de bienes y servicios

Esta guía describe la pantalla **Tesorería › Liquidación Bienes y Servicios**:
qué hace, dónde vive su código, cómo se comparó con las páginas legacy que
reemplaza (`teso-liquidabienesservicios.php`,
`teso-liquidabienesserviciosbuscar.php`, `teso-liquidabienesserviciosver.php`
y `teso-liquidabienesserviciosverPdf.php`) y qué errores de lógica de esas
páginas se conservan a propósito.

La primera migración no cambió la funcionalidad: escribía y mostraba lo mismo
que las páginas legacy, incluidos sus errores. El 23 de diciembre de 2026 se
reescribió **Crear** y se corrigieron los errores que nacían de esa pantalla
(marcados **Corregido** abajo). Los demás siguen, para que corregirlos sea una
decisión explícita de tesorería y contabilidad.

## Qué hace

Una liquidación de bienes y servicios (`tesobienesservicios`) reconoce lo que
un tercero (el contribuyente) debe por bienes o servicios vendidos por la
entidad (`tesoingresos_ventas`, ver
[ingresos por venta](ingresos-venta-bienes-servicios.md)). Luego un recibo
(`teso_ingreso_bienes_servicios`) la recauda.

Tiene tres pantallas:

- **Crear** (`/tesoreria/liquidaciones/bienes-servicios/crear`), en una sola
  página:
  1. *A quién y por qué se le cobra*: contribuyente (por buscador), fecha
     (con **Ayer** y **Hoy** a un clic y si el periodo está abierto),
     causación contable y concepto.
  2. *Ingresos que se liquidan*: ingreso (por buscador: código, nombre o rubro
     completo o en parte, con cualquiera de las secciones de los centros de
     costo; muestra el rubro y dice si es gravado y si su parametrización está
     completa), centro de costo, fuente y valor.
     Si el ingreso tiene una sola fuente, queda escogida. El centro de costo
     se conserva para el siguiente ingreso.
  - *Retenciones*: al escogerla, su valor se calcula con el porcentaje sobre el
    valor sin IVA, o sobre el IVA si la retención es de IVA
    (`tesoretenciones.iva`). Si cambian los ingresos se recalcula, salvo que
    el usuario haya escrito el valor a mano.
  - *Comprobante contable*: las cuentas que se van a afectar, antes de
    guardar.
  - *Resumen*: totales, lo que falta para guardar y, si el comprobante no se
    puede hacer, el motivo.

  Al guardar abre Ver.
- **Buscar** (`/tesoreria/liquidaciones/bienes-servicios/buscar`): por número
  exacto, que trae solo esa liquidación, sin los demás filtros; por número del
  recaudo o por texto (contribuyente o concepto), en todas las fechas; y por total
  con IVA exacto, estado y fechas, que se combinan. Abre con el año actual, de 25
  en 25, y muestra cuántas hay en cada estado: **Pendiente de recaudo** (amarillo),
  **Recaudada** (verde, con su recibo) y **Anulada** (rojo). Doble clic abre la
  liquidación y al volver se repite la búsqueda. El botón **Excel** descarga lo que encuentran los
  filtros (`Modules\Tesoreria\BienesServicios\LiquidacionSpreadsheet`): la
  entidad, el título y el filtro arriba; por liquidación el código, la fecha,
  el contribuyente, el concepto, el valor, el IVA, el total, las retenciones,
  el recaudo y el estado; y al final los totales de las activas (las anuladas
  salen en gris y no suman). Usa el Excel de listados común
  (`App\Spreadsheet\ListingSpreadsheet`). Las legacy no tenían Excel.
- **Ver** (`/tesoreria/liquidaciones/bienes-servicios/ver/{número}`): la
  liquidación, su PDF y el botón **Anular**. Arriba, la ficha del documento
  (`Vistas/Templates/identidad.php`), con la línea del color del estado: pendiente de
  recaudo (amarillo), recaudada (verde) o anulada (rojo). Las flechas junto al número abren
  la liquidación anterior o la siguiente (se deshabilitan cuando no hay más hacia
  ese lado), y digitar un número y dar Enter abre
  esa. Anular solo aparece si la
  liquidación está activa y no tiene recaudo; si ya tiene recaudo, la pantalla
  lo dice con el número del recibo de caja.

### Al agregar una línea

El valor digitado es el total. Si el ingreso es gravado, el IVA se saca de él
con la tasa del concepto de IVA del ingreso (`conceptoscontables`, módulo 4,
tipo `IG`):

    IVA = round(valor / (1 + tasa) × tasa, 2)        neto = valor − IVA

Sin concepto de IVA `IG` la tasa es 0: la pantalla avisa que el ingreso es
gravado pero se liquida sin IVA, y deja guardar.

El primer ingreso propone la causación contable (Sí si es gravado, No si no lo
es), como en la legacy, mientras el usuario no la haya escogido.

La pantalla solo envía el código del ingreso, el centro de costo, la fuente y el
valor. El nombre, el concepto contable y el IVA los lee el servidor
(`LiquidacionForm`), al calcular y otra vez al guardar.

### Al guardar

1. Revisa los datos (`LiquidacionForm`): contribuyente que exista, concepto (máximo
   200 caracteres), al menos un ingreso activo y parametrizado, centro de costo
   activo, fuente del ingreso, valores mayores a cero, retenciones activas, sin
   repetir y que no sumen más que el total.
   Luego revisa el periodo cerrado del usuario (`bloqueos()`, `Modules\Contabilidad\PeriodoCerrado`).
2. Toma el número siguiente: `MAX(id_recaudo) + 1`.
3. Escribe el comprobante tipo **41** con `Modules\Contabilidad\Comprobante\ComprobanteStore`:
   débitos y créditos del encabezado iguales a la suma de sus líneas. Si las
   líneas no cuadran no se guarda nada ("La diferencia del comprobante debe
   ser siempre 0…"). Con causación, un
   ingreso sin cuentas para el centro de costo y la fecha no deja guardar.
   Sin causación no se escribe comprobante. Sin causación, el concepto empieza con
   "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".
4. Con causación, por cada línea escribe en `comprobante_det`:
   - la **causación**: una línea por cada cuenta del concepto contable del
     ingreso (`conceptoscontables_det`, tipo `C`) para el centro de costo de
     la línea, débito o crédito según la parametrización;
   - el **IVA**, si la línea tiene IVA: crédito a la
     cuenta del concepto `IG` y débito a la cuenta débito de la causación;
   - las **retenciones**: cada una se reparte entre las líneas de la
     liquidación según su valor neto, y dentro de cada línea según los
     porcentajes de su parametrización: débito a la cuenta del concepto `RI`
     vigente en la fecha y crédito a la cuenta débito de la causación. Si la
     retención está mal parametrizada o no tiene cuenta, no se guarda nada y el
     mensaje dice qué falta (ver [retenciones pagos](retenciones-pago.md)).
5. Escribe la liquidación (`tesobienesservicios`), sus líneas
   (`tesobienesservicios_det`) y sus retenciones
   (`tesobienesservicios_retenciones`).

Los permisos son los de la opción del menú (`teso-liquidabienesservicios`):
`r` para buscar, ver y el PDF, `w` para crear y guardar, `d` para anular.

### Auditoría

Guardar y anular quedan en **Administración › Reportes › Auditoría**
(`auditoria`), con la función "Liquidación bienes y servicios", el número de
la liquidación, el usuario, la IP y la hora:

- **crear:** fecha, vigencia, causación, centro de costo, contribuyente,
  concepto y total; en la tabla, cada ingreso (centro de costo, fuente, valor,
  IVA y total) y cada retención.
- **anular:** fecha, contribuyente, concepto y valor de la liquidación
  anulada, y si se anuló su comprobante contable.

Si el periodo está cerrado o la anulación se rechaza, no se registra nada.
Las páginas legacy no auditaban.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/BienesServicios/`: `LiquidacionLine` (cálculo del IVA), `LiquidacionForm` (valida y arma lo que envía Crear), `IngresoLiquidable` (ingreso con su concepto, IVA y parametrización), `Liquidacion` (lo que se guarda), `RetencionLiquidacion`, `LiquidacionRecorder` (guardar), `LiquidacionAudit` (auditoría), `LiquidacionCatalog` (consecutivo, ingresos, fuentes, IVA, retenciones), `LiquidacionRepository` (buscar, ver), `LiquidacionAnnulment` (anular con su comprobante), `LiquidacionSearch`, `LiquidacionDetail`, `LiquidacionPdf`, `InvalidLiquidacion` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/liquidaciones/bienes-servicios/crear`, `.../buscar`, `.../ver` y los `POST` de Crear y Buscar |
| Vistas | `Vistas/Tesoreria/Recaudos/LiquidacionBienesServicios/` |
| Vue | Crear: `assets/js/Tesoreria/Recaudos/liquidacion_bienes_servicios_crear.js`. Buscar: `liquidacion_bienes_servicios_buscar.js`, sobre `assets/js/utils/buscador.js`. Ver: `liquidacion_bienes_servicios.js` |
| Migración | `Database/Migraciones/2026_12_23_000107_alter_tesobienesservicios_det_iva.php`: agrega `iva` y `cod_iva` a `tesobienesservicios_det` donde faltan (sin ellas no se podía guardar) |
| Pruebas | `tests/Unit/Modules/Tesoreria/BienesServicios/` |

## Endpoints

Los de Crear y Buscar son `POST` a `/tesoreria/liquidaciones/bienes-servicios/<ruta>`:

| Ruta | Recibe | Responde |
|---|---|---|
| `datos-iniciales` | — | `consecutivo`, `centros`, `retenciones` |
| `terceros` | `buscar` | los contribuyentes del buscador |
| `ingresos` | `buscar` | los ingresos del buscador |
| `fuentes` | `ingreso` | las fuentes del ingreso |
| `previsualizar` | los mismos datos de `guardar`, aunque falten | `lineas` (con su IVA), `letras`, `avisos`, `periodo_abierto`, `comprobante`, `comprobante_error`; no guarda nada |
| `guardar` | `fecha`, `causacion` (1 Sí, 2 No), `concepto`, `tercero`, `lineas` (JSON: `codigo`, `cc`, `fuente`, `valor`), `retenciones` (JSON: `id`, `percentage`, `value`) | `consecutivo` |
| `busqueda` | `numero`, `recaudo`, `texto`, `valor`, `estado` (S pendiente, P recaudada, N anulada), `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | `data`, `total`, `estados` (cuántas y cuánto en cada uno), `paginas` |
| `excel` | los mismos filtros | el Excel con todas las páginas |

Los de Ver son `POST` a `/Tesoreria/Recaudos/LiquidacionBienesServicios/<método>`
y responden JSON, salvo `pdf`.

| Método | Recibe | Responde |
|---|---|---|
| `anular` | `liquidacion` | `status`, `msg` |
| `getDatos` | `liquidacion` | `liquidacion`, `recaudo` (`receipt`, `annulment`), `letras`, `retenciones` |
| `pdf` | `liquidacion`, `retenciones` (JSON, las de la pantalla) | el PDF |

## Cómo se comparó con las páginas legacy

Esta comparación es de la primera migración, anterior a la reescritura de Crear.

Sobre dos copias de la base de un tenant, una con las páginas legacy y otra
con la pantalla nueva:

- **Guardar**: 6 liquidaciones (ingreso no gravado y gravado, dos centros de
  costo, varias líneas, con y sin causación, ingreso digitado sin el
  selector, retención repetida, valores con comas y decimales). El cálculo de
  cada línea y todas las filas escritas en `tesobienesservicios`, `_det`,
  `_retenciones`, `comprobante_cab` y `comprobante_det` son iguales.
- **Buscar**: 7 búsquedas (fechas, código, concepto, ambos, comodines).
  Mismas filas, número de recaudo, estado y opción de anular.
- **Anular**: mismo resultado en la liquidación y en el comprobante (desde el
  23 de diciembre de 2026 también se anula el comprobante).
- **Ver**: 80 liquidaciones al azar. Mismos datos, líneas, retenciones,
  valor en letras y total del PDF.
- **Selector de ingresos**: mismo estado de parametrización y concepto por
  ingreso.

## Enlaces viejos

Las cuatro páginas legacy quedan como redirecciones (marcadas `RETIRED`, con
su código como registro): `teso-liquidabienesservicios.php` lleva a Crear,
`...buscar.php` a Buscar y `...ver.php?idrecaudo=N` a Ver. El menú sigue
apuntando a `teso-liquidabienesservicios`, que redirige.

`teso-liquidabienesserviciosreflejar.php` (Contabilidad › Reflejar
documentos) **no** se migró.

## Errores de lógica conservados

Estos errores venían de las páginas legacy y **siguen igual**, salvo los
marcados **Corregido**. Se listan para que tesorería y contabilidad decidan cuáles corregir.

### Al guardar (contabilidad)

1. **Corregido:** anular no anulaba el comprobante (su `UPDATE` nunca se
   ejecutaba). Ahora se anulan juntos, en una transacción. Las liquidaciones
   anuladas antes del 23 de diciembre de 2026 conservan su comprobante activo;
   se corrigen una por una con Contabilidad › Reflejar documentos.
2. **Se contabilizan todas las parametrizaciones del concepto.** Se toman
   todas las cuentas del concepto contable con fecha inicial anterior a la
   liquidación, no solo la vigente: si el concepto se reparametrizó, la
   causación se duplica. **Corregido en parte:** si eso descuadra el
   comprobante, la liquidación ya no se guarda.
3. **Corregido:** cada retención se contabilizaba con su valor completo en
   cada línea (con dos líneas quedaba dos veces en el comprobante), solo con la
   primera línea de su parametrización. Ahora se reparte y suma su valor.
4. **Corregido:** el IVA de todas las líneas dependía del último ingreso
   consultado en la pantalla. Ahora cada línea lleva el de su ingreso.
5. **El IVA del comprobante se recalcula distinto**: sobre el neto
   (neto × tasa), mientras el de la liquidación se sacó del total. Pueden
   diferir en un centavo.
6. **La cuenta del IVA es la parametrización más antigua**, no la vigente.
   **Corregido en parte:** si no hay cuenta `IG` para el centro de costo, ya no
   se escribe la línea con la cuenta vacía: no se guarda y se dice qué falta.
7. **Corregido:** los totales del comprobante ya no son solo los netos; son
   la suma de sus líneas.
8. **Corregido:** el centro de costo de la liquidación (`tesobienesservicios.cc`)
   casi siempre quedaba vacío. Ahora lleva el de sus líneas, y queda vacío solo
   si tienen varios.
9. **Corregido:** un ingreso digitado no traía su concepto contable ni su
   concepto de IVA. Ahora se escoge por buscador y el servidor lee los suyos.
10. **En `tesobienesservicios_retenciones`, `causacion` y `pasa_ppto` quedan
    vacíos** (la página usaba variables que no existían).
11. **Las retenciones automáticas nunca funcionan** (se buscan por un destino de
    compra que la pantalla nunca envía, y su valor siempre es 0). Crear ya no
    las trae; Ver las sigue agregando.
12. **Corregido:** el valor de la retención no se calculaba y el porcentaje
    podía ser el de la anterior. Ahora se calcula y se puede cambiar.
13. **Corregido:** todo se guarda en una transacción, y un número que ya
    tiene comprobante activo se rechaza, así que no quedan datos a medias ni
    comprobantes duplicados. El número sigue siendo `MAX + 1`.
14. **Corregido:** después de guardar el formulario seguía igual y se podía
    guardar otra vez. Ahora abre la liquidación en Ver.
15. **Corregido:** el contribuyente no se validaba. Ahora debe existir.
16. **El concepto se pasa a mayúsculas solo en ASCII**: "año" queda "AñO".

### Buscar

17. **Corregido (2026-12-23):** código y concepto juntos no encontraban nada (la
    consulta se armaba sin `AND` y fallaba). Ahora los filtros se combinan, salvo
    el número, que va solo.
18. **Corregido (2026-12-23):** el concepto debía escribirse completo y `%` era
    comodín. Ahora se busca lo que contiene el texto, también en el contribuyente.
    El número sigue siendo exacto, y con texto las fechas se siguen ignorando.
19. **Corregido en parte:** anular no revisaba el periodo cerrado. Ahora, si la
    liquidación tiene comprobante activo, el periodo debe estar abierto para el
    usuario y el comprobante no puede estar en una conciliación bancaria
    cerrada. Sin comprobante sigue sin revisarse.

### Ver

20. **Causación contable muestra si el primer ingreso es gravado**, no la
    causación con que se guardó.
21. **Todas las líneas muestran el nombre del primer ingreso.**
22. **El centro de costo de cada línea muestra el nombre del centro de la
    línea anterior**; el de la primera, el nombre del ingreso.
23. **El nombre de cada retención se busca por código con el id** de la
    retención, así que puede salir otro nombre o ninguno.
24. **Las retenciones se pueden agregar y quitar pero no se guardan**: solo
    salen en el PDF.

### Valor en letras

25. **Corregido.** `convertir()` leía mal los centavos: 0,50 salía "cinco
    centavos" y un total con residuos de redondeo, "con cero centavos".

## Qué cambió respecto a las páginas legacy

Lo que se guarda solo cambia en los puntos marcados **Corregido** arriba. Además cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas. Antes un apóstrofo en
  el concepto hacía fallar el guardado (y permitía inyección SQL).
- **Permisos:** se revisan `r`, `w` y `d` de la opción del menú. Antes
  cualquiera que abriera la página podía guardar y anular.
- **Valor de la retención:** solo acepta números. Antes se aceptaba
  cualquier texto, que rompía la consulta.
- **PDF:** usa el diseño común (`App\Pdf\DocumentPdf`) y lleva los firmantes de
  "Firmas pdf" (Administración > Recursos), documento "Liquidación de bienes y servicios"; si
  no hay, la firma en blanco. El legacy imprimía
  todas las líneas del detalle una encima de otra.
- **Botones que no hacían nada no aparecen:** Exportar Excel de Buscar
  (llamaba a una función que no existía) y Guardar de Ver (siempre decía
  "Faltan datos"). Agenda y Nueva ventana tampoco, como en las demás
  pantallas nuevas.
- **Selector de ingresos:** muestra todos los ingresos sin paginar, cada uno
  con su propio concepto y su propio estado de parametrización. El legacy
  arrastraba los del ingreso anterior de la lista.
- **Anular** pasó de Buscar a Ver, y el servidor rechaza anular una
  liquidación que ya tiene recaudo o ya está anulada. Antes solo la pantalla
  escondía la opción.
- **Buscar** arranca desde el 1 de enero del año en curso y busca sola. Antes
  arrancaba desde el primer día del mes y había que oprimir Buscar. Los filtros ya
  no quedan en la dirección de la página, sino en la pestaña.
- **El recibo activo cuenta primero:** si una liquidación tiene uno anulado y otro
  activo, sale recaudada y no ofrece Anular. Antes podía mirar el anulado, y el
  servidor rechazaba la anulación.
- **El ingreso sin cuentas de causación** no se guarda con causación. Antes la
  liquidación quedaba sin comprobante y nadie avisaba.
- **Aviso de cambios sin guardar.** En Crear, una etiqueta arriba a la
  derecha dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
  cuanto se elige o escribe algo que se perdería (contribuyente, concepto o
  ingresos; la fecha, la causación y el centro de costo no cuentan).
  Mientras tanto, el navegador pide confirmar
  antes de salir de la página. Ver no la muestra: no guarda nada (las
  retenciones que se agregan allí solo salen en el PDF). El legacy no avisaba.
