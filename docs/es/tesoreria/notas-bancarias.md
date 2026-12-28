# Notas DB y CR Bancos

Tesorería › Pago › Notas DB y CR Bancos. Registra los gastos (notas débito: GMF,
comisiones, IVA) y los ingresos (notas crédito: intereses, reintegros) que el
banco aplica a una cuenta: guarda la nota (`tesonotasbancarias_cab`), una línea
por cada movimiento (`tesonotasbancarias_det`), la afectación presupuestal de
los ingresos que tienen rubro (`pptonotasbanppto`) y su comprobante
contable (tipo 9, con el número de la nota). Reemplaza
`teso-notasbancarias_new.php`, `teso-buscanotasbancarias_new.php`,
`teso-editanotasbancarias_new.php`, `teso-notasbancariaspdf_new.php`,
`teso-buscanotasbancariasexcel.php` y el backend
`vue/tesoreria/teso-notasbancarias_new.php` con sus tres archivos `.js`, que se
eliminaron.

Ver también [los códigos de gastos e ingresos](codigos-notas-bancarias.md),
[comprobantes](../contabilidad/comprobantes.md) y
[migrar una pantalla](../migrar-una-pantalla.md).

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Crear | `tesoreria/pagos/notas-bancarias/crear` | `w` |
| Buscar | `tesoreria/pagos/notas-bancarias/buscar` | `r` |
| Ver | `tesoreria/pagos/notas-bancarias/ver/{numero}` | `r` (editar: `u`; anular: `d`) |

El permiso es el de la opción de menú `tesoreria/pagos/notas-bancarias/crear`
(antes `teso-notasbancarias_new`; mientras una base no haya sincronizado el
menú, el controlador usa la clave vieja).

- **Crear**, en dos pasos: fecha y concepto; y cada movimiento del banco con su
  cuenta (de la ventana de cuentas bancarias), documento, centro de costo, gasto
  o ingreso y valor. Un movimiento agregado se puede cambiar o quitar. La cuenta,
  el documento y el centro de costo se conservan para el siguiente. Mientras se
  escribe, el servidor muestra lo cobrado, lo abonado, los rubros que afecta (con
  el código completo de la ejecución) y el comprobante que quedará.
- **Avisos que no impiden guardar**: ya hay una nota activa de la misma fecha con
  un movimiento igual (cuenta, documento, gasto o ingreso, y valor), o un ingreso
  no tiene rubro o fuente y no afecta el presupuesto. Salen también al confirmar.
- **Parametrizar**: quien puede ver los
  [códigos](codigos-notas-bancarias.md) los abre desde aquí en otra pestaña, sin
  perder la nota: el escogido, los que no tienen cuenta en el centro de costo, los
  ingresos sin rubro y los de cada movimiento de Ver. Al volver se leen otra vez.
- **Buscar**: la búsqueda compartida, con filtros por cuenta bancaria y por gasto
  o ingreso. El texto busca en el concepto, el documento, la cuenta y el banco.
- **Ver**: si la nota está activa, su fecha abierta y su comprobante fuera de una
  conciliación bancaria cerrada, es el mismo formulario; si no, la ficha de solo
  consulta con el motivo. Anular pide una razón de más de 10 caracteres.
- **PDF**: lo cobrado y lo abonado, los movimientos, los rubros, el comprobante y
  las firmas. Si no está activa, la razón y la marca de agua.

## Reglas

| Regla | Dónde |
|---|---|
| El concepto contable y el rubro de un gasto o ingreso son los de la vigencia más reciente de `tesogastosbancarios_det` (GB, módulo 4, activo) que no pase del año de la nota; si todas son posteriores, la más reciente | `NotaBancariaCatalog` |
| La cuenta es la del concepto (`conceptoscontables_det` GB, módulo 4, tipo N) para el centro de costo, con la fecha inicial más reciente hasta la fecha de la nota; si hay varias, la primera por `credito` | `NotaBancariaCatalog` |
| La cuenta bancaria, el centro de costo y el gasto deben estar activos, salvo los que ya tenía la nota que se edita | `NotaBancariaRecorder` |
| Número: el mayor `id_comp` más uno, tomado con bloqueo al guardar | `NotaBancariaRecorder::create()` |
| `vigencia` = año de la fecha; cada línea guarda el banco como tercero | `NotaBancariaRecorder` |
| `pptonotasbanppto`: una fila por cada línea con rubro y fuente, con sección 16, CSF y vigencia del gasto 1 | `LineaNotaBancaria` |
| Comprobante 9: por línea, primero la cuenta del banco y luego la del concepto, con el banco como tercero y el detalle "Nota bancaria G - 01". Tipo G (gasto): débito al concepto, crédito al banco; los demás (ingresos), al revés | `NotaBancariaAsiento` |
| Editar revisa el periodo de la fecha guardada y el de la nueva | `NotaBancariaRecorder::update()` |
| Anular: estado N, comprobante anulado y la razón en `tesonotasbancarias_anu`; las líneas y el presupuesto quedan, porque los informes excluyen las notas anuladas por su cabecera | `NotaBancariaRecorder::annul()` |

**Firmas del PDF**: las de "Firmas pdf" (llave `tesoreria.nota-bancaria`, que
registra la migración `…000123_add_firma_nota_bancaria`), según la fecha de la
nota. Mientras no haya nadie registrado para esa fecha se usan las que la entidad
tenía en `pptofirmas` (documento 20); sin ninguna, queda el espacio para firmar.

**Auditoría** (función "Nota bancaria"): al crear, los datos, los movimientos, el
presupuesto y el comprobante; al editar, solo lo que cambió, antes → después; al
anular, el cambio de estado y la razón. Si se guardó pese al aviso de repetida,
dice a cuál nota se parecía.

## Dónde vive el código

- Dominio: `modules/Tesoreria/NotaBancaria/`.
- Controlador: `app/Http/Controllers/Tesoreria/Pagos/NotasBancariasController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Pagos/NotasBancarias/`.
- Vue: `assets/js/Tesoreria/Pagos/notas_bancarias.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/NotaBancaria/`.

## Endpoints

Todos bajo `tesoreria/pagos/notas-bancarias/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `datos-iniciales` | — | centros de costo y cuentas bancarias |
| `gastos` | `fecha`, `centro_costo` | gastos e ingresos bancarios con su cuenta |
| `previsualizar` | `fecha`, `concepto`, `lineas` y, al editar, `nota` | total en letras, periodo, comprobante, presupuesto, avisos y error |
| `guardar` | `fecha`, `concepto`, `lineas` (JSON de `centro_costo`, `documento`, `cuenta_bancaria`, `cuenta`, `gasto`, `valor`) | `consecutivo` |
| `actualizar` | `nota`, `fecha`, `concepto`, `lineas` | mensaje |
| `anular` | `nota`, `razon` | mensaje |
| `busqueda` | `numero`, `texto`, `valor`, `cuenta`, `gasto`, `estado`, `fecha_inicial`, `fecha_final`, `pagina`, `por_pagina` | filas, total, totales por estado, páginas |
| `excel` | los filtros de la última búsqueda | `notas_bancarias.xlsx` |
| `datos` | `nota` | la nota, el total en letras y sus vecinas |
| `pdf` | `nota` | el PDF |

## Enlaces viejos

Las dos entradas del menú con la ruta vieja (la activa y la inactiva) apuntan a
`crear`. El [informe de notas bancarias](informes-tesoreria.md) y los auxiliares de
ingresos de presupuesto (`ccp-auxiliarIngresos.php`,
`ccp-auxiliarIngresosCuentaExcel.php`, `AuxiliarIngresosModel.php`,
`ccp-ejecuIngresosAuxiliar.js`) abrían `teso-editanotasbancarias_new.php?id=`;
ahora abren `ver/{numero}`. Las pantallas viejas sin `_new`
(`teso-notasbancarias.php`, `teso-buscarnotasbancarias.php`, …) y los PDF viejos
sin enlaces (`teso-notasbancariaspdf.php`, `teso-pdfnotasbancarias.php`) no se
tocaron. Las tablas no cambian.

## Equivalencia y diferencias

Con `NotaBancariaRecorder::preview()` se recalculó cada nota activa desde 2025 de
la base `financiero` y se comparó con lo guardado: 1.215 de 1.215 con el mismo
comprobante y el mismo presupuesto. Con la regla anterior (la configuración más
reciente, sin mirar el año) no coincidían 9 de enero de 2025, cuya fuente cambió
al agregar la fila de 2026.

Se conserva, con su prueba: entre dos cuentas de la misma fecha inicial gana la
primera por `credito`, y anular no borra las líneas ni el presupuesto.

Cambió a propósito al rediseñarla (diciembre de 2026):

- Avisa si la cuenta no tiene [saldo contable](egresos.md#saldo-contable-de-la-cuenta-bancaria) para un cobro, sin impedir
  guardar: el banco ya lo hizo.
- El concepto contable y el rubro son los del año de la nota.
- Ya no se escoge el tipo de movimiento: queda siempre 101 (el que salía
  marcado). Ningún informe lo usa, y la lista ofrecía "Reversar documento", que
  guardaba una nota corriente. Al editar se conserva el que tenía.
- Editar y anular piden sus propios permisos (antes bastaba el de crear).
- No se aceptan cuentas, gastos ni centros de costo inactivos (antes sí, si se
  mandaba el código), y la cuenta se identifica también por su contable, por si
  dos bancos usan el mismo número.
- Editar revisa el periodo de la fecha guardada aunque falte el comprobante; la
  nota se bloquea mientras se edita o anula, así que dos personas no la cambian a
  la vez; y una conciliada en firme ya no ofrece Guardar ni Anular.
- Un número repetido en la cabecera (datos de 2019 a 2022) sale una sola vez en
  Buscar, con la fila que muestra Ver. Antes sumaba dos o más veces.
- El Excel trae documento, cuenta y gasto o ingreso.

De la primera migración siguen: el número se toma al guardar, el servidor lee las
cuentas y el tercero (no confía en el navegador), solo se editan las activas y no
cambia quien la creó.

Se probó en el navegador con datos reales y las respuestas del servidor
simuladas. Falta guardar, editar y anular una nota en la aplicación.
