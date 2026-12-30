# Inventario permanente y Kardex

Almacén > Inventario permanente: Entradas, Salidas, Traslados, Artículos, Kardex
por artículo y Existencias. Parametrización > Almacén: Bodegas y Grupos del
inventario permanente.

Reemplaza las pantallas de almacén de antes (`inve-*`, registros no contables),
entidad por entidad: cada una sigue con las suyas hasta su **corte**, cuando se
migran los saldos. Bodegas y Grupos se ven antes, para escoger el método de cada
grupo; lo demás aparece en el menú con el corte.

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

- Una **compra** puede decir su registro presupuestal (RP). La ventana muestra los
  que tienen destino de compra 01 y cuánto falta por entrar de cada uno, contando
  las entradas de antes. Es una ayuda: pasarse no lo impide.
- La **entrega a activos fijos** sigue la numeración de las de antes, porque la
  orden de activación la relaciona solo por número. Si ya tiene orden, no se
  reversa.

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
| Lo que leen otros módulos | `EntradasPorRp.php`, `EntregasActivos.php` |
| El corte y la migración | `Corte.php`, `Migracion/`, `app/Console/Commands/InventarioMigrarCommand.php` |
| Pantallas | `app/Http/Controllers/Almacen/Inventario/`, `assets/js/Almacen/Inventario/` |

`InventarioRecorder` usa mysqli porque el comprobante se escribe con
`ComprobanteStore`, que es de mysqli, y los dos van en una transacción. Todo lo
demás usa el query builder.

Cada movimiento guarda el saldo que dejó, así que el Kardex y las existencias a
una fecha se leen, no se recalculan.

## El PDF de un documento

Lleva una tarjeta en blanco, RECIBE, para firmar a mano. No está en el catálogo
"Firmas pdf".

## La migración

De las tablas de antes a las nuevas, con un comando, en una sola transacción:

```
php artisan inventario:migrar <base> --fecha=2026-12-31 --usuario=<documento> --dry-run --report=saldos.csv
php artisan inventario:migrar <base> --fecha=2026-12-31 --usuario=<documento>
php artisan inventario:migrar <base> --verify
```

1. Alguien inicia sesión en la entidad: se crean las tablas y las opciones.
2. `--dry-run` no escribe: dice qué pasaría, los avisos y lo que impide migrar
   (saldos negativos, artículos o bodegas que no existen, movimientos después del
   corte). `--solo-catalogos` crea bodegas, grupos y artículos, para escoger el
   método de los grupos; si no se escoge, promedio.
3. Sin opciones, crea lo que falte y un **saldo inicial** por bodega y control (en
   varios documentos si pasa de 500 artículos), sin comprobante, porque ese valor ya
   está en contabilidad. No se reversa.
4. `--verify` compara otra vez con las tablas de antes, justo después de migrar.

Las tablas de antes no cambian. Lo que no cuadre con la bodega se corrige después.

- Un número de salida repetido se cuenta una vez, y el estado `R` no basta para
  descontar un documento: se cuenta su reversión.
- Un artículo sin unidad pasa como `Por definir`: esa se puede corregir aunque el
  artículo ya se haya movido.
- Es devolutivo lo que alguna vez se entregó a activos fijos. Conviene revisarlo.
- Cada rol recibe en las opciones nuevas los permisos que tenía en la de antes que
  hacía lo mismo (`Corte::PERMISOS`).

### Después del corte

| Parte | Qué cambia |
|---|---|
| Menú | Aparece Inventario permanente. Gestión inventario, Registros no contables, Informe movimientos, los dos Kardex y Saldo inventario pasan a **Inventario anterior**. Se ocultan Artículos, Actos administrativos, Inventario extracontable, Grupos, Tipo de movimiento y Bodegas de antes. Se aplica al iniciar sesión |
| Pantallas de antes | Solo consultan: guardar y anular responden que se use el inventario permanente (`Corte::detenerEscritura()`) |
| Orden de activación | Ofrece las entregas de antes sin activar y las nuevas |
| Registro de contrato y Certificado de servicio | Toman los artículos del inventario permanente |
| Trazabilidad de almacén y Reflejar egreso | Suman las compras de antes y las nuevas |

Los reflejar de entradas y salidas (`cont-*-reflejar.php`) siguen para los
documentos de antes; los nuevos ya nacen con su comprobante.

## Falta

- Toma física, con sus sobrantes y faltantes, y deterioro.

## Pruebas

`tests/Unit/Modules/Almacen/Inventario/` y
`tests/Unit/Navigation/InventarioMenuTest.php`. Los controladores se ejecutaron
contra una base desechable (entrada, salida, traslado, reversión, comprobantes, PDF
y Excel); las pantallas faltan por revisar en el navegador.
