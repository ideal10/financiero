# Distribución CONPES

Presupuesto › Herramientas › Distribución CONPES. Registra la distribución de
los recursos del Sistema General de Participaciones (SGP) que asigna cada
documento CONPES: guarda el documento (`presuconpes`), una línea por cada
ingreso que aumenta o disminuye (`presuconpes_det`) y su comprobante contable
(tipo 24, CAUSACION CONPES, con el número del documento). No se usa para
ingresos sin situación de fondos (SSF). Reemplaza `ccp-distribucionconpes.php`,
`ccp-buscadistribucionconpes.php` y `ccp-editadistribucionconpes.php`, que se
eliminaron.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `presupuesto/herramientas/distribucion-conpes/crear` | `w` |
| Buscar | `presupuesto/herramientas/distribucion-conpes/buscar` | `r` |
| Ver | `presupuesto/herramientas/distribucion-conpes/ver/{numero}` | `r` (editar y anular: `w`) |

El permiso es el de la opción de menú
`presupuesto/herramientas/distribucion-conpes/crear` (antes
`ccp-distribucionconpes`; mientras una base no haya sincronizado el menú, el
controlador usa la clave vieja).

- **Crear**: en paneles, como Acto administrativo. A la izquierda, los datos
  del documento (fecha, detalle con contador de 100 caracteres y el valor
  total); a la derecha, el panel "Agregar ingreso" con el tipo de movimiento
  (Aumenta o Disminuye, en botones), el tercero (clic para buscarlo por
  documento o nombre), el ingreso SGP, el centro de costo y el valor. Debajo,
  el detalle con las líneas agregadas. Al guardar abre Ver.
- **Buscar**: al abrir lista los documentos del año (del 1 de enero a hoy), del
  más nuevo al más viejo, de 25 en 25, con su valor y estado. Filtra por
  número, detalle, fechas y estado. Doble clic en una fila abre Ver. Excel con
  todos los documentos del filtro.
- **Ver**: el mismo formulario, debajo de la ficha del documento (`Vistas/Templates/identidad.php`), que no se mueve al bajar:
  el número con sus flechas, el estado, la fecha, la vigencia y el valor; el
  detalle, el comprobante y PDF. Si no se puede editar, los campos quedan
  deshabilitados y no sale el panel "Agregar ingreso". Si el documento está activo, la fecha no está bloqueada y
  el usuario tiene permiso de escritura, Ver también lo edita (fecha, detalle y
  líneas) con Guardar y Anular en la barra de herramientas. Ya no hay pantalla
  Editar aparte.
- En las tres, el título y los avisos quedan fijos: en Crear y Ver se desplaza el
  formulario (`page-scroll-body`) y en Buscar, la tabla de resultados.

## Reglas

| Regla | Origen |
|---|---|
| Ingresos: los de tesorería activos de tipo SGP (`tesoingresos`, `tipoIngreso = 'sgp'`), por código | lista de ingresos |
| Centros de costo activos | lista de centros de costo |
| El tercero tiene que existir | `buscatercero` |
| Número: el que da `presuconpes` (autoincremental) al guardar | Guardar |
| `tipo_conpes` vacío, estado S | Guardar |
| Las cuentas de un ingreso salen de sus líneas de `tesoingresos_det` del último año (cualquiera sea la fecha del documento), cada una con su concepto y porcentaje | Guardar |
| De cada concepto (`conceptoscontables_det`, módulo 4, tipo C), la fecha inicial es la última en o antes de la fecha del documento entre las filas con cuenta, de cualquier estado; las cuentas son las activas de esa fecha, sin mirar el centro de costo | Guardar |
| Comprobante 24: por cada línea y cada cuenta, el valor por el porcentaje, con el tercero y el centro de costo de la línea y el detalle "CONPES código - S - nombre". Al aumentar se debita la cuenta marcada en débito; al disminuir, la marcada en crédito; las demás se acreditan | Guardar (`DistribucionConpesAsiento`) |
| Las líneas se muestran en el orden en que se guardaron | Editar |

## Dónde vive el código

- Dominio: `modules/Presupuesto/DistribucionConpes/`
  (`DistribucionConpesCatalog`, `NuevaDistribucionConpes`,
  `DistribucionConpesAsiento`, `DistribucionConpesRecorder`,
  `DistribucionConpesRepository`, `DistribucionConpesSearch`,
  `DistribucionConpesPdf`, `DistribucionConpesSpreadsheet`).
- Controlador: `app/Http/Controllers/Presupuesto/Herramientas/DistribucionConpesController.php`.
- Rutas: `routes/presupuesto.php`.
- Vistas: `Vistas/Presupuesto/Herramientas/DistribucionConpes/`.
- Vue: `assets/js/Presupuesto/Herramientas/distribucion_conpes.js`.
- Pruebas: `tests/Unit/Modules/Presupuesto/DistribucionConpes/`.

## Endpoints

Todos bajo `presupuesto/herramientas/distribucion-conpes/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | fecha, ingresos SGP, centros de costo |
| `terceros` | `buscar` | terceros por documento o nombre |
| `guardar` | `fecha`, `concepto`, `lineas` (JSON de `tipo`, `ingreso`, `tercero`, `centro_costo`, `valor`) | `consecutivo` |
| `actualizar` | `documento`, `fecha`, `concepto`, `lineas` | `consecutivo` |
| `anular` | `documento`, `razon` | mensaje |
| `busqueda` | `numero`, `texto`, `fecha_inicial`, `fecha_final`, `estado`, `pagina`, `por_pagina` | filas, total, páginas |
| `excel` | filtros de la última búsqueda | `distribucion_conpes.xlsx` |
| `datos` | `documento` | el documento, sus vecinos, si se puede cambiar y, si se puede, los ingresos y centros de costo |
| `pdf` | `documento` | el PDF |

## Enlaces viejos

La entrada del menú (`opciones.legacy.381`) apunta a `crear`. Las tres páginas
viejas solo se enlazaban entre sí. No hace falta migración: las tablas no
cambian.

## Equivalencia y rarezas conservadas

Se recalculó con `DistribucionConpesAsiento` el comprobante de cada documento
activo de la base `financiero`, desde sus líneas guardadas y la configuración
actual, y se comparó con el guardado (cuenta, tercero, centro de costo y
valor). Desde 2021, cuando la entidad pasó al catálogo CCPET, 75 de 77 son
iguales. Los 2 que difieren (julio y agosto de 2022) solo cambian el tercero:
sus líneas tienen 899999001 y el comprobante 899999090, una inconsistencia de
los datos y no de la regla. Los anteriores a 2021 no cuadran porque la
configuración contable de esos ingresos cambió después. Rarezas conservadas,
cada una con su prueba (`DistribucionConpesCatalogTest`,
`DistribucionConpesRecorderTest`, `DistribucionConpesRepositoryTest`):

- La etiqueta del ingreso en el detalle del comprobante lleva el estado
  ("50 - S - SGP EDUCACION"), como los comprobantes guardados.
- Las cuentas salen del último año de `tesoingresos_det`, no del año del
  documento.
- La fecha inicial del concepto cuenta filas inactivas y las cuentas no miran
  el centro de costo.
- Disminuir debita la cuenta marcada en crédito.

## Diferencias con la pantalla legacy

Errores corregidos a propósito, cada uno con su prueba:

- Editar actualiza el documento y reescribe su comprobante en una sola
  transacción, a través del almacén de comprobantes. Antes borraba el
  documento y el comprobante y los volvía a insertar, escribiendo
  `comprobante_cab` y `comprobante_det` directamente y sin transacción.
- El servidor lee el ingreso, el tercero, el centro de costo y las cuentas, y
  rechaza ingresos que no son SGP activos, terceros que no existen, centros de
  costo inactivos y valores en cero, negativos o no numéricos. Antes confiaba
  en lo que mandaba el navegador.
- Un ingreso sin cuentas de causación en la fecha se rechaza. Antes se
  guardaba sin líneas en el comprobante, o con las cuentas del ingreso
  anterior.
- La vigencia del documento es el año de su fecha (antes, la vigencia del
  usuario).
- Buscar busca el número exacto (antes "contiene": 1 traía 1, 10, 21…) y lista
  también los anulados, con su estado y valor.
- Las pantallas de buscar y ver y el backend piden permiso.
- Nuevo: anular (estado N y comprobante anulado; las líneas quedan; la razón,
  de más de 10 caracteres, va en la auditoría), auditoría (`auditoria`,
  función "Distribución CONPES": crear, editar con los cambios "antes →
  después", y anular), filtros por fechas y estado, paginación, Excel de la
  búsqueda y PDF del documento con su comprobante y la marca de agua de los
  anulados.
- Nuevo: aviso de cambios sin guardar, como en las demás pantallas nuevas.
- Ya no se muestra el valor en letras ("Son: … Pesos").

Las pantallas no se probaron en el navegador.
