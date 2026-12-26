# Recaudo de ingresos internos

Tesorería › Recaudo › Recaudo Ingresos Internos. Registra que entró el dinero de
una [liquidación de ingresos internos](liquidacion-ingresos-internos.md): guarda el
recaudo (`tesosinreciboscaja`, movimiento 101), sus ingresos
(`tesosinreciboscaja_det`), los rubros que afecta (`pptosinrecibocajappto`), que son
los que lo ponen en la ejecución de ingresos, y el comprobante contable tipo **25**
con el número del recaudo. La liquidación pasa a pagada.

Reemplaza `RecaudosController`, `RecaudosModel`, `recaudos.js`, las vistas
`recaudo-ingresos-internos-*.php` y la ventana `modalLiquidaciones.php`, que se
eliminaron (quedan en el historial de git).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/ingresos-internos/crear` | `w` |
| Buscar | `tesoreria/recaudos/ingresos-internos/buscar` | `r` |
| Ver (y editar) | `tesoreria/recaudos/ingresos-internos/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |
| Reflejar: buscar y ver | `contabilidad/herramientas/comprobante-ingresos-internos/buscar`, `…/ver/{id}` | `r` de la opción de reflejar (reflejar: `w` o `u`) |

Los permisos son los de la opción `tesoreria/recaudos/ingresos-internos/crear`.
Ver sin `{id}` abre el último recaudo.

- **Crear**, en dos pasos: qué liquidación se recauda (el buscador solo trae las
  pendientes) y cuándo y dónde entró el dinero. Abajo se ven los ingresos, los
  rubros de la ejecución de ingresos que afecta y el comprobante que quedaría. El
  resumen dice qué falta y, si no se puede guardar, por qué.
- **Dónde entró el dinero** depende de la liquidación: una con situación de fondos
  (CSF) se recauda en una cuenta bancaria, y una sin situación (SSF), en un medio de
  pago. "Caja" solo se ofrece si los parámetros de tesorería tienen su cuenta. Las
  cuentas se buscan por banco, número, cuenta contable o el nombre de esta.
- **El concepto** empieza con el de la liquidación y se puede cambiar al crear o al
  editar. Queda solo en el recaudo: va a su comprobante, el PDF, Buscar y el auxiliar
  de ingresos, y la liquidación conserva el suyo.
- **Buscar**: por número exacto, que trae solo ese recaudo, sin los demás filtros; por
  número de la liquidación o por texto (tercero o concepto), en todas las fechas; y por
  valor exacto, cuenta donde se recaudó, estado y fechas, que se combinan. Muestra
  cuántos hay en cada estado. El
  Excel lleva todas las páginas de la última búsqueda.
- **La fecha**, en Crear y en Ver, tiene **Ayer** y **Hoy** a un clic, la fecha en palabras,
  desde cuándo se admite (la de la liquidación) y, con la liquidación elegida, si el
  periodo está abierto (`assets/js/Components/elegir_fecha.js`).
- **Ver**: si está activo y su fecha está en un periodo abierto para el usuario, se
  pueden cambiar la fecha, la cuenta y el concepto; si no, es una ficha de solo
  consulta que dice por qué. Arriba, una ficha dice en qué formulario se está, con
  el número y las flechas a los vecinos, y debajo el estado, la fecha, la liquidación y
  el valor en columnas
  (`Vistas/Templates/identidad.php`, también en Reflejar). Tiene el enlace
  a la liquidación y el PDF.
- **Reflejar** (Contabilidad › Herramientas › Reflejar documentos): las mismas Buscar
  y Ver, con el botón que vuelve a escribir los rubros y el comprobante. Acepta
  `?consecutivo=`.

## Reglas

| Regla | Dónde |
|---|---|
| Fecha, liquidación, cuenta (salvo en caja) y concepto (máximo 250 caracteres) son obligatorios | `NuevoRecaudo` |
| La liquidación debe estar activa y sin recaudo; se bloquea mientras se guarda, para que no se recaude dos veces | `RecaudoRecorder::pending`, `create` |
| La fecha no puede ser anterior a la de la liquidación; el mismo día sí. Al editar solo se revisa si se cambia, para poder corregir los viejos que ya estaban antes | `RecaudoRecorder::assertNotBefore` |
| La cuenta o el medio de pago deben estar activos | `CuentaRecaudoCatalog` |
| El concepto se guarda en `tesosinreciboscaja.concepto`, en mayúsculas y sin tildes; vacío quiere decir que es el de la liquidación. La columna la agrega la migración `2026_12_23_000110_alter_tesosinreciboscaja_concepto.php` | `NuevoRecaudo::ownConcept`, `Recaudo::concept` |
| Los valores y el tercero son los de la liquidación. Sus ingresos deben sumar su total | `RecaudoRecorder::booking` |
| Cada ingreso escribe su cuenta presupuestal, con la fuente y la sección de la línea, el medio de pago y la vigencia del gasto 1. Un ingreso sin cuenta presupuestal no afecta el presupuesto | `AfectacionRecaudo` |
| Débito a la cuenta en que entró el dinero y crédito a la cuenta débito del concepto contable del ingreso, que es la que causó la liquidación | `RecaudoTransferenciaAsiento` |
| Editar y anular: solo si está activo. Anular deja la liquidación activa | `RecaudoRecorder::update`, `annul` |
| Con `configbasica.restriccion_fechas` en 'S', la fecha no puede ser anterior a la del último documento vigente del mismo año. Al editar, si se cambia, debe quedar entre la del anterior y la del siguiente | `OrdenCronologico` |
| La fecha no puede estar en un periodo cerrado; al editar se revisan la que tenía y la nueva | `WriteGuard`, `PeriodoCerrado` |
| Reflejar: cualquier estado menos anulado, con la fecha, la cuenta y el concepto guardados | `RecaudoRecorder::reflect` |

### Liquidaciones viejas

Las liquidaciones viejas guardaron el centro de costo en lugar de la sección
presupuestal, o quedaron sin fuente. Al editar o reflejar su recaudo:

- se conservan la sección y la fuente que el recaudo ya tenía en esa cuenta;
- si la cuenta del ingreso cambió desde entonces, la fuente es la parametrizada en el
  ingreso y la sección, la que tenía el recaudo.

Una pendiente sin sección válida no se puede recaudar hasta corregirla en la
liquidación, si sus ingresos afectan el presupuesto.

### Auditoría

Crear, editar y anular quedan con la función "Recaudo ingresos internos"; reflejar,
con "Comprobante de ingresos". El detalle dice qué se guardó al crear, qué cambió al
editar o reflejar (con los ingresos, rubros y cuentas agregados y quitados) y el
cambio de estado del recaudo, la liquidación y el comprobante al anular.

### Particularidades que se mantienen

Cada una tiene su prueba:

- Las cuentas del concepto son las **más nuevas**, sin mirar la fecha del documento.
- Contabiliza aunque el ingreso o la liquidación no lleven causación.
- Un medio de pago se guarda como `recaudado` "banco", con su cuenta contable.
- Editar y reflejar vuelven a escribir todo con la **parametrización actual** del
  ingreso: si su cuenta presupuestal cambió, el recaudo pasa a la nueva.
- Anular conserva los ingresos y las filas del presupuesto; los informes no las
  cuentan porque miran el estado del recaudo.
- Al buscar por texto o por liquidación no se aplican las fechas.

## Diferencias con la pantalla vieja

- La fecha sigue el orden de los documentos, si la entidad restringe las fechas
  (2026-12-23). Antes solo lo hacían los CDP y los RP.
- Un ingreso con varias líneas reparte el valor por su porcentaje y usa solo su
  última vigencia; la vieja escribía el valor completo en cada cuenta. Si la línea de
  la liquidación tiene la fuente de una de ellas, afecta solo esa.
- No se puede guardar un recaudo que quedaría incompleto: ingreso mal parametrizado,
  concepto sin cuenta débito, o ingresos que no suman el total de la liquidación.
- Los valores salen de la liquidación guardada y no de lo que envíe el navegador.
- El concepto se puede cambiar; antes era siempre el de la liquidación.
- La fecha no puede ser anterior a la de la liquidación (2026-12-23).
- Editar revisa también la fecha que el recaudo tenía.
- Anular exige que el recaudo esté activo y pide el permiso `d`.
- Reflejar usa la cuenta guardada aunque ya no esté activa.
- Un número que no existe lo dice.

El **PDF** es el mismo formato del [recaudo transferencia](recaudo-transferencia.md),
con el título "Comprobante de ingresos internos" y el comprobante sumado por cuenta.
Lleva los firmantes de "Firmas pdf" (Administración > Recursos), documento "Recaudo de ingresos
internos", vigentes en su fecha; si no hay, el espacio "Recibido y sello" en blanco.

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Controladores | `RecaudoIngresosInternosController` y `ReflejarRecaudoIngresosInternosController`, hijos de `RecaudoIngresoController` y `ReflejarRecaudoIngresoController` |
| Lo que cambia con la transferencia | `OrigenIngreso` |
| Lógica | `modules/Tesoreria/IngresosInternos/` (`Recaudo*`, `NuevoRecaudo`, `CuentaRecaudoCatalog`, `AfectacionRecaudo`) |
| Rubro presupuestal | `RubroLiquidacion::budget` |
| Asiento, cuentas y PDF | `modules/Tesoreria/RecaudoTransferencia/` |
| Vistas | `Vistas/Tesoreria/Recaudos/RecaudoIngresosInternos/` y las comunes de `Vistas/Tesoreria/_documento/` |
| Vue | `assets/js/Tesoreria/Recaudos/recaudo_ingresos_internos.js` y `assets/js/Tesoreria/documento_comun.js` |
| Rutas | `routes/tesoreria.php`, `routes/contabilidad.php` |
| Pruebas | `tests/Unit/Modules/Tesoreria/IngresosInternos/` |

El [recaudo transferencia](recaudo-transferencia.md) usa este mismo código y estas
vistas: un cambio aquí se ve también allá.

## Endpoints

Bajo `tesoreria/recaudos/ingresos-internos/`:

| Ruta | Método | Salida |
|---|---|---|
| `crear`, `buscar`, `ver/{id?}` | GET | la pantalla |
| `pdf/{id?}/{tipo?}` | GET | el PDF; `{tipo}` lo traen enlaces viejos y no se usa |
| `excel` | POST (los filtros) | el Excel |
| `busqueda` | POST `numero`, `liquidacion`, `texto`, `valor`, `cuenta`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | JSON |
| `cuentas`, `liquidaciones`, `datos` | POST | JSON |
| `previsualizar` | POST lo mismo que `guardar` (y `recaudo` al editar) | JSON: los rubros y el comprobante que quedarían; no guarda |
| `guardar`, `actualizar` | POST `fecha`, `liquidacion`, `forma`, `cuenta`, `concepto` (y `recaudo`) | JSON |
| `anular` | POST `recaudo` | JSON |

Bajo `contabilidad/herramientas/comprobante-ingresos-internos/`: `buscar`,
`ver/{id?}`, `pdf/{id?}`, `busqueda`, `datos` y `reflejar`.

Las URL automáticas `Tesoreria/Recaudos/Recaudos/…` ya no existen.

## Cómo se verificó

Con una entidad real, en solo lectura:

- **Buscar**: los 5.512 recaudos, con el mismo total de activos que la tabla.
- **Comprobante y presupuesto**: se armaron con el código nuevo y se compararon con
  los guardados de los recaudos activos.

| Año | Recaudos | Idénticos | Diferencias |
|---|---|---|---|
| 2026 | 160 | 150 | 6 guardados como SSF con la liquidación en CSF; 3 con filas del presupuesto sin cuenta; 1 se rechaza (los ingresos no suman) |
| 2025 | 1.170 | 1.154 | 8 con filas del presupuesto distintas (repetidas o de otro recaudo); 6 con filas sin cuenta; 2 se rechazan |
| 2024 | 1.068 | 385 | 619 con el comprobante igual y otro rubro, casi todos porque la cuenta del ingreso 43 cambió ese año; 54 con otro comprobante, en su mayoría con líneas repetidas; 4 con filas sin cuenta; 6 se rechazan por la parametrización actual |

En navegador, sobre una copia temporal de la base: crear, cambiar la cuenta y el concepto, anular,
buscar, Excel, PDF, solo consulta (anulado y periodo cerrado) y reflejar. El recaudo
en un medio de pago y en caja se probó solo con las pruebas automáticas.
