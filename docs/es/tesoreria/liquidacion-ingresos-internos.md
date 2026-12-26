# Liquidación de ingresos internos

Tesorería › Recaudo › Liquidación Ingresos Internos. Registra lo que un tercero
debe pagar por ingresos propios: guarda la liquidación (`tesosinrecaudos`,
movimiento 101), una línea por cada ingreso (`tesosinrecaudos_det`) y, si lleva
causación, el comprobante contable tipo **26** con el número de la liquidación.
Después la cobra el [recaudo de ingresos internos](recaudo-ingresos-internos.md)
(`tesosinreciboscaja`).

Reemplaza `LiquidacionesController`, `LiquidacionesModel`, `liquidaciones.js`,
las vistas `liquidacion-ingresos-internos-*.php` y la página
`cont-sinrecaudos-reflejar.php`, que se eliminaron (quedan en el historial de git).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/liquidaciones/ingresos-internos/crear` | `w` |
| Buscar | `tesoreria/liquidaciones/ingresos-internos/buscar` | `r` |
| Ver (y editar) | `tesoreria/liquidaciones/ingresos-internos/ver/{id}` | `r` (Guardar: `u`; Anular: `d`) |
| Reflejar: buscar y ver | `contabilidad/herramientas/liquidacion-ingresos-internos/buscar`, `…/ver/{id}` | `r` de la opción de reflejar (reflejar: `w` o `u`) |

Los permisos son los de la opción `tesoreria/liquidaciones/ingresos-internos/crear`.
Ver sin `{id}` abre la última liquidación.

- **Crear**, en dos pasos: a quién y por qué se liquida (tercero, fecha,
  causación contable, medio de pago y concepto), y los ingresos. El resumen dice
  qué falta para guardar, y abajo se ve el comprobante que quedaría. El medio
  de pago se elige siempre: no trae un valor puesto.
- **La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado dice la fecha en palabras y
  si el periodo está abierto para el usuario (`assets/js/Components/elegir_fecha.js`).
- **La causación** la proponen los ingresos según su parametrización ("Contabilizar
  liquidación"): Sí si alguno se contabiliza, No si ninguno. Se puede cambiar: el
  formulario avisa en qué se aparta de la parametrización y qué pasa al guardar así,
  con un botón para volver a lo parametrizado, y el aviso se repite al confirmar.
  Una vez elegida a mano, agregar ingresos ya no la cambia. El aviso no impide
  guardar. Poner Sí no le crea cuentas a un ingreso parametrizado en No.
- **El buscador de ingresos** filtra por texto (código, nombre, fuente o rubro, completo o en
  parte, aunque todavía no se hayan escogido la sección y el medio de pago), tipo y causación, muestra el rubro en que se recauda, y marca el elegido, los ya agregados y los de parametrización
  incompleta, que no se pueden escoger.
- **El buscador de terceros** encuentra las palabras en cualquier orden, filtra por
  tipo de persona, pone primero el documento exacto (Enter lo escoge) y dice cuántos hay en total
  (muestra hasta 100). Es el componente `selector-tercero`, el mismo del registro presupuestal y del registro de contratos.
- **Los parámetros del ingreso** se pueden modificar sin salir: el formulario, la
  lista y los ingresos incompletos del buscador los abren en otra pestaña (el enlace
  sale con el permiso `w` de `tesoreria/ingresos/menu`). Al volver, el formulario
  detecta si cambió la parametrización de un ingreso de la liquidación, también sus
  cuentas contables, dice qué cambió y pide actualizarla antes de guardar.
  Actualizar conserva el valor y la sección de cada línea; si cambió el reparto de
  un compuesto, lo reparte de nuevo, y si un ingreso ya no se puede liquidar igual,
  lo quita y lo dice. En Ver, después hay que guardar para que el comprobante quede
  con los parámetros nuevos. Los ingresos que no usa se actualizan solos.
- **El rubro presupuestal** de cada ingreso sale en el buscador y en la lista de
  ingresos, con las partes que la entidad escogió en
  [Parámetros](../presupuesto/parametros-rubro.md). Es el que afecta el recaudo: la
  cuenta de la parametrización del ingreso, la fuente y la sección de la línea, el
  medio de pago y la vigencia del gasto 1. Mientras falte elegir la sección o el
  medio de pago, el código dice "Sección" o "CSF/SSF". En Ver se arma con la
  parametrización actual del ingreso; si ya se recaudó, con la sección que usó el
  recaudo, porque las liquidaciones viejas guardaban ahí el centro de costo.
- **La ejecución de ingresos** no cambia con la liquidación: un aviso dice que se
  reflejará solo cuando se haga el recaudo de ingresos internos y, después, con qué
  recaudo se ve.
- **Un ingreso compuesto** agrega una línea por cada una de las suyas, con el
  porcentaje, la fuente y la sección de su parametrización.
- **Buscar**: por número exacto, que trae solo esa liquidación sin mirar los demás
  filtros; por tercero o concepto, en todas las fechas; por valor total exacto, en las
  fechas elegidas; y por estado, con cuántas hay en cada uno y cuánto falta por
  recaudar. Abre con el año actual. Una activa sin recaudo dice **Pendiente de
  recaudo**, en amarillo; las pagadas van en verde, y las anuladas y reversadas en rojo. El Excel lleva todas las páginas de la última búsqueda.
- **Ver**: si la liquidación está pendiente de recaudo y con su fecha en un periodo
  abierto para el usuario, es el mismo formulario de Crear; si no, una ficha de
  solo consulta que dice por qué, con los datos de la liquidación a un lado y, al otro,
  el valor, su estado y cuándo y en qué cuenta se recaudó. Arriba tiene
  la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar, con las flechas a las vecinas; también el PDF y, si ya
  se cobró, el enlace al recaudo.
- **Reflejar** (Contabilidad › Herramientas › Reflejar documentos): las mismas
  Buscar y Ver, con el botón que vuelve a escribir el comprobante. Los informes de
  comprobantes (descuadrados, sin contabilización) enlazan aquí el tipo 26 con
  `?consecutivo=`.

## Reglas

| Regla | Dónde |
|---|---|
| Tercero, fecha, causación, medio de pago, concepto (máximo 200 caracteres) y al menos un ingreso, con sección y valor mayor a cero | `LiquidacionForm` |
| La pantalla solo envía códigos y valores: los nombres y el total los pone el servidor | `LiquidacionForm`, `NuevaLiquidacion` |
| El número es el que da la tabla (`id_recaudo`), y es también el del comprobante 26 | `LiquidacionRecorder::create` |
| La vigencia es el año de la fecha; `medio_pago` es 1 (CSF) o 2 (SSF); la sección presupuestal va en la columna `cc` de la línea | `LiquidacionRecorder` |
| Sin causación, el concepto empieza con "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " y no hay comprobante (`id_comp` 0). No hay una columna para eso: se lee del concepto | `Liquidacion`, `NuevaLiquidacion::storedConcept` |
| Con causación, por cada línea de la última vigencia del ingreso que contabiliza (`gravado = 'S'`) van el débito y el crédito de su concepto contable (módulo 4, tipo C) para el centro de costo de la sección. Es el mismo asiento de la [liquidación de recaudo transferencia](liquidacion-transferencia.md) | `LiquidacionTransferenciaAsiento`, `LiquidacionTransferenciaCatalog` |
| Editar y anular: solo si está activa (S) y sin recaudo activo. Editar vuelve a escribir los ingresos y el comprobante; anular conserva los ingresos | `LiquidacionRecorder::update`, `annul` |
| Con `configbasica.restriccion_fechas` en 'S', la fecha no puede ser anterior a la del último documento vigente del mismo año. Al editar, si se cambia, debe quedar entre la del anterior y la del siguiente | `OrdenCronologico` |
| La fecha no puede estar en un periodo cerrado; al editar se revisan la que tenía y la nueva | `WriteGuard`, `PeriodoCerrado` |
| Reflejar: cualquier estado menos anulada. Solo cambia el comprobante y `id_comp` | `LiquidacionRecorder::reflect` |

### Auditoría

Crear, editar y anular quedan con la función "Liquidación ingresos internos";
reflejar, con "Liquidacion de ingresos", como antes. El detalle dice qué se guardó
al crear, qué cambió al editar o reflejar (antes → después, con las líneas y
cuentas agregadas y quitadas) y el cambio de estado al anular.

### Particularidades que se mantienen

Cada una tiene su prueba:

- Las cuentas del concepto son las **más nuevas**, sin mirar la fecha del
  documento, y los valores del comprobante no se redondean a centavos.
- Una sección sin centro de costo contabiliza en `01`.
- Reflejar escribe el comprobante aunque la liquidación no requiera causación.
- El concepto queda en mayúsculas, sin tildes, comas ni comillas.
- El tercero se guarda como se eligió, sin buscarlo otra vez.
- Una línea cuyo ingreso ya no existe no se muestra en Ver.
- Al buscar por texto no se aplican las fechas.
- `medio_pago` vacío (documentos viejos) se muestra como SSF.

## Diferencias con la pantalla vieja

- La fecha sigue el orden de los documentos, si la entidad restringe las fechas
  (2026-12-23). Antes solo lo hacían los CDP y los RP.
- **Se pueden guardar varias liquidaciones sin causación.** `id_comp` tenía un
  índice único y esas liquidaciones guardan 0: después de la primera, no se podía
  guardar ninguna otra liquidación, con o sin causación. La migración
  `2026_12_23_000109_alter_tesosinrecaudos_id_comp.php` lo deja como índice normal.
- **Un ingreso mal parametrizado no deja guardar ni editar**, como en la
  liquidación de transferencia: porcentajes que no suman 100, concepto sin cuentas,
  cuenta presupuestal que falta. La vieja guardaba el comprobante incompleto.
  Reflejar y anular no lo revisan.
- El aviso de "no requiere causación" ya no se repite en el concepto cada vez que
  se guarda, y se quita al volver a poner la causación.
- Una liquidación activa que ya tiene un recaudo activo no se puede cambiar ni
  anular, y se muestra como pagada.
- Anular pide el permiso `d` (el servidor pedía `w`).
- El número lo da la tabla, no `MAX + 1`; el total es la suma de las líneas.
- Un ingreso con varias vigencias contabiliza solo la última.
- Reflejar ya no borra y vuelve a escribir los ingresos.
- El tercero se nombra por su documento exacto (la vieja tomaba el primero que
  empezara igual).
- El Excel funciona (el de antes fallaba) y las reversadas dicen "Reversada".
- Un número que no existe lo dice; antes abría la última liquidación.

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Controladores | `LiquidacionIngresosInternosController` y `ReflejarLiquidacionIngresosInternosController`, hijos de `LiquidacionIngresoController` y `ReflejarLiquidacionIngresoController` |
| Lo que cambia con la transferencia | `OrigenIngreso` |
| Lógica | `modules/Tesoreria/IngresosInternos/` |
| Detectar cambios en los parámetros | `IngresoFingerprint` |
| Rubro presupuestal | `RubroLiquidacion`, sobre `Modules\Presupuesto\Modificaciones\CatalogoRubros` |
| Catálogo de ingresos y asiento | `modules/Tesoreria/LiquidacionTransferencia/` (`LiquidacionTransferenciaCatalog`, `LiquidacionTransferenciaAsiento`) |
| Vistas | `Vistas/Tesoreria/Recaudos/LiquidacionIngresosInternos/` y las comunes de `Vistas/Tesoreria/_documento/` |
| Vue | `assets/js/Tesoreria/Recaudos/liquidacion_ingresos_internos.js` y `assets/js/Tesoreria/documento_comun.js` |
| Rutas | `routes/tesoreria.php`, `routes/contabilidad.php` |
| Pruebas | `tests/Unit/Modules/Tesoreria/IngresosInternos/` |

La [liquidación de recaudo transferencia](liquidacion-transferencia.md) usa este mismo
código, estas vistas y el PDF: un cambio aquí se ve también allá.

## Endpoints

Bajo `tesoreria/liquidaciones/ingresos-internos/`:

| Ruta | Método | Salida |
|---|---|---|
| `crear`, `buscar`, `ver/{id?}` | GET | la pantalla |
| `pdf/{id?}/{tipo?}` | GET | el PDF, con los firmantes de "Firmas pdf" (documento "Liquidación de ingresos internos") o "Recibido y sello" en blanco; `{tipo}` lo traen enlaces viejos y no se usa |
| `excel` | POST (los filtros) | el Excel |
| `busqueda` | POST `numero`, `texto`, `valor`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | JSON |
| `datos-iniciales`, `terceros`, `datos` | POST | JSON |
| `previsualizar` | POST lo mismo que `guardar` | JSON: el comprobante que quedaría y los avisos; no guarda |
| `guardar`, `actualizar` | POST `fecha`, `tercero`, `causacion`, `mediopago`, `concepto`, `lineas` (y `liquidacion`) | JSON |
| `anular` | POST `liquidacion` | JSON |

Bajo `contabilidad/herramientas/liquidacion-ingresos-internos/`: `buscar`,
`ver/{id?}`, `pdf/{id?}`, `busqueda`, `datos` y `reflejar`.

Las URL automáticas `Tesoreria/Recaudos/Liquidaciones/…` ya no existen.

## Cómo se verificó

Con una entidad real, en solo lectura:

- **Buscar**: las 5.568 liquidaciones, con el mismo total que la tabla.
- **Comprobante**: se armó con el código nuevo y se comparó con el guardado, sin
  las anuladas. De 1.334 de 2025 y 2026, 1.329 son idénticos. Los otros 5 tienen un
  ingreso (20, 72 o 103) cuya parametrización se cambió después; uno de ellos hoy
  se rechazaría.
- **Rubro**: se comparó con el que escribieron los recaudos de las liquidaciones
  desde julio de 2025. De 795, 778 son idénticos. Los otros 17 son del recaudo:
  filas repetidas o sin cuenta, y seis hechos con otro medio de pago que el de la
  liquidación.

En navegador, sobre una copia temporal de la base: crear con y sin causación, un
ingreso compuesto, editar, anular, buscar, Excel, PDF, solo consulta (pagada,
anulada y periodo cerrado) y reflejar.
