# Inventario permanente y Kardex

Almacén > Inventario permanente: Entradas, Salidas, Traslados, Artículos, Kardex
por artículo y Existencias. Parametrización > Almacén: Bodegas y Grupos del
inventario permanente.

Es nuevo: no parte de las pantallas de antes (`inve-*`, registros no contables),
que siguen funcionando con sus tablas hasta que se migren los saldos. **Mientras
tanto son dos inventarios distintos**: lo que se registra en uno no aparece en el
otro.

## Las reglas, y de dónde salen

De las Normas para entidades de gobierno (Resolución 533 de 2015 de la CGN),
capítulo 9:

| Regla | En el sistema |
|---|---|
| Inventario permanente | Cada documento mueve el Kardex al guardarse |
| PEPS, promedio o identificación específica; no se acepta UEPS | Los tres métodos; UEPS no se ofrece |
| El mismo método para lo de naturaleza y uso similares | El método es del grupo, no del artículo |
| Cambiar de método es cambiar una política contable | Queda fijo con el primer movimiento |

Además:

- La existencia nunca es negativa, y nada se registra antes del último movimiento
  del artículo en esa bodega, en una fecha futura ni en un periodo cerrado.
- El costo de una salida lo calcula el sistema. La que deja la existencia en cero
  se lleva todo el valor que queda.
- Un documento guardado no se edita: se **reversa** con otro, al mismo costo. Una
  entrada de la que ya salió algo no se reversa mientras esa salida siga en pie.
- **Contable** o **Control administrativo**: lo segundo ya se llevó al gasto y solo
  se vigila. Las dos existencias de un artículo nunca se mezclan, y lo
  administrativo no hace comprobante.

## Los comprobantes

El Kardex y el comprobante se guardan juntos, o ninguno. Son los tipos que Almacén
ya usaba: 50 compra, 51 donación, 53 devolución de una dependencia, 61 devolución
al proveedor, 62 entrega a activos fijos, 63 baja, 65 consumo y distribución
gratuita; la reversión es el 2000 más el tipo. El comprobante toma el número que
sigue en su tipo, que puede no ser el del documento: Ver muestra los dos. El
traslado no hace comprobante.

- La cuenta de inventario sale del concepto contable del grupo (módulo 5, tipo AE):
  la del centro de costo de la línea o, si no tiene, la de cualquier otro.
- La contrapartida se escoge en cada línea: entre las cuentas de los conceptos de
  Almacén (donación `ED`, consumo y devolución `AG` y `AI`, activos `AP` y `AT`) o,
  si no hay, entre las cuentas auxiliares.
- 1510 es para lo que se vende o se entrega gratis y 1514 para lo que se consume.
  Una salida para consumo de un grupo en 1510 **avisa**, pero se puede guardar.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Tablas `inventario_*` | `Database/Migraciones/2026_12_30_000145_create_inventario.php` |
| Registrar y reversar (el único que escribe el Kardex) | `modules/Almacen/Inventario/InventarioRecorder.php` |
| Los métodos de valoración | `modules/Almacen/Inventario/Costeo/` |
| El comprobante | `modules/Almacen/Inventario/ComprobanteInventario.php` |
| Bodegas, grupos y artículos | `CatalogoRecorder.php`, `CatalogoRepository.php` |
| Buscar y Ver | `DocumentoSearch.php`, `DocumentoRepository.php` |
| Kardex y Existencias | `KardexReport.php` |
| PDF y Excel | `ExportacionInventario.php` |
| Pantallas | `app/Http/Controllers/Almacen/Inventario/`, `assets/js/Almacen/Inventario/` |

`InventarioRecorder` usa mysqli porque el comprobante se escribe con
`ComprobanteStore`, que es de mysqli, y los dos van en una transacción. Todo lo
demás usa el query builder.

Cada movimiento guarda el saldo que dejó, así que el Kardex y las existencias a
una fecha se leen, no se recalculan.

## El PDF de un documento

Lleva una tarjeta en blanco, RECIBE, para firmar a mano. No está en el catálogo
"Firmas pdf".

## Falta

- Toma física, con sus sobrantes y faltantes, y deterioro.
- Traer los saldos de las tablas de antes como saldo inicial.
- Que activos fijos, la trazabilidad de Almacén, los reflejar de contabilidad y
  Registro de contrato lean las tablas nuevas.

## Pruebas

`tests/Unit/Modules/Almacen/Inventario/` y
`tests/Unit/Navigation/InventarioMenuTest.php`. Los controladores se ejecutaron
contra una base desechable (entrada, salida, traslado, reversión, comprobantes, PDF
y Excel); las pantallas faltan por revisar en el navegador.
