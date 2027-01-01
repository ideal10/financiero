# Escritura de comprobantes

Esta guía describe la única puerta de escritura a `comprobante_cab` y
`comprobante_det`: `Modules\Contabilidad\Comprobante\ComprobanteStore`. Cubre las reglas que
impone, cómo usarla desde código nuevo y desde pantallas legacy, qué escritores
quedan por migrar y cómo encontrar los datos malos que ya existen.

La regla de esta fase fue **corregir al escribir**: la interfaz no conserva las
omisiones de las páginas legacy (sin cierre contable, comprobantes
descuadrados, números repetidos, líneas sin `tipo_comp`). Los datos que ya
están guardados no se reparan; se listan abajo para decidir después.

## Reglas

Toda escritura pasa por estas reglas. Si alguna falla, se lanza
`InvalidComprobanteWrite` con el mensaje en español para mostrarlo al usuario y no
se escribe nada.

1. **Cierre contable.** El usuario que escribe debe tener abierta cada fecha
   que se toca: la nueva y, al reflejar, editar, anular o borrar, también la
   guardada (`PeriodoCerrado`, dominio `PERMISO_MODIFICA_DOC`).
   - Las pantallas pasan `$_SESSION['cedulausu']`:
     `WriteGuard::forUser(new PeriodoCerrado($con), $cedula)`.
   - Los endpoints que llama AMS exigen `user_document` (la cédula del
     usuario de AMS) y responden 422 si falta (`UsuarioAms::guard()`).
   - Lo que AMS envía por su cuenta (pagos electrónicos, su reversión e ICA)
     puede no traerlo: si lo trae, ese usuario debe tener abierta la fecha; si
     no, debe tenerla abierta al menos un usuario activo con fecha de bloqueo
     (`UsuarioAms::guardOrAnyUser()`, `WriteGuard::forAnyUser()`).
   - La **única excepción** son los pagos electrónicos de un AMS anterior al
     contrato del puente, que no dice cuándo se pagaron: llevan la fecha de hoy y
     no revisan el cierre (`WriteGuard::amsElectronicPayment()`).
2. **Débitos = créditos**, redondeado a centavos.
3. **Tipo + número único entre cabeceras activas.** Crear rechaza un número ya
   usado por una cabecera activa; reflejar y editar trabajan sobre la
   existente.
4. **Numeración con bloqueo** (`MAX(numerotipo) + 1 … FOR UPDATE`) cuando no
   se da el número.
5. **Líneas completas:** `id_comp = "tipo número"`, `tipo_comp`, `numerotipo`,
   `vigencia` (el año de la fecha del comprobante) y `cheque`, sin depender del
   trigger `TRG_COMPROBANTE_DET_BI`.
6. **Anular** pone estado `0` en la cabecera **y** en todas sus líneas, y
   conserva los valores. No se borran líneas ni se ponen en cero.
7. **Reversar** crea el tipo `original + 2000` con el mismo número y las
   líneas invertidas; el original queda activo y los dos se compensan.
8. **Totales de cabecera** según el llamador (`CabeceraTotals`): `Zero`,
   `DebitCredit` (total 0, débito y crédito = sumas de las líneas) o `Full`
   (total = débitos).
9. **Una transacción por operación.** Si el llamador ya abrió una en la misma
   conexión mysqli, la escritura entra en ella.
10. **Conciliación bancaria cerrada.** Un comprobante con alguna línea
    marcada en `conciliacion_cierre` (el id de `conciliacion_cierres`) no se
    refleja, edita, anula, borra ni cambia de banco hasta reabrir la
    conciliación. Cerrar y reabrir ponen y quitan la marca con
    `markReconciliationClosed()` y `clearReconciliationClosure()`; ver
    [conciliacion-bancaria.md](../tesoreria/conciliacion-bancaria.md).

Una prueba (`ComprobanteStoreIsTheOnlyWriterTest`) falla si algún archivo de
`app/`, `modules/` o `api/` distinto de `ComprobanteStore.php` escribe en `comprobante_*`.

## Pantalla de comprobantes (Crear y Buscar)

Desde el 2026-12-29 Crear y Buscar están hechas con el [stylebook](../stylebook.md),
en `assets/js/Contabilidad/Procesos/Comprobante/`, y comparten la tabla de las líneas
y la ventana que las escribe (`lineas_comprobante.js`). Las reglas del servidor, el
PDF, el Excel, la plantilla y los enlaces no cambiaron.

**Crear** abre con el tipo 16 (el manual), si existe, y la fecha de hoy. Muestra el
consecutivo que seguiría; el definitivo se asigna al guardar. La línea nueva se escribe
en los campos que están siempre encima de la tabla (`linea_nueva.js`), sin abrir una
ventana. Enter en el detalle o en el valor la agrega y deja el cursor en la cuenta:

- la cuenta y el tercero se escriben por su número y el nombre sale debajo
  (`nombreCuentaContable`, `nombreTercero`); la lupa, la flecha abajo o un doble clic
  abren el buscador para quien no sabe el número;
- el tercero, el centro de costo y el detalle quedan puestos para la siguiente;
- el valor que falta para cuadrar se propone, y se puede escribir otro encima;
- lleva débito o crédito, no los dos, y uno de ellos es obligatorio (solo lo
  revisa la pantalla; la plantilla y el servidor aceptan lo mismo de antes);
- lo que falta se marca en rojo.

Encima de la tabla dice cuánto falta para cuadrar. La plantilla se descarga y se
carga al lado de los datos, y pregunta antes de reemplazar las líneas ya agregadas.
Si queda una línea escrita sin agregar, lo dice antes de guardar. Al guardar, el
comprobante se abre en Buscar.

La pestaña debajo de los datos los recoge, junto con el campo de la plantilla, para
dejarles el alto a las líneas. Recogidos, se ven en un renglón el tipo, el consecutivo
y la fecha. Si al guardar falta uno de los datos, se abren otra vez.

Diferencias con la pantalla anterior: la línea nueva se escribe encima de la tabla y no
en su última fila; un número que no existe se marca en rojo y no se borra; y
quitar una línea con valor pregunta antes.

**Buscar** abre un comprobante, no una lista. Se elige la categoría y el tipo, que se buscan al escribir, y se abre el
último; después se escribe otro número o se pasa con las flechas. El título dice
"Editar" si se puede cambiar y "Ver" si no, y la nota dice por qué. La dirección
queda con la categoría, el tipo y el número, así que recargar o duplicar la página
abre el mismo comprobante.

Si se puede cambiar:

- la fecha, el concepto y los valores se escriben en la pantalla;
- la cuenta, el tercero, el centro de costo y el detalle de una línea se cambian en
  una ventana, que abre con doble clic;
- "Agregar línea" abre la misma ventana, que sigue abierta para escribir otra, con las reglas de Crear: conserva el
  tercero, el centro de costo y el detalle para la siguiente y propone lo que falta
  para cuadrar;
- quitar una línea con valor pregunta antes.

Diferencias con la pantalla anterior: la cuenta y el tercero de una línea nueva se
escriben en el buscador (Enter elige el número exacto), no directamente en la tabla;
la lista de tipos no se abre sola al elegir la categoría; un número o un tipo sin
comprobantes avisa y deja el que estaba abierto, en vez de vaciar la pantalla; y
después de guardar se vuelve a leer lo guardado. La plantilla solo está en Crear.

**Guardar**, **Anular** y el menú **Exportar** (PDF y Excel) están en la barra solo cuando el
comprobante abierto los permite. Al anular se pregunta antes de perder lo escrito
sin guardar, y el comprobante se vuelve a cargar.

Errores corregidos:

- Borrar del todo el valor de una línea dañaba los totales (NaN).
- Después de cambiar la cuenta de una línea, o de cerrar la ventana sin escoger,
  la siguiente cuenta buscada para la línea nueva reemplazaba la de aquella. Con
  el tercero pasaba al cerrar la ventana sin escoger.
- Cambiar un valor o quitar una línea borraba la cuenta, el tercero y los valores
  que se estaban escribiendo en Agregar línea.
- La plantilla se rechazaba si el nombre del archivo tenía otro punto.
- La etiqueta "Comprobante cerrado" salía sin su texto.

Aviso de cambios sin guardar: "Cambios sin guardar", al lado del título. Cuentan, en
Crear, la fecha, el concepto, alguna línea o la que se está escribiendo; en Buscar, una fecha,
concepto o línea distinta de la cargada o guardada la última vez. Mientras tanto, el navegador pide confirmar antes de salir de la página, y en Buscar cambiar
la categoría, el tipo o el consecutivo (también con las flechas) pide descartar los
cambios. Exportar avisa que se exporta lo guardado.

Verificación: pruebas de PHPUnit de la respuesta del servidor. Las pantallas se
deben probar en el navegador.

## Cómo usarla

### Código nuevo (`app/`, `api/`)

```php
$store = new ComprobanteStore($con);
$guard = WriteGuard::forUser(new PeriodoCerrado($con), $userDocument);

$stored = $store->create(17, $number, $date, $concept, $lines, CabeceraTotals::DebitCredit, $guard);
$store->rewrite($key, $date, $concept, $lines, CabeceraTotals::DebitCredit, $guard); // reflejar
$store->annul($key, $guard);
$store->addReversal($key, $date, $concept, CabeceraTotals::DebitCredit, $guard);
$store->reassignLines($key, $fromAccount, $toAccount, $guard);                     // cambio de banco
```

Las lecturas van por `ComprobanteReader` (`activeHeader`, `activeHeaderExists`,
`lines`, y `standing` y `totalsByAccount` para muchos a la vez).

### Pantallas legacy

Los ayudantes compartidos ya no escriben: arman un borrador y lo guardan
completo.

| Ayudante | Qué hace ahora |
|---|---|
| `setComprobanteCab()` / `HelperContabilidad::setComprobanteCab()` | Abre el borrador; con `$reflejar` reemplaza el guardado |
| `setComprobanteDet()` / `HelperContabilidad::setComprobanteDet()` | Agrega una línea por cuenta del concepto contable |
| `guardarComprobante($tipo, $numero)` | Escribe el borrador para el usuario de la sesión; devuelve `['status', 'msg']` |
| `LegacyComprobanteDrafts::saveAll($con, $guard)` | Escribe todos los borradores abiertos (un documento con varios comprobantes) |
| `anularComprobante($tipo, $numero)` | Anula cabecera y líneas para el usuario de la sesión |
| `LegacyComprobanteDrafts::reflectForUser($key, $con, $cedula, $activo)` | Reflejar: reescribe el comprobante y, si el documento está anulado, lo anula (cabecera y líneas) en la misma transacción |

Una pantalla que llama `setComprobanteCab()` y no llama
`guardarComprobante()` **no guarda el comprobante**. Si el documento se guarda
con PDO, se guarda en una transacción y se revierte cuando el comprobante es
rechazado, para no dejar documentos sin comprobante.

Ya usan este camino: aprobación de nómina (4) y su reflejar, egresos de nómina
(17) y su reflejar, pago a terceros (12), el reflejar de traslados (10,
`cont-trasladosreflejar.php`) y, en transporte, la declaración del impuesto
vehicular (87) y su recaudo (88).

En Tesorería también pasan por la interfaz:

| Archivo | Comprobante |
|---|---|
| `Modules\Tesoreria\Consignacion\ConsignacionRecorder` | Consignaciones (8) (ver [consignaciones](../tesoreria/consignaciones.md)) |
| `Modules\Tesoreria\TrasladoBancario\TrasladoRecorder` | Traslados bancarios (10) y su reversión (2010) (ver [traslados bancarios](../tesoreria/traslados-bancos.md)) |
| `teso-editaidentificar.php` (eliminado) | Ingresos por identificar (35); el comprobante lo escribe `Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRecorder` y lo anula `IdentificacionAnnulment` (ver [identificar recaudo](../tesoreria/identificar-recaudo.md)) |
| `teso-editasinidentificar.php` (eliminado) | Recaudos sin identificar (27); el comprobante lo escribe `Modules\Tesoreria\RecaudoPorClasificar\RecaudoRecorder` y lo anula `RecaudoAnnulment` (ver [recaudo por clasificar](../tesoreria/recaudo-por-clasificar.md)) |
| `teso-editarecaudotransferencia.php` (eliminado) | Recaudo por transferencia (14); el comprobante lo escribe `Modules\Tesoreria\IngresosInternos\RecaudoRecorder` (crear, editar, reflejar) y lo anula el mismo escritor (ver [recaudo transferencia](../tesoreria/recaudo-transferencia.md)) |
| `teso-editarecaudotransferencialiquidar.php` (eliminado) | Liquidación recaudo transferencia (28); el comprobante lo escribe `Modules\Tesoreria\IngresosInternos\LiquidacionRecorder` (crear, editar, anular, reflejar; ver [liquidación recaudo transferencia](../tesoreria/liquidacion-transferencia.md)) |
| `teso-IngresosBienesServiciosreflejar.php` | Ingreso de bienes y servicios (42) |
| `teso-liquidabienesserviciosreflejar.php` | Liquidación de bienes y servicios (41); sin causación no queda comprobante |
| `Modules\Tesoreria\PagoTerceros\PagoTercerosRecorder` | Pago recaudo a terceros (12): crear, editar, anular y reflejar (ver [pago recaudo a terceros](../tesoreria/pago-recaudo-terceros.md)) |
| `teso-recibocajabancover.php` (eliminado) | Recibo de caja (5) |
| `Modules\Tesoreria\NotaBancaria\NotaBancariaRecorder` | Notas bancarias (9) (ver [notas bancarias](../tesoreria/notas-bancarias.md)) |
| `Modelos/Tesoreria/Ica/RetencionesModel.php` | Retenciones ICA (43) |
| `Modelos/Tesoreria/Predial/ReconocimientoLiquidacionModel.php` | Reconocimiento de liquidaciones de predial (1) |
| `Modules\Tesoreria\IngresosInternos\LiquidacionRecorder` | Liquidaciones de ingresos internos (26); sin causación no queda comprobante (ver [liquidación de ingresos internos](../tesoreria/liquidacion-ingresos-internos.md)) |
| `Modules\Tesoreria\IngresosInternos\RecaudoRecorder` | Recaudos de ingresos internos (25) (ver [recaudo de ingresos internos](../tesoreria/recaudo-ingresos-internos.md)) |
| `Modules\Tesoreria\DevolucionComision\DevolucionComisionRecorder` y `DevolucionComisionAnnulment` | Devolución de comisiones (49) (ver [devolución de comisión](../tesoreria/devolucion-comision.md)) |
| `Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRecorder` | Legalización de comisiones (48): crear, editar y anular (ver [legalización de comisión](../tesoreria/legalizacion-comision.md)) |

En Contabilidad pasan por la interfaz todas las páginas de reflejar vivas
(`cont-*-reflejar*.php`, `cont-reflejaractivo.php`,
`cont-reflejarRetencionIca.php`), las pantallas viejas de comprobantes
(`cont-comprobantes.php`, `cont-buscacomprobantes.php`) y los buscadores de
cierre de costos y de resultados (`CierreConBuscarController`).
Un documento que no requiere causación contable ya no deja una cabecera sin
líneas: no queda comprobante, y al reflejarlo se borra el que había.

En todas, el documento y su comprobante se guardan en la misma
transacción: si el comprobante se rechaza, el documento tampoco se guarda y
la pantalla muestra el motivo. Un documento anulado deja anuladas la
cabecera y las líneas.

Desde diciembre de 2026 pasan también por la interfaz las demás páginas,
modelos y controladores vivos: Tesorería (caja menor, pago a terceros,
egresos, giro de cheques, traslados, industria y comercio, pago de nómina,
causación y reconocimiento de predial, recaudos, consignaciones, ingresos por
identificar, abonos de predial, legalización de comisiones), servicios
públicos (recaudos, acuerdos de pago, anticipos, facturación, sus reflejar,
comparaciones y reversas), transporte, almacén, activos fijos, aprobación de
nómina de gestión humana y la distribución CONPES.

Cambios de comportamiento comunes a esa migración:

- Un comprobante descuadrado, en periodo cerrado, con un número ya activo o
  en una conciliación cerrada se rechaza, y el documento no se guarda.
- Anular deja en estado 0 la cabecera **y** las líneas, con sus valores.
  Antes varias pantallas ponían los valores en 0 o anulaban solo la cabecera.
- Las reversas son comprobantes completos de tipo `original + 2000` (2003,
  2006, 2010, 2025, 2026, 2027, 2028, 2029, 2030, 2034, 2035, 2040, 2046,
  2050…); antes algunas eran líneas sin cabecera o una segunda cabecera del
  tipo original con estado 2.
- Un documento sin líneas contables no deja una cabecera vacía.

## Escritores legacy que quedan

Ninguna página, modelo o controlador vivo escribe ya en `comprobante_*` con
SQL propio. Lo que queda son 148 archivos que no se tocan:

- **117** usan `conectar_bd()` o `mysql_*`: fallan en PHP 8.
- **31** están marcados `RETIRED`.

`comprobante_rev` (el vínculo entre un comprobante y su reversa en servicios
públicos) no es parte de la interfaz; se escribe en la misma transacción que
la reversa.

## Datos malos que ya existen

Estas consultas listan lo que los accesos anteriores dejaron. No se corrigen
en esta fase.

Tipo y número con más de una cabecera activa:

```sql
SELECT tipo_comp, numerotipo, COUNT(*) AS cabeceras
FROM comprobante_cab
WHERE estado = '1'
GROUP BY tipo_comp, numerotipo
HAVING COUNT(*) > 1;
```

Líneas activas bajo una cabecera anulada:

```sql
SELECT d.tipo_comp, d.numerotipo, COUNT(*) AS lineas
FROM comprobante_det d
JOIN comprobante_cab c ON c.tipo_comp = d.tipo_comp AND c.numerotipo = d.numerotipo
WHERE c.estado = '0' AND d.estado = '1'
  AND NOT EXISTS (SELECT 1 FROM comprobante_cab a
                  WHERE a.tipo_comp = d.tipo_comp AND a.numerotipo = d.numerotipo AND a.estado = '1')
GROUP BY d.tipo_comp, d.numerotipo;
```

Líneas sin tipo o número (escritas sin el trigger):

```sql
SELECT id_comp, COUNT(*) AS lineas
FROM comprobante_det
WHERE tipo_comp IS NULL OR tipo_comp = 0 OR numerotipo IS NULL OR numerotipo = 0
GROUP BY id_comp;
```

Reversas con tipo `20` + tipo de un dígito (205 en vez de 2005):

```sql
SELECT tipo_comp, COUNT(*) AS lineas
FROM comprobante_det
WHERE tipo_comp BETWEEN 200 AND 209
GROUP BY tipo_comp;
```

Comprobantes activos descuadrados:

```sql
SELECT tipo_comp, numerotipo, SUM(valdebito) - SUM(valcredito) AS diferencia
FROM comprobante_det
WHERE estado = '1'
GROUP BY tipo_comp, numerotipo
HAVING ROUND(SUM(valdebito) - SUM(valcredito), 2) <> 0;
```

Estados distintos de `0` y `1`:

```sql
SELECT 'cab' AS tabla, estado, COUNT(*) FROM comprobante_cab WHERE estado NOT IN ('0', '1') GROUP BY estado
UNION ALL
SELECT 'det', estado, COUNT(*) FROM comprobante_det WHERE estado NOT IN ('0', '1') GROUP BY estado;
```
