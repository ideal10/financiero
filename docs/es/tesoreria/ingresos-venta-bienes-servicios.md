# Ingresos por venta de bienes y servicios (buscar, crear y editar)

Esta guía describe las pantallas **Tesorería › Recursos › Menú de Ingresos ›
Venta de bienes y servicios** (`/tesoreria/ingresos/bienes-servicios/buscar`,
`crear` y `editar/{codigo}`), que reemplazan
`teso-buscaingresosVentas.php`, `teso-ingresosVentas.php` y
`teso-editaingresosVentas.php`.

## Qué hace

Administra los códigos de ingreso por venta (`tesoingresos_ventas`), con su
concepto contable y cuenta presupuestal (`tesoingresos_ventas_det`), su precio
y sus fuentes (`tesoingresos_ventas_fuentes`). Con ellos se hacen la
[liquidación](liquidacion-bienes-servicios.md) y el
[ingreso](ingreso-bienes-servicios.md) de bienes y servicios.

- **Buscar** muestra todos los códigos con su concepto, cuenta, fuentes y lo que
  está mal en su parametrización, y los exporta a Excel. Funciona como el de
  [Recaudo Impuestos](ingresos-otros-tributos.md#anomalías-en-buscar). Doble
  clic abre Editar.
- **Crear** guarda un código nuevo.
- **Editar** se abre directamente desde Buscar y al guardar (no hay una página
  Ver aparte). Cambia los datos, el precio, la línea y las fuentes, y tiene
  flechas al anterior y al siguiente.

Permisos: la opción `tesoreria/ingresos/menu`. Lectura para Buscar y
Excel; escritura para Crear y guardar. Con solo lectura, Editar abre los mismos
datos en modo de consulta.

## Reglas

| Regla | Detalle |
|---|---|
| Filtro | El texto en cualquier parte del código o del nombre, sin importar mayúsculas ni tildes. |
| Orden | Por el código como texto. |
| Código nuevo | El siguiente, con cero a la izquierda hasta dos dígitos. Se asigna al guardar. |
| Lo que guarda | Tipo S, tipo de ingreso normal y sin destino; una sola línea al 100 % con vigencia vacía. |
| Editar | Borra las líneas del código de todas las vigencias y escribe la del formulario. |
| Sin IVA | El concepto de IVA se guarda `-1`. |
| Validación | El servidor revisa que el concepto, la cuenta, la clasificadora y las fuentes existan en sus catálogos. |
| Auditoría | Crear guarda lo creado; editar, los campos que cambiaron («antes → después»). |

La cuenta y las fuentes se escogen eligiendo un
[rubro de ingresos](ingresos-otros-tributos.md#rubro-de-ingresos) del presupuesto
del año.

## Anomalías

`IngresoVentaParametrizacion` las revisa para Buscar; no cambia lo que hacen la
liquidación ni el ingreso.

| Anomalía | Clase | Cuándo |
|---|---|---|
| Sin concepto contable | Error | No tiene, o es el `-1` de la legacy. |
| Concepto sin cuenta contable | Error | No existe o no tiene cuenta activa: no genera asiento. |
| Sin rubro de ingresos | Error | Sin cuenta presupuestal ni fuentes: la liquidación lo da por no parametrizado. |
| Cuenta presupuestal no habilitada | Error | No está entre las cuentas de ingresos seleccionadas. |
| Sin cuenta clasificadora | Error | La cuenta la pide. |
| Sin cuenta presupuestal | Aviso | Tiene fuentes, pero no afecta el presupuesto. |
| Sin fuente | Aviso | Tiene cuenta, pero no hay fuentes para escoger al liquidar. |

## Cuentas de los conceptos

Al escoger un concepto contable se ven sus cuentas y se puede ir a crearlo o
modificarlo: ver [Recaudo Impuestos](ingresos-otros-tributos.md#cuentas-de-los-conceptos).

## Dónde vive el código

- Dominio: `modules/Tesoreria/VentaBienesServicios/`.
- Controlador: `app/Http/Controllers/Tesoreria/Ingresos/IngresosVentaController.php`.
- Rutas: `routes/tesoreria.php`.
- Vistas: `Vistas/Tesoreria/Ingresos/BienesServicios/` y las partes que
  comparte con Recaudo Impuestos (`Vistas/Tesoreria/Ingresos/_*.php`).
- Vue: `assets/js/Tesoreria/Ingresos/ingresos_ventas.js` e `ingreso_comun.js`.
- Pruebas: `tests/Unit/Modules/Tesoreria/VentaBienesServicios/`.

## Enlaces viejos

Las tres páginas se eliminaron. La migración
`2026_12_22_000105_retire_ingresos_ventas_page.php` oculta las opciones del
menú sin llave que todavía abrían la búsqueda y pasa sus permisos a **Menu de
Ingresos** (`opciones.legacy.86`).

## Diferencias con las páginas legacy

- **Fuentes de otra pantalla**: Crear ya no desactiva las fuentes de
  `tesoingresos_fuentes` (Recaudo Impuestos) del mismo código, ni Editar borra
  `tesoingresos_tipo`. La legacy cambiaba esas tablas, que no son de esta
  pantalla.
- **Cuenta clasificadora**: se guarda como texto. Con un CUIN con puntos la
  legacy fallaba.
- **Cuenta y fuentes**: salen de un rubro de ingresos; la legacy las buscaba por
  separado.
- **Precio y fuentes**: se escriben solo cuando cambian.
- **Transacción**: se guarda todo o nada.
- **Concepto contable**: es obligatorio.
- **Buscar** toma la línea de la última vigencia y dice lo que tiene mal. No tiene
  interruptor de estado.
- **Excel**: exporta estos ingresos; el botón legacy exportaba los de otros
  tributos.

## Pendiente de decidir

El formulario ofrece conceptos de IVA de tipo `IV`, como la legacy, pero la
liquidación y el ingreso buscan el porcentaje en los de tipo `IG`. Un concepto
que solo exista como `IV` no calcula IVA. No se cambió: hay que decidir cuál de
los dos tipos es el correcto.

## Cómo se verificó

Con pruebas de las clases del dominio. Las pantallas no se probaron en el
navegador.
