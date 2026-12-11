# Comprobantes descuadrados

Esta guía describe la pantalla **Comprobantes descuadrados**
(`/contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados`),
que reemplaza a `cont-compdescuadrados.php`. Sigue el mismo camino que el
balance de prueba y los auxiliares (ver `balance-prueba.md` y
`movimientos-periodo.md`).

La regla de esta migración fue **no cambiar el resultado**. El cálculo nuevo
usa las mismas consultas que la página legacy, rarezas incluidas, con una
excepción: el error de la fecha final, que dejaba dos de sus tres revisiones
sin efecto, se corrigió (ver "Error corregido"). Las demás rarezas quedan
listadas abajo para decidir con contabilidad cuáles corregir, y cada una tiene
su propio test, así que corregirla es un cambio deliberado.

## Qué hace

Revisa los comprobantes activos del periodo y lista, uno debajo del otro:

1. los **descuadrados**: débitos y créditos distintos, redondeados a
   centavos, con sus débitos y créditos;
2. un aviso por cada comprobante con **una línea de cuenta vacía**, con el
   concepto seguido de "CUENTA NO EXISTE ''", sin montos;
3. un aviso por cada comprobante **sin líneas**, con "EL COMPROBANTE NO TIENE
   MOVIMIENTOS - Estado: ACTIVO", sin montos.

Cada fila muestra el tipo de comprobante, el número, la fecha y el concepto.
Al final va el total de débitos y créditos de los descuadrados. La tabla pinta
las filas de 100 en 100 a medida que se baja.

**Filtros:** fecha inicial y final (por defecto el 1 de enero del año actual y
hoy, como la página legacy) y tipo de comprobante (los activos, por nombre), o
todos.

**Doble clic** sobre un comprobante descuadrado: lo abre en otra pestaña
(`/contabilidad/procesos/comprobantes/buscar/{categoría}/{tipo}/{consecutivo}`).

**Reflejar** (solo en los descuadrados): abre en otra pestaña la página legacy
que vuelve a reflejar el documento según su tipo, con `?consecutivo={número}`.

La URL queda con los filtros (`?fecha=&fecha2=&tipocomprobante=`) y, abierta
así, busca de una vez.

## Las páginas legacy

| Página | Ahora |
|---|---|
| `cont-compdescuadrados.php` | Redirige a la pantalla nueva. Solo se recibía a sí misma con `?consecutivo=`, que no usaba. |
| `cont-estadoComprobantesEstructura.php` | Redirige al menú Estructura nuevo (`/contabilidad/herramientas/estado-comprobantes/estructura`), cuya opción "Comprobantes descuadrados" apunta a la pantalla nueva y al que vuelve su botón Atrás. |
| `cont-compdescuadradoscc.php` | Es otra pantalla (por centro de costo); ver `comprobantes-descuadrados-centro-costo.md`. |

El permiso es el de la opción de menú **Estado comprobantes** (`w` en
`cont-estadocomprobantes`), de la que cuelga la pantalla. La página legacy no
revisaba permisos.

## Cómo calcula

Lo calcula `App\Accounting\UnbalancedVouchers\UnbalancedVouchersCalculator`,
con las tres consultas legacy tal cual, sobre `comprobante_cab` y
`comprobante_det`:

- comprobantes activos (`estado = '1'`) con fecha entre las dos del filtro;
- el encabezado se une con las líneas solo por tipo y número;
- con tipo escogido, se compara con `LIKE` contra el tipo del comprobante;
- orden: tipo de comprobante y número, en cada una de las tres listas.

Los totales suman solo los descuadrados.

## Error corregido

**Las revisiones de cuenta vacía y de comprobantes sin líneas nunca
encontraban nada.** Después de la primera consulta, la página legacy
reemplazaba la fecha final por la del formulario (`$fechaf2 =
$_POST['fecha2']`, en `dd/mm/aaaa`). La segunda y la tercera consulta
comparaban `fecha BETWEEN 'aaaa-mm-dd' AND 'dd/mm/aaaa'`; MariaDB no puede leer
`dd/mm/aaaa` como fecha y la comparación nunca se cumplía.

La pantalla nueva usa la fecha real en las tres consultas. Como esas dos
revisiones nunca habían corrido, se ajustó lo que habrían hecho mal:

- la fila de cuenta vacía llevaba el débito y el crédito de una sola línea,
  la que escogiera la base de datos, y los sumaba a los totales;
- un comprobante descuadrado con una línea de cuenta vacía habría sumado dos
  veces.

Ahora las filas de cuenta vacía y sin líneas son avisos sin montos, y los
totales suman solo los descuadrados (los mismos totales de la página legacy).

En todo el historial aparecen 1.225 comprobantes sin líneas en cubarral, 109
en san_juan y 291 en santa_rosalia (casi todos liquidaciones de recaudo por
transferencia, tipo 28), y uno con cuenta vacía en cubarral. Falta confirmar
con contabilidad si los del tipo 28 son un error o algo normal.

Para volver al comportamiento legacy, se revierte el commit
`fix(accounting): show the unbalanced vouchers warnings the legacy screen never ran`.

## Errores de la lógica legacy que se conservaron

Se dejaron tal cual para que los resultados sean los mismos. Conviene
revisarlos con contabilidad:

1. **El botón Reflejar de un tipo sin página abre la del comprobante anterior.**
   La página legacy escogía la página con un `switch` que solo conoce 14 tipos
   (2, 3, 4, 5, 6, 11, 12, 14, 17, 20, 21, 26, 28 y 31) y no la limpiaba entre
   filas. Un comprobante de otro tipo hereda la página del descuadrado
   anterior, y si es el primero no tiene ninguna (abre la misma pantalla
   vacía). En cubarral, los dos comprobantes contables manuales (16)
   descuadrados abren `cont-girarcheques-reflejar.php`, la de egresos.
2. **Varias páginas de reflejar ignoran el consecutivo.**
   `cont-pagonominaver-reflejar.php` (17), `cont-exentos-reflejar.php` (31),
   `cont-liquidarnomina-regrabar.php` (4), `cont-sinsituacion-reflejar.php`
   (20) y `cont-buscasinsituacionegreso.php` (21, que además es una búsqueda)
   no leen `?consecutivo=`, así que abren sin el documento.
3. **Un comprobante con el encabezado repetido suma doble.** Si
   `comprobante_cab` tiene dos filas activas del mismo comprobante, sus
   débitos y créditos salen al doble. Uno descuadrado sale con la diferencia
   duplicada; uno cuadrado sigue cuadrado. La fecha y el concepto son los de
   una de las dos filas, la que escoja la base de datos.
4. **"CUENTA NO EXISTE" solo detecta la cuenta vacía.** Una cuenta que no
   está en el catálogo no sale; y entre comillas va siempre la cuenta vacía
   (`''`).
5. **"Estado: ACTIVO" siempre.** La consulta solo trae comprobantes activos,
   así que "PASIVO" nunca sale (y no es un estado de comprobante).
6. **El tipo de comprobante se compara de tres formas.** El filtro usa `LIKE`
   como texto (un código `05` no encontraría el tipo 5); el nombre de los
   descuadrados y de cuenta vacía se busca como número (`05` = 5), y el de los
   sin líneas como texto (`05` ≠ 5, sale sin nombre). En las tres bases
   locales ningún código tiene ceros a la izquierda, así que hoy no se nota.
7. **Un tipo sin fila en `tipo_comprobante`** sale con el nombre vacío y su
   doble clic no abre nada (en la página legacy daba un error de JavaScript).
8. **Sin tipo escogido entran todos los tipos**, cierre y saldos iniciales
   incluidos.
9. **Los rótulos "Mes inicial" y "Mes final"** pedían fechas, no meses. La
   pantalla nueva dice "Fecha inicial" y "Fecha final".

## Qué cambió

Los descuadrados, su orden, sus textos, sus montos y los totales son los
mismos. Cambió lo siguiente:

- **Avisos de cuenta vacía y sin líneas:** ahora salen (ver "Error
  corregido").
- **Consultas:** son preparadas. La página legacy metía el tipo de comprobante
  en el SQL tal cual; el servidor ahora exige un código numérico.
- **Fechas:** se validan (fechas reales aaaa-mm-dd). Vacías toman el valor por
  defecto, como en la página legacy; una fecha mal escrita da un aviso en vez
  de un reporte vacío.
- **Permiso:** se exige el de la opción Estado comprobantes.
- **Textos:** en minúscula con mayúscula inicial, como las demás pantallas
  nuevas (la página legacy los pasaba a mayúsculas).
- **Botones:** **Buscar** pasa a la fila de filtros. **Nueva ventana**,
  **Duplicar pantalla** (el legacy abría una ventana vacía, porque usaba una
  variable que nunca se definía) y **Atrás** siguen.

## Cómo se comprobó

Los tests (`tests/Unit/Accounting/UnbalancedVouchers/`) cubren cada regla y
cada rareza sobre una base desechable.

Además, antes de corregir el error de la fecha, se ejecutó la página legacy
original, con su HTML, en el contenedor de la aplicación, y se comparó fila
por fila con la clase nueva en 420 casos
sobre cubarral, san_juan y santa_rosalia: todo el historial, el año en curso
y el año, marzo y el 31 de diciembre de seis años, sin tipo, con los tipos
5, 6, 11, 16 y 28 y con uno inexistente. Dio **igual en todos los casos**:
filas, orden, nombres, textos, montos, totales, doble clic y página de
reflejar.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Cálculo | `app/Accounting/UnbalancedVouchers/`: `UnbalancedVouchersCalculator`, `UnbalancedVouchersCriteria`, `UnbalancedVouchersEntry`, `UnbalancedVoucherIssue`, `UnbalancedVouchersResult` |
| Filtros | `UnbalancedVouchersRequest` |
| Controlador | `Controladores/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesDescuadrados.php` |
| Ruta | `Rutas/contabilidad.php`: `contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados` |
| Vista | `Vistas/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesDescuadrados/reporte.php` |
| Vue | `assets/js/Contabilidad/Herramientas/EstadoComprobantes/comprobantes_descuadrados.js` |
| Tests | `tests/Unit/Accounting/UnbalancedVouchers/` |
