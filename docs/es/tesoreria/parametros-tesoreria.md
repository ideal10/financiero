# Parámetros Tesorería

Esta guía describe la pantalla **Parametrización › Parámetros Tesorería**
(`/parametrizacion/tesoreria/parametros`), que reemplaza
`teso-parametrosteso.php`, y las **cajas** que usa el recibo de caja.

## Qué cambió respecto a la página legacy

- **Sin pestañas de Predial ni de Industria y Comercio.** Sus valores
  (`dominios` BASE_PREDIAL, NORMA_PREDIAL, COBRO_RECIBOS…, y las columnas
  `bomberil`, `desindustria`, `actreondeoica`… de `tesoparametros`) no se
  borran: quedan con lo último que se guardó y las pantallas que los leen
  siguen igual.
- **Sin** Tarifa mínima industria (`tmindustria`), Nota bancaria con RP
  (`notabancariarp`), Imprimir beneficiario, tesorero y alcalde
  (`impbeneficiario`, `imptesorero`, `impalcalde`) ni Cuenta caja menor
  (`cuentacajamenor`). Sus columnas conservan el valor guardado: las
  pantallas de ICA, de notas bancarias y de caja menor lo siguen leyendo.
- **La cuenta caja ahora es una lista de cajas** (ver abajo).
- **Guardar actualiza solo las columnas de la pantalla.** La página legacy
  borraba la fila de `tesoparametros` y la volvía a insertar con todo lo que
  mostraba.
- El tesorero toma su nombre de `terceros` al guardar, con
  `TerceroRecord::name()` como cualquier tercero (ver
  [Nombre de un tercero](terceros.md#nombre-de-un-tercero)): lo decide
  `persona`, no el tipo de documento 31, y van los nombres antes de los
  apellidos. El buscador legacy ponía los apellidos primero; un
  `nombreteso` ya guardado cambia al volver a guardar los parámetros.
- La pantalla está en dos bloques (responsable y cuentas) más la tabla de
  cajas. Cada cuenta dice para qué se usa, los buscadores filtran mientras
  se escribe, avisa si hay cambios sin guardar y marca en rojo la caja con
  el problema.
- **Aviso de cambios sin guardar.** Una etiqueta arriba a la derecha dice
  "En edición" y se vuelve ámbar ("cambios sin guardar") en cuanto algo difiere de
  lo guardado; aparece además el botón Descartar cambios. Mientras tanto, el
  navegador pide confirmar antes de salir de la página (cerrar, recargar, el menú
  o los botones). Solo se muestra a quien puede guardar.
- Todo el SQL usa sentencias preparadas, se guarda en una transacción y
  queda en **Administración › Reportes › Auditoría** como "Parámetros de
  tesorería".

## Campos

| Campo | Dónde se guarda |
|---|---|
| Tesorero | `tesoparametros.cc_terorero` y `nombreteso` |
| Contabiliza retenciones | `tesoparametros.conta_pago` (1 cuentas por pagar, 2 egresos) |
| Cuenta traslados bancarios | `tesoparametros.cuentatraslado` y `dominios` CUENTA_TRASLADO |
| Cuenta a miles | `dominios` CUENTA_MILES (cuenta y su nombre) |
| Cuenta puente | `tesoparametros.cuentapuente` |
| Cuenta menor valor pagado y su tope | `dominios` RECIBO_MENOR_VALOR_CUENTA y RECIBO_MENOR_VALOR_TOPE |
| Ingreso del mayor valor pagado | `dominios` RECIBO_MAYOR_VALOR_INGRESO |
| Cuenta saldos a favor | `dominios` RECIBO_SALDO_FAVOR_CUENTA |
| Cajas | `teso_cajas`; la cuenta de la principal también en `tesoparametros.cuentacaja` |

## Mayor y menor valor pagado

Lo que hace el [recibo de caja](recibo-caja.md#mayor-valor-menor-valor-y-varias-cuentas)
cuando el contribuyente paga más o menos de lo liquidado (`AjustesRecibo`). Vienen
vacíos, y lo que esté vacío no se puede usar en el recibo.

- **Menor valor:** la cuenta y el tope van juntos. La cuenta es auxiliar y activa.
- **Mayor valor como ingreso:** un ingreso de Tesorería activo, bien parametrizado y con
  cuenta crédito en su concepto contable. Si tiene rubro, suma en él.
- **Mayor valor como saldo a favor:** una cuenta auxiliar y activa, normalmente del pasivo.

## Cajas

`teso_cajas` (migración `2026_12_11_000069_create_teso_cajas`) guarda cada
caja con su nombre, su cuenta contable, si es la principal y si está activa.
La migración crea "Caja principal" con la cuenta que tenía
`tesoparametros.cuentacaja`.

- **Agregar caja** añade una fila; la primera queda como principal.
- Una caja guardada no se borra: se inactiva y deja de salir en el recibo
  de caja. Los recibos viejos la siguen mostrando.
- Reglas al guardar: cada caja con nombre y cuenta, sin nombres ni cuentas
  repetidos, exactamente una principal y activa, y la cuenta de una caja
  activa debe ser auxiliar y activa en `cuentasnicsp`.
- Si otro usuario guardó cajas después de abrir la pantalla, pide recargar.

**Recibo de caja:** cuando se recauda en caja, el selector lista las cajas
activas y propone la principal; el recibo debita la cuenta de la caja
elegida y la guarda en `tesoreciboscaja.cuentacaja`. Ver muestra la caja.

**Las demás pantallas** (egresos, consignaciones, servicios públicos,
reflejos…) no eligen caja: siguen leyendo `tesoparametros.cuentacaja`, que es
la cuenta de la caja principal.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/Parametros/`: `ParametrosTesoreria`, `AjustesRecibo`, `Caja`, `ParametrosTesoreriaRepository`, `CajaRepository`, `ParametrosTesoreriaAudit`, `InvalidParametrosTesoreria` |
| Controlador | `app/Http/Controllers/Parametrizacion/Tesoreria/ParametrosTesoreriaController.php` |
| Ruta | `routes/parametrizacion.php`: `parametrizacion/tesoreria/parametros` |
| Vista | `Vistas/Parametrizacion/Tesoreria/ParametrosTesoreria/editar.php` |
| Vue | `assets/js/Parametrizacion/Tesoreria/parametros_tesoreria.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/Parametros/` |

Los permisos son los de la opción del menú (`teso-parametrosteso`): `r`
para abrir, `w` para guardar.

## Endpoints

Todos son `POST` a `/Parametrizacion/Tesoreria/ParametrosTesoreria/<método>`
y responden JSON.

| Método | Recibe | Responde |
|---|---|---|
| `getDatos` | — | `parametros`, `nombres_cuentas`, `puede_guardar` |
| `getCuentas` | `buscar` | las cuentas auxiliares del buscador |
| `getTerceros` | `buscar` | los terceros del buscador |
| `guardar` | `treasurer`, `withholdings_posted_in`, `transfer_account`, `thousands_account`, `bridge_account`, `cash_boxes` (JSON: `id`, `name`, `account`, `is_primary`, `is_active`) | los parámetros guardados |

## Enlaces viejos

`teso-parametrosteso.php` (la opción del menú) y su copia antigua
`teso-parametrosteso10.php` redirigían ahí y se eliminaron el 2026-12-20; la opción del
menú abre `parametrizacion/tesoreria/parametros`.
