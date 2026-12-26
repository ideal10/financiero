# Reservas

Tesorería › Recaudo › Reservas. Registra el recaudo de las reservas y de los
pasivos exigibles que un acto administrativo de presupuesto adicionó como
ingresos: guarda la reserva (`tesoreservas`) y una línea por cada ingreso
adicionado (`tesoreservas_det`). No genera comprobante contable. Reemplaza
`teso-reservas-ccpet.php`, `teso-buscaReservas-ccpet.php`,
`teso-verReservas-ccpet.php` y `teso-buscareservasexcel.php`, que se
eliminaron.

Funciona como [Superávit fiscal](superavit.md). Ver también
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/recaudos/reservas/crear` | `w` |
| Buscar | `tesoreria/recaudos/reservas/buscar` | `r` |
| Ver | `tesoreria/recaudos/reservas/ver/{consecutivo}` | `r` (editar: `u`; anular: `d`) |

El permiso es el de la opción de menú `tesoreria/recaudos/reservas/crear`
(antes `teso-reservas-ccpet`; mientras una base no haya sincronizado el menú,
el controlador usa la clave vieja).

- **Crear**: se escoge el acto en una ventana (primero los que adicionaron
  reservas), la fecha y el concepto, que empieza con el nombre del acto. Cada
  ingreso sale con su rubro, lo adicionado, lo ya recaudado y el valor, que
  empieza en lo que falta. Si el acto adicionó reservas y también otros recursos,
  los otros empiezan en 0. El resumen dice qué falta para guardar.
- **Buscar**: la búsqueda compartida, con los filtros propios N.º del acto y
  Fuente. Abre con las fechas del 1 de enero a hoy. El Excel lleva todas las
  encontradas; las anuladas van en gris y no suman.
- **Ver**: la ficha con el estado, las flechas y el PDF. Si está activa y en un
  periodo abierto, se cambian la fecha, el concepto y los valores; si no, es de
  solo consulta. El acto no se cambia: otro acto es otra reserva. Avisa cuando el
  total guardado no es la suma de los ingresos.

**La fecha** tiene **Ayer** y **Hoy** a un clic y la fecha en palabras, y con el acto elegido dice entre
cuáles se admite: la vigencia del acto, desde la fecha del acto.

No hace comprobante contable, pero sus líneas entran en la ejecución
presupuestal de ingresos con la fecha de la reserva. El PDF lo firman
los de "Firmas pdf" (Administración > Recursos), documento "Reservas", vigentes en su fecha;
si no hay, la firma sale en blanco.

## Reglas

| Regla | Origen |
|---|---|
| Se ofrecen los actos no anulados, de una vigencia abierta (`admbloqueoanio`), con ingresos por recaudar | nuevo |
| Los ingresos son las filas de `ccpet_adiciones` del acto, en su vigencia, con `tipo_cuenta = 'I'`, de cualquier estado | legacy |
| La vigencia de la reserva es la del acto | nuevo |
| Es de reservas el ingreso de la cuenta 1.2.10.01 (Cancelación reservas) o con vigencia del gasto 2, 5 o 7 (reservas, vigencias futuras - reservas, pasivos exigibles). Los demás se aceptan, con un aviso | nuevo |
| Lo recaudado de un ingreso es lo que suman las reservas y los [superávit](superavit.md) activos del acto con la misma cuenta, fuente, sección, medio de pago y vigencia del gasto; si el acto lo adicionó dos veces, se descuenta primero del primero | nuevo |
| Un valor va de 0 a lo que falta por recaudar, con centavos; al editar, una línea que ya tenía más puede quedar como está | nuevo |
| El total es la suma exacta de las líneas y no puede ser 0. Al editar solo se vuelve a sumar si cambia un valor | nuevo |
| La fecha está en un periodo abierto para el usuario, en la vigencia del acto, desde la fecha del acto y, con `configbasica.restriccion_fechas = 'S'`, en el orden de las demás reservas activas del año. Al editar, la fecha que ya tenía se acepta | nuevo |
| Cada línea guarda la sección presupuestal de la adición en `clasificacion` y el medio de pago en `clasificador`, de donde los leen la ejecución y el auxiliar | legacy; la sección, nuevo |
| Anular deja la reserva en N y no toca sus líneas; sus ingresos quedan otra vez por recaudar | legacy / nuevo |
| Crear, editar (antes → después) y anular quedan en la auditoría (función "Reservas") con su detalle | nuevo |

## Dónde vive el código

- Dominio: `modules/Tesoreria/Reservas/` (`ReservaCatalog`, `ActoAdicion`,
  `AdicionIngreso`, `FechaReserva`, `Reserva`, `ReservaRecorder`,
  `ReservaEdicion`, `ReservaEditor`, `ReservaAnnulment`, `ReservaRepository`,
  `ReservaSearch`, `ReservaPdf`, `ReservaSpreadsheet`).
- Lo ya recaudado, común con Superávit fiscal:
  `modules/Tesoreria/RecaudoAdiciones/IngresosRecaudados.php`.
- Controlador: `app/Http/Controllers/Tesoreria/Recaudos/ReservasController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Recaudos/Reservas/`.
- Vue: `assets/js/Tesoreria/Recaudos/reservas.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/Reservas/` y
  `tests/Unit/Modules/Tesoreria/RecaudoAdiciones/`.

## Endpoints

Todos bajo `tesoreria/recaudos/reservas/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | `actos` con ingresos por recaudar |
| `ingresos` | `acuerdo` | `ingresos` con su rubro y lo que falta |
| `revisar-fecha` | `fecha`, `acuerdo`, `reserva` (al editar) | `error`, vacío si sirve |
| `guardar` | `fecha`, `acuerdo`, `concepto`, `valores` (JSON id_adicion → valor) | `consecutivo` |
| `actualizar` | `reserva`, `fecha`, `concepto`, `valores` (JSON id de línea → valor) | mensaje |
| `busqueda` | `numero`, `acto`, `texto`, `valor`, `fuente`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, estados, páginas |
| `anular` | `reserva` | mensaje |
| `excel` | los filtros de la última búsqueda | `reservas.xlsx` |
| `datos` | `reserva` | `documento` (con el tope de cada línea), `vecinos`, `letras` |
| `pdf` | `reserva` | el PDF |

## Enlaces viejos

Se eliminaron las cuatro páginas y sus backends `vue/teso-reservas-ccpet.js`,
`vue/teso-verReservas-ccpet.js`, `vue/presupuesto_ccp/teso-reservas-ccpet.php`
y `vue/presupuesto_ccp/teso-verReservas-ccpet.php`. La entrada del menú apunta
a `tesoreria/recaudos/reservas/crear`. Los auxiliares de ingresos de
presupuesto (`ccp-auxiliarIngresos.php`, `ccp-auxiliarIngresosCuentaExcel.php`,
`AuxiliarIngresosModel.php` y `ccp-ejecuIngresosAuxiliar.js`) enlazaban a
`teso-verReservas-ccpet.php?is=`; ahora enlazan a `ver/{consecutivo}`.
`teso-reservas.php` (Ingreso Reservas) es otra opción del menú y no cambia. No
hace falta migración: las tablas no cambian y el menú se actualiza con la
sincronización de `Variables.php`.

## Lo que cambió al reescribirla

La primera versión conservaba las reglas legacy. Estas se cambiaron a propósito
(diciembre de 2026):

- Un acto se podía recaudar varias veces completo, o una vez en Reservas y otra en
  Superávit fiscal, y entonces sumaba doble en la ejecución. Ahora solo se recauda
  lo que falta entre las dos pantallas, y el acto queda bloqueado mientras se guarda.
- Todas las líneas se guardaban en la sección 16; ahora, en la de la adición. Las
  guardadas no cambian.
- El total sumaba las partes enteras y los valores se comparaban sin centavos. Hay
  reservas viejas cuyo total es menor que sus líneas por esos centavos.
- Un acto sin ingresos guardaba una reserva en 0; ahora no se guarda.
- No se revisaban ni el periodo, ni la fecha del acto, ni el orden de las fechas.
- La vigencia se escogía aparte del acto.
- Editar pedía el permiso `w` y ahora `u`; anular, `w` y ahora `d`.
- Buscar mostraba solo las activas, de la más vieja a la más nueva; ahora también
  las anuladas, de la más nueva a la más vieja.
- Hay reservas de 2021 sin líneas, o cuyas líneas no suman su total: Ver lo avisa.
