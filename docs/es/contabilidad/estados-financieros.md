# Estados financieros

Esta guía describe las pantallas de **Contabilidad › Reportes › Estados
financieros**:

- el menú (`/contabilidad/reportes/estados-financieros/menu`);
- **Estado de situación financiera** (`…/estados-financieros/situacion-financiera`);
- **Estado de resultados** (`…/estados-financieros/resultados`).

Las tres piden el permiso de lectura (`r`) de la opción
`contabilidad/reportes/estados-financieros/menu`.

## Qué hacen

Muestran el saldo de cada grupo de cuentas (dos dígitos) y el del año
anterior, con los totales en negrilla. Qué cuentas son corrientes,
operacionales o de costo se define en **Parametrización › Contabilidad ›
Parámetros estados financieros** (`param_cuentas_reporte`,
[su guía](parametros-estados-financieros.md)).

- **Situación financiera:** activos a la izquierda; pasivos, patrimonio y
  cuentas de orden a la derecha. La utilidad del ejercicio, que sale del estado
  de resultados, va como una cuenta 31 dentro del patrimonio.
- **Resultados:** ingresos, costos y gastos, con el excedente o déficit
  operacional y el del ejercicio.

Los saldos salen sin signo; solo el excedente lo lleva, negativo cuando es
déficit.

**Filtros:** periodo (por defecto, del 1 de enero a hoy) y centro de costo. La
dirección queda con los filtros (`?fecha_inicial=&fecha_final=&centro=`) y,
abierta así, genera de una vez.

**PDF:** imprime lo que está en la tabla, con las fechas del último Generar.
Lleva las firmas del documento 19 de **Firmas pdf**, con la fecha de hoy.

## Reglas que conviene revisar con contabilidad

Vienen de antes y siguen igual:

1. **La fecha inicial no cambia los saldos.** Siempre se cuentan desde el 1 de
   enero del año de la fecha final; la inicial solo da los años de los
   encabezados y las fechas del PDF.
2. **El año anterior son las mismas fechas con un año menos.** El 29 de febrero
   da una fecha que no existe.

## Librería Ideal 10 (29 de diciembre de 2026)

Las tres pantallas usan solo las piezas del [stylebook](../stylebook.md). El
cálculo y los permisos no cambiaron. Lo que sí cambió:

- el botón del PDF sale cuando ya hay un informe, y si se cambian los filtros
  después de generar, una nota lo avisa. Antes el PDF ponía las fechas nuevas
  sobre los saldos anteriores;
- las dos fechas son obligatorias;
- el total de **Costos de venta** lleva centavos, como los demás. Antes salía
  redondeado a pesos, en la pantalla y en el PDF.

## Código

| Pieza | Dónde |
|---|---|
| Controlador | `app/Http/Controllers/Contabilidad/Reportes/EstadosFinancierosController.php` |
| Cálculo (legacy) | `Modelos/Contabilidad/Reportes/EstadosFinancierosModel.php` |
| Pantallas (stylebook) | `assets/js/Contabilidad/Reportes/EstadosFinancieros/`: `menu.js` y `estado_financiero.js`, que dibuja los dos estados |
| PDF (legacy) | `Vistas/Contabilidad/Reportes/estados-situacion-financiera-pdf.php`, `estados-resultados-pdf.php` |

El cálculo no tiene pruebas: no se ha pasado a `modules/`.
