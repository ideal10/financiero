# Liquidación de otros tributos

Tesorería › Recaudo › Liquidación otros tributos. Registra lo que un tercero debe
pagar por ingresos distintos del predial y de industria y comercio: guarda la
liquidación (`tesorecaudos`), una línea por cada ingreso (`tesorecaudos_det`) y el
comprobante contable tipo **2** con el número de la liquidación. Después la cobra el
[recibo de caja](recibo-caja.md) (`tesoreciboscaja`, tipo 3).

Reemplaza `OtrosRecaudosController`, `OtrosRecaudosModel`, `otros_recaudos.js` y las
vistas `otros-recaudos-*.php`, que se eliminaron (quedan en el historial de git). Las
direcciones y la opción del menú son las mismas.

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/ingresos/otros-recaudos/crear` | `w` |
| Buscar | `tesoreria/ingresos/otros-recaudos/buscar` | `r` |
| Ver (y editar) | `tesoreria/ingresos/otros-recaudos/ver/{consecutivo}` | `r` (Guardar y registrar la factura: `u`; Anular: `d`) |
| PDF y factura | `…/pdf/{id}`, `…/factura-pdf/{id}` | `r` |

Los permisos son los de la opción `tesoreria/ingresos/otros-recaudos/crear`. Ver sin
número abre la última liquidación.

- **Crear**, en dos pasos: a quién y por qué se liquida (tercero, fecha y concepto),
  y los ingresos. El resumen dice qué falta para guardar. Abajo se ven los rubros que
  se afectarán y el comprobante que quedaría, calculados en el servidor con las
  mismas reglas con que se guarda.
- **La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado dice la fecha en palabras y
  si el periodo está abierto para el usuario (`assets/js/Components/elegir_fecha.js`).
- **El valor**: un ingreso con precio fijo vale el precio por la cantidad (1 o más);
  uno sin precio pide el valor. La cantidad no se guarda: en Ver solo está el valor.
- **El buscador de ingresos** filtra por texto (código, nombre, rubro o fuente), tipo
  y precio. Los que no se pueden liquidar salen con el motivo.
- **Los parámetros del ingreso** se modifican en otra pestaña, con el permiso `w` de
  `tesoreria/ingresos/menu`. Al volver, el formulario dice qué cambió (también el
  precio) y pide actualizarlo. Lo agregado con precio toma el precio nuevo por la
  misma cantidad; lo ya guardado y lo de valor libre conservan su valor.
- **La ejecución de ingresos** no cambia con la liquidación: un aviso dice que se
  reflejará solo cuando se haga su recibo de caja y, después, con cuál se ve.
- **Buscar**: el número trae solo esa liquidación; el recibo de caja y el texto
  (tercero, concepto o factura electrónica) buscan en todas las fechas; además, valor
  exacto, fechas y estado. Una activa sin recibo dice **Pendiente de recaudo**.
- **Ver**: el formulario, si está pendiente de recaudo y con la fecha abierta; si no,
  una ficha de solo consulta que dice por qué, con el enlace a su recibo de caja.

## Reglas

| Regla | Dónde |
|---|---|
| Tercero, fecha, concepto (máximo 250 caracteres) y al menos un ingreso, sin repetir | `LiquidacionForm` |
| Los nombres, los precios y el total los pone el servidor. Si el precio cambió mientras se escribía, no guarda | `LiquidacionForm` |
| Al editar, una línea que no cambió conserva su valor aunque el precio sea otro | `LiquidacionForm` |
| Por cada línea de la última vigencia del ingreso, un débito y un crédito de su concepto contable (módulo 4, tipo C) en el centro de costo de la sección, con el porcentaje redondeado a centavos | `LiquidacionAsiento`, `LiquidacionCatalog` |
| Editar y anular: solo activa (S), sin recibo de caja activo y con la fecha abierta. Anular también anula el comprobante y conserva los ingresos | `LiquidacionRecorder` |
| Con `configbasica.restriccion_fechas` en 'S', la fecha sigue el orden de las liquidaciones vigentes del año | `OrdenCronologico` |

Crear, editar y anular quedan en la auditoría con la función "Liquidación otros
tributos" y su detalle.

### PDF

El PDF trae los desprendibles "Copia Banco" y "Copia Tesorería" con el código de
barras que leen el banco y AMS (`api/other-collections-pending.php`):
`(8020)` 03 + número en 7 cifras + nueve ceros, `(3900)` valor y `(96)` fecha. La
factura muestra aparte el IVA (ingreso P08 o con la palabra IVA en el nombre). Los
dos llevan los firmantes de "Firmas pdf" (Administración > Recursos), documento "Liquidación de
otros tributos y su factura", vigentes en la fecha de la liquidación; si no hay, la
firma queda en blanco.

### Particularidades que se mantienen

- Las cuentas del concepto son las **más nuevas**, sin mirar la fecha del documento:
  el filtro por fecha de la página vieja nunca funcionó.
- Se contabiliza aunque el ingreso esté marcado como que no contabiliza la
  liquidación; esta pantalla nunca lo miró.
- Una sección sin centro de costo contabiliza en `01`.
- El concepto se limpia (sin tildes) pero no pasa a mayúsculas.
- La fuente de la línea queda vacía: la pone el recibo de caja.
- Una línea cuyo ingreso ya no existe no se muestra en Ver.
- Un valor con centavos lleva el punto en el código de barras.
- La factura imprime siempre la misma resolución de la DIAN: las columnas de donde
  la página vieja la quería leer no existen.

## Diferencias con la pantalla vieja

- Se puede **editar**; antes solo se anulaba.
- El total es la suma de las líneas; antes se guardaba el que enviaba el navegador.
- **Un ingreso mal parametrizado no deja guardar**; antes el comprobante quedaba con
  cuentas vacías. Tampoco se escoge uno que el recibo de caja no podría contabilizar.
- La fecha sigue el orden de los documentos, si la entidad restringe las fechas.
- No se cambia ni se anula una que ya tiene un recibo de caja activo, y se muestra
  como pagada. El servidor revisa el estado y la fecha también al anular.
- `id_comp` vuelve a ser el id del comprobante; desde la liquidación 14644 quedaba en 0.
- Ver pide el permiso `r` (pedía `u`), y Anular, `d`.
- Una liquidación cuyo tercero ya no existe sale, sin nombre; antes no se encontraba.
- El valor en letras de la factura lee bien los centavos (1.000,50 decía "cinco").
- El IVA de la factura se reconoce por la palabra completa, no por las letras.
- La hoja misma es la copia del contribuyente: ya no hay un desprendible aparte.
- El número de la factura electrónica (`tesorecaudo_factura_elec`) se registra con el
  botón "Registrar factura electrónica" de Ver, aunque esté pagada o su periodo cerrado,
  y queda en la auditoría. Pide el permiso `u`. Antes se guardaba al imprimir la factura
  en `teso-editarecaudos.php`, y una impresión con el campo vacío lo borraba.
- La factura en PDF lleva ese número; si no se ha registrado, el de la liquidación.

`teso-recaudos.php`, `teso-buscarecaudos.php`, `teso-buscarecaudosexcel.php`,
`teso-editarecaudos.php` y `facverpdf.php`, la versión anterior de estas pantallas, se
eliminaron: no estaban en el menú y quedan en el historial de git.

## Paridad

Comparada el 2026-12-23, solo leyendo, contra los comprobantes tipo 2 de las 2.999
liquidaciones de 2025 y 2026 de una entidad:

- Desde la 14644 (abril de 2026, las de la pantalla que se reemplazó): 886 idénticas
  línea por línea; 2 cambian solo en el detalle, porque el ingreso cambió de nombre; y
  1 se rechaza, porque su ingreso (20) hoy no tiene líneas de contabilización.
- Antes (la página anterior a esa): 2.020 con las mismas cuentas, tercero, centro de
  costo y valores, con otro detalle u orden; 88 con el comprobante en ceros, por estar
  anuladas; 1 distinta, cuyo comprobante no incluyó uno de los dos ingresos; y 1
  rechazada, porque un concepto no tiene cuenta débito.

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/LiquidacionOtrosTributosController.php` |
| Lógica | `modules/Tesoreria/OtrosTributos/Liquidacion/` |
| Rubro presupuestal y huella de los parámetros | `RubroLiquidacion` e `IngresoFingerprint` de `modules/Tesoreria/IngresosInternos/` |
| Vistas | `Vistas/Tesoreria/Recaudos/LiquidacionOtrosTributos/` y `Vistas/Tesoreria/_documento/` |
| Vue | `assets/js/Tesoreria/Recaudos/liquidacion_otros_tributos.js` y `assets/js/Tesoreria/documento_comun.js` |
| Rutas | `routes/tesoreria.php` |
| Pruebas | `tests/Unit/Modules/Tesoreria/OtrosTributos/Liquidacion/` |

## Endpoints

Bajo `tesoreria/ingresos/otros-recaudos/`, además de las pantallas y los PDF:

| Ruta | POST | Salida |
|---|---|---|
| `datos-iniciales` | — | los ingresos |
| `terceros` | `keyword`, `person` | los terceros |
| `previsualizar` | lo de `guardar` y, al editar, `liquidacion` | comprobante, presupuesto y avisos; no guarda |
| `registrar-factura` | `liquidacion` y `factura` (hasta 30 caracteres; vacía la quita) | resultado |
| `guardar` | `fecha`, `tercero`, `concepto`, `lineas` (JSON de `ingreso`, `cantidad`, `valor`) | `consecutivo` |
| `actualizar` | lo mismo y `liquidacion` | JSON |
| `anular`, `datos` | `liquidacion` | JSON |
| `busqueda`, `excel` | `numero`, `recibo`, `texto`, `valor`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | JSON o el Excel |
