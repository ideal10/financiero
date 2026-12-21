# Notas DB y CR Bancos

Tesorería › Pago › Notas DB y CR Bancos. Registra los gastos (notas débito: GMF,
comisiones, IVA) y los ingresos (notas crédito: intereses, reintegros) que el
banco aplica a una cuenta: guarda la nota (`tesonotasbancarias_cab`), una línea
por cada movimiento (`tesonotasbancarias_det`), la afectación presupuestal de
los gastos bancarios que tienen rubro (`pptonotasbanppto`) y su comprobante
contable (tipo 9, con el número de la nota). Reemplaza
`teso-notasbancarias_new.php`, `teso-buscanotasbancarias_new.php`,
`teso-editanotasbancarias_new.php`, `teso-notasbancariaspdf_new.php`,
`teso-buscanotasbancariasexcel.php` y el backend
`vue/tesoreria/teso-notasbancarias_new.php` con sus tres archivos `.js`, que se
eliminaron.

Ver también [comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/notas-bancarias/crear` | `w` |
| Buscar | `tesoreria/pagos/notas-bancarias/buscar` | `r` |
| Ver | `tesoreria/pagos/notas-bancarias/ver/{numero}` | `r` (editar y anular: `w`) |

El permiso es el de la opción de menú `tesoreria/pagos/notas-bancarias/crear`
(antes `teso-notasbancarias_new`; mientras una base no haya sincronizado el
menú, el controlador usa la clave vieja).

- **Crear**: fecha, tipo de movimiento (el primero por defecto) y concepto. Cada
  nota se agrega con centro de costo, documento del banco, cuenta bancaria (se
  escribe el número o, con doble clic, se elige de la lista), gasto bancario y
  valor. Los gastos sin cuenta contable para el centro de costo y la fecha
  aparecen deshabilitados. Al guardar abre Ver.
- **Buscar**: al abrir lista las notas del año (del 1 de enero a hoy), de la más
  nueva a la más vieja, de 25 en 25. Filtra por número, concepto, fechas y
  estado. Doble clic en una fila abre Ver. Excel con todas las notas del filtro.
- **Ver**: datos, estado, la anulación si la tiene, el detalle, el comprobante,
  flechas a la anterior y a la siguiente y PDF. Si la nota está activa, la fecha
  no está bloqueada y el usuario tiene permiso de escritura, Ver también la
  edita (fecha, concepto y notas; el tipo de movimiento no cambia) con Guardar
  y Anular en la barra de herramientas. Ya no hay pantalla Editar aparte.

## Reglas

| Regla | Origen |
|---|---|
| Tipos de movimiento: `tipo_movdocumentos` código 01 del módulo 3; el valor es el id seguido del código ("101") | `buscaTM` |
| Centros de costo activos de la entidad | `buscaCC` |
| El concepto contable de un gasto es el de su vigencia más reciente en `tesogastosbancarios_det` (GB, módulo 4, activo), no el del año de la nota | `buscaGB` |
| La cuenta es la del concepto (`conceptoscontables_det` GB, módulo 4, tipo N) para el centro de costo con la fecha inicial más reciente hasta la fecha de la nota; si hay varias, la primera por `credito` | `buscaGB` |
| Una cuenta bancaria escrita se busca por número aunque esté inactiva; la lista solo muestra activas | `vCuenta`, `buscaCU` |
| Número: el mayor `id_comp` más uno, tomado con bloqueo al guardar | `buscaNC` |
| `vigencia` = año de la fecha; `user` = quien la crea; cada línea guarda el banco como tercero y el tipo de movimiento de la cabecera | `guardar` |
| `pptonotasbanppto`: por cada línea cuyo gasto tiene, en su fila más reciente (cualquier vigencia, módulo o estado), rubro y fuente: el valor, la vigencia de la nota, el código del gasto en `condigo`, sección 16, CSF, vigencia del gasto 1 y la cuenta clasificadora | `guardar` |
| Comprobante 9: por línea, primero la cuenta contable del banco y luego la del concepto, ambas con el banco como tercero, el centro de costo de la línea y el detalle "Nota bancaria G - 01". Tipo G (gasto): débito al concepto, crédito al banco; otro tipo (ingreso): débito al banco, crédito al concepto | `guardar` (`NotaBancariaAsiento`) |
| Anular: estado N, comprobante anulado y la razón en `tesonotasbancarias_anu` (más de 10 caracteres); las líneas y el presupuesto quedan, porque los informes de presupuesto excluyen las notas por el estado de la cabecera | `anulaN` |
| Buscar lista todas las notas de cualquier estado con la suma de todas sus líneas; un número repetido en la cabecera (datos de 2022) sale una vez por fila y Ver muestra la última | `vNotas`, `inicioEditar` |

## Dónde vive el código

- Dominio: `modules/Tesoreria/NotaBancaria/` (`NotaBancariaCatalog`,
  `NuevaNotaBancaria`, `NotaBancariaAsiento`, `NotaBancariaRecorder`,
  `NotaBancariaRepository`, `NotaBancariaSearch`, `NotaBancariaPdf`,
  `NotaBancariaSpreadsheet`).
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/NotasBancariasController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/NotasBancarias/`.
- Vue: `assets/js/Tesoreria/Pagos/notas_bancarias.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/NotaBancaria/`.

## Endpoints

Todos bajo `tesoreria/pagos/notas-bancarias/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | fecha, tipos de movimiento, centros de costo, cuentas bancarias |
| `gastos` | `fecha`, `centro_costo` | gastos bancarios con su cuenta |
| `cuenta` | `cuenta_bancaria` | la cuenta bancaria |
| `guardar` | `fecha`, `concepto`, `tipo_mov`, `lineas` (JSON de `centro_costo`, `documento`, `cuenta_bancaria`, `gasto`, `valor`) | `consecutivo` |
| `actualizar` | `nota`, `fecha`, `concepto`, `lineas` | `consecutivo` |
| `busqueda` | `numero`, `texto`, `fecha_inicial`, `fecha_final`, `estado`, `pagina`, `por_pagina` | filas, total, páginas |
| `anular` | `nota`, `razon` | mensaje |
| `excel` | filtros de la última búsqueda | `notas_bancarias.xlsx` |
| `datos` | `nota` | la nota, sus vecinas, si se puede cambiar y, si se puede, los centros de costo y las cuentas bancarias |
| `pdf` | `nota` | el PDF |

## Enlaces viejos

Las dos entradas del menú con la ruta vieja (la activa y la inactiva) apuntan a
`crear`. El reporte `teso-reportenotasbancarias.php` y los auxiliares de
ingresos de presupuesto (`ccp-auxiliarIngresos.php`,
`ccp-auxiliarIngresosCuentaExcel.php`, `AuxiliarIngresosModel.php`,
`ccp-ejecuIngresosAuxiliar.js`) abrían `teso-editanotasbancarias_new.php?id=`;
ahora abren `ver/{numero}`. Las pantallas viejas sin `_new`
(`teso-notasbancarias.php`, `teso-buscarnotasbancarias.php`, …) y los PDF viejos
sin enlaces (`teso-notasbancariaspdf.php`, `teso-pdfnotasbancarias.php`) no se
tocaron. No hace falta migración: las tablas no cambian.

## Equivalencia y rarezas conservadas

Se recalculó con `NotaBancariaAsiento` el comprobante de cada nota activa desde
2025 (desde las líneas guardadas y la configuración actual) y se comparó con el
guardado (cuenta, tercero, centro de costo, detalle y valor): `cubarral_alcal`
1.164 de 1.164 iguales, `aguas_castillo` 75 de 75, `financiero` 8 de 8.
`pptonotasbanppto` sale igual salvo 9 notas de enero de 2025 en
`cubarral_alcal`, del gasto 06, cuya fuente cambió cuando se agregó su fila de
2026 (la pantalla legacy también tomaría hoy la fuente nueva). Rarezas
conservadas, cada una con su prueba (`NotaBancariaCatalogTest`,
`NotaBancariaRecorderTest`, `NotaBancariaRepositoryTest`):

- El concepto y el rubro del gasto salen de su vigencia más reciente.
- Entre dos cuentas de la misma fecha inicial gana la primera por `credito`.
- Una cuenta bancaria inactiva escrita por número se acepta.
- Anular no borra las líneas ni el presupuesto.
- Buscar muestra cada fila de un número repetido.

## Diferencias con la pantalla legacy

Errores corregidos a propósito, cada uno con su prueba:

- El número se toma al guardar, con bloqueo (antes, al abrir la página: dos
  usuarios guardando a la vez reemplazaban la nota y el comprobante del otro).
- El servidor lee las cuentas del banco, el tercero y la cuenta del gasto (antes
  confiaba en lo que mandaba el navegador, unido con comas: una coma en el
  documento o en el nombre del banco corría los campos) y rechaza valores en
  cero, negativos o no numéricos, gastos sin cuenta y cuentas que no existen.
- Editar una nota anulada ya no la vuelve a activar (ahora solo se editan las
  activas) y no cambia el usuario que la creó ni el tipo de movimiento.
- Anular revisa el periodo bloqueado aunque la nota no tenga comprobante, no
  anula dos veces ni registra la anulación de notas que no existen, y usa la
  fecha de Bogotá.
- El mensaje de éxito sale cuando el servidor responde (antes, al editar, salía
  antes de la respuesta aunque fallara); el concepto con comillas se guarda
  completo.
- Las pantallas de buscar y ver y el backend piden permiso (antes solo
  Crear lo revisaba).
- Al cambiar la fecha se recargan las cuentas de los gastos (antes quedaban las
  de la fecha con que se abrió la página).
- Nuevo: auditoría (`auditoria`, función "Nota bancaria": crear, editar y
  anular), filtros por concepto y estado, paginación, Excel con todas las notas
  del filtro (el legacy no tenía botón y marcaba las reversadas como
  "Anulado"), y el PDF con el total, el comprobante y la marca de agua de las
  anuladas.
- Nuevo: aviso de cambios sin guardar. Una etiqueta sobre el título dice "En
  creación" (Crear) o "En edición" (Ver de una nota editable) y se vuelve ámbar ("cambios sin
  guardar") cuando se escribe el concepto, se llena o agrega una nota, o cuando
  la fecha, el concepto o las notas difieren de lo guardado. El navegador pide
  confirmar antes de salir de la página. El legacy no avisaba.

Las pantallas no se probaron en el navegador.
