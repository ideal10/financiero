# Liquidación de bienes y servicios

Esta guía describe la pantalla **Tesorería › Liquidación Bienes y Servicios**:
qué hace, dónde vive su código, cómo se comparó con las páginas legacy que
reemplaza (`teso-liquidabienesservicios.php`,
`teso-liquidabienesserviciosbuscar.php`, `teso-liquidabienesserviciosver.php`
y `teso-liquidabienesserviciosverPdf.php`) y qué errores de lógica de esas
páginas se conservan a propósito.

La migración **no cambia la funcionalidad**: la pantalla escribe y muestra lo
mismo que las páginas legacy, incluidos sus errores. Cada error conservado
tiene su propia prueba, para que corregirlo sea una decisión explícita de
tesorería y contabilidad.

## Qué hace

Una liquidación de bienes y servicios (`tesobienesservicios`) reconoce lo que
un tercero (el contribuyente) debe por bienes o servicios vendidos por la
entidad (`tesoingresos_ventas`). Luego un recibo
(`teso_ingreso_bienes_servicios`) la recauda.

Tiene tres pantallas:

- **Crear** (`/tesoreria/liquidaciones/bienes-servicios/crear`), con dos
  pestañas:
  - *Orden de pago*: fecha, causación contable, centro de costo, concepto,
    contribuyente y las líneas (ingreso, fuente, valor). Al agregar una línea
    se calcula el IVA.
  - *Retenciones*: las retenciones, con el valor que digita el usuario.
- **Buscar** (`/tesoreria/liquidaciones/bienes-servicios/buscar`): por código,
  por concepto o por fechas, con el número de recaudo de cada una; doble clic
  abre la liquidación. El botón **Excel** descarga lo que encuentran los
  filtros (`Modules\Tesoreria\BienesServicios\LiquidacionSpreadsheet`): la
  entidad, el título y el filtro arriba; por liquidación el código, la fecha,
  el contribuyente, el concepto, el valor, el IVA, el total, las retenciones,
  el recaudo y el estado; y al final los totales de las activas (las anuladas
  salen en gris y no suman). Usa el Excel de listados común
  (`App\Spreadsheet\ListingSpreadsheet`). Las legacy no tenían Excel.
- **Ver** (`/tesoreria/liquidaciones/bienes-servicios/ver/{número}`): la
  liquidación, su PDF y el botón **Anular**. Las flechas junto al número abren
  la liquidación anterior o la siguiente (no aparecen cuando no hay más hacia
  ese lado), y digitar un número y dar Enter abre
  esa. Anular solo aparece si la
  liquidación está activa y no tiene recaudo; si ya tiene recaudo, la pantalla
  lo dice con el número del recibo de caja.

### Al agregar una línea

El valor digitado es el total. Si el ingreso es gravado, el IVA se saca de él
con la tasa del concepto de IVA del ingreso (`conceptoscontables`, módulo 4,
tipo `IG`):

    IVA = round(valor / (1 + tasa) × tasa, 2)        neto = valor − IVA

Sin concepto de IVA la tasa es 0.

### Al guardar

1. Revisa el periodo cerrado del usuario (`bloqueos()`, `Modules\Contabilidad\PeriodoCerrado`).
2. Toma el número siguiente: `MAX(id_recaudo) + 1`.
3. Escribe el comprobante tipo **41** con `Modules\Contabilidad\Comprobante\ComprobanteStore`:
   débitos y créditos del encabezado iguales a la suma de sus líneas. Si las
   líneas no cuadran no se guarda nada ("La diferencia del comprobante debe
   ser siempre 0…"). Sin líneas (sin causación, o ingresos sin concepto
   contable) no se escribe comprobante. Sin causación, el concepto empieza con
   "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ".
4. Con causación, por cada línea escribe en `comprobante_det`:
   - la **causación**: una línea por cada cuenta del concepto contable del
     ingreso (`conceptoscontables_det`, tipo `C`) para el centro de costo de
     la línea, débito o crédito según la parametrización;
   - el **IVA**, si el último ingreso consultado es gravado: crédito a la
     cuenta del concepto `IG` y débito a la cuenta débito de la causación;
   - las **retenciones**: débito a la cuenta del concepto `RI` de la
     retención y crédito a la cuenta débito de la causación.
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
- **anular:** fecha, contribuyente, concepto y valor de la liquidación anulada.

Si el periodo está cerrado o la anulación se rechaza, no se registra nada.
Las páginas legacy no auditaban.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/BienesServicios/`: `LiquidacionLine` (cálculo del IVA), `Liquidacion` (lo que se guarda), `RetencionLiquidacion`, `LiquidacionRecorder` (guardar), `LiquidacionAudit` (auditoría), `LiquidacionCatalog` (consecutivo, ingresos, fuentes, IVA, retenciones), `LiquidacionRepository` (buscar, ver, anular), `LiquidacionSearch`, `LiquidacionDetail`, `LiquidacionPdf`, `InvalidLiquidacion` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/liquidaciones/bienes-servicios/crear`, `.../buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/LiquidacionBienesServicios/` |
| Vue | `assets/js/Tesoreria/Recaudos/liquidacion_bienes_servicios.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/BienesServicios/` |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/LiquidacionBienesServicios/<método>`
y responden JSON, salvo `pdf`.

| Método | Recibe | Responde |
|---|---|---|
| `getDatosIniciales` | — | `consecutivo`, `centros`, `retenciones`, `retenciones_iniciales` |
| `getIngresos` | `buscar` | los ingresos del selector |
| `getIngreso` | `codigo` | el ingreso digitado |
| `getFuentes` | `ingreso`, `buscar` | las fuentes del ingreso |
| `getTerceros` / `getTercero` | `buscar` / `documento` | terceros / nombre del tercero |
| `calcularLinea` | `codigo`, `nombre`, `cc`, `fuente`, `valor`, `conciva`, `vconcepto`, `causacion`, `gravado` | la línea con su IVA |
| `getLetras` | `total` | el valor en letras |
| `guardar` | `fecha`, `vigencia`, `causacion`, `cc`, `concepto`, `tercero`, `gravado`, `lineas`, `retenciones` (JSON) | `consecutivo` |
| `getBuscar` | `numero`, `concepto`, `fecha_inicial`, `fecha_final` | `data` |
| `anular` | `liquidacion` | `status`, `msg` |
| `getDatos` | `liquidacion` | `liquidacion`, `recaudo` (`receipt`, `annulment`), `letras`, `retenciones` |
| `pdf` | `liquidacion`, `retenciones` (JSON, las de la pantalla) | el PDF |

## Cómo se comparó con las páginas legacy

Sobre dos copias de la base de un tenant, una con las páginas legacy y otra
con la pantalla nueva:

- **Guardar**: 6 liquidaciones (ingreso no gravado y gravado, dos centros de
  costo, varias líneas, con y sin causación, ingreso digitado sin el
  selector, retención repetida, valores con comas y decimales). El cálculo de
  cada línea y todas las filas escritas en `tesobienesservicios`, `_det`,
  `_retenciones`, `comprobante_cab` y `comprobante_det` son iguales.
- **Buscar**: 7 búsquedas (fechas, código, concepto, ambos, comodines).
  Mismas filas, número de recaudo, estado y opción de anular.
- **Anular**: mismo resultado en la liquidación y en el comprobante.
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

Estos errores venían de las páginas legacy y **siguen igual**. Se listan para
que tesorería y contabilidad decidan cuáles corregir.

### Al guardar (contabilidad)

1. **Anular no anula el comprobante.** El `UPDATE` de `comprobante_cab`
   separaba sus condiciones con una coma y nunca se ejecutaba: la liquidación
   queda anulada y su comprobante 41 sigue activo en la contabilidad.
2. **Se contabilizan todas las parametrizaciones del concepto.** Se toman
   todas las cuentas del concepto contable con fecha inicial anterior a la
   liquidación, no solo la vigente: si el concepto se reparametrizó, la
   causación se duplica. **Corregido en parte:** si eso descuadra el
   comprobante, la liquidación ya no se guarda.
3. **Las retenciones se contabilizan una vez por cada línea**, con su valor
   completo: con dos líneas, cada retención queda dos veces en el comprobante
   (pero una sola vez en la liquidación).
4. **El IVA de todas las líneas depende del último ingreso consultado** en la
   pantalla, no de si el ingreso de cada línea es gravado.
5. **El IVA del comprobante se recalcula distinto**: sobre el neto
   (neto × tasa), mientras el de la liquidación se sacó del total. Pueden
   diferir en un centavo.
6. **La cuenta del IVA es la parametrización más antigua**, no la vigente; y
   si no hay cuenta `IG` para el centro de costo, la línea se escribe con
   cuenta y centro de costo vacíos.
7. **Corregido:** los totales del comprobante ya no son solo los netos; son
   la suma de sus líneas.
8. **El centro de costo de la liquidación casi siempre queda vacío**: el
   selector se limpia al agregar cada línea y lo que se guarda en
   `tesobienesservicios.cc` es lo que tenga al momento de guardar.
9. **Un ingreso digitado (sin el selector) no trae su concepto contable ni
    su concepto de IVA**: la línea no lleva causación ni IVA, pero sus
    retenciones sí se escriben, con el crédito en una cuenta vacía. Si antes
    se eligió otro ingreso con el selector, se queda con los conceptos de ese.
10. **En `tesobienesservicios_retenciones`, `causacion` y `pasa_ppto` quedan
    vacíos** (la página usaba variables que no existían).
11. **Las retenciones automáticas nunca funcionan**: se buscan por un destino
    de compra que la pantalla nunca envía, y su valor siempre es 0.
12. **El valor de la retención no se calcula**: lo digita el usuario, sin
    relación con el porcentaje. El porcentaje se propone solo si el campo
    está vacío, así que al cambiar de retención queda el anterior.
13. **Corregido:** todo se guarda en una transacción, y un número que ya
    tiene comprobante activo se rechaza, así que no quedan datos a medias ni
    comprobantes duplicados. El número sigue siendo `MAX + 1`.
14. **Después de guardar el formulario sigue igual** y volver a pulsar
    Guardar crea otra liquidación con los mismos datos.
15. **El contribuyente no se valida**: se guarda aunque no exista o esté
    vacío.
16. **El concepto se pasa a mayúsculas solo en ASCII**: "año" queda "AñO".

### Buscar

17. **Código y concepto juntos no encuentran nada** (la consulta se armaba
    sin `AND` y fallaba).
18. **El código y el concepto deben ser exactos** (`LIKE` sin comodines; el
    usuario puede escribir `%`) y, si se dan, las fechas se ignoran.
19. **Anular no revisa el periodo cerrado.**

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

25. **`convertir()` lee mal los centavos**: 0,50 sale "cinco centavos" y un
    total con residuos de redondeo sale "con cero centavos".

## Qué cambió respecto a las páginas legacy

No cambia lo que se guarda ni lo que se muestra. Cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas. Antes un apóstrofo en
  el concepto hacía fallar el guardado (y permitía inyección SQL).
- **Permisos:** se revisan `r`, `w` y `d` de la opción del menú. Antes
  cualquiera que abriera la página podía guardar y anular.
- **Valor de la retención:** solo acepta números. Antes se aceptaba
  cualquier texto, que rompía la consulta.
- **PDF:** usa el diseño común (`App\Pdf\DocumentPdf`). El legacy imprimía
  todas las líneas del detalle una encima de otra.
- **Botones que no hacían nada no aparecen:** Exportar Excel de Buscar
  (llamaba a una función que no existía) y Guardar de Ver (siempre decía
  "Faltan datos"). Agenda y Nueva ventana tampoco, como en las demás
  pantallas nuevas.
- **Selector de ingresos:** muestra todos los ingresos sin paginar.
- **Anular** pasó de Buscar a Ver, y el servidor rechaza anular una
  liquidación que ya tiene recaudo o ya está anulada. Antes solo la pantalla
  escondía la opción.
- **Buscar** arranca desde el 1 de enero del año en curso. Antes arrancaba
  desde el primer día del mes.
- **Aviso de cambios sin guardar.** En Crear, una etiqueta arriba a la
  derecha dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
  cuanto se elige o escribe algo que se perdería (contribuyente, concepto,
  centro de costo, líneas o retenciones distintas de las iniciales; la fecha,
  la vigencia y la causación que vienen por defecto no cuentan). Al guardar
  la etiqueta vuelve a "En creación", porque el formulario sigue en pantalla
  y ya no hay nada que perder. Mientras tanto, el navegador pide confirmar
  antes de salir de la página. Ver no la muestra: no guarda nada (las
  retenciones que se agregan allí solo salen en el PDF). El legacy no avisaba.
