# Escritura de comprobantes

Esta guía describe la única puerta de escritura a `comprobante_cab` y
`comprobante_det`: `App\Accounting\Voucher\VoucherStore`. Cubre las reglas que
impone, cómo usarla desde código nuevo y desde pantallas legacy, qué escritores
quedan por migrar y cómo encontrar los datos malos que ya existen.

La regla de esta fase fue **corregir al escribir**: la interfaz no conserva las
omisiones de las páginas legacy (sin cierre contable, comprobantes
descuadrados, números repetidos, líneas sin `tipo_comp`). Los datos que ya
están guardados no se reparan; se listan abajo para decidir después.

## Reglas

Toda escritura pasa por estas reglas. Si alguna falla, se lanza
`InvalidVoucherWrite` con el mensaje en español para mostrarlo al usuario y no
se escribe nada.

1. **Cierre contable.** El usuario que escribe debe tener abierta cada fecha
   que se toca: la nueva y, al reflejar, editar, anular o borrar, también la
   guardada (`ClosedPeriod`, dominio `PERMISO_MODIFICA_DOC`).
   - Las pantallas pasan `$_SESSION['cedulausu']`:
     `WriteGuard::forUser(new ClosedPeriod($con), $cedula)`.
   - Los endpoints que llama AMS exigen `user_document` (la cédula del
     usuario de AMS) y responden 422 si falta (`AmsUser::guard()`).
   - La **única excepción** son los pagos electrónicos de AMS
     (`api/electronic-payment-voucher.php`,
     `api/ica-electronic-payment-voucher.php`):
     `WriteGuard::amsElectronicPayment()`.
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
8. **Totales de cabecera** según el llamador (`HeaderTotals`): `Zero`,
   `DebitCredit` (total 0, débito y crédito = sumas de las líneas) o `Full`
   (total = débitos).
9. **Una transacción por operación.** Si el llamador ya abrió una en la misma
   conexión mysqli, la escritura entra en ella.

Una prueba (`VoucherStoreIsTheOnlyWriterTest`) falla si algún archivo de
`app/` o `api/` distinto de `VoucherStore.php` escribe en `comprobante_*`.

## Cómo usarla

### Código nuevo (`app/`, `api/`)

```php
$store = new VoucherStore($con);
$guard = WriteGuard::forUser(new ClosedPeriod($con), $userDocument);

$stored = $store->create(17, $number, $date, $concept, $lines, HeaderTotals::DebitCredit, $guard);
$store->rewrite($key, $date, $concept, $lines, HeaderTotals::DebitCredit, $guard); // reflejar
$store->annul($key, $guard);
$store->addReversal($key, $date, $concept, HeaderTotals::DebitCredit, $guard);
$store->reassignLines($key, $fromAccount, $toAccount, $guard);                     // cambio de banco
```

Las lecturas van por `VoucherReader` (`activeHeader`, `activeHeaderExists`,
`lines`).

### Pantallas legacy

Los ayudantes compartidos ya no escriben: arman un borrador y lo guardan
completo.

| Ayudante | Qué hace ahora |
|---|---|
| `setComprobanteCab()` / `HelperContabilidad::setComprobanteCab()` | Abre el borrador; con `$reflejar` reemplaza el guardado |
| `setComprobanteDet()` / `HelperContabilidad::setComprobanteDet()` | Agrega una línea por cuenta del concepto contable |
| `guardarComprobante($tipo, $numero)` | Escribe el borrador para el usuario de la sesión; devuelve `['status', 'msg']` |
| `LegacyVoucherDrafts::saveAll($con, $guard)` | Escribe todos los borradores abiertos (un documento con varios comprobantes) |
| `anularComprobante($tipo, $numero)` | Anula cabecera y líneas para el usuario de la sesión |

Una pantalla que llama `setComprobanteCab()` y no llama
`guardarComprobante()` **no guarda el comprobante**. Si el documento se guarda
con PDO, se guarda en una transacción y se revierte cuando el comprobante es
rechazado, para no dejar documentos sin comprobante.

Ya usan este camino: aprobación de nómina (4) y su reflejar, egresos de nómina
(17) y su reflejar, pago a terceros (12) y, en transporte, la declaración del
impuesto vehicular (87) y su recaudo (88).

## Escritores legacy que quedan

Inventario a diciembre de 2026: 322 archivos fuera de `app/`, `api/` y
`tests/` escriben en `comprobante_*` con SQL propio.

- **131** usan `conectar_bd()` o `mysql_*`: fallan en PHP 8 y no se tocan.
- **191** siguen vivos. De ellos, **61** reflejan (borran las líneas y las
  reinsertan) y solo **62** revisan el cierre contable.

| Área | Archivos vivos |
|---|---|
| Raíz `teso-*` | 72 |
| Raíz `cont-*` | 34 |
| `Modelos/` | 17 |
| Raíz `serv-*` | 16 |
| `tesoreria/` | 15 |
| `almacen/` | 9 |
| `activos_fijos/`, `servicios_publicos/` | 6 cada una |
| `transporte/`, `vue/` | 3 cada una |
| Otros | 9 |

Orden de la fase siguiente: primero los que reflejan con mysqli, por módulo
(Tesorería, luego Contabilidad), porque al borrar y reinsertar líneas pierden
cualquier marca que se agregue a `comprobante_det`. Nunca los de
`conectar_bd()`.

Los ingresos internos y la liquidación de trámites de tránsito escriben la
reversa solo en `comprobante_det`, sin cabecera; su tipo ya es
`original + 2000`, pero la cabecera queda para cuando se migren.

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
