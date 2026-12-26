# Superávit fiscal

Tesorería › Recaudo › Superávit. Registra el recaudo de los recursos del
balance (superávit) que un acto administrativo de presupuesto adicionó como ingresos: guarda
el superávit (`tesosuperavit`) y una línea por cada ingreso adicionado
(`tesosuperavit_det`). No genera comprobante contable. Reemplaza
`teso-superavit-ccpet.php`, `teso-buscaSuperavit-ccpet.php`,
`teso-verSuperavit-ccpet.php` y `teso-superavitccpetexcel.php`, que se
eliminaron.

Ver también [migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/superavit/crear` | `w` |
| Buscar | `tesoreria/recaudos/superavit/buscar` | `r` |
| Ver | `tesoreria/recaudos/superavit/ver/{consecutivo}` | `r` (editar: `u`; anular: `d`) |

El permiso es el de la opción de menú `tesoreria/recaudos/superavit/crear`
(antes `teso-superavit-ccpet`; mientras una base no haya sincronizado el menú,
el controlador usa la clave vieja).

- **Crear**: se escoge el acto en una ventana (primero los que adicionaron
  recursos del balance), la fecha y el concepto, que empieza con el nombre del
  acto. Cada ingreso sale con su rubro, lo adicionado, lo ya recaudado y el valor,
  que empieza en lo que falta. El resumen dice qué falta para guardar.
- **Buscar**: la búsqueda compartida, con los filtros propios N.º del acto y
  Fuente. Abre con las fechas del 1 de enero a hoy. El Excel lleva todos los
  encontrados; los anulados van en gris y no suman.
- **Ver**: la ficha con el estado, las flechas y el PDF. Si está activo y en un
  periodo abierto, se cambian la fecha, el concepto y los valores; si no, es de
  solo consulta. El acto no se cambia: otro acto es otro superávit. Avisa cuando
  el total guardado no es la suma de los ingresos.

**La fecha** tiene **Ayer** y **Hoy** a un clic y la fecha en palabras, y con el acto elegido dice entre
cuáles se admite: la vigencia del acto, desde la fecha del acto.

No hace comprobante contable, pero sus líneas entran en la ejecución
presupuestal de ingresos con la fecha del superávit. El PDF lo firman
los de "Firmas pdf" (Administración > Recursos), documento "Superávit", vigentes en su fecha;
si no hay, la firma sale en blanco.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen los actos no anulados, de una vigencia abierta (`admbloqueoanio`), con ingresos por recaudar | nuevo |
| Los ingresos son las filas de `ccpet_adiciones` del acto, en su vigencia, con cuenta que empieza por 1, de cualquier estado | legacy |
| La vigencia del superávit es la del acto | nuevo |
| Lo recaudado de un ingreso es lo que suman los superávit y las [reservas](reservas.md) activos del acto con la misma cuenta, fuente, sección, medio de pago y vigencia del gasto; si el acto lo adicionó dos veces, se descuenta primero del primero | nuevo |
| Un valor va de 0 a lo que falta por recaudar, con centavos; al editar, una línea que ya tenía más puede quedar como está | nuevo |
| El total es la suma exacta de las líneas y no puede ser 0. Al editar solo se vuelve a sumar si cambia un valor | nuevo |
| La fecha está en un periodo abierto para el usuario, en la vigencia del acto, desde la fecha del acto y, con `configbasica.restriccion_fechas = 'S'`, en el orden de los demás superávit activos del año. Al editar, la fecha que ya tenía se acepta | nuevo |
| Los ingresos que no son de recursos del balance (1.2.10) se aceptan, con un aviso: si también se registran en otro recaudo, suman dos veces en la ejecución | aviso nuevo |
| `clasificador` queda vacío, `clasificacion` en 0 y el clasificador de la adición en `clasificador_superavit` | legacy |
| Anular deja el superávit en N y no toca sus líneas; sus ingresos quedan otra vez por recaudar | legacy / nuevo |
| Crear, editar (antes → después) y anular quedan en la auditoría (función "Superavit") con su detalle | nuevo |

## Dónde vive el código

- Lo ya recaudado, común con Reservas: `modules/Tesoreria/RecaudoAdiciones/IngresosRecaudados.php`.
- Dominio: `modules/Tesoreria/Superavit/` (`SuperavitCatalog`,
  `ActoAdicion`, `AdicionIngreso`, `FechaSuperavit`, `Superavit`,
  `SuperavitRecorder`, `SuperavitEdicion`, `SuperavitEditor`,
  `SuperavitAnnulment`, `SuperavitRepository`, `SuperavitSearch`,
  `SuperavitPdf`, `SuperavitSpreadsheet`).
- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/SuperavitController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/Superavit/`.
- Vue: `assets/js/Tesoreria/Recaudos/superavit.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Superavit/`.

## Endpoints

Todos bajo `tesoreria/recaudos/superavit/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | `actos` con ingresos por recaudar |
| `ingresos` | `acuerdo` | `ingresos` con su rubro y lo que falta |
| `revisar-fecha` | `fecha`, `acuerdo`, `superavit` (al editar) | `error`, vacío si sirve |
| `guardar` | `fecha`, `acuerdo`, `concepto`, `valores` (JSON id_adicion → valor) | `consecutivo` |
| `actualizar` | `superavit`, `fecha`, `concepto`, `valores` (JSON id de línea → valor) | mensaje |
| `busqueda` | `numero`, `acto`, `texto`, `valor`, `fuente`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, estados, páginas |
| `anular` | `superavit` | mensaje |
| `excel` | los filtros de la última búsqueda | `superavit.xlsx` |
| `datos` | `superavit` | `documento` (con el tope de cada línea), `vecinos`, `letras` |
| `pdf` | `superavit` | el PDF |

## Enlaces viejos

Se eliminaron las cuatro páginas y sus backends `vue/teso-superavit-ccpet.js`,
`vue/teso-verSuperavit-ccpet.js`, `vue/presupuesto_ccp/teso-superavit-ccpet.php`
y `vue/presupuesto_ccp/teso-verSuperavit-ccpet.php`. La entrada del menú apunta a
la ruta nueva. Los auxiliares de ingresos de presupuesto
(`ccp-auxiliarIngresos.php`, `ccp-auxiliarIngresosCuentaExcel.php`,
`AuxiliarIngresosModel.php` y `ccp-ejecuIngresosAuxiliar.js`) enlazaban a
`teso-verSuperavit-ccpet.php?is=`; ahora enlazan a `ver/{consecutivo}`.
`teso-superavit.php` (Ingreso Superávit Fiscal, inactiva en el menú) es otra
pantalla y no cambia. No hace falta migración: las tablas no cambian y el menú se
actualiza con la sincronización de `Variables.php`.

## Lo que cambió al reescribirla

La primera versión conservaba las reglas legacy. Estas se cambiaron a propósito
(diciembre de 2026):

- Un acto se podía recaudar varias veces completo, y entonces sumaba doble en la
  ejecución. Ahora solo se recauda lo que falta, y el acto queda bloqueado
  mientras se guarda.
- El total sumaba las partes enteras y los valores se comparaban sin centavos.
  Hay superávit viejos cuyo total es menor que sus líneas por esos centavos.
- Un acto sin ingresos guardaba un superávit en 0; ahora no se guarda.
- No se revisaban ni el periodo, ni la fecha del acto, ni el orden de las fechas.
- La vigencia se escogía aparte del acto.
- Editar pedía el permiso `w` y ahora `u`; anular, `w` y ahora `d`.
- Buscar mostraba solo los activos, del más viejo al más nuevo; ahora también los
  anulados, del más nuevo al más viejo.
- Hay superávit viejos sin líneas, o cuyas líneas no suman su total: Ver lo avisa
  y cambiarles el concepto no les cambia el valor.

`teso-superavit.php` (Ingreso Superávit Fiscal, inactiva en el menú, de las
tablas anteriores a CCPET) es otra pantalla y no cambia.
