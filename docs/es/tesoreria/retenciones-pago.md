# Retenciones pagos

Tesorería › Recursos › Retenciones Pagos. Parametriza las retenciones que se
aplican en los pagos: el encabezado (`tesoretenciones`) y su detalle, una línea
por concepto contable, cuenta presupuestal de ingresos, fuente y porcentaje
(`tesoretenciones_det` y `tesoretenciones_det_presu`). No genera comprobante.
Reemplaza `teso-retencionesPagoBuscar.php`, `teso-retencionesPagoCrear.php`,
`teso-retencionesPagoEditar.php` y `tesoreria/retenciones_pagos/`, que se
eliminaron.

Ver también [migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

- **Buscar** (entrada del menú): lista todas las retenciones en orden numérico
  de código, con la cuenta presupuestal y la clasificadora de su última línea,
  el tipo y el estado. Se filtra mientras se escribe (parte del código o del
  nombre) y, nuevo, por estado. Doble clic abre Ver; con permiso de escritura
  cada fila tiene Editar y el interruptor de activar o desactivar. Botón Excel
  con las retenciones filtradas.
- **Ver** (nuevo; antes Editar hacía de ver): encabezado, detalle con el total
  de porcentajes, navegación a la anterior y la siguiente, PDF y botón Editar.
- **Crear / Editar**: nombre, valor de retención, Terceros, IVA, Nómina y las
  líneas. Cada línea lleva concepto de causación (RE), de ingreso (RI) y SGR
  (SR), división de la retención (%), destino y, si no es de terceros, cuenta
  presupuestal, cuenta clasificadora (CUIN, bienes o servicios, según la
  cuenta), fuente y sección presupuestal. Las cuentas, fuentes y clasificadoras
  se buscan con doble clic o se digitan.
- Permisos: la opción del menú (`tesoreria/recursos/retenciones-pagos/buscar`,
  antes `teso-retencionesPagoBuscar`): lectura para Buscar, Ver, PDF y Excel;
  escritura para Crear, Editar y cambiar el estado.

## Reglas

| Regla | Comportamiento |
|---|---|
| Código nuevo | El mayor código numérico más uno, tomado al guardar. |
| Nombre | Se guarda como lo limpiaba el legacy: `replaceChar(strClean(strtoupper()))`. "Retención" queda "RETENCIoN" (strtoupper no cambia letras con tilde). |
| Nombre repetido | Crear lo rechaza ("El nombre ya existe…"); Editar no lo revisa. |
| Al crear | Tipo C (compuesto), estado S, destino del encabezado vacío, participación N. |
| Líneas | Al menos una; si no es de terceros todas con cuenta presupuestal; porcentajes de 0 a 100 que no sumen más de 100. |
| Concepto vacío | Se guarda -1. |
| Al guardar | Se borran y se escriben de nuevo las líneas, sus cuentas y `tesoretenciones_det_fuentes` (que nada lee; la pantalla nunca envió fuentes). |
| Cambiar estado | Compara el código como número (1 coincide con "01"). |
| Auditoría | `teso_auditoria` (función 2, "Crear"/"Editar") y `auditoria` con la opción del menú. |

## Dónde vive el código

- Dominio: `modules/Tesoreria/RetencionPago/` (`RetencionPago`,
  `RetencionPagoLinea`, `RetencionPagoCatalog`, `RetencionPagoRepository`,
  `RetencionPagoRecorder`, `RetencionPagoSearch`, `RetencionPagoPdf`,
  `RetencionPagoSpreadsheet`).
- Limpieza de texto legacy: `app/LegacyText.php`.
- Controlador: `app/Http/Controllers/Tesoreria/Recursos/RetencionesPagoController.php`.
- Rutas: `routes/tesoreria.php` (`tesoreria/recursos/retenciones-pagos/…`).
- Vistas: `Vistas/Tesoreria/Recursos/RetencionesPago/`.
- Vue: `assets/js/Tesoreria/Recursos/retenciones_pago.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/RetencionPago/`, `tests/Unit/LegacyTextTest.php`.

## Endpoints

| Método | Ruta | Entrada | Salida |
|---|---|---|---|
| GET | `buscar`, `crear`, `ver/{codigo}`, `editar/{codigo}` | | Pantallas |
| POST | `busqueda` | `texto`, `estado` | Retenciones |
| POST | `estado` | `codigo`, `estado` (S/N) | `status`, `msg` |
| POST | `datos-iniciales` | | Conceptos, secciones, clasificadores |
| POST | `cuentas` / `cuenta` | `buscar` / `codigo` | Cuentas de ingresos / la cuenta y su clasificador |
| POST | `fuentes` | `buscar` o `codigo` | Fuentes / la fuente |
| POST | `clasificadoras` | `clasificador` y `buscar` o `codigo` | Cuentas clasificadoras / la cuenta |
| POST | `guardar` / `actualizar` | Formulario (+`codigo`) | `codigo` |
| POST | `datos` | `codigo` | Retención y vecinas |
| POST | `pdf` / `excel` | `codigo` / filtros | Archivo |

## Enlaces viejos

Se eliminaron las tres páginas y `tesoreria/retenciones_pagos/`
(`ControllerRetenciones.php`, `ModelRetenciones.php`, `teso-retencionesPagos.js`).
La entrada del menú apunta a `buscar`. Radicar destino de compra
(`assets/js/Contabilidad/Procesos/radicar_destino.js`) abría
`teso-retencionesPagoEditar.php?id=`; ahora abre `editar/{codigo}`. No hace falta
migración: las tablas no cambian y el menú se actualiza con la sincronización de
`Variables.php`.

## Equivalencia y rarezas conservadas

Se comparó el listado y el detalle de cada retención contra las consultas del
legacy en tres copias locales (`cubarral_alcal` 47 retenciones,
`financiero` 21, `aguas_castillo` 32): listado idéntico (orden, nombres, tipo,
cuentas); detalle idéntico salvo las retenciones 31 y 32 de `aguas_castillo`
(ver diferencias). Rarezas conservadas, cada una con su prueba:

- Nombre limpiado como el legacy (`RetencionPagoTest`).
- Las cuentas de ingresos son las seleccionadas de la última versión y se buscan
  por el inicio del código o nombre; las fuentes son las de la versión 1; los
  servicios usan la última versión de la tabla de bienes (`RetencionPagoCatalogTest`).
- Una cuenta auxiliar guardada como "código-auxiliar", un concepto de otro tipo,
  una fuente fuera de la versión 1 o una sección inactiva se muestran vacíos en
  Editar, como en el legacy, y así se guardan (`RetencionPagoRepositoryTest`).
  Ver muestra el código guardado.
- Crear rechaza un nombre repetido y Editar no; el estado se cambia comparando
  el código como número (`RetencionPagoRecorderTest`).

## Diferencias con la pantalla legacy

Errores del legacy corregidos a propósito, cada uno con su prueba:

- **Guardaba antes de confirmar**: enviaba los datos y después preguntaba
  "¿Estás segur@ de guardar?"; cancelar no cancelaba. Ahora pregunta primero.
- **Editar reactivaba**: escribía estado S, tipo C y participación N. Ahora
  conserva estado, tipo, participación y destino.
- **Líneas de una retención nueva bajo el `id`**: el legacy las guardaba bajo
  `tesoretenciones.id` en vez del código; donde ambos difieren (`cubarral_alcal`)
  la retención nueva no mostraba detalle hasta editarla. Ahora se guardan bajo
  el código.
- **`cod_presu` repetido**: se calculaba con el máximo de texto ("99" > "100"),
  así que varias líneas compartían uno y el detalle las cruzaba (3 líneas se
  veían como 9 en las retenciones 31 y 32 de `aguas_castillo`). Ahora se usa el
  máximo numérico, y cada línea se une a su propia cuenta (`id_retencion`).
- **Duplicados**: el legacy solo rechazaba una línea repetida si la cuenta tenía
  clasificador; ahora siempre.
- Nuevo: Ver, PDF, Excel, filtro por estado, auditoría también en `auditoria`.
  Un código digitado busca la cuenta o fuente exacta (el legacy tomaba la
  primera que empezara por lo digitado).
- **Aviso de cambios sin guardar**: una etiqueta junto a la nota de campos
  obligatorios dice "En creación" o "En edición" y se vuelve ámbar ("cambios sin
  guardar") cuando se escribe algo que se perdería (en Editar, cuando el formulario
  difiere de lo cargado). Mientras tanto, el navegador pide confirmar antes de salir
  de la página. El legacy no avisaba.

Las pantallas no se probaron en el navegador.
