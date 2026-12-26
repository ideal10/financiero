# Cierre de caja

Esta guía describe la pantalla **Tesorería › Recaudo › Cierre Diario**
(`tesocierrecaja` y `tesocierrecajadetalle`): qué hace, dónde vive su código, qué se
conserva de la pantalla anterior y qué cambió. Reemplaza a `teso-cierrecaja.php`,
`teso-cierrecajaver.php` y `pdfcierrecaja.php`, eliminadas el 2026-12-26.

## Qué hace

Compara lo que se contó al final del día con lo que se recaudó, y deja constancia.
No escribe comprobantes ni presupuesto.

El menú abre **Crear**. Quien puede consultar pero no crear pasa a Buscar.

- **Crear** (`/tesoreria/recaudos/cierre-caja/crear`): el día, lo contado (billetes,
  monedas, cheques y consignaciones) y una observación. Al lado, el resumen con la
  diferencia en caja y en bancos. Abajo, lo recaudado ese día por ingreso, recibo
  por recibo, y los anulados. Si el día ya se cerró, lo dice y enlaza su cierre.
- **Buscar** (`/tesoreria/recaudos/cierre-caja/buscar`), con la búsqueda común: número
  exacto; observación, ingreso o quien lo hizo; valor recaudado exacto; conteo con o
  sin diferencia; días cerrados y estado. El **Excel** lleva todas las páginas; los
  anulados salen en gris y fuera de los totales.
- **Ver** (`/tesoreria/recaudos/cierre-caja/ver/{número}`): lo guardado, y los recibos
  del día como están hoy. Avisa si esos recibos ya no suman lo que se cerró. Tiene
  **PDF**, **Excel** (los recibos del día, por ingreso) y **Anular**.

## Reglas

- **Qué suma**: los recibos de caja activos (`tesoreciboscaja`), los ingresos internos
  activos (`tesosinreciboscaja`) y los abonos a acuerdos de pago activos
  (`tesoabono`, movimiento 201) de esa fecha. No suman las reversiones (301).
- **Caja o banco**: según `recaudado`. Lo que no dice `caja` va a bancos.
- **El recibo que legaliza un acuerdo** (`tesoabono.recibo`) se muestra y no suma: su
  dinero se contó en cada abono.
- **Recaudo por ingreso**: suma siempre lo mismo que el total. Predial e ICA se reparten
  con su liquidación. Lo que ella no explica sale en "Otros valores" (`01-OTR`,
  `02-OTR`); si la liquidación es mayor que el recibo, por ejemplo en una cuota, se
  reparte en proporción.
- **Un cierre activo por día.** La base lo impide también (`uk_dia_cerrado`).
- **No se cierra** un día futuro, uno sin recaudos, ni uno cuyo recaudo cambió desde que
  se mostró: la pantalla lo vuelve a cargar.
- **Diferencia**: si la caja o los bancos no coinciden con lo recaudado, la observación
  es obligatoria, aunque el total sí cuadre.
- **No se edita.** Si está mal, se anula (permiso `d`) y se hace otro.
- **Vigencia**: el año en que se hace, no el del día cerrado.
- **Periodo contable**: no se revisa, como antes, porque no toca la contabilidad.
- **Auditoría**: al crear, lo guardado y sus ingresos; al anular, el cambio de estado.
- **Firmas del PDF**: de "Firmas pdf" (Administración > Recursos), documento "Cierre de
  caja" (llave `tesoreria.cierre-caja`), vigentes en el día cerrado; si no hay, sale en
  blanco para firmar a mano.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/CierreCaja/`: `RecaudoDiaReader`, `RecaudoDia`, `ReciboDia` y `DesgloseRecibo` (lo recaudado), `CierreCaja` (lo que envía el formulario), `CierreCajaRecorder` (guardar y anular), `CierreCajaRepository`, `CierreCajaDetail`, `CierreCajaSearch`, `CierreCajaPdf`, `CierreCajaSpreadsheet` (Buscar), `CierreCajaRecibosSpreadsheet` (Ver) |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/CierreCajaController.php` |
| Rutas | `routes/tesoreria.php`, `tesoreria/recaudos/cierre-caja/…` |
| Vistas | `Vistas/Tesoreria/Recaudos/CierreCaja/` |
| Vue | `assets/js/Tesoreria/Recaudos/cierre_caja.js` |
| Migraciones | `…000124_alter_tesocierrecaja`, `…000125_add_firma_cierre_caja` |
| Pruebas | `tests/Unit/Modules/Tesoreria/CierreCaja/` |

Rutas POST: `dia`, `guardar`, `anular`, `busqueda`, `datos`, `excel`, `excel-cierre` y `pdf`.

## Qué cambió

Seguridad:

- Los valores iban dentro del SQL y del HTML sin escapar: había inyección SQL y XSS.
- Se guardaba el recaudo que mandaba el navegador, y el PDF se armaba con él: se podía
  alterar. Ahora lo calcula el servidor al guardar.
- Ver y el PDF no revisaban permisos, y desde Ver se podía guardar un cierre.

Lógica:

- Los ingresos internos sumaban en el total, pero no en caja, bancos ni "otros".
- Los abonos sumaban siempre en caja, aunque entraran por banco, y también los anulados
  o reversados. Además se contaba otra vez el recibo que los legaliza.
- El recaudo por ingreso dejaba por fuera predial e ICA si `tesoingresos_det` no tenía
  parametrizada la vigencia, sin avisar; el código de un abono era su valor.
- Los totales de predial, ICA y otros en caja y en bancos se guardaban en 0 o cruzados.
- El cierre no guardaba su número (mostraba cuántos había más uno), ni quién lo hizo.
- No se podía anular, y dejaba cerrar un día futuro o sin recaudos.

## Cierres anteriores

- La migración los numera por día. No tienen usuario ni observación.
- Conservan los totales y el detalle con que se guardaron. Si el detalle no suma el
  total, Ver lo avisa.
- El detalle que no tenía cierre queda con `id_cierre` 0 y no se muestra.

## Cómo se comprobó la paridad

El 2026-12-26 se recalcularon con `RecaudoDiaReader` los 787 cierres de la base local:
771 dan el mismo total guardado. En los otros 16 los recibos de hoy no suman lo que se
cerró; no se revisó la causa de cada uno. Caja y bancos cambian en los días con ingresos
internos o abonos, por las correcciones de arriba.
