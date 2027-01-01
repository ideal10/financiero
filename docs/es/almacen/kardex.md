# Kardex de prueba

Almacén › Movimientos › **Kardex (prueba)**. Una sola opción de menú que abre una
página con todo: registrar, buscar, corregir, reportes y configuración. Sirve para
que la entidad pruebe cómo se movería el almacén con costo promedio, PEPS o UEPS.

Es independiente: tiene sus bodegas, artículos y documentos (tablas `kardex_*`) y
no lee ni cambia las entradas y salidas de siempre, la contabilidad ni el
presupuesto. Tampoco usa `Modules\Almacen\Inventario` (el inventario permanente,
desactivado).

## Guion para probarlo

1. **Parámetros**: habilite UEPS si lo quiere comparar, y en «Un mismo artículo en
   bodegas de distinto método» escoja **Permitir**. Sin eso, el sistema no deja
   llevar el mismo artículo contable con dos métodos.
2. **Bodegas**: cree tres, una por método. **Artículos**: cree uno.
3. En cada bodega, registre y confirme:

   | Documento | Cantidad | Costo | Promedio | PEPS | UEPS |
   |---|---:|---:|---:|---:|---:|
   | Compra | 10 | 1.000 | | | |
   | Compra | 10 | 1.300 | | | |
   | Consumo: cuesta | 12 | | 13.800 | 12.600 | 15.000 |
   | Saldo: 8 unidades | | | 9.200 | 10.400 | 8.000 |
   | Compra | 5 | 1.500 | | | |
   | Consumo: cuesta | 6 | | 7.707,69 | 7.800 | 8.500 |
   | Saldo: 7 unidades | | | 8.992,31 | 10.100 | 7.000 |

4. Abra el **Kardex de un artículo** de cada bodega y compare.
5. **Revierta** 5 unidades del primer consumo y mire el saldo. Después **anúlelo**:
   devuelve solo las 7 que faltaban.
6. Intente **anular** una compra que ya se consumió: no deja, y dice qué documento
   hay que corregir antes.
7. Haga un **traslado** y vea que la bodega que recibe queda con el mismo costo.

## Reglas

**Documentos**
- Un **borrador** no mueve el kardex: se cambia, se confirma o se anula. Uno
  **confirmado** no se cambia. Se guarda todo o nada.
- Cada tipo tiene su numeración. Enviar dos veces el mismo formulario guarda uno.
- La fecha no puede ser futura, ni de un periodo cerrado (el de Contabilidad para
  ese usuario, `PeriodoCerrado`, o el propio de los parámetros), ni anterior al
  último movimiento de ese artículo en esa bodega y flujo.
- Solo bodegas y artículos activos; un servicio no entra. Los decimales dependen
  de la unidad (hasta dos).
- El mismo soporte no se repite en el mismo tipo y tercero.
- Lo que entra sin costo se explica en la observación.
- El **inventario inicial** solo puede ser el primer movimiento.
- El costo de una salida lo calcula siempre el sistema. Una **devolución** cita su
  documento y lleva su costo.

**Costo**
- *Promedio*: valor del saldo por la parte que sale. *PEPS*: primero lo más antiguo.
  *UEPS*: primero lo más reciente. La última unidad se lleva los centavos que queden.
- Con «Solo avisar», una salida sin existencia sale al último costo conocido. La
  siguiente entrada la cubre y una línea de **regularización** corrige la diferencia.

**Revertir y anular** (al abrir el documento, nunca desde Buscar)
- *Revertir* deshace una parte, con un documento contrario. *Anular* deshace lo que
  falte y deja el original anulado. Los dos piden motivo y quedan vinculados.
- Una **salida** siempre se puede deshacer, al costo con que salió.
- Una **entrada** solo si sus unidades siguen ahí: en PEPS y UEPS, las suyas; en
  promedio, si no hay salidas posteriores vigentes. El parámetro puede permitirlo en
  promedio con autorización; queda en la auditoría.
- Una corrección no se corrige. Un traslado solo se anula completo.
- Un documento con una devolución vigente se corrige después de anularla.
- La corrección lleva su propia fecha: los informes anteriores no cambian.

**Configuración**
- El método de una bodega, la unidad de un artículo y lo que hace un tipo no cambian
  después del primer movimiento. No se inactiva lo que tiene existencias. Nada se
  elimina.
- «Tipo de entidad» es informativo. UEPS viene deshabilitado: la NIC 2 y la NICSP 12
  no lo admiten. Cuáles parámetros aplican lo define Contabilidad.

## Reportes

Existencias a una fecha, Kardex de un artículo, Movimientos, y Reversiones y
anulaciones. Todos salen a Excel; el kardex, también a PDF. Las existencias no se
guardan: se suman de los movimientos.

En el kardex, lo que revierte una salida aparece como entrada, y al contrario: así
saldo inicial + entradas − salidas = saldo final.

## Dónde vive el código

| Qué | Dónde |
|---|---|
| Costo, capas y saldos; único que escribe movimientos | `modules/Almacen/Kardex/Libro.php`, `Capa.php` |
| Guardar y confirmar; revertir y anular | `DocumentoRecorder.php`; `CorreccionRecorder.php` |
| Bloqueos, fecha, numeración y auditoría | `Registro.php` |
| Catálogos y parámetros | `CatalogoRecorder.php`, `ParametrosRecorder.php` |
| Reportes | `ReporteRepository.php`, `Reporte.php`, `ReporteArchivo.php` |
| Controladores | `app/Http/Controllers/Almacen/Movimientos/*Kardex*Controller.php` |
| Pantallas | `assets/js/Almacen/Movimientos/Kardex/` |
| Tablas | `Database/Migraciones/2027_01_01_000185_create_kardex_prueba.php` |

Rutas: `almacen/movimientos/kardex/{menu,documentos,catalogos,parametros,reportes}`.
Los permisos son los de la opción del menú: leer, crear, editar (borradores y
configuración) y eliminar (revertir y anular).

Para quitarlo: la opción de `Variables.php`, sus rutas, esos archivos y una migración
que borre las tablas `kardex_*`.

## Cómo se verificó

`tests/Unit/Modules/Almacen/Kardex/` corre las reglas contra una base de datos, con
las cifras de la tabla de arriba en los tres métodos. El mismo guion se repitió en el
navegador el 1 de enero de 2027, con las mismas cifras. No reemplaza una pantalla
anterior: no hay paridad que comprobar.

## Fuera de esta prueba

Comprobantes contables, registro presupuestal, activos fijos, lotes y vencimientos,
conteo físico, varias monedas, conversión de unidades, identificación específica y
la migración del historial.
